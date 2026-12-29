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

class AtasanJadwalShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_atasan_with_an_active_direct_operator_can_open_schedule_page(): void
    {
        [$atasanUser, $atasan] = $this->createAtasanWithOperator('akses');

        $this->actingAs($atasanUser)
            ->get(route('atasan.jadwal-shift.index', ['bulan' => 12, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Jadwal Shift Operator')
            ->assertSee('Operator akses')
            ->assertSee(route('atasan.jadwal-shift.index'), false);

        $this->get(route('atasan.dashboard'))
            ->assertOk()
            ->assertSee('Akses Kelola Cepat')
            ->assertSee('Atur Jadwal Shift')
            ->assertSee(route('atasan.jadwal-shift.index'), false);

        $unauthorizedUser = $this->createAtasanWithoutOperator('tanpa-operator');

        $this->actingAs($unauthorizedUser)
            ->get(route('atasan.jadwal-shift.index'))
            ->assertForbidden();

        $this->get(route('atasan.dashboard'))
            ->assertOk()
            ->assertDontSee(route('atasan.jadwal-shift.index'), false);
    }

    public function test_schedule_year_filter_lists_five_future_and_four_previous_years(): void
    {
        [$atasanUser] = $this->createAtasanWithOperator('tahun');
        $currentYear = now()->year;

        $response = $this->actingAs($atasanUser)
            ->get(route('atasan.jadwal-shift.index'));

        $response->assertOk();
        foreach (range($currentYear + 5, $currentYear - 4) as $year) {
            $response->assertSee('<option value="'.$year.'"', false);
        }
        $response->assertSee('<option value="'.$currentYear.'" selected>', false);
        $response->assertDontSee('<option value="'.($currentYear + 6).'"', false);
        $response->assertDontSee('<option value="'.($currentYear - 5).'"', false);
    }

    public function test_atasan_can_create_schedule_for_a_future_year(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('tahun-depan');
        $nextYear = now()->year + 1;

        $this->actingAs($atasanUser)
            ->get(route('atasan.jadwal-shift.index', [
                'bulan' => 2,
                'tahun' => $nextYear,
            ]))
            ->assertOk()
            ->assertSee('<option value="'.$nextYear.'" selected>', false);

        $this->post(route('atasan.jadwal-shift.store'), [
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'bacang',
            'bulan' => 2,
            'tahun' => $nextYear,
        ])->assertRedirect(route('atasan.jadwal-shift.index', [
            'lokasi_ipa' => 'bacang',
            'bulan' => 2,
            'tahun' => $nextYear,
        ]));

        $schedule = JadwalOperator::query()
            ->where('atasan_id', $atasan->id)
            ->where('pegawai_id', $operator->id)
            ->firstOrFail();

        $this->assertSame($nextYear, $schedule->tahun);
        $this->assertSame(Carbon::create($nextYear, 2, 1)->daysInMonth, $schedule->details()->count());
    }

    public function test_schedule_is_scoped_to_the_own_atasan_and_operator_team(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('pemilik');
        [$otherAtasanUser] = $this->createAtasanWithOperator('lain');
        $schedule = JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'bacang',
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'draft',
            'jam_lembur' => 0,
        ]);

        $this->actingAs($otherAtasanUser)
            ->put(route('atasan.jadwal-shift.save-draft', $schedule), ['jam_lembur' => 2])
            ->assertNotFound();

        $this->actingAs($atasanUser)
            ->get(route('atasan.jadwal-shift.index', ['lokasi_ipa' => 'pedindang', 'bulan' => 12, 'tahun' => 2026]))
            ->assertOk()
            ->assertDontSee('data-edit-cell', false);
    }

    public function test_atasan_cannot_schedule_operator_at_an_unassigned_ipa(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('lokasi-ipa');
        $operator->update(['lokasi_ipa_diizinkan' => ['bacang']]);

        $this->actingAs($atasanUser)
            ->from(route('atasan.jadwal-shift.index'))
            ->post(route('atasan.jadwal-shift.store'), [
                'pegawai_id' => $operator->id,
                'lokasi_ipa' => 'pedindang',
                'bulan' => 12,
                'tahun' => 2026,
            ])
            ->assertRedirect(route('atasan.jadwal-shift.index'))
            ->assertSessionHasErrors('lokasi_ipa');

        $this->assertDatabaseMissing('jadwal_operator', [
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'pedindang',
            'bulan' => 12,
            'tahun' => 2026,
        ]);
    }

    public function test_operator_in_another_division_does_not_grant_schedule_access(): void
    {
        $atasanUser = $this->createAtasanWithoutOperator('divisi');
        $atasan = $atasanUser->pegawai;
        $otherDivision = Divisi::create(['nama_divisi' => 'Divisi Berbeda']);
        $otherJabatan = Jabatan::create([
            'divisi_id' => $otherDivision->id,
            'nama_jabatan' => 'Operator Divisi Berbeda',
            'grade' => 'Grade 1',
            'base_tukin' => 1500000,
        ]);
        $this->createOperator($atasan, $otherJabatan->id, 'operator-divisi-berbeda');

        $this->actingAs($atasanUser)
            ->get(route('atasan.jadwal-shift.index'))
            ->assertForbidden();
    }

    public function test_cells_use_master_shift_hours_and_published_changes_become_revised(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('status');
        $this->createMasterShifts($operator->jabatan_id);

        $this->actingAs($atasanUser)
            ->post(route('atasan.jadwal-shift.store'), [
                'pegawai_id' => $operator->id,
                'lokasi_ipa' => 'bacang',
                'bulan' => 12,
                'tahun' => 2026,
            ])
            ->assertRedirect(route('atasan.jadwal-shift.index', [
                'lokasi_ipa' => 'bacang',
                'bulan' => 12,
                'tahun' => 2026,
            ]));

        $schedule = JadwalOperator::firstOrFail();
        $this->assertSame(31, $schedule->details()->count());

        $this->put(route('atasan.jadwal-shift.cell', $schedule), [
            'tanggal' => '2026-12-01',
            'kode_shift' => 'I',
            'keterangan' => 'Operasional pagi',
        ])->assertRedirect();

        $this->get(route('atasan.jadwal-shift.index', ['bulan' => 12, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('8,00');

        $this->post(route('atasan.jadwal-shift.publish', $schedule))
            ->assertRedirect();
        $this->assertSame('published', $schedule->fresh()->status);

        $this->put(route('atasan.jadwal-shift.cell', $schedule), [
            'tanggal' => '2026-12-02',
            'kode_shift' => 'II',
            'keterangan' => 'Perubahan setelah terbit',
        ])->assertRedirect();

        $this->assertSame('revised', $schedule->fresh()->status);
        $this->assertSame('I', $schedule->details()->whereDate('tanggal', '2026-12-01')->value('kode_shift'));
        $this->assertDatabaseHas('riwayat_jadwal_operator', [
            'jadwal_operator_id' => $schedule->id,
            'aksi' => 'published',
        ]);
        $this->assertDatabaseHas('riwayat_jadwal_operator', [
            'jadwal_operator_id' => $schedule->id,
            'aksi' => 'cell_updated',
        ]);
    }

    public function test_closing_day_allows_two_different_shifts_but_other_dates_do_not(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('dua-shift');
        $this->createMasterShifts($operator->jabatan_id);

        $this->actingAs($atasanUser)
            ->post(route('atasan.jadwal-shift.store'), [
                'pegawai_id' => $operator->id,
                'lokasi_ipa' => 'bacang',
                'bulan' => 12,
                'tahun' => 2026,
            ])
            ->assertRedirect();

        $schedule = JadwalOperator::firstOrFail();

        $this->put(route('atasan.jadwal-shift.cell', $schedule), [
            'tanggal' => '2026-12-31',
            'kode_shift' => 'I',
            'kode_shift_2' => 'II',
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('jadwal_operator_detail', [
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-31',
            'kode_shift' => 'I',
            'shift_ke' => 1,
        ]);
        $this->assertDatabaseHas('jadwal_operator_detail', [
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-31',
            'kode_shift' => 'II',
            'shift_ke' => 2,
        ]);

        $this->from(route('atasan.jadwal-shift.index'))
            ->put(route('atasan.jadwal-shift.cell', $schedule), [
                'tanggal' => '2026-12-30',
                'kode_shift' => 'I',
                'kode_shift_2' => 'II',
            ])
            ->assertRedirect(route('atasan.jadwal-shift.index'))
            ->assertSessionHasErrors('kode_shift_2');

        $this->assertDatabaseMissing('jadwal_operator_detail', [
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-30',
            'shift_ke' => 2,
        ]);
    }

    public function test_replacement_is_recorded_without_overwriting_original_assignment(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('pengganti');
        $replacement = $this->createOperator($atasan, $operator->jabatan_id, 'operator-pengganti');
        $this->createMasterShifts($operator->jabatan_id);
        $schedule = JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'pedindang',
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'published',
            'published_at' => now(),
            'jam_lembur' => 0,
        ]);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-01',
            'kode_shift' => 'I',
        ]);

        $this->actingAs($atasanUser)
            ->post(route('atasan.jadwal-shift.replacement.store', $schedule), [
                'tanggal' => '2026-12-01',
                'shift_digantikan' => 'I',
                'operator_pengganti_id' => $replacement->id,
                'alasan' => 'Operator utama tidak masuk.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pergantian_operator', [
            'jadwal_operator_id' => $schedule->id,
            'operator_asli_id' => $operator->id,
            'operator_pengganti_id' => $replacement->id,
            'tanggal' => '2026-12-01',
            'shift_digantikan' => 'I',
        ]);
        $this->assertSame('I', $schedule->details()->whereDate('tanggal', '2026-12-01')->value('kode_shift'));
        $this->assertSame('revised', $schedule->fresh()->status);
    }

    public function test_replacement_shift_must_match_the_original_operators_assignment(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('shift-pengganti-tidak-cocok');
        $replacement = $this->createOperator($atasan, $operator->jabatan_id, 'operator-shift-pengganti-tidak-cocok');
        $schedule = JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'pedindang',
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'published',
            'jam_lembur' => 0,
        ]);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-01',
            'kode_shift' => 'I',
        ]);

        $this->actingAs($atasanUser)
            ->from(route('atasan.jadwal-shift.index'))
            ->post(route('atasan.jadwal-shift.replacement.store', $schedule), [
                'tanggal' => '2026-12-01',
                'shift_digantikan' => 'II',
                'operator_pengganti_id' => $replacement->id,
                'alasan' => 'Shift tidak sesuai.',
            ])
            ->assertRedirect(route('atasan.jadwal-shift.index'))
            ->assertSessionHasErrors('shift_digantikan');

        $this->assertDatabaseCount('pergantian_operator', 0);
    }

    public function test_replacement_must_be_allowed_at_the_schedule_ipa(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('lokasi-pengganti');
        $replacement = $this->createOperator($atasan, $operator->jabatan_id, 'pengganti-lokasi');
        $replacement->update(['lokasi_ipa_diizinkan' => ['bacang']]);
        $schedule = JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'pedindang',
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'published',
            'jam_lembur' => 0,
        ]);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-01',
            'kode_shift' => 'I',
        ]);

        $this->actingAs($atasanUser)
            ->from(route('atasan.jadwal-shift.index'))
            ->post(route('atasan.jadwal-shift.replacement.store', $schedule), [
                'tanggal' => '2026-12-01',
                'shift_digantikan' => 'I',
                'operator_pengganti_id' => $replacement->id,
                'alasan' => 'Pengganti tidak diizinkan di IPA Pedindang.',
            ])
            ->assertRedirect(route('atasan.jadwal-shift.index'))
            ->assertSessionHasErrors('operator_pengganti_id');

        $this->assertDatabaseCount('pergantian_operator', 0);
    }

    public function test_existing_replacement_can_be_updated_for_the_same_date_and_shift(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('ubah-pengganti');
        $firstReplacement = $this->createOperator($atasan, $operator->jabatan_id, 'pengganti-awal');
        $newReplacement = $this->createOperator($atasan, $operator->jabatan_id, 'pengganti-baru');
        $schedule = JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'bacang',
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'published',
            'published_at' => now(),
            'jam_lembur' => 0,
        ]);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-01',
            'kode_shift' => 'I',
        ]);
        $pergantian = PergantianOperator::create([
            'jadwal_operator_id' => $schedule->id,
            'operator_asli_id' => $operator->id,
            'operator_pengganti_id' => $firstReplacement->id,
            'dicatat_oleh' => $atasan->id,
            'tanggal' => '2026-12-01',
            'shift_digantikan' => 'I',
            'alasan' => 'Alasan awal',
        ]);

        $this->actingAs($atasanUser)
            ->post(route('atasan.jadwal-shift.replacement.store', $schedule), [
                'tanggal' => '2026-12-01',
                'shift_digantikan' => 'I',
                'operator_pengganti_id' => $newReplacement->id,
                'alasan' => 'Perubahan operator pengganti',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('pergantian_operator', 1);
        $this->assertDatabaseHas('pergantian_operator', [
            'id' => $pergantian->id,
            'operator_pengganti_id' => $newReplacement->id,
            'alasan' => 'Perubahan operator pengganti',
        ]);
        $this->assertDatabaseHas('riwayat_jadwal_operator', [
            'jadwal_operator_id' => $schedule->id,
            'aksi' => 'replacement_updated',
        ]);
        $this->assertSame('revised', $schedule->fresh()->status);

        $this->actingAs($atasanUser)
            ->from(route('atasan.jadwal-shift.index'))
            ->put(route('atasan.jadwal-shift.cell', $schedule), [
                'tanggal' => '2026-12-01',
                'kode_shift' => 'II',
            ])
            ->assertRedirect(route('atasan.jadwal-shift.index'))
            ->assertSessionHasErrors('kode_shift');

        $this->assertSame('I', $schedule->details()->whereDate('tanggal', '2026-12-01')->value('kode_shift'));
    }

    public function test_atasan_can_delete_owned_schedule_and_its_details(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('hapus-jadwal');
        $schedule = JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'bacang',
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'published',
            'jam_lembur' => 0,
        ]);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-31',
            'kode_shift' => 'I',
            'shift_ke' => 1,
        ]);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $schedule->id,
            'tanggal' => '2026-12-31',
            'kode_shift' => 'II',
            'shift_ke' => 2,
        ]);

        $this->actingAs($atasanUser)
            ->delete(route('atasan.jadwal-shift.destroy', $schedule))
            ->assertRedirect(route('atasan.jadwal-shift.index', [
                'lokasi_ipa' => 'bacang',
                'bulan' => 12,
                'tahun' => 2026,
            ]));

        $this->assertDatabaseMissing('jadwal_operator', ['id' => $schedule->id]);
        $this->assertDatabaseMissing('jadwal_operator_detail', ['jadwal_operator_id' => $schedule->id]);
    }

    public function test_pdf_and_excel_exports_are_available_only_for_authorized_operator_team(): void
    {
        [$atasanUser, $atasan, $operator] = $this->createAtasanWithOperator('ekspor');
        JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $operator->id,
            'lokasi_ipa' => 'bacang',
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'draft',
            'jam_lembur' => 0,
        ]);

        $this->actingAs($atasanUser)
            ->get(route('atasan.jadwal-shift.pdf', ['bulan' => 12, 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('atasan.jadwal-shift.excel', ['bulan' => 12, 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    private function createAtasanWithOperator(string $suffix): array
    {
        $divisi = Divisi::create(['nama_divisi' => 'Divisi Uji '.$suffix]);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Atasan Uji '.$suffix,
            'grade' => 'Grade 3',
            'base_tukin' => 2500000,
        ]);
        $operatorJabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Operator Uji '.$suffix,
            'grade' => 'Grade 1',
            'base_tukin' => 1500000,
        ]);
        $user = User::create([
            'name' => 'Atasan '.$suffix,
            'email' => 'atasan.'.$suffix.'@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'atasan',
        ]);
        $atasan = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Atasan '.$suffix,
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);
        $operator = $this->createOperator($atasan, $operatorJabatan->id, $suffix);

        return [$user, $atasan, $operator];
    }

    private function createAtasanWithoutOperator(string $suffix): User
    {
        $divisi = Divisi::create(['nama_divisi' => 'Divisi Kosong '.$suffix]);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Atasan Kosong '.$suffix,
            'grade' => 'Grade 3',
            'base_tukin' => 2500000,
        ]);
        $user = User::create([
            'name' => 'Atasan '.$suffix,
            'email' => 'atasan.'.$suffix.'@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'atasan',
        ]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Atasan '.$suffix,
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);

        return $user;
    }

    private function createOperator(Pegawai $atasan, int $jabatanId, string $suffix): Pegawai
    {
        $user = User::create([
            'name' => 'Operator '.$suffix,
            'email' => $suffix.'@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'pegawai',
        ]);

        return Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Operator '.$suffix,
            'jabatan_id' => $jabatanId,
            'atasan_id' => $atasan->id,
            'jenis_pegawai' => 'operator',
            'status' => 'aktif',
        ]);
    }

    private function createMasterShifts(int $jabatanId): void
    {
        foreach ([1 => '07:00', 2 => '15:00', 3 => '23:00'] as $shift => $jamMasuk) {
            $jamPulang = match ($shift) {
                1 => '15:00',
                2 => '23:00',
                default => '07:00',
            };
            MasterJamKerja::create([
                'jabatan_id' => $jabatanId,
                'hari' => 'Kerja',
                'jenis_jadwal' => 'shift',
                'nomor_shift' => $shift,
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => $jamPulang,
                'toleransi_menit' => 0,
            ]);
        }
    }
}
