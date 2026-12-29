<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\WebPushDelivery;
use App\Models\WebPushReviewCycle;
use App\Models\WebPushSubscription;
use App\Services\TeamAttendancePushService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamAttendanceWebPushTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role, string $name, ?Pegawai $supervisor = null): array
    {
        $user = User::create([
            'name' => $name,
            'email' => strtolower($name).'@test.example',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
        $division = Divisi::firstOrCreate(['nama_divisi' => 'Operasional Push Tim']);
        $position = Jabatan::firstOrCreate(['nama_jabatan' => 'Jabatan Push Tim', 'divisi_id' => $division->id]);
        $employee = Pegawai::create([
            'nama' => $name, 'user_id' => $user->id, 'jabatan_id' => $position->id,
            'atasan_id' => $supervisor?->id, 'status' => 'aktif',
        ]);

        return [$user->fresh(), $employee->fresh()];
    }

    private function subscription(User $user): void
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-'.$user->id;
        WebPushSubscription::create([
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $endpoint),
            'device_hash' => hash('sha256', 'test-device-'.$user->id),
            'endpoint' => $endpoint, 'public_key' => 'test-key', 'auth_token' => 'test-token',
        ]);
    }

    private function schedule(): MasterJamKerja
    {
        return MasterJamKerja::create([
            'hari' => 'Kerja', 'jenis_jadwal' => 'normal',
            'jam_masuk' => '07:30:00', 'jam_pulang' => '16:30:00', 'toleransi_menit' => 15,
            'jam_buka_absen_masuk' => '06:30:00', 'batas_absen_masuk' => '10:41:00',
            'jam_buka_absen_pulang' => '16:20:00', 'jam_tutup_absen_pulang' => '17:00:00',
        ]);
    }

    private function attendance(Pegawai $employee, string $date = '2026-12-23'): Absensi
    {
        return Absensi::create([
            'pegawai_id' => $employee->id, 'tanggal' => $date,
            'jam_masuk' => '07:00:00', 'status' => 'hadir',
        ]);
    }

    private function at(string $dateTime): Carbon
    {
        $now = Carbon::parse($dateTime, 'Asia/Jakarta');
        $this->travelTo($now);
        return $now;
    }

    public function test_immediate_notifications_follow_the_real_verification_hierarchy(): void
    {
        [$director, $directorEmployee] = $this->person('direktur', 'Direktur');
        [$head, $headEmployee] = $this->person('kepala_bagian', 'Kabag', $directorEmployee);
        [$supervisor, $supervisorEmployee] = $this->person('atasan', 'Atasan', $headEmployee);
        [$other, $otherEmployee] = $this->person('atasan', 'AtasanLain', $headEmployee);
        [, $staff] = $this->person('pegawai', 'Ilham', $supervisorEmployee);
        foreach ([$director, $head, $supervisor, $other] as $user) {
            $this->subscription($user);
        }
        $this->schedule();
        $now = $this->at('2026-12-23 07:00:00');
        $service = app(TeamAttendancePushService::class);

        $attendance = $this->attendance($staff);
        $service->recordEvent($attendance, 'masuk', $now, false);
        $service->recordEvent($attendance, 'masuk', $now, false);
        $service->recordEvent($this->attendance($supervisorEmployee), 'masuk', $now, false);
        $service->recordEvent($this->attendance($headEmployee), 'masuk', $now, false);

        $deliveries = WebPushDelivery::where('kind', 'team_attendance')->orderBy('id')->get();
        $this->assertSame(3, $deliveries->count());
        $this->assertSame($supervisor->id, $deliveries[0]->subscription->user_id);
        $this->assertSame($head->id, $deliveries[1]->subscription->user_id);
        $this->assertSame($director->id, $deliveries[2]->subscription->user_id);
        $this->assertStringContainsString('Ilham telah melakukan absen masuk di kantor', $deliveries[0]->body);
        $this->assertStringContainsString('07:00:00 WIB', $deliveries[0]->body);

        $this->assertTrue($service->allowedDelivery($supervisor, $deliveries[0]));
        $this->assertFalse($service->allowedDelivery($other, $deliveries[0]));

        $now = $this->at('2026-12-23 16:30:00');
        $attendance->update(['jam_pulang' => '16:30:00']);
        $service->recordEvent($attendance, 'pulang', $now, true);
        $checkout = WebPushDelivery::where('kind', 'team_attendance')->latest('id')->first();
        $this->assertStringContainsString('absen pulang di luar kantor', $checkout->body);
        $this->assertSame($supervisor->id, $checkout->subscription->user_id);

        $staff->update(['atasan_id' => $otherEmployee->id]);
        $this->assertFalse($service->allowedDelivery($supervisor, $checkout));
        $this->travelBack();
    }

    public function test_reminders_repeat_every_six_hours_across_midnight_and_stop_on_verification(): void
    {
        [$reviewer, $reviewerEmployee] = $this->person('atasan', 'Reviewer');
        [, $staff] = $this->person('pegawai', 'Staff', $reviewerEmployee);
        [, $otherStaff] = $this->person('pegawai', 'OtherStaff', $reviewerEmployee);
        $this->subscription($reviewer);
        $this->schedule();
        $now = $this->at('2026-12-23 16:29:00');
        $attendance = $this->attendance($staff);
        $this->attendance($otherStaff)->update(['status_verifikasi' => 'terverifikasi']);
        $this->attendance($staff, '2026-12-20');

        $service = app(TeamAttendancePushService::class);
        $service->generate($now);
        $this->assertSame(0, WebPushDelivery::where('kind', 'review_reminder')->count());
        $this->assertSame(1, WebPushReviewCycle::count());

        foreach (['2026-12-23 16:30:00', '2026-12-23 22:30:00', '2026-12-24 04:30:00'] as $time) {
            $now = $this->at($time);
            $service->generate($now);
            $service->generate($now);
        }

        $deliveries = WebPushDelivery::where('kind', 'review_reminder')->orderBy('id')->get();
        $this->assertSame(3, $deliveries->count());
        $this->assertStringContainsString('1 data absensi pegawai hari ini', $deliveries[0]->body);
        $this->assertStringContainsString('tanggal 23 Desember 2026', $deliveries[2]->body);
        $this->assertSame('2026-12-23', $deliveries[2]->work_date->toDateString());

        $attendance->update(['status_verifikasi' => 'terverifikasi']);
        $this->assertFalse($service->allowedDelivery($reviewer, $deliveries[2]));
        $now = $this->at('2026-12-24 10:30:00');
        $service->generate($now);
        $this->assertSame(3, WebPushDelivery::where('kind', 'review_reminder')->count());
        $this->assertNotNull(WebPushReviewCycle::first()->closed_at);
        $this->travelBack();
    }

    public function test_missing_attendance_is_rechecked_before_delivery(): void
    {
        [$reviewer, $reviewerEmployee] = $this->person('atasan', 'MissingReviewer');
        [$other, $otherEmployee] = $this->person('atasan', 'MissingOther');
        [, $staff] = $this->person('pegawai', 'MissingStaff', $reviewerEmployee);
        $this->subscription($reviewer);
        $this->schedule();
        $now = $this->at('2026-12-23 10:45:00');
        $daily = app(\App\Services\DailyPushService::class);
        $daily->generate($now);
        $daily->generate($now);
        $this->assertSame(1, WebPushDelivery::where('kind', 'team_missing')->count());
        $delivery = WebPushDelivery::where('kind', 'team_missing')->firstOrFail();
        $this->assertTrue($daily->missingStillNeeded($reviewer, $delivery));
        $this->assertFalse($daily->missingStillNeeded($other, $delivery));

        $staff->update(['atasan_id' => $otherEmployee->id]);
        $this->assertFalse($daily->missingStillNeeded($reviewer, $delivery));
        $staff->update(['atasan_id' => $reviewerEmployee->id]);
        $this->attendance($staff);
        $this->assertFalse($daily->missingStillNeeded($reviewer, $delivery));
        $this->travelBack();
    }

    public function test_master_can_enable_device_but_is_not_an_attendance_reviewer(): void
    {
        $master = User::create([
            'name' => 'Master', 'email' => 'master.push@example.test',
            'password' => bcrypt('password'), 'role' => 'master',
        ])->fresh();
        $this->assertTrue(WebPushService::eligible($master));
        $this->assertFalse(WebPushService::personalAttendanceEligible($master));
        $this->assertSame(0, app(TeamAttendancePushService::class)->pendingCount($master, '2026-12-23'));
    }
}
