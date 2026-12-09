<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\Module;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModuleFileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function apiHeaders(): array
    {
        $gen = ApiKey::generatePlaintext();
        ApiKey::create(['name' => 'TEST', 'key_hash' => $gen['hash'], 'prefix' => $gen['prefix']]);

        return ['X-API-KEY' => $gen['plain'], 'Accept' => 'application/json'];
    }

    private function makeSubject(): Subject
    {
        return Subject::create(['name' => 'Pemrograman Web', 'code' => 'IF201']);
    }

    private function attachFile(Module $module, string $name = 'materi.pdf'): void
    {
        $path = 'module-files/'.$name;
        Storage::disk('public')->put($path, 'dummy');

        $module->files()->create([
            'original_name' => $name,
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ]);
    }

    public function test_admin_buat_modul_dengan_beberapa_file(): void
    {
        $this->actingAs(User::factory()->create());
        $subject = $this->makeSubject();

        $this->post(route('admin.modules.store'), [
            'subject_id' => $subject->id,
            'name' => 'Modul 1',
            'files' => [
                UploadedFile::fake()->create('materi.pdf', 300),
                UploadedFile::fake()->create('latihan.zip', 200),
            ],
        ])->assertRedirect(route('admin.modules.index'));

        $module = Module::firstOrFail();
        $this->assertCount(2, $module->files);

        foreach ($module->files as $file) {
            Storage::disk('public')->assertExists($file->file_path);
        }
    }

    public function test_admin_hapus_file_saat_edit(): void
    {
        $this->actingAs(User::factory()->create());
        $subject = $this->makeSubject();
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $this->attachFile($module);
        $file = $module->files()->firstOrFail();

        $this->put(route('admin.modules.update', $module), [
            'subject_id' => $subject->id,
            'name' => 'Modul 1',
            'remove_files' => [$file->id],
        ])->assertRedirect(route('admin.modules.index'));

        $this->assertDatabaseMissing('module_files', ['id' => $file->id]);
        Storage::disk('public')->assertMissing($file->file_path);
    }

    public function test_hapus_modul_ikut_hapus_file_fisik(): void
    {
        $this->actingAs(User::factory()->create());
        $subject = $this->makeSubject();
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $this->attachFile($module);
        $path = $module->files()->firstOrFail()->file_path;

        $this->delete(route('admin.modules.destroy', $module))
            ->assertRedirect(route('admin.modules.index'));

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseCount('module_files', 0);
    }

    public function test_hapus_matkul_ikut_hapus_file_modul(): void
    {
        $this->actingAs(User::factory()->create());
        $subject = $this->makeSubject();
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $this->attachFile($module);
        $path = $module->files()->firstOrFail()->file_path;

        $this->delete(route('admin.subjects.destroy', $subject))
            ->assertRedirect(route('admin.subjects.index'));

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseCount('module_files', 0);
    }

    public function test_api_buat_modul_dengan_file(): void
    {
        $subject = $this->makeSubject();

        $response = $this->post('/api/v1/modules', [
            'subject_id' => $subject->id,
            'name' => 'Modul API',
            'files' => [
                UploadedFile::fake()->create('modul.pdf', 100),
            ],
        ], $this->apiHeaders());

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Modul API')
            ->assertJsonCount(1, 'data.files')
            ->assertJsonPath('data.files.0.name', 'modul.pdf');

        $this->assertDatabaseCount('module_files', 1);
    }

    public function test_api_hapus_file_modul(): void
    {
        $subject = $this->makeSubject();
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $this->attachFile($module);
        $file = $module->files()->firstOrFail();

        $this->deleteJson("/api/v1/modules/{$module->id}/files/{$file->id}", [], $this->apiHeaders())
            ->assertOk();

        $this->assertDatabaseMissing('module_files', ['id' => $file->id]);
        Storage::disk('public')->assertMissing($file->file_path);
    }

    public function test_json_publik_memuat_file_modul(): void
    {
        $subject = $this->makeSubject();
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $this->attachFile($module);

        $this->getJson("/api/subjects/{$subject->id}/modules")
            ->assertOk()
            ->assertJsonPath('0.files.0.name', 'materi.pdf')
            ->assertJsonPath('0.files.0.extension', 'pdf');
    }
}
