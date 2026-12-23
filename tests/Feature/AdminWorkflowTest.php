<?php

namespace Tests\Feature;

use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alur kerja harian admin: antrean penilaian, filter yang tidak hilang, arsip, dan hapus.
 */
class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Subject $subject;

    private Module $module;

    private LabClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->subject = Subject::create(['name' => 'Basis Data']);
        $this->module = $this->makeModule('Modul A');
        $this->class = LabClass::create(['name' => 'TI-1A']);
    }

    private function makeModule(string $name): Module
    {
        return Module::create(['subject_id' => $this->subject->id, 'name' => $name]);
    }

    private function submit(string $name, array $overrides = []): Submission
    {
        return Submission::create(array_merge([
            'subject_id' => $this->subject->id, 'module_id' => $this->module->id, 'lab_class_id' => $this->class->id,
            'student_name' => $name, 'student_nim' => 'nim-'.$name, 'file_name' => 'a.pdf',
        ], $overrides));
    }

    private function gradeUrl(Submission $submission, array $params = []): string
    {
        return route('admin.submissions.edit', [$submission] + $params);
    }

    public function test_simpan_dan_lanjut_mengikuti_urutan_daftar_dan_filternya(): void
    {
        $other = $this->makeModule('Modul B');
        [$a, $b, $c] = [$this->submit('A'), $this->submit('B'), $this->submit('C')];
        $this->submit('Lain', ['module_id' => $other->id]);
        $this->submit('Arsip', ['is_hidden' => true]);
        $this->submit('Selesai', ['score' => 90]);
        $params = ['module_id' => (string) $this->module->id, 'sort' => 'name'];
        $save = fn (Submission $s) => $this->put(route('admin.submissions.update', [$s] + $params), ['score' => 80, 'next' => '1']);

        $this->get(route('admin.submissions.next', $params))->assertRedirect($this->gradeUrl($a, $params));
        // Mulai dari tengah: lanjut ke bawah dulu, lalu memutar ke yang terlewat
        $save($b)->assertRedirect($this->gradeUrl($c, $params));
        $save($c)->assertRedirect($this->gradeUrl($a, $params));
        $save($a)->assertRedirect(route('admin.submissions.index', $params));

        $this->assertSame(3, Submission::where('score', 80)->count());
        $this->get(route('admin.submissions.next', $params))
            ->assertRedirect(route('admin.submissions.index', $params))->assertSessionHas('success');
    }

    public function test_lanjut_tanpa_nilai_ditolak_tapi_simpan_biasa_boleh(): void
    {
        $submission = $this->submit('A');
        $this->submit('B');

        $this->put(route('admin.submissions.update', $submission), ['score' => '', 'next' => '1'])->assertSessionHasErrors('score');
        $this->put(route('admin.submissions.update', $submission), ['score' => '', 'feedback' => 'Perbaiki'])->assertSessionHasNoErrors();
        $this->assertSame('Perbaiki', $submission->fresh()->feedback);
    }

    public function test_revisi_lama_tidak_masuk_antrean(): void
    {
        $old = $this->submit('Ketua', ['group_key' => 'k1', 'group_name' => 'Kelompok 1']);
        $new = $this->submit('Ketua', ['group_key' => 'k1', 'group_name' => 'Kelompok 1']);

        $this->get(route('admin.submissions.next'))->assertRedirect($this->gradeUrl($new));
        $this->assertSame([$new->id], Submission::ungraded()->pluck('id')->all());
        $this->get(route('admin.submissions.index', ['graded' => '0']))->assertOk()->assertDontSee($this->gradeUrl($old));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('0 dari 1 sudah dinilai');
    }

    public function test_aksi_massal_kembali_ke_filter_semula_dan_arsip_bisa_diurungkan(): void
    {
        $submission = $this->submit('A');
        $from = route('admin.submissions.index', ['module_id' => $this->module->id]);

        $this->from($from)->post(route('admin.submissions.bulk'), ['action' => 'hide', 'ids' => [$submission->id]])
            ->assertRedirect($from)->assertSessionHas('undo');
        $this->get($from)->assertOk()->assertSee('Urungkan');

        $undo = ['action' => 'unhide', 'ids' => [$submission->id]];
        $this->from($from)->post(route('admin.submissions.bulk'), $undo)->assertRedirect($from)->assertSessionMissing('undo');
        $this->assertFalse($submission->fresh()->is_hidden);
    }

    public function test_halaman_yang_kosong_setelah_hapus_pindah_ke_halaman_terakhir(): void
    {
        $this->submit('A');

        $this->get(route('admin.submissions.index', ['page' => 3, 'sort' => 'name']))
            ->assertRedirect(route('admin.submissions.index', ['sort' => 'name', 'page' => 1]));
    }

    public function test_konfirmasi_hapus_menyebut_yang_ikut_terhapus(): void
    {
        $this->submit('A');
        $empty = Subject::create(['name' => 'Kosong']);

        $this->get(route('admin.subjects.index'))->assertOk()
            ->assertSee('Ikut terhapus permanen: 1 modul dan 1 tugas mahasiswa')
            ->assertSee('Belum ada tugas di dalamnya');
        $this->get(route('admin.modules.index'))->assertOk()->assertSee('1 belum dinilai');
        $this->get(route('admin.classes.index'))->assertOk()->assertSee('Ikut terhapus permanen: 1 tugas mahasiswa');
        $this->get(route('admin.modules.create', ['subject_id' => $empty->id]))->assertOk()
            ->assertSee('value="'.$empty->id.'" selected', false);
    }

    public function test_parameter_url_aneh_tidak_membuat_error(): void
    {
        $submission = $this->submit('A');
        $weird = ['search' => ['x'], 'sort' => ['y'], 'graded' => ['0'], 'visibility' => 'ngawur', 'type' => ['z']];

        $this->get(route('admin.submissions.index', $weird))->assertOk();
        $this->get($this->gradeUrl($submission, $weird))->assertOk();
        $this->get(route('admin.submissions.export', $weird))->assertOk();
    }

    public function test_admin_baru_diarahkan_dari_nol(): void
    {
        Subject::query()->delete();
        LabClass::query()->delete();

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('0 dari 4 selesai');
        $this->get(route('admin.modules.create'))->assertOk()->assertSee('Tambahkan mata kuliah dulu');
        $this->post(route('admin.subjects.store'), ['name' => 'Baru'])->assertSessionHas('next');
        $this->get(route('admin.subjects.index'))->assertOk()->assertSee('Tambah modulnya');
    }
}
