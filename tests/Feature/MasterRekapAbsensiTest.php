<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MasterRekapAbsensiTest extends TestCase
{
    use RefreshDatabase;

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
            ['2026-10-05', 'hadir', '08:10:00'],
            ['2026-10-06', 'hadir', '08:11:00'],
            ['2026-10-07', 'izin', null],
            ['2026-10-08', 'alpa', null],
            ['2026-11-02', 'hadir', '08:11:00'],
        ] as [$tanggal, $status, $jamMasuk]) {
            Absensi::create([
                'pegawai_id' => $pegawai->id,
                'tanggal' => $tanggal,
                'status' => $status,
                'jam_masuk' => $jamMasuk,
            ]);
        }

        $this->actingAs($master)
            ->get(route('master.report.rk-absensi', ['bulan' => 10, 'tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('totalHadir', 1)
            ->assertViewHas('totalTerlambat', 1)
            ->assertViewHas('totalIzin', 1)
            ->assertViewHas('totalTidakHadir', 1)
            ->assertSee('Rekap Absensi')
            ->assertSee('Pegawai Uji')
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
            $this->assertSame('REKAPITULASI ABSENSI PEGAWAI', $worksheet->getCell('A1')->getValue());
            $this->assertSame('Pegawai Uji', $worksheet->getCell('B8')->getValue());
            $this->assertSame(1, $worksheet->getCell('F8')->getValue());
            $this->assertSame(1, $worksheet->getCell('G8')->getValue());
            $this->assertSame(1, $worksheet->getCell('H8')->getValue());
            $this->assertSame(1, $worksheet->getCell('I8')->getValue());
        } finally {
            unlink($temporaryFile);
        }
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
