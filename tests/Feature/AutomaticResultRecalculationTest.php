<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\LaporanHarian;
use App\Models\Pegawai;
use App\Models\PeriodePenilaian;
use App\Models\User;
use App\Services\HasilPenilaianService;
use App\Services\PegawaiNotificationService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AutomaticResultRecalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_report_approval_triggers_result_recalculation_and_surfaces_blockers(): void
    {
        Carbon::setTestNow('2026-12-28 15:00:00');
        [$atasanUser, $pegawai] = $this->createTeam();
        $laporan = LaporanHarian::create([
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-28',
            'status' => 'diajukan',
        ]);

        $hasilService = Mockery::mock(HasilPenilaianService::class);
        $hasilService->shouldReceive('syncForDate')
            ->once()
            ->with(
                Mockery::on(fn ($actual) => $actual instanceof Pegawai && $actual->is($pegawai)),
                '2026-12-28'
            )
            ->andReturn(['result' => null, 'issue' => 'Master KPI untuk jabatan ini belum tersedia.']);
        $this->app->instance(HasilPenilaianService::class, $hasilService);

        $notifications = Mockery::mock(PegawaiNotificationService::class);
        $notifications->shouldReceive('send')->once();
        $this->app->instance(PegawaiNotificationService::class, $notifications);

        $this->actingAs($atasanUser)
            ->post(route('atasan.laporan.approve', $laporan))
            ->assertRedirect(route('atasan.laporan.index'))
            ->assertSessionHas(
                'success',
                'Laporan berhasil disetujui. Perhitungan tertunda: Master KPI untuk jabatan ini belum tersedia.'
            );

        $this->assertDatabaseHas('laporan_harians', [
            'id' => $laporan->id,
            'status' => 'disetujui',
        ]);
    }

    public function test_attendance_verification_triggers_result_recalculation(): void
    {
        Carbon::setTestNow('2026-12-28 15:00:00');
        [$atasanUser, $pegawai] = $this->createTeam();
        $absensi = Absensi::create([
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-28',
            'status' => 'dinas_luar',
        ]);

        $hasilService = Mockery::mock(HasilPenilaianService::class);
        $hasilService->shouldReceive('syncForDate')
            ->once()
            ->with(
                Mockery::on(fn ($actual) => $actual instanceof Pegawai && $actual->is($pegawai)),
                '2026-12-28'
            )
            ->andReturn(['result' => null, 'issue' => 'Master KPI untuk jabatan ini belum tersedia.']);
        $this->app->instance(HasilPenilaianService::class, $hasilService);

        $notifications = Mockery::mock(PegawaiNotificationService::class);
        $notifications->shouldReceive('send')->once();
        $this->app->instance(PegawaiNotificationService::class, $notifications);

        $webPush = Mockery::mock(WebPushService::class);
        $webPush->shouldReceive('verified')->once();
        $this->app->instance(WebPushService::class, $webPush);

        $this->actingAs($atasanUser)
            ->post(route('atasan.absensi.verifikasi', $absensi), [
                'keputusan' => 'terverifikasi',
            ])
            ->assertRedirect(route('atasan.absensi.index', ['bulan' => $absensi->tanggal->month, 'tahun' => $absensi->tanggal->year, 'tanggal' => $absensi->tanggal->day]))
            ->assertSessionHas(
                'success',
                'Data absensi berhasil diverifikasi. Perhitungan tertunda: Master KPI untuk jabatan ini belum tersedia.'
            );

        $this->assertDatabaseHas('absensis', [
            'id' => $absensi->id,
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

    public function test_sync_for_date_reports_missing_master_kpi_instead_of_silently_skipping(): void
    {
        Carbon::setTestNow('2026-12-28 15:00:00');
        [, $pegawai] = $this->createTeam();
        PeriodePenilaian::create([
            'nama_periode' => 'Uji Hasil Otomatis',
            'tanggal_mulai' => '2026-12-28',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'berjalan',
        ]);

        $sync = app(HasilPenilaianService::class)->syncForDate($pegawai, '2026-12-28');

        $this->assertNull($sync['result']);
        $this->assertStringContainsString('Master KPI untuk jabatan ini belum tersedia.', $sync['issue']);
    }

    /**
     * @return array{User, Pegawai}
     */
    private function createTeam(): array
    {
        $divisi = Divisi::create(['nama_divisi' => 'Divisi Uji Otomatis']);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Pegawai Uji Otomatis',
            'grade' => 'Grade 1',
            'base_tukin' => 1500000,
        ]);
        $atasanUser = User::create([
            'name' => 'Atasan Uji Otomatis',
            'email' => 'atasan.otomatis@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'atasan',
        ]);
        $atasan = Pegawai::create([
            'user_id' => $atasanUser->id,
            'nama' => 'Atasan Uji Otomatis',
            'jabatan_id' => $jabatan->id,
            'tanggal_masuk' => '2020-01-01',
            'status' => 'aktif',
        ]);
        $pegawaiUser = User::create([
            'name' => 'Pegawai Uji Otomatis',
            'email' => 'pegawai.otomatis@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'pegawai',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $pegawaiUser->id,
            'nama' => 'Pegawai Uji Otomatis',
            'jabatan_id' => $jabatan->id,
            'atasan_id' => $atasan->id,
            'tanggal_masuk' => '2021-01-01',
            'status' => 'aktif',
        ]);

        return [$atasanUser, $pegawai];
    }
}
