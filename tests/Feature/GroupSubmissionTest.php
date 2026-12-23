<?php

namespace Tests\Feature;

use App\Contracts\DriveUploader;
use App\Models\ApiKey;
use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GroupSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Subject $subject;

    private Module $module;

    private LabClass $class;

    /** @var array<int, string> */
    private array $trashed = [];

    /** @var array<int, string> */
    private array $uploadedNames = [];

    /** Dijalankan di tengah unggah, untuk mensimulasikan kiriman yang bersamaan. */
    private ?\Closure $duringUpload = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = Subject::create(['name' => 'Pemrograman Web', 'code' => 'PW']);
        $this->module = Module::create([
            'subject_id' => $this->subject->id, 'name' => 'Proyek',
            'submission_type' => 'group', 'min_members' => 2, 'max_members' => 3,
        ]);
        $this->class = LabClass::create(['name' => 'TI-1A']);

        $this->mock(DriveUploader::class, function ($mock) {
            $mock->shouldReceive('upload')->andReturnUsing(function ($file, $folders, $name) {
                $this->uploadedNames[] = $name;
                $id = 'drive-'.count($this->uploadedNames);
                if ($callback = $this->duringUpload) {
                    $this->duringUpload = null;
                    $callback();
                }

                return ['id' => $id, 'url' => "https://drive.google.com/file/d/{$id}/preview", 'path' => $name];
            });
            $mock->shouldReceive('trash')->andReturnUsing(function (string $id) {
                $this->trashed[] = $id;
            });
        });
    }

    private function headers(): array
    {
        $gen = ApiKey::generatePlaintext();
        ApiKey::create(['name' => 'SIMBA', 'key_hash' => $gen['hash'], 'prefix' => $gen['prefix']]);

        return ['X-API-KEY' => $gen['plain'], 'Accept' => 'application/json'];
    }

    private function payload(string $leader, array $memberNims, array $overrides = []): array
    {
        return array_merge([
            'subject_id' => $this->subject->id, 'module_id' => $this->module->id, 'lab_class_id' => $this->class->id,
            'student_name' => "Mhs {$leader}", 'student_nim' => $leader,
            'group_name' => "Kelompok {$leader}",
            'members' => array_map(fn ($nim) => ['name' => "Mhs {$nim}", 'nim' => $nim], $memberNims),
            'assignment_file' => UploadedFile::fake()->create('tugas.zip', 10),
        ], $overrides);
    }

    private function submit(string $leader, array $memberNims, array $overrides = [])
    {
        return $this->post('/api/v1/submissions', $this->payload($leader, $memberNims, $overrides), $this->headers());
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->create(['name' => 'Admin Lab']));
    }

    public function test_api_kirim_tugas_kelompok(): void
    {
        $this->submit('101', ['102', '103'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'group')
            ->assertJsonPath('data.group.name', 'Kelompok 101')
            ->assertJsonPath('data.group.is_latest', true)
            ->assertJsonPath('data.group.members.0', [
                'name' => 'Mhs 101', 'nim' => '101', 'is_leader' => true, 'score' => null, 'final_score' => null,
            ])
            ->assertJsonPath('data.group.members.2.nim', '103');

        $this->assertStringStartsWith('Kelompok101_101_Proyek_PW_', $this->uploadedNames[0]);
    }

    public function test_form_web_kirim_tugas_kelompok(): void
    {
        $this->post('/', $this->payload('101', ['102']))
            ->assertRedirect(route('submissions.create'))->assertSessionHas('success');
        $this->assertSame(['101', '102'], Submission::firstOrFail()->members->pluck('nim')->all());
    }

    public function test_form_web_mengembalikan_isian_dan_error_per_anggota(): void
    {
        $this->from('/')->post('/', $this->payload('101', ['102', '102']))
            ->assertRedirect('/')->assertSessionHasErrors('members.1.nim');
        $this->assertSame([], $this->uploadedNames);

        $this->get('/')->assertOk()
            ->assertSee('NIM 102 ditulis lebih dari sekali.')
            ->assertSee('Mhs 102');
    }

    public function test_tugas_individu_tidak_berubah(): void
    {
        $this->module->forceFill(['submission_type' => 'individual'])->save();

        $this->submit('101', [], ['group_name' => null])
            ->assertCreated()->assertJsonPath('data.type', 'individual')->assertJsonPath('data.group', null);

        $this->submit('102', ['103'])->assertStatus(422)->assertJsonValidationErrors('members');
        $this->submit('102', [], ['group_name' => 'X'])->assertStatus(422)->assertJsonValidationErrors('members');
        $this->assertDatabaseCount('submission_members', 0);
    }

    public function test_jumlah_anggota_dan_nama_kelompok_wajib_sesuai(): void
    {
        $this->submit('101', [])->assertStatus(422)
            ->assertJsonPath('errors.members.0', 'Jumlah anggota harus 2 sampai 3 orang termasuk ketua, saat ini 1.');
        $this->submit('101', ['102', '103', '104'])->assertStatus(422)->assertJsonValidationErrors('members');
        $this->submit('101', ['102'], ['group_name' => ''])->assertStatus(422)->assertJsonValidationErrors('group_name');
        $this->submit('101', [], ['members' => [['name' => 'Tanpa NIM']]])
            ->assertStatus(422)->assertJsonValidationErrors(['members.0.nim' => 'NIM anggota wajib diisi.']);

        $this->assertSame([], $this->uploadedNames);
    }

    public function test_nim_dobel_terdeteksi_walau_beda_spasi_dan_huruf(): void
    {
        $this->submit('10A', ['10 a'])->assertStatus(422)->assertJsonValidationErrors('members.0.nim');
    }

    public function test_nim_tidak_bisa_masuk_dua_kelompok_di_modul_yang_sama(): void
    {
        $this->submit('101', ['102'])->assertCreated();

        $this->submit('201', ['102'])->assertStatus(422)->assertJsonValidationErrors('members.0.nim');
        $this->submit('102', ['202'])->assertStatus(422)->assertJsonValidationErrors('student_nim');
        $this->submit('201', ['101'])->assertStatus(422)->assertJsonValidationErrors('members.0.nim');

        $other = Module::create([
            'subject_id' => $this->subject->id, 'name' => 'Proyek 2',
            'submission_type' => 'group', 'min_members' => 2, 'max_members' => 3,
        ]);
        $this->submit('201', ['102'], ['module_id' => $other->id])->assertCreated();
    }

    public function test_revisi_oleh_ketua_mengganti_anggota_dan_membebaskan_yang_keluar(): void
    {
        $first = $this->submit('101', ['102'])->assertCreated()->json('data.id');
        $second = $this->submit('101', ['103'])->assertCreated()->json('data.id');

        $h = $this->headers();
        $this->getJson("/api/v1/submissions/{$first}", $h)->assertJsonPath('data.group.is_latest', false);
        $this->getJson("/api/v1/submissions/{$second}", $h)->assertJsonPath('data.group.is_latest', true);
        $latest = collect($this->getJson('/api/v1/submissions', $h)->json('data'))->pluck('group.is_latest', 'id');
        $this->assertFalse($latest[$first]);
        $this->assertTrue($latest[$second]);

        $this->submit('201', ['103'])->assertStatus(422);
        $this->submit('201', ['102'])->assertCreated();
    }

    public function test_kiriman_bersamaan_tidak_menggandakan_nim_dan_membuang_berkasnya(): void
    {
        $this->duringUpload = fn () => $this->submit('201', ['102'])->assertCreated();

        $this->submit('101', ['102'])->assertStatus(422)->assertJsonValidationErrors('members.0.nim');

        $this->assertSame(['201'], Submission::pluck('student_nim')->all());
        $this->assertSame(['drive-1'], $this->trashed);
    }

    public function test_api_nilai_kelompok_dan_nilai_khusus(): void
    {
        $id = $this->submit('101', ['102'])->json('data.id');
        $h = $this->headers();

        $this->putJson("/api/v1/submissions/{$id}", ['score' => 85, 'members' => [['nim' => '102', 'score' => 70]]], $h)
            ->assertOk()
            ->assertJsonPath('data.graded_by', 'SIMBA')
            ->assertJsonPath('data.group.members.0.final_score', 85)
            ->assertJsonPath('data.group.members.1.score', 70)
            ->assertJsonPath('data.group.members.1.final_score', 70);

        $this->postJson('/api/v1/submissions/bulk', ['ids' => [$id], 'action' => 'grade', 'score' => 90], $h)->assertOk();
        $this->getJson("/api/v1/submissions/{$id}", $h)
            ->assertJsonPath('data.group.members.0.final_score', 90)
            ->assertJsonPath('data.group.members.1.final_score', 70);

        $this->putJson("/api/v1/submissions/{$id}", ['members' => [['nim' => '102', 'score' => null]]], $h)
            ->assertOk()->assertJsonPath('data.group.members.1.final_score', 90);

        $this->putJson("/api/v1/submissions/{$id}", ['score' => 10, 'members' => [['nim' => '999', 'score' => 1]]], $h)
            ->assertStatus(422)->assertJsonValidationErrors('members.0.nim');
        $this->putJson("/api/v1/submissions/{$id}", ['members' => [['nim' => '102', 'score' => 101]]], $h)->assertStatus(422);
        $this->assertEquals(90, Submission::find($id)->score);
    }

    public function test_api_filter_jenis_nim_dan_pencarian_anggota(): void
    {
        $this->submit('101', ['102'])->assertCreated();
        $h = $this->headers();
        Submission::create([
            'subject_id' => $this->subject->id, 'module_id' => $this->module->id, 'lab_class_id' => $this->class->id,
            'student_name' => 'Solo', 'student_nim' => '900', 'file_name' => 'a.zip',
        ]);

        foreach ([
            'type=group' => 1, 'type=individual' => 1, 'nim=102' => 1, 'nim=101' => 1, 'nim=900' => 1, 'nim=10' => 0,
            'search=Mhs 102' => 1, 'search=Kelompok 101' => 1, 'search=102&type=individual' => 0,
        ] as $query => $expected) {
            $this->assertCount($expected, $this->getJson("/api/v1/submissions?{$query}", $h)->assertOk()->json('data'), $query);
        }
    }

    public function test_api_perbaiki_anggota(): void
    {
        $first = $this->submit('101', ['102', '103'])->json('data.id');
        $id = $this->submit('101', ['102', '103'])->json('data.id');
        $this->submit('201', ['202'])->assertCreated();
        $h = $this->headers();
        $this->putJson("/api/v1/submissions/{$id}", ['members' => [['nim' => '102', 'score' => 70]]], $h)->assertOk();
        $url = "/api/v1/submissions/{$id}/members";

        // Ganti NIM ketua, keluarkan 103. Nilai khusus 102 bertahan dan revisi lama tidak dianggap kelompok lain.
        $this->putJson($url, ['student_nim' => '111', 'members' => [['name' => 'Sari', 'nim' => '102']]], $h)
            ->assertOk()
            ->assertJsonPath('data.student_nim', '111')
            ->assertJsonCount(2, 'data.group.members')
            ->assertJsonPath('data.group.members.0.nim', '111')
            ->assertJsonPath('data.group.members.1.name', 'Sari')
            ->assertJsonPath('data.group.members.1.score', 70);
        $this->assertFalse(Submission::find($first)->isLatestRevision());

        // Boleh di bawah jumlah minimal, tetapi tidak boleh mengambil anggota kelompok lain
        $this->putJson($url, ['members' => []], $h)->assertOk()->assertJsonCount(1, 'data.group.members');
        $this->putJson($url, ['members' => [['name' => 'X', 'nim' => '202']]], $h)
            ->assertStatus(422)->assertJsonValidationErrors('members.0.nim');
        $this->putJson($url, [], $h)->assertStatus(422)->assertJsonValidationErrors('members');
    }

    public function test_api_modul_kelompok_dan_kunci_jenis(): void
    {
        $h = $this->headers();
        $base = ['subject_id' => $this->subject->id, 'name' => 'Modul Baru'];

        $this->postJson('/api/v1/modules', $base, $h)->assertCreated()
            ->assertJsonPath('data.submission_type', 'individual')->assertJsonPath('data.min_members', null);
        $id = $this->postJson('/api/v1/modules', $base + ['submission_type' => 'group'], $h)->assertCreated()
            ->assertJsonPath('data.min_members', 2)->assertJsonPath('data.max_members', 5)->json('data.id');
        $this->putJson("/api/v1/modules/{$id}", ['min_members' => 6], $h)
            ->assertStatus(422)->assertJsonValidationErrors('max_members');
        $this->putJson("/api/v1/modules/{$id}", ['submission_type' => 'individual'], $h)
            ->assertOk()->assertJsonPath('data.max_members', null);
        $this->postJson('/api/v1/modules', $base + ['submission_type' => 'tim'], $h)->assertStatus(422);

        $this->submit('101', ['102'])->assertCreated();
        $this->putJson("/api/v1/modules/{$this->module->id}", ['submission_type' => 'individual'], $h)
            ->assertStatus(422)->assertJsonValidationErrors('submission_type');
        $this->putJson("/api/v1/modules/{$this->module->id}", ['name' => 'Proyek Akhir', 'max_members' => 4], $h)
            ->assertOk()->assertJsonPath('data.max_members', 4)->assertJsonPath('data.submission_type', 'group');

        $this->getJson("/api/subjects/{$this->subject->id}/modules")->assertOk()
            ->assertJsonFragment(['submission_type' => 'group', 'min_members' => 2, 'max_members' => 4]);
    }

    public function test_admin_atur_jenis_modul(): void
    {
        $this->admin();
        $base = ['subject_id' => $this->subject->id, 'name' => 'Modul Admin'];

        $this->post(route('admin.modules.store'), $base + ['submission_type' => 'group', 'min_members' => 3, 'max_members' => 4])
            ->assertRedirect(route('admin.modules.index'));
        $module = Module::where('name', 'Modul Admin')->firstOrFail();
        $this->assertSame([3, 4], [$module->min_members, $module->max_members]);
        $this->get(route('admin.modules.index'))->assertOk()->assertSee('Kelompok · 3–4 orang');

        $this->submit('101', ['102'])->assertCreated();
        $this->put(route('admin.modules.update', $this->module), $base + ['submission_type' => 'individual'])
            ->assertSessionHasErrors('submission_type');
        $this->get(route('admin.modules.edit', $this->module))->assertOk()->assertSee('Jenis terkunci');
        // Radio yang terkunci tidak ikut terkirim, jenisnya harus tetap
        $this->put(route('admin.modules.update', $this->module), $base + ['min_members' => 2, 'max_members' => 5])
            ->assertRedirect(route('admin.modules.index'));
        $this->assertTrue($this->module->fresh()->isGroup());
    }

    public function test_admin_nilai_dan_koreksi_kelompok(): void
    {
        $this->submit('101', ['102'])->assertCreated();
        $this->submit('201', ['202'])->assertCreated();
        $submission = Submission::where('student_nim', '101')->firstOrFail();
        [$leader, $member] = $submission->members->all();
        $this->admin();

        $this->get(route('admin.submissions.edit', $submission))->assertOk()
            ->assertSee('Bedakan nilai anggota')->assertSee('Perbaiki data kelompok');

        $this->put(route('admin.submissions.update', $submission), [
            'score' => '85', 'feedback' => '', 'member_scores' => [$leader->id => '', $member->id => '70'],
        ])->assertRedirect();
        $this->assertNull($leader->fresh()->score);
        $this->assertEquals(70, $member->fresh()->score);
        $this->assertSame('Admin Lab', $submission->fresh()->graded_by);

        $foreign = Submission::where('student_nim', '201')->firstOrFail()->members->first();
        $this->put(route('admin.submissions.update', $submission), ['score' => '85', 'member_scores' => [$foreign->id => '1']]);
        $this->assertNull($foreign->fresh()->score);

        $url = route('admin.submissions.members', $submission);
        $data = ['group_name' => 'Kelompok A', 'student_name' => 'Ketua', 'student_nim' => '101'];
        $this->from(route('admin.submissions.edit', $submission))
            ->put($url, $data + ['members' => [['name' => 'X', 'nim' => '202']]])
            ->assertSessionHasErrorsIn('members', 'members.0.nim');
        $this->get(route('admin.submissions.edit', $submission))->assertOk()->assertSee('NIM 202 sudah terdaftar');

        $this->put($url, $data + ['members' => [['name' => 'Sari', 'nim' => '102']]])->assertSessionHasNoErrors();
        $this->assertSame('Kelompok A', $submission->fresh()->group_name);
        $this->assertEquals(70, $member->fresh()->score);
    }

    public function test_daftar_admin_dan_csv_memecah_per_mahasiswa(): void
    {
        $this->submit('101', ['102'])->assertCreated();
        $this->submit('101', ['102'])->assertCreated();
        $latest = Submission::latest('id')->firstOrFail();
        $latest->forceFill(['score' => 85])->save();
        $latest->members->last()->update(['score' => 70]);
        $this->admin();

        $this->get(route('admin.submissions.index', ['search' => '102', 'type' => 'group']))->assertOk()
            ->assertSee('Kelompok 101 · 2 orang')->assertSee('Revisi lama');
        $this->get(route('admin.submissions.index', ['type' => 'individual']))->assertOk()->assertDontSee('Kelompok 101');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Kelompok 101');

        $csv = $this->get(route('admin.submissions.export', ['sort' => 'oldest']))->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", $csv)));
        $header = array_shift($rows);
        $rows = array_map(fn ($row) => array_combine($header, $row), $rows);

        $this->assertCount(4, $rows);
        $final = array_values(array_filter($rows, fn ($row) => $row['Versi'] === 'Terbaru'));
        $this->assertSame([['101', '85.00', 'Ketua'], ['102', '70.00', 'Anggota']],
            array_map(fn ($row) => [$row['NIM'], $row['Nilai'], $row['Peran']], $final));
    }

    public function test_hapus_tugas_ikut_menghapus_anggota(): void
    {
        $id = $this->submit('101', ['102'])->json('data.id');
        $this->deleteJson("/api/v1/submissions/{$id}", [], $this->headers())->assertOk();

        $this->assertDatabaseCount('submission_members', 0);
        $this->assertSame(['drive-1'], $this->trashed);
        $this->submit('201', ['102'])->assertCreated();
    }
}
