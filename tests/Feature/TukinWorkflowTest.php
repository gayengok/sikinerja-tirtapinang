<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\HasilPenilaian;
use App\Models\Jabatan;
use App\Models\LaporanHarian;
use App\Models\MasterJamKerja;
use App\Models\MasterKpi;
use App\Models\MasterTemplateLaporan;
use App\Models\Pegawai;
use App\Models\PeriodePenilaian;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\JenisPotonganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TukinWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_reporting_roles_receive_results_after_verification_and_director_waits_for_a_verifier(): void
    {
        Carbon::setTestNow('2026-09-16 18:00:00');
        Storage::fake('public');
        (new JenisPotonganSeeder())->run();

        $division = Divisi::create(['nama_divisi' => 'Unit Uji Tukin']);
        $position = Jabatan::create([
            'divisi_id' => $division->id,
            'nama_jabatan' => 'Jabatan Uji Tukin',
            'grade' => 'Uji',
            'base_tukin' => 2000000,
        ]);
        $director = $this->createEmployee('Direktur Uji', 'direktur', $position, null);
        $head = $this->createEmployee('Kepala Bagian Uji', 'kepala_bagian', $position, $director['pegawai']->id);
        $supervisor = $this->createEmployee('Atasan Uji', 'atasan', $position, $head['pegawai']->id);
        $employee = $this->createEmployee('Pegawai Uji', 'pegawai', $position, $supervisor['pegawai']->id);
        $master = User::create([
            'name' => 'Master Uji',
            'email' => 'master.tukin.workflow@example.test',
            'password' => bcrypt('password'),
            'role' => 'master',
        ]);
        $actors = compact('employee', 'supervisor', 'head', 'director');
        $verifiers = [
            'employee' => ['user' => $supervisor['user'], 'role' => 'atasan'],
            'supervisor' => ['user' => $head['user'], 'role' => 'kepala_bagian'],
            'head' => ['user' => $director['user'], 'role' => 'direktur'],
        ];

        $periode = PeriodePenilaian::create([
            'nama_periode' => 'Periode Uji Tukin',
            'tanggal_mulai' => '2026-09-16',
            'tanggal_selesai' => '2026-09-16',
            'status' => 'berjalan',
        ]);
        MasterJamKerja::create([
            'jabatan_id' => $position->id,
            'hari' => 'Rabu',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'toleransi_menit' => 0,
            'jam_buka_absen_masuk' => '00:00:00',
            'batas_absen_masuk' => '23:59:00',
            'jam_buka_absen_pulang' => '00:00:00',
            'jam_tutup_absen_pulang' => '23:59:00',
        ]);
        $masterKpi = MasterKpi::create([
            'jabatan_id' => $position->id,
            'indikator' => 'Hasil pekerjaan terverifikasi',
            'target_default' => 100,
            'bobot' => 60,
            'arah_capaian' => 'maksimal',
            'urutan' => 1,
        ]);
        $template = MasterTemplateLaporan::create([
            'divisi_id' => $division->id,
            'jabatan_id' => $position->id,
            'nama_field' => 'Realisasi hasil pekerjaan',
            'tipe_field' => 'angka',
            'satuan' => 'persen',
            'terhubung_ke_kpi_id' => $masterKpi->id,
        ]);

        $reports = [];
        $attendances = [];
        foreach ($actors as $key => $actor) {
            $attendanceRoute = [
                'pegawai' => 'pegawai.absensi.store',
                'atasan' => 'atasan.absensi-saya.store',
                'kepala_bagian' => 'kepala_bagian.absensi-saya.store',
                'direktur' => 'direktur.absensi-saya.store',
            ][$actor['role']];

            Carbon::setTestNow('2026-09-16 08:00:00');
            $this->actingAs($actor['user'])
                ->post(route($attendanceRoute), $this->attendancePayload('masuk'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            Carbon::setTestNow('2026-09-16 16:00:00');
            $this->post(route($attendanceRoute), $this->attendancePayload('pulang'))
                ->assertSessionHas('success');

            $attendances[$key] = Absensi::query()
                ->where('pegawai_id', $actor['pegawai']->id)
                ->whereDate('tanggal', '2026-09-16')
                ->firstOrFail();
            $this->assertSame('08:00:00', $attendances[$key]->jam_masuk);
            $this->assertSame('16:00:00', $attendances[$key]->jam_pulang);

            Carbon::setTestNow('2026-09-16 18:00:00');
            $this->actingAs($actor['user'])
                ->post(route($actor['role'] . '.laporan-harian.store'), [
                    'tanggal' => '2026-09-16',
                    'catatan' => 'Laporan uji Tukin ' . $actor['role'],
                    'detail' => [[
                        'master_template_laporan_id' => $template->id,
                        'nilai' => '100',
                    ]],
                ])
                ->assertRedirect(route($actor['role'] . '.laporan-harian.create'));

            $reports[$key] = LaporanHarian::query()
                ->where('pegawai_id', $actor['pegawai']->id)
                ->whereDate('tanggal', '2026-09-16')
                ->firstOrFail();
            $this->assertSame('diajukan', $reports[$key]->status);
        }

        foreach ($actors as $key => $actor) {
            $selfReportApprovalRole = $actor['role'] === 'pegawai' ? 'atasan' : $actor['role'];
            $selfAttendanceApprovalRole = $actor['role'] === 'pegawai' ? 'atasan' : $actor['role'];

            $this->actingAs($actor['user'])
                ->post(route($selfReportApprovalRole . '.laporan.approve', $reports[$key]))
                ->assertForbidden();
            $selfAttendanceResponse = $this->post(route($selfAttendanceApprovalRole . '.absensi.verifikasi', $attendances[$key]), [
                'keputusan' => 'terverifikasi',
            ]);
            $this->assertContains($selfAttendanceResponse->getStatusCode(), [403, 404]);
        }

        foreach ($verifiers as $key => $verifier) {
            $actor = $actors[$key];
            $approvalRoute = $verifier['role'] . '.laporan.approve';
            $attendanceRoute = $verifier['role'] . '.absensi.verifikasi';

            $this->actingAs($verifier['user'])
                ->post(route($approvalRoute, $reports[$key]))
                ->assertRedirect(route($verifier['role'] . '.laporan.index'));

            $this->actingAs($verifier['user'])
                ->post(route($attendanceRoute, $attendances[$key]), [
                    'keputusan' => 'terverifikasi',
                ])
                ->assertRedirect();

            $result = HasilPenilaian::query()
                ->where('pegawai_id', $actor['pegawai']->id)
                ->where('periode_id', $periode->id)
                ->firstOrFail();

            $this->assertEquals(2000000, (float) $result->base_tukin_digunakan);
            $this->assertEquals(54545.45, (float) $result->tunjangan_kpi);
            $this->assertEquals(36363.64, (float) $result->tunjangan_disiplin);
            $this->assertEquals(90909.09, (float) $result->tukin_neto);
            $this->assertEquals(1, (int) $result->jumlah_laporan_disetujui);
            $this->assertGreaterThan(0, (int) $result->hari_kerja_payroll);
            $this->assertLessThan(100, (float) $result->persentase_prorata_tukin);
            $this->assertEquals(0, (float) $result->total_potongan_presensi);
            $this->assertSame('draft', $result->status);

            $this->actingAs($actor['user'])
                ->get(route($actor['role'] . '.riwayat-penilaian.index'))
                ->assertOk()
                ->assertSee('Base Tukin Jabatan (Tukin Penuh)')
                ->assertSee('Tukin diterima')
                ->assertSee('Sementara');
        }

        $this->actingAs($master)
            ->post('/master/laporan/' . $reports['director']->id . '/approve')
            ->assertNotFound();
        $this->post('/master/absensi/' . $attendances['director']->id . '/verifikasi', [
            'keputusan' => 'terverifikasi',
        ])->assertNotFound();

        $this->actingAs($director['user'])
            ->get(route('direktur.riwayat-penilaian.index'))
            ->assertOk()
            ->assertSee('Base Tukin Jabatan (Tukin Penuh)')
            ->assertSee('Rp 2.000.000')
            ->assertSee('verifikator belum ditetapkan');
        $this->assertDatabaseMissing('hasil_penilaians', [
            'pegawai_id' => $director['pegawai']->id,
            'periode_id' => $periode->id,
        ]);
        $this->assertDatabaseHas('laporan_harians', [
            'id' => $reports['director']->id,
            'status' => 'diajukan',
        ]);
        $this->assertDatabaseHas('absensis', [
            'id' => $attendances['director']->id,
            'status_verifikasi' => null,
        ]);
    }

    /**
     * @return array{user: User, pegawai: Pegawai, role: string}
     */
    private function createEmployee(string $name, string $role, Jabatan $position, ?int $atasanId): array
    {
        $user = User::create([
            'name' => $name,
            'email' => str_replace(' ', '.', strtolower($name)) . '@tukin.workflow.example.test',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => $name,
            'jabatan_id' => $position->id,
            'lokasi_kantor' => Pegawai::LOKASI_KANTOR_KOLOM_UTAMA,
            'atasan_id' => $atasanId,
            'status' => 'aktif',
        ]);

        return ['user' => $user, 'pegawai' => $pegawai, 'role' => $role];
    }

    private function attendancePayload(string $jenisPresensi): array
    {
        return [
            'status' => 'hadir',
            'jenis_presensi' => $jenisPresensi,
            'latitude' => -2.146435,
            'longitude' => 106.101327,
            'accuracy' => 5,
            'foto' => UploadedFile::fake()->create('presensi.jpg', 10, 'image/jpeg'),
        ];
    }
}
