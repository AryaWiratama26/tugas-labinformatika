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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeletionTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $trashed = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->mock(DriveUploader::class, function ($mock) {
            $mock->shouldReceive('trash')->andReturnUsing(function (string $id) {
                if ($id === 'drive-gagal') {
                    throw new \RuntimeException('File not found');
                }
                $this->trashed[] = $id;
            });
        });
    }

    private function seedData(): array
    {
        $subject = Subject::create(['name' => 'Pemrograman Web']);
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1', 'image_path' => 'module-images/a.png']);
        $module->files()->create(['original_name' => 'a.pdf', 'file_path' => 'module-files/a.pdf']);
        Storage::disk('public')->put('module-images/a.png', 'x');
        Storage::disk('public')->put('module-files/a.pdf', 'x');
        $class = LabClass::create(['name' => 'TI-1A']);
        $submission = $this->submit($subject, $module, $class, 'https://drive.google.com/file/d/drive_1-A/preview?usp=drivesdk');

        return compact('subject', 'module', 'class', 'submission');
    }

    private function submit(Subject $subject, Module $module, LabClass $class, ?string $url): Submission
    {
        return Submission::create([
            'subject_id' => $subject->id, 'module_id' => $module->id, 'lab_class_id' => $class->id,
            'student_name' => 'Budi', 'student_nim' => '1', 'file_name' => 'a.zip', 'google_drive_id' => $url,
        ]);
    }

    private function apiHeaders(): array
    {
        $gen = ApiKey::generatePlaintext();
        ApiKey::create(['name' => 'TEST', 'key_hash' => $gen['hash'], 'prefix' => $gen['prefix']]);

        return ['X-API-KEY' => $gen['plain']];
    }

    private function assertAllGone(bool $assets = true): void
    {
        $this->assertSame(['drive_1-A'], $this->trashed);
        $this->assertDatabaseCount('submissions', 0);
        if ($assets) {
            $this->assertDatabaseCount('module_files', 0);
            $this->assertSame([], Storage::disk('public')->allFiles());
        }
    }

    public function test_admin_hapus_matkul(): void
    {
        $d = $this->seedData();
        $this->actingAs(User::factory()->create())->delete(route('admin.subjects.destroy', $d['subject']))->assertRedirect();
        $this->assertAllGone();
    }

    public function test_admin_hapus_modul_massal(): void
    {
        $d = $this->seedData();
        $this->actingAs(User::factory()->create())
            ->post(route('admin.modules.bulk'), ['action' => 'delete', 'ids' => [$d['module']->id]])->assertRedirect();
        $this->assertAllGone();
    }

    public function test_admin_hapus_kelas_tidak_menyentuh_modul(): void
    {
        $d = $this->seedData();
        $this->actingAs(User::factory()->create())->delete(route('admin.classes.destroy', $d['class']))->assertRedirect();
        $this->assertAllGone(assets: false);
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }

    public function test_api_hapus_matkul(): void
    {
        $d = $this->seedData();
        $this->deleteJson("/api/v1/subjects/{$d['subject']->id}", [], $this->apiHeaders())->assertOk();
        $this->assertAllGone();
    }

    public function test_api_hapus_modul(): void
    {
        $d = $this->seedData();
        $this->deleteJson("/api/v1/modules/{$d['module']->id}", [], $this->apiHeaders())->assertOk();
        $this->assertAllGone();
    }

    public function test_hapus_satu_tugas_tidak_menyentuh_yang_lain(): void
    {
        $d = $this->seedData();
        $other = $this->submit($d['subject'], $d['module'], $d['class'], 'https://drive.google.com/uc?id=drive-2&export=download');

        $this->actingAs(User::factory()->create())->delete(route('admin.submissions.destroy', $d['submission']))->assertRedirect();

        $this->assertSame(['drive_1-A'], $this->trashed);
        $this->assertSame('drive-2', $other->fresh()->drive_file_id);
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }

    public function test_kegagalan_drive_dicatat_dan_tidak_menghentikan_sisanya(): void
    {
        $d = $this->seedData();
        $failed = $this->submit($d['subject'], $d['module'], $d['class'], 'https://drive.google.com/file/d/drive-gagal/preview');
        Log::shouldReceive('error')->once()
            ->withArgs(fn ($message, $context) => $context['drive_file_id'] === 'drive-gagal');

        $this->postJson('/api/v1/submissions/bulk', [
            'action' => 'delete', 'ids' => [$failed->id, $d['submission']->id],
        ], $this->apiHeaders())->assertOk();

        $this->assertAllGone(assets: false);
    }
}
