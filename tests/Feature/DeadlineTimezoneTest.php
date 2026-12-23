<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\Module;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DeadlineTimezoneTest extends TestCase
{
    use RefreshDatabase;

    private function assertClosesAt2359Wib(Module $module): void
    {
        $this->assertSame('2026-12-23 23:59:00', $module->getRawOriginal('deadline'));

        // Jam simulasi harus memakai zona waktu aplikasi: Carbon meminjam zona waktu
        // jam simulasi saat membaca kolom tanggal, tidak seperti jam asli.
        $tz = config('app.timezone');

        $this->travelTo(Carbon::parse('2026-12-23T16:58:00Z')->setTimezone($tz)); // 23:58 WIB
        $this->assertFalse($module->fresh()->is_expired);

        $this->travelTo(Carbon::parse('2026-12-23T17:00:00Z')->setTimezone($tz)); // 00:00 WIB
        $this->assertTrue($module->fresh()->is_expired);
    }

    public function test_deadline_dari_form_admin_dibaca_sebagai_wib(): void
    {
        $this->actingAs(User::factory()->create());
        $subject = Subject::create(['name' => 'Pemrograman Web']);

        $this->post(route('admin.modules.store'), [
            'subject_id' => $subject->id, 'name' => 'Modul 1', 'deadline' => '2026-12-23T23:59',
        ])->assertRedirect();

        $this->assertClosesAt2359Wib(Module::firstOrFail());
    }

    public function test_deadline_api_dengan_offset_dikonversi_ke_wib(): void
    {
        $gen = ApiKey::generatePlaintext();
        ApiKey::create(['name' => 'TEST', 'key_hash' => $gen['hash'], 'prefix' => $gen['prefix']]);
        $subject = Subject::create(['name' => 'Pemrograman Web']);

        $this->postJson('/api/v1/modules', [
            'subject_id' => $subject->id, 'name' => 'Modul 1', 'deadline' => '2026-12-23T16:59:00Z',
        ], ['X-API-KEY' => $gen['plain']])
            ->assertCreated()
            ->assertJsonPath('data.deadline', '2026-12-23T23:59:00+07:00');

        $this->assertClosesAt2359Wib(Module::firstOrFail());
    }

    public function test_deadline_bisa_dikosongkan(): void
    {
        $subject = Subject::create(['name' => 'Pemrograman Web']);
        $module = Module::create(['subject_id' => $subject->id, 'name' => 'Modul 1', 'deadline' => '2026-12-23 23:59']);

        $module->update(['deadline' => null]);

        $this->assertNull($module->fresh()->deadline);
        $this->assertFalse($module->fresh()->is_expired);
    }
}
