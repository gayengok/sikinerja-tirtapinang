<?php

namespace Tests\Feature;

use App\Models\{Absensi, Divisi, Jabatan, JenisCuti, KuotaCuti, MasterJamKerja, MutasiKuotaCuti, Pegawai, User};
use App\Services\Cuti\MutasiKuotaCutiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class IzinPresensiTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        Storage::fake('public');
        $divisi = Divisi::create(['nama_divisi' => 'Divisi Izin']);
        $jabatan = Jabatan::create(['divisi_id' => $divisi->id, 'nama_jabatan' => 'Staf Izin', 'grade' => 'Grade 1', 'base_tukin' => 1500000]);
        $atasan = User::create(['name' => 'Atasan Izin', 'email' => 'atasan.izin@example.test', 'password' => bcrypt('password'), 'role' => 'atasan']);
        $atasanPegawai = Pegawai::create(['user_id' => $atasan->id, 'nama' => 'Atasan Izin', 'jabatan_id' => $jabatan->id, 'status' => 'aktif', 'tanggal_masuk' => '2020-01-01']);
        $user = User::create(['name' => 'Pegawai Izin', 'email' => 'pegawai.izin@example.test', 'password' => bcrypt('password'), 'role' => 'pegawai']);
        $pegawai = Pegawai::create(['user_id' => $user->id, 'nama' => 'Pegawai Izin', 'jabatan_id' => $jabatan->id, 'status' => 'aktif', 'atasan_id' => $atasanPegawai->id, 'tanggal_masuk' => '2021-01-01', 'status_kepegawaian' => 'tetap', 'lokasi_kantor' => Pegawai::LOKASI_KANTOR_KOLOM_UTAMA]);
        MasterJamKerja::create(['hari' => 'Kerja', 'jam_masuk' => '07:30:00', 'jam_pulang' => '16:00:00', 'toleransi_menit' => 15, 'jam_buka_absen_masuk' => '06:30:00', 'batas_absen_masuk' => '09:00:00', 'jam_buka_absen_pulang' => '15:50:00', 'jam_tutup_absen_pulang' => '17:00:00']);
        return [$user, $pegawai, $atasan];
    }

    private function payload(array $changes = []): array
    {
        return array_replace(['status' => 'izin', 'jenis_presensi' => 'masuk', 'keterangan' => 'Keperluan keluarga', 'latitude' => -2.18, 'longitude' => 106.20, 'accuracy' => 100, 'foto' => UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg')], $changes);
    }

    private function quota(Pegawai $pegawai, int $days): KuotaCuti
    {
        $jenis = JenisCuti::create(['kode' => 'CT-PDAM', 'nama' => 'Cuti Tahunan', 'periode_kuota' => 'tahunan', 'kuota_hari' => $days]);
        return DB::transaction(function () use ($pegawai, $jenis, $days) {
            $kuota = KuotaCuti::create(['pegawai_id' => $pegawai->id, 'jenis_cuti_id' => $jenis->id, 'kode_periode' => '2027', 'tahun' => 2027, 'tanggal_mulai_periode' => '2027-01-01', 'tanggal_akhir_periode' => '2027-12-31', 'kuota_dasar' => $days, 'kuota_akumulasi' => 0, 'kuota_penyesuaian' => 0, 'kuota_terpakai' => 0, 'kuota_direservasi' => 0, 'kuota_hangus' => 0, 'kebijakan_snapshot' => [], 'is_active' => true]);
            $mutasi = app(MutasiKuotaCutiService::class);
            $tipe = MutasiKuotaCuti::JENIS_PEMBERIAN_KUOTA;
            $mutasi->catat($kuota, $tipe, $days, $mutasi->snapshotAwal(), $mutasi->buatKodeMutasi($tipe, $kuota->id, 'test'), 'Saldo awal uji');
            return $kuota;
        });
    }

    public function test_izin_outside_at_midday_charges_once_on_verification_and_refunds_on_cancellation(): void
    {
        [$user, $pegawai, $atasan] = $this->fixture();
        $kuota = $this->quota($pegawai, 12);
        $this->travelTo(Carbon::parse('2027-01-04 12:00:00', 'Asia/Jakarta'));
        try {
            $this->actingAs($user)->get(route('pegawai.absensi.index'))->assertOk()->assertSee('Alasan Izin');
            $this->post(route('pegawai.absensi.store'), $this->payload(['keterangan' => '']))->assertSessionHasErrors('keterangan');
            $this->post(route('pegawai.absensi.store'), $this->payload())->assertSessionHas('success');
            $record = $pegawai->absensis()->sole();
            $this->assertSame('izin', $record->status);
            $this->assertTrue($record->di_luar_kantor);
            $this->assertSame('Keperluan keluarga', $record->keterangan);
            $this->actingAs($user)->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-izin-recorded="true"', false)
                ->assertSee('Izin Sudah Tercatat')
                ->assertSee('Tidak perlu melakukan absen lagi pada tanggal ini.');
            $this->assertNull($record->fresh()->jam_pulang);

            $this->assertSame(12, $kuota->fresh()->sisa_kuota);
            $this->assertSame(0, $kuota->fresh()->kuota_terpakai);
            $this->post(route('pegawai.absensi.store'), $this->payload(['jenis_presensi' => 'pulang']))->assertSessionHas('error');
            $this->actingAs($atasan)->post(route('atasan.absensi.verifikasi', $record), ['keputusan' => 'terverifikasi'])->assertSessionHas('success');
            $this->assertSame(11, $kuota->fresh()->sisa_kuota);
            $this->assertSame(1, $kuota->fresh()->kuota_terpakai);
            $this->post(route('atasan.absensi.verifikasi', $record), ['keputusan' => 'terverifikasi'])->assertStatus(409);
            $this->assertSame(11, $kuota->fresh()->sisa_kuota);
            $this->assertSame(1, $kuota->fresh()->kuota_terpakai);
            $this->post(route('atasan.absensi.verifikasi', $record), ['keputusan' => 'batalkan'])->assertSessionHas('success');
            $this->assertSame(12, $kuota->fresh()->sisa_kuota);
            $this->assertSame(0, $kuota->fresh()->kuota_terpakai);
            $this->post(route('atasan.absensi.verifikasi', $record), ['keputusan' => 'terverifikasi'])->assertSessionHas('success');
            $this->assertSame(11, $kuota->fresh()->sisa_kuota);
            $this->assertSame(1, $kuota->fresh()->kuota_terpakai);
            $this->assertSame(4, MutasiKuotaCuti::where('kuota_cuti_id', $kuota->id)->count());
        } finally { $this->travelBack(); }
    }

    public function test_izin_rejects_time_outside_work_and_existing_attendance(): void
    {
        [$user, $pegawai] = $this->fixture();
        $this->actingAs($user);
        try {
            $this->travelTo(Carbon::parse('2027-01-04 07:00:00', 'Asia/Jakarta'));
            $this->post(route('pegawai.absensi.store'), $this->payload())->assertSessionHas('error');
            $this->travelTo(Carbon::parse('2027-01-04 16:01:00', 'Asia/Jakarta'));
            $this->post(route('pegawai.absensi.store'), $this->payload())->assertSessionHas('error');
            $this->assertSame(0, $pegawai->absensis()->count());
            $this->travelTo(Carbon::parse('2027-01-04 08:00:00', 'Asia/Jakarta'));
            $pegawai->absensis()->create(['tanggal' => '2027-01-04', 'status' => 'hadir', 'jam_masuk' => '08:00:00']);
            $this->travelTo(Carbon::parse('2027-01-04 12:00:00', 'Asia/Jakarta'));
            $this->post(route('pegawai.absensi.store'), $this->payload(['keterangan' => '']))
                ->assertSessionHas('error', 'Status presensi sebelumnya tidak dapat diubah. Pilih mode kerja yang sesuai.');
            $this->post(route('pegawai.absensi.store'), $this->payload())
                ->assertSessionHas('error', 'Status presensi sebelumnya tidak dapat diubah. Pilih mode kerja yang sesuai.');
            $this->assertSame('hadir', $pegawai->absensis()->sole()->status);
        } finally { $this->travelBack(); }
    }

    public function test_missing_quota_keeps_izin_unverified(): void
    {
        [$user, $pegawai, $atasan] = $this->fixture();
        $this->travelTo(Carbon::parse('2027-01-04 12:00:00', 'Asia/Jakarta'));
        try {
            $this->actingAs($user)->post(route('pegawai.absensi.store'), $this->payload())->assertSessionHas('success');
            $record = $pegawai->absensis()->sole();
            $this->actingAs($atasan)->post(route('atasan.absensi.verifikasi', $record), ['keputusan' => 'terverifikasi'])->assertSessionHasErrors('keputusan');
            $this->assertNull($record->fresh()->status_verifikasi);
        } finally { $this->travelBack(); }
    }
}
