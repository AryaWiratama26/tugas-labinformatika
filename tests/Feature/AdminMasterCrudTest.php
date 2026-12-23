<?php

namespace Tests\Feature;

use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMasterCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['name' => 'Admin Baru']));
    }

    private function makeSubmission(array $overrides = []): Submission
    {
        $subject = Subject::create(['name' => 'Pemrograman Web']);
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $class = LabClass::create(['name' => 'TI-1A']);

        return Submission::create(array_merge([
            'subject_id' => $subject->id,
            'module_id' => $module->id,
            'lab_class_id' => $class->id,
            'student_name' => 'Budi',
            'student_nim' => '12345',
            'file_name' => 'tugas.zip',
        ], $overrides));
    }

    public function test_tambah_dan_ubah_matkul(): void
    {
        $this->post(route('admin.subjects.store'), ['name' => 'Basis Data', 'code' => 'BD'])
            ->assertRedirect(route('admin.subjects.index'));
        $subject = Subject::firstOrFail();
        $this->assertSame('BD', $subject->code);

        $this->put(route('admin.subjects.update', $subject), ['name' => 'Basis Data Lanjut', 'code' => 'BDL'])
            ->assertRedirect(route('admin.subjects.index'));
        $this->assertSame('Basis Data Lanjut', $subject->fresh()->name);
    }

    public function test_tambah_dan_ubah_kelas(): void
    {
        $this->post(route('admin.classes.store'), ['name' => 'TI-1A'])
            ->assertRedirect(route('admin.classes.index'));
        $class = LabClass::firstOrFail();

        $this->put(route('admin.classes.update', $class), ['name' => 'TI-1B'])
            ->assertRedirect(route('admin.classes.index'));
        $this->assertSame('TI-1B', $class->fresh()->name);
    }

    public function test_nilai_massal_tanpa_feedback_tidak_menghapus_feedback_lama(): void
    {
        $submission = $this->makeSubmission(['feedback' => 'Catatan lama']);
        $payload = ['action' => 'grade', 'ids' => [$submission->id], 'score' => 80];

        $this->post(route('admin.submissions.bulk'), $payload + ['feedback' => ''])->assertRedirect();
        $this->assertSame('Catatan lama', $submission->fresh()->feedback);
        $this->assertEquals(80, $submission->fresh()->score);

        $this->post(route('admin.submissions.bulk'), $payload + ['feedback' => 'Baru'])->assertRedirect();
        $this->assertSame('Baru', $submission->fresh()->feedback);
    }

    public function test_mengarsipkan_tidak_mengubah_jejak_penilaian(): void
    {
        $gradedAt = now()->subDays(3)->startOfSecond();
        $submission = $this->makeSubmission([
            'score' => 80, 'feedback' => 'OK', 'graded_at' => $gradedAt, 'graded_by' => 'Asisten',
        ]);

        $this->put(route('admin.submissions.update', $submission), [
            'score' => '80.00', 'feedback' => 'OK', 'is_hidden' => '1',
        ])->assertRedirect();

        $submission->refresh();
        $this->assertTrue($submission->is_hidden);
        $this->assertSame('Asisten', $submission->graded_by);
        $this->assertTrue($gradedAt->equalTo($submission->graded_at));

        $this->put(route('admin.submissions.update', $submission), ['score' => '90', 'feedback' => 'OK']);
        $this->assertSame('Admin Baru', $submission->fresh()->graded_by);
    }

    public function test_csv_menetralkan_formula(): void
    {
        $this->makeSubmission(['student_name' => '=HYPERLINK("http://jahat")', 'student_nim' => '+123']);

        $csv = $this->get(route('admin.submissions.export'))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+123", $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
    }

    public function test_pengingat_dashboard_tidak_menghitung_yang_diarsipkan(): void
    {
        $this->makeSubmission(['is_hidden' => true]);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('yang belum dinilai');

        $this->makeSubmission();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('yang belum dinilai');
    }
}
