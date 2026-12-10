<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\JadwalOperator;
use App\Models\JadwalOperatorDetail;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\PergantianOperator;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PegawaiJadwalShiftSayaTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_sees_only_published_personal_shifts_with_master_hours(): void
    {
        $atasan = $this->createAtasan('pribadi');
        [$operatorUser, $operator] = $this->createOperator($atasan, 'utama');
        [, $operatorLain] = $this->createOperator($atasan, 'lain');
        $periode = Carbon::now()->startOfMonth();

        $jadwal = $this->createJadwal($atasan, $operator, 'bacang', 'published', $periode);
        foreach ([
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'L',
        ] as $tanggal => $kodeShift) {
            JadwalOperatorDetail::create([
                'jadwal_operator_id' => $jadwal->id,
                'tanggal' => $periode->copy()->day($tanggal)->toDateString(),
                'kode_shift' => $kodeShift,
            ]);
        }

        $jadwalDraft = $this->createJadwal($atasan, $operator, 'pedindang', 'draft', $periode);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $jadwalDraft->id,
            'tanggal' => $periode->copy()->day(5)->toDateString(),
            'kode_shift' => 'II',
            'keterangan' => 'CATATAN DRAFT RAHASIA',
        ]);

        $jadwalOperatorLain = $this->createJadwal($atasan, $operatorLain, 'bacang', 'published', $periode);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $jadwalOperatorLain->id,
            'tanggal' => $periode->copy()->day(6)->toDateString(),
            'kode_shift' => 'I',
            'keterangan' => 'CATATAN OPERATOR LAIN',
        ]);
        $this->createMasterShifts($operator->jabatan_id);

        $this->actingAs($operatorUser)
            ->get(route('pegawai.jadwal-shift-saya.index', [
                'bulan' => $periode->month,
                'tahun' => $periode->year,
            ]))
            ->assertOk()
            ->assertSee('Jadwal Shift Saya')
            ->assertSee($operator->nip)
            ->assertSee('IPA Bacang')
            ->assertSee('Published')
            ->assertSee('23:00')
            ->assertSee('07:00')
            ->assertSee('(+1 hari)')
            ->assertDontSee('CATATAN DRAFT RAHASIA')
            ->assertDontSee('CATATAN OPERATOR LAIN')
            ->assertDontSee('IPA Pedindang');
    }

    public function test_regular_employee_cannot_open_operator_schedule_page(): void
    {
        $atasan = $this->createAtasan('hak-akses');
        [$pegawaiUser] = $this->createOperator($atasan, 'pegawai-biasa', 'pegawai');

        $this->actingAs($pegawaiUser)
            ->get(route('pegawai.jadwal-shift-saya.index'))
            ->assertForbidden();
    }

    public function test_operator_can_view_a_published_schedule_for_a_future_year(): void
    {
        $atasan = $this->createAtasan('tahun-depan');
        [$operatorUser, $operator] = $this->createOperator($atasan, 'tahun-depan-operator');
        $periode = Carbon::create(now()->year + 1, 2, 1);
        $jadwal = $this->createJadwal($atasan, $operator, 'bacang', 'published', $periode);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $jadwal->id,
            'tanggal' => $periode->toDateString(),
            'kode_shift' => 'I',
        ]);

        $this->actingAs($operatorUser)
            ->get(route('pegawai.jadwal-shift-saya.index', [
                'bulan' => $periode->month,
                'tahun' => $periode->year,
            ]))
            ->assertOk()
            ->assertSee('<option value="'.$periode->year.'" selected>', false)
            ->assertSee('Published')
            ->assertSee('IPA Bacang');
    }

    public function test_published_replacement_shift_is_shown_for_the_replacement_operator(): void
    {
        $atasan = $this->createAtasan('pergantian');
        [$replacementUser, $replacementOperator] = $this->createOperator($atasan, 'pengganti');
        [, $originalOperator] = $this->createOperator($atasan, 'asli');
        $periode = Carbon::now()->startOfMonth();
        $tanggal = $periode->copy()->day(1);
        $jadwalAsli = $this->createJadwal($atasan, $originalOperator, 'pedindang', 'revised', $periode);

        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $jadwalAsli->id,
            'tanggal' => $tanggal->toDateString(),
            'kode_shift' => 'III',
            'keterangan' => 'Catatan jadwal asli',
        ]);
        PergantianOperator::create([
            'jadwal_operator_id' => $jadwalAsli->id,
            'operator_asli_id' => $originalOperator->id,
            'operator_pengganti_id' => $replacementOperator->id,
            'dicatat_oleh' => $atasan->id,
            'tanggal' => $tanggal->toDateString(),
            'shift_digantikan' => 'III',
            'alasan' => 'Operator asli berhalangan',
        ]);
        $this->createMasterShifts($replacementOperator->jabatan_id);

        $this->actingAs($replacementUser)
            ->get(route('pegawai.jadwal-shift-saya.index', [
                'bulan' => $periode->month,
                'tahun' => $periode->year,
            ]))
            ->assertOk()
            ->assertSee('Revisi diterbitkan')
            ->assertSee('Tugas pengganti')
            ->assertSee('Untuk '.$originalOperator->nama)
            ->assertSee('Operator asli berhalangan')
            ->assertSee('IPA Pedindang')
            ->assertSee('23:00')
            ->assertSee('(+1 hari)');
    }

    private function createAtasan(string $suffix): Pegawai
    {
        $divisi = Divisi::create(['nama_divisi' => 'Divisi '.$suffix]);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Atasan '.$suffix,
            'grade' => 'Grade 3',
            'base_tukin' => 2500000,
        ]);
        $user = User::create([
            'name' => 'Atasan '.$suffix,
            'email' => 'atasan.'.$suffix.'@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'atasan',
        ]);

        return Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Atasan '.$suffix,
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);
    }

    private function createOperator(Pegawai $atasan, string $suffix, string $jenis = 'operator'): array
    {
        $user = User::create([
            'name' => 'Operator '.$suffix,
            'email' => $suffix.'@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'pegawai',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Operator '.$suffix,
            'nip' => 'NIP-'.$suffix,
            'jabatan_id' => $atasan->jabatan_id,
            'atasan_id' => $atasan->id,
            'jenis_pegawai' => $jenis,
            'status' => 'aktif',
        ]);

        return [$user, $pegawai];
    }

    private function createJadwal(
        Pegawai $atasan,
        Pegawai $operator,
        string $lokasi,
        string $status,
        Carbon $periode
    ): JadwalOperator {
        return JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => $lokasi,
            'bulan' => $periode->month,
            'tahun' => $periode->year,
            'status' => $status,
            'published_at' => $status === 'draft' ? null : now(),
        ]);
    }

    private function createMasterShifts(int $jabatanId): void
    {
        foreach ([1 => '07:00', 2 => '15:00', 3 => '23:00'] as $shift => $jamMasuk) {
            MasterJamKerja::create([
                'jabatan_id' => $jabatanId,
                'hari' => 'Kerja',
                'jenis_jadwal' => 'shift',
                'nomor_shift' => $shift,
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => match ($shift) {
                    1 => '15:00',
                    2 => '23:00',
                    default => '07:00',
                },
                'toleransi_menit' => 0,
            ]);
        }
    }
}
