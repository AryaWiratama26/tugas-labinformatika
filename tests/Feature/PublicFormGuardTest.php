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

class PublicFormGuardTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $fileName, string $nim = '312010001'): array
    {
        $subject = Subject::firstOrCreate(['name' => 'Pemrograman Web']);
        $module = Module::firstOrCreate(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        $class = LabClass::firstOrCreate(['name' => 'TI-1A']);

        return [
            'subject_id' => $subject->id, 'module_id' => $module->id, 'lab_class_id' => $class->id,
            'student_name' => 'Budi', 'student_nim' => $nim,
            'assignment_file' => UploadedFile::fake()->create($fileName, 10),
        ];
    }

    private function fakeDrive(): void
    {
        $this->mock(DriveUploader::class)->shouldReceive('upload')
            ->andReturn(['id' => 'x', 'url' => 'https://drive.google.com/file/d/x/preview', 'path' => 'a']);
    }

    public function test_hanya_menerima_pdf_zip_docx(): void
    {
        $this->fakeDrive();

        foreach (['a.pdf', 'b.ZIP', 'c.docx'] as $i => $name) {
            $this->post('/', $this->payload($name, "nim-{$i}"))->assertSessionHasNoErrors()->assertSessionHas('success');
        }
        foreach (['a.exe', 'b.php', 'c.html'] as $i => $name) {
            $this->post('/', $this->payload($name, "tolak-{$i}"))->assertSessionHasErrors('assignment_file');
        }

        $this->assertSame(3, Submission::count());
    }

    public function test_batas_kirim_per_nim_tidak_memblokir_mahasiswa_lain(): void
    {
        $this->fakeDrive();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/', $this->payload('a.pdf'))->assertSessionHas('success');
        }
        $this->post('/', $this->payload('a.pdf'))
            ->assertRedirect(route('submissions.create'))->assertSessionHas('error');
        $this->assertSame(5, Submission::count());

        $this->post('/', $this->payload('a.pdf', '312010002'));
        $this->assertSame(6, Submission::count());
    }

    public function test_nim_bukan_teks_ditolak_dengan_validasi(): void
    {
        $this->post('/', ['student_nim' => ['x']] + $this->payload('a.pdf'))->assertSessionHasErrors('student_nim');
    }

    public function test_pesan_validasi_mengikuti_bahasa(): void
    {
        $this->post('/', []);
        $this->assertSame('Nama lengkap wajib diisi.', session('errors')->first('student_name'));
        $this->assertSame('File tugas wajib diunggah.', session('errors')->first('assignment_file'));

        $this->withSession(['locale' => 'en'])->post('/', []);
        $this->assertSame('Please upload your assignment file.', session('errors')->first('assignment_file'));
    }

    public function test_judul_file_modul_dikirim_ke_javascript(): void
    {
        $this->get('/')->assertOk()->assertSee('"module_files":"File Modul"', false);
    }

    public function test_login_dikunci_setelah_lima_kali_gagal(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-benar']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-benar'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-benar'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_api_menampilkan_lampiran_dan_menghormati_per_page(): void
    {
        $gen = ApiKey::generatePlaintext();
        ApiKey::create(['name' => 'TEST', 'key_hash' => $gen['hash'], 'prefix' => $gen['prefix']]);
        $h = ['X-API-KEY' => $gen['plain']];

        $subject = Subject::create(['name' => 'Pemrograman Web']);
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1']);
        Module::create(['subject_id' => $subject->id, 'name' => 'Modul 2']);
        $module->files()->create(['original_name' => 'a.pdf', 'file_path' => 'module-files/a.pdf']);

        $this->getJson("/api/v1/modules/{$module->id}", $h)->assertOk()->assertJsonPath('data.files.0.name', 'a.pdf');
        $this->getJson('/api/v1/modules?search=Modul 1', $h)->assertOk()->assertJsonPath('data.0.files.0.name', 'a.pdf');
        $this->getJson("/api/v1/subjects/{$subject->id}/modules?per_page=1", $h)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/modules?per_page=9999', $h)->assertOk()->assertJsonPath('meta.per_page', 100);
        $this->getJson('/api/v1/modules?per_page=0', $h)->assertOk()->assertJsonPath('meta.per_page', 1);
    }
}
