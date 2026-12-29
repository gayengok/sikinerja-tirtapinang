<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\WebPushDelivery;
use App\Models\WebPushSubscription;
use App\Services\AttendancePushReminderService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceWebPushTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): array
    {
        $user = User::create([
            'name' => 'Pegawai Push', 'email' => 'push@example.test',
            'password' => bcrypt('password'), 'role' => 'pegawai',
        ]);
        $division = Divisi::create(['nama_divisi' => 'Operasional Push']);
        $position = Jabatan::create(['nama_jabatan' => 'Staf Push', 'divisi_id' => $division->id]);
        $employee = Pegawai::create(['nama' => 'Pegawai Push', 'user_id' => $user->id, 'jabatan_id' => $position->id]);
        return [$user->fresh(), $employee->fresh()];
    }

    private function subscription(User $user): void
    {
        WebPushSubscription::create([
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/test'),
            'device_hash' => hash('sha256', 'test-device'),
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test',
            'public_key' => 'test-key',
            'auth_token' => 'test-token',
        ]);
    }

    public function test_account_preferences_default_to_on_and_reminders_are_deduplicated(): void
    {
        [$user, $employee] = $this->employee();
        $this->assertTrue($user->web_push_enabled);
        $this->subscription($user);
        MasterJamKerja::create([
            'hari' => 'Kerja', 'jenis_jadwal' => 'normal',
            'jam_masuk' => '07:30:00', 'jam_pulang' => '16:30:00', 'toleransi_menit' => 15,
            'jam_buka_absen_masuk' => '06:30:00', 'batas_absen_masuk' => '10:41:00',
            'jam_buka_absen_pulang' => '16:20:00', 'jam_tutup_absen_pulang' => '17:00:00',
        ]);
        $now = Carbon::parse('2026-12-23 06:00:00', 'Asia/Jakarta');
        $this->travelTo($now);
        $service = app(AttendancePushReminderService::class);
        $service->generate($now);
        $service->generate($now);
        $this->assertSame(1, WebPushDelivery::count());
        $this->assertStringContainsString('06:30 WIB', WebPushDelivery::first()->body);

        Absensi::create(['pegawai_id' => $employee->id, 'tanggal' => '2026-12-23', 'jam_masuk' => '06:30:00', 'status' => 'hadir']);
        $now = $now->copy()->setTime(10, 36);
        $this->travelTo($now);
        $service->generate($now);
        $this->assertSame(1, WebPushDelivery::count());

        $now = $now->copy()->setTime(16, 30);
        $this->travelTo($now);
        $service->generate($now);
        $this->assertSame(2, WebPushDelivery::count());

        $user->forceFill(['web_push_enabled' => false])->save();
        $now = $now->copy()->setTime(16, 45);
        $this->travelTo($now);
        $service->generate($now);
        $this->assertSame(2, WebPushDelivery::count());
        $this->travelBack();
    }

    public function test_reminder_windows_use_database_times_and_previous_day_night_shift(): void
    {
        $service = app(AttendancePushReminderService::class);
        $date = Carbon::parse('2026-12-23', 'Asia/Jakarta');
        $schedule = new MasterJamKerja([
            'jam_masuk' => '22:00:00', 'jam_pulang' => '06:00:00',
            'jam_buka_absen_masuk' => '21:30:00', 'batas_absen_masuk' => '22:15:00',
            'jam_buka_absen_pulang' => '05:45:00', 'jam_tutup_absen_pulang' => '06:30:00',
        ]);
        [$open, $close] = $service->window($schedule, $date, 'pulang', 'shift_3');
        $this->assertSame('2026-12-24 05:45', $open->format('Y-m-d H:i'));
        $this->assertSame('2026-12-24 06:30', $close->format('Y-m-d H:i'));
        $this->assertSame(
            ['05:15', '05:30', '05:45', '06:00', '06:15', '06:25', '06:30'],
            array_map(fn ($event) => $event[1]->format('H:i'), $service->events('pulang', $open, $close))
        );
        [$open, $close] = $service->window($schedule, $date, 'masuk', 'shift_3');
        $this->assertSame(
            ['21:00', '21:15', '21:30', '22:10', '22:15'],
            array_map(fn ($event) => $event[1]->format('H:i'), $service->events('masuk', $open, $close))
        );
    }

    public function test_device_permission_prompt_is_available_to_all_eligible_roles_without_exposing_the_private_key(): void
    {
        config([
            'webpush.enabled' => true,
            'webpush.subject' => 'mailto:push@example.test',
            'webpush.public_key' => 'test-public-key',
            'webpush.private_key' => 'private-key-never-rendered',
        ]);

        [$user, $employee] = $this->employee();
        $employee->update(['status' => 'aktif']);

        foreach (['pegawai', 'atasan', 'kepala_bagian', 'direktur', 'master'] as $role) {
            $user->update(['role' => $role]);
            $this->actingAs($user->fresh());
            $html = \Illuminate\Support\Facades\Blade::render("@include('components.web-push-prompt')");
            $this->assertStringContainsString('id="webPushPrompt"', $html);
            $this->assertStringContainsString('data-public-key="test-public-key"', $html);
            $this->assertStringNotContainsString('private-key-never-rendered', $html);
            $this->assertStringContainsString('Izinkan Notifikasi', $html);
            $this->assertStringContainsString('Nanti Saja', $html);
        }

        config(['webpush.enabled' => false]);

        $html = \Illuminate\Support\Facades\Blade::render("@include('components.web-push-prompt')");
        $this->assertStringNotContainsString('id="webPushPrompt"', $html);
    }

    public function test_untrusted_endpoints_are_rejected(): void
    {
        $this->assertTrue(WebPushService::allowedEndpoint('https://fcm.googleapis.com/fcm/send/test'));
        $this->assertTrue(WebPushService::allowedEndpoint('https://web.push.apple.com/Q123'));
        $this->assertFalse(WebPushService::allowedEndpoint('http://fcm.googleapis.com/fcm/send/test'));
        $this->assertFalse(WebPushService::allowedEndpoint('https://fcm.googleapis.com.evil.test/test'));
        $this->assertFalse(WebPushService::allowedEndpoint('https://127.0.0.1/test'));
        $this->assertFalse(WebPushService::allowedEndpoint('https://fcm.googleapis.com:444/test'));
        $this->assertFalse(WebPushService::allowedEndpoint('https://user@fcm.googleapis.com/test'));
    }
}
