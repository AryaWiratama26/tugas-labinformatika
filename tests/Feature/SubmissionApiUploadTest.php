<?php

namespace Tests\Feature;

use App\Contracts\DriveUploader;
use App\Models\ApiKey;
use App\Models\LabClass;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SubmissionApiUploadTest extends TestCase
{
    use RefreshDatabase;

    private function apiHeaders(): array
    {
        $gen = ApiKey::generatePlaintext();
        ApiKey::create(['name' => 'TEST', 'key_hash' => $gen['hash'], 'prefix' => $gen['prefix']]);

        return ['X-API-KEY' => $gen['plain'], 'Accept' => 'application/json'];
    }

    private function seedMasters(): array
    {
        $subject = Subject::create(['name' => 'Pemrograman Web', 'code' => 'IF201']);
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $class = LabClass::create(['name' => 'TI-1A']);

        return compact('subject', 'module', 'class');
    }

    private function fakeUploader(): void
    {
        $this->mock(DriveUploader::class, function ($mock) {
            $mock->shouldReceive('upload')->andReturn([
                'id' => 'fake-id',
                'url' => 'https://drive.example/fake-id/preview',
                'path' => 'Pemrograman Web/Modul 1/TI-1A/file.zip',
            ]);
        });
    }

    private function payload(array $d): array
    {
        return [
            'subject_id' => $d['subject']->id,
            'module_id' => $d['module']->id,
            'lab_class_id' => $d['class']->id,
            'student_name' => 'Budi',
            'student_nim' => '312010001',
        ];
    }

    public function test_upload_tugas_via_api_sukses(): void
    {
        $this->fakeUploader();
        $d = $this->seedMasters();

        $response = $this->post('/api/v1/submissions', array_merge($this->payload($d), [
            'assignment_file' => UploadedFile::fake()->create('tugas.zip', 500),
        ]), $this->apiHeaders());

        $response->assertCreated()->assertJsonPath('data.student_nim', '312010001');
        $this->assertDatabaseHas('submissions', [
            'student_nim' => '312010001',
            'google_drive_id' => 'https://drive.example/fake-id/preview',
        ]);
    }

    public function test_upload_tugas_duplikat_diizinkan(): void
    {
        $this->fakeUploader();
        $d = $this->seedMasters();
        $headers = $this->apiHeaders();

        foreach ([1, 2] as $i) {
            $this->post('/api/v1/submissions', array_merge($this->payload($d), [
                'assignment_file' => UploadedFile::fake()->create("revisi-{$i}.zip", 100),
            ]), $headers)->assertCreated();
        }

        $this->assertEquals(2, Submission::count());
    }

    public function test_upload_ditolak_kalau_modul_diarsip(): void
    {
        $d = $this->seedMasters();
        $d['module']->forceFill(['is_hidden' => true])->save();

        $this->post('/api/v1/submissions', array_merge($this->payload($d), [
            'assignment_file' => UploadedFile::fake()->create('tugas.zip', 10),
        ]), $this->apiHeaders())
            ->assertStatus(422)
            ->assertJsonPath('message', 'Maaf, modul tersebut sudah diarsipkan dan tidak menerima pengumpulan lagi.');
    }

    public function test_upload_ditolak_kalau_deadline_lewat(): void
    {
        $d = $this->seedMasters();
        $d['module']->forceFill(['deadline' => now()->subDay()])->save();

        $this->post('/api/v1/submissions', array_merge($this->payload($d), [
            'assignment_file' => UploadedFile::fake()->create('tugas.zip', 10),
        ]), $this->apiHeaders())
            ->assertStatus(422);
    }

    public function test_upload_ditolak_kalau_modul_bukan_milik_matkul(): void
    {
        $d = $this->seedMasters();
        $other = Subject::create(['name' => 'Basis Data', 'code' => 'IF202']);
        $otherModule = Module::create(['subject_id' => $other->id, 'name' => 'Modul Lain']);

        $payload = array_merge($this->payload($d), [
            'module_id' => $otherModule->id,
            'assignment_file' => UploadedFile::fake()->create('tugas.zip', 10),
        ]);

        $this->post('/api/v1/submissions', $payload, $this->apiHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('module_id');
    }

    public function test_upload_wajib_ada_file(): void
    {
        $d = $this->seedMasters();

        $this->post('/api/v1/submissions', $this->payload($d), $this->apiHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignment_file');
    }

    public function test_web_form_pakai_service_yang_sama(): void
    {
        $this->fakeUploader();
        $d = $this->seedMasters();

        $this->post('/', array_merge($this->payload($d), [
            'assignment_file' => UploadedFile::fake()->create('tugas-web.zip', 100),
        ]))->assertRedirect(route('submissions.create'));

        $this->assertEquals(1, Submission::count());
    }
}
