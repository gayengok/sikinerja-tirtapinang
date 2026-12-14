<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MasterRekapAbsensiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-04 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_master_can_view_monthly_totals_and_export_the_report(): void
    {
        $divisi = Divisi::create(['nama_divisi' => 'Operasional']);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Staf Operasional',
            'grade' => 'Grade 1',
            'base_tukin' => 1500000,
        ]);
        $master = User::create([
            'name' => 'Admin',
            'email' => 'master.rekap@example.test',
            'password' => bcrypt('password'),
            'role' => 'master',
        ]);
        $pegawaiUser = User::create([
            'name' => 'Pegawai Uji',
            'email' => 'pegawai.rekap@example.test',
            'password' => bcrypt('password'),
            'role' => 'pegawai',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $pegawaiUser->id,
            'nama' => 'Pegawai Uji',
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);

        foreach (['Senin', 'Selasa'] as $hari) {
            MasterJamKerja::create([
                'jabatan_id' => null,
                'hari' => $hari,
                'jenis_jadwal' => 'normal',
                'nomor_shift' => null,
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '16:00:00',
                'toleransi_menit' => 10,
            ]);
        }

        foreach ([
            ['2026-10-05', 'hadir', '08:10:00', '16:00:00'],
            ['2026-10-06', 'hadir', '08:11:00', '16:00:00'],
            ['2026-10-07', 'izin', null, null],
            ['2026-10-08', 'alpa', null, null],
            ['2026-10-09', 'hadir', null, '16:00:00'],
            ['2026-10-12', 'hadir', '08:10:00', null],
            ['2026-10-13', 'sakit', null, null],
            ['2026-10-14', 'cuti', null, null],
            ['2026-10-15', 'dinas_luar', null, null],
            ['2026-11-02', 'hadir', '08:11:00', '16:00:00'],
        ] as [$tanggal, $status, $jamMasuk, $jamPulang]) {
            Absensi::create([
                'pegawai_id' => $pegawai->id,
                'tanggal' => $tanggal,
                'status' => $status,
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => $jamPulang,
            ]);
        }

        $this->actingAs($master)
            ->get(route('master.report.rk-absensi', ['bulan' => 10, 'tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('totalTerlambat', 1)
            ->assertViewHas('totalIzin', 1)
            ->assertViewHas('totalTidakAbsenPagi', 1)
            ->assertViewHas('totalKeterlambatan', 2)
            ->assertViewHas('totalTidakAbsenPulang', 1)
            ->assertViewHas('totalSakit', 1)
            ->assertViewHas('totalCuti', 1)
            ->assertViewHas('totalDinasLuar', 1)
            ->assertViewHas('totalTanpaKeterangan', 1)
            ->assertViewHas('totalTidakMasuk', 5)
            ->assertViewHas('jumlahPegawaiTerlambat', 1)
            ->assertViewHas('tahunOptions', [2026, 2025, 2024, 2023, 2022])
            ->assertSee('Rekap Absensi')
            ->assertSee('Keterlambatan Absen Pagi')
            ->assertSee('Tidak Absen Pulang')
            ->assertSee('Dinas Luar')
            ->assertSee('Pegawai Uji')
            ->assertSee('<option value="2022"', false)
            ->assertSee('<option value="2026" selected', false)
            ->assertSee(route('master.report.rk-absensi.pdf'), false)
            ->assertSee(route('master.report.rk-absensi.excel'), false);

        $pdfResponse = $this->actingAs($master)
            ->get(route('master.report.rk-absensi.pdf', ['bulan' => 10, 'tahun' => 2026]));

        $pdfResponse
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $excelResponse = $this->actingAs($master)
            ->get(route('master.report.rk-absensi.excel', ['bulan' => 10, 'tahun' => 2026]));

        $excelResponse
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition', 'attachment; filename=rekap-absensi-2026-10.xlsx');
        $excelContent = $excelResponse->streamedContent();
        $this->assertStringStartsWith('PK', $excelContent);

        $temporaryFile = tempnam(sys_get_temp_dir(), 'rk-absensi-');
        $this->assertNotFalse($temporaryFile);

        try {
            $this->assertSame(strlen($excelContent), file_put_contents($temporaryFile, $excelContent));
            $worksheet = IOFactory::load($temporaryFile)->getActiveSheet();
            $this->assertSame('LAPORAN ABSENSI KARYAWAN', $worksheet->getCell('B3')->getValue());
            $this->assertSame('REKAP ABSENSI KARYAWAN', $worksheet->getCell('A5')->getValue());
            $this->assertSame('Pegawai Uji', $worksheet->getCell('B10')->getValue());
            $this->assertSame(1, $worksheet->getCell('C10')->getValue());
            $this->assertSame(1, $worksheet->getCell('D10')->getValue());
            $this->assertSame(2, $worksheet->getCell('E10')->getValue());
            $this->assertSame(1, $worksheet->getCell('F10')->getValue());
            $this->assertSame(1, $worksheet->getCell('G10')->getValue());
            $this->assertSame(1, $worksheet->getCell('H10')->getValue());
            $this->assertSame(1, $worksheet->getCell('I10')->getValue());
            $this->assertSame(1, $worksheet->getCell('J10')->getValue());
            $this->assertSame(1, $worksheet->getCell('K10')->getValue());
            $this->assertSame(1, $worksheet->getCell('L10')->getValue());
            $this->assertSame(5, $worksheet->getCell('M10')->getValue());
            $this->assertSame('Jumlah Pegawai Terlambat', $worksheet->getCell('A12')->getValue());
            $this->assertSame(1, $worksheet->getCell('F12')->getValue());
            $this->assertSame('Jumlah Pegawai BIMTEK', $worksheet->getCell('A20')->getValue());
            $this->assertSame(0, $worksheet->getCell('F20')->getValue());
            $this->assertSame('Diketahui Oleh;', $worksheet->getCell('A23')->getValue());
            $this->assertSame('Amid Nurchaman, S.Kom', $worksheet->getCell('A28')->getValue());
            $this->assertSame('Ir. M. Agus Salim, S.T., M.T.', $worksheet->getCell('A37')->getValue());
            $this->assertSame(37, $worksheet->getHighestRow());
            $this->assertCount(1, $worksheet->getDrawingCollection());
        } finally {
            unlink($temporaryFile);
        }

        $this->actingAs($master)
            ->get(route('master.report.rk-absensi', ['bulan' => 10, 'tahun' => 2021]))
            ->assertSessionHasErrors('tahun');
    }

    public function test_non_master_cannot_access_the_attendance_report(): void
    {
        $pegawai = User::create([
            'name' => 'Pegawai',
            'email' => 'pegawai.access@example.test',
            'password' => bcrypt('password'),
            'role' => 'pegawai',
        ]);

        $this->actingAs($pegawai)
            ->get(route('master.report.rk-absensi'))
            ->assertForbidden();
    }
}
