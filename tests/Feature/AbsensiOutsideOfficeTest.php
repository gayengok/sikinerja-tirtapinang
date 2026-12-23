<?php

namespace Tests\Feature;

use App\Models\Absensi;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbsensiOutsideOfficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_absen_masuk_is_rejected_after_the_configured_limit(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_masuk' => '06:30:00',
            'batas_absen_masuk' => '07:45:00',
        ]);
        Carbon::setTestNow('2026-09-28 07:46:00');

        try {
            $this->actingAs($user)
                ->from(route('pegawai.absensi.index'))
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('masuk'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('error', 'Batas absen masuk pukul 07:45 sudah lewat.');

            $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
            $this->assertSame([], Storage::disk('public')->allFiles('absensi'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_absen_masuk_uses_wib_when_php_timezone_is_utc(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_masuk' => '06:30:00',
            'batas_absen_masuk' => '15:00:00',
        ]);
        $originalTimezone = date_default_timezone_get();
        date_default_timezone_set('UTC');
        Carbon::setTestNow(Carbon::create(2026, 9, 28, 8, 0, 34, 'UTC'));

        try {
            $this->actingAs($user)
                ->from(route('pegawai.absensi.index'))
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('masuk'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('error', 'Batas absen masuk pukul 15:00 sudah lewat.');

            $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
        } finally {
            Carbon::setTestNow();
            date_default_timezone_set($originalTimezone);
        }
    }

    public function test_absen_masuk_is_rejected_before_the_configured_opening_time(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_masuk' => '06:30:00',
            'batas_absen_masuk' => '07:45:00',
        ]);
        Carbon::setTestNow('2026-09-28 06:29:00');

        try {
            $this->actingAs($user)
                ->from(route('pegawai.absensi.index'))
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('masuk'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('error', 'Absen masuk baru dibuka pukul 06:30.');

            $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_absen_pulang_is_rejected_after_the_configured_close_time(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_pulang' => '16:00:00',
            'jam_tutup_absen_pulang' => '18:00:00',
        ]);
        Absensi::create([
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-09-28',
            'status' => 'hadir',
            'jam_masuk' => '07:30:00',
        ]);
        Carbon::setTestNow('2026-09-28 18:01:00');

        try {
            $this->actingAs($user)
                ->from(route('pegawai.absensi.index'))
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('pulang'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('error', 'Batas absen pulang pukul 18:00 sudah lewat.');

            $this->assertDatabaseMissing('absensis', [
                'pegawai_id' => $pegawai->id,
                'jam_pulang' => '18:01:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_absen_masuk_is_allowed_at_the_configured_limit(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_masuk' => '06:30:00',
            'batas_absen_masuk' => '07:45:00',
        ]);
        Carbon::setTestNow('2026-09-28 07:45:00');

        try {
            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('masuk'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->assertDatabaseHas('absensis', [
                'pegawai_id' => $pegawai->id,
                'jam_masuk' => '07:45:00',
                'lokasi_kantor' => 'kolom_utama',
                'jarak_lokasi' => 0,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pegawai_can_submit_attendance_from_outside_office_and_location_is_flagged(): void
    {
        Storage::fake('public');

        [$user, $pegawai] = $this->createPegawai();

        $response = $this->actingAs($user)->post(route('pegawai.absensi.store'), [
            'status' => 'dinas_luar',
            'jenis_presensi' => 'masuk',
            'latitude' => -2.1500000,
            'longitude' => 106.1013270,
            'accuracy' => 100,
            'foto' => UploadedFile::fake()->create('presensi.jpg', 10, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('pegawai.absensi.index'));
        $response->assertSessionHas('success', 'Data absensi berhasil disimpan. Lokasi terdeteksi di luar kantor dan telah dicatat untuk verifikasi.');
        $this->assertDatabaseHas('absensis', [
            'pegawai_id' => $pegawai->id,
            'status' => 'dinas_luar',
            'di_luar_kantor' => true,
            'lokasi_kantor' => null,
            'jarak_lokasi' => null,
        ]);
    }

    public function test_attendance_at_kolong_bacang_uses_its_detected_office_and_distance(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai(Pegawai::LOKASI_KANTOR_KOLONG_BACANG);
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $payload = array_merge($this->attendancePayload('masuk'), [
                'latitude' => -2.124654,
                'longitude' => 106.144073,
            ]);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $payload)
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $absensi = Absensi::where('pegawai_id', $pegawai->id)->firstOrFail();

            $this->assertSame('kolong_bacang', $absensi->lokasi_kantor);
            $this->assertFalse($absensi->di_luar_kantor);
            $this->assertLessThan(1, (float) $absensi->jarak_lokasi);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pulang_uses_the_office_detected_for_that_presensi(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai(Pegawai::LOKASI_KANTOR_KOLONG_BACANG);
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $payloadMasuk = array_merge($this->attendancePayload('masuk'), [
                'latitude' => -2.124654,
                'longitude' => 106.144073,
            ]);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $payloadMasuk)
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $payloadPulang = array_merge($this->attendancePayload('pulang'), [
                'latitude' => -2.124654,
                'longitude' => 106.144073,
            ]);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $payloadPulang)
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $absensi = Absensi::where('pegawai_id', $pegawai->id)->firstOrFail();

            $this->assertSame('kolong_bacang', $absensi->lokasi_kantor);
            $this->assertSame('08:00:00', $absensi->jam_masuk);
            $this->assertSame('08:00:00', $absensi->jam_pulang);
            $this->assertLessThan(1, (float) $absensi->jarak_lokasi);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_regular_attendance_is_rejected_at_another_office_than_pegawai_placement(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();

        $this->actingAs($user)
            ->from(route('pegawai.absensi.index'))
            ->post(route('pegawai.absensi.store'), array_merge($this->attendancePayload('masuk'), [
                'latitude' => -2.124654,
                'longitude' => 106.144073,
            ]))
            ->assertRedirect(route('pegawai.absensi.index'))
            ->assertSessionHas('error', 'Presensi ditolak. Penempatan kantor Anda adalah Kantor PDAM Kota Pangkal Pinang; absensi hanya dapat dilakukan di kantor tersebut.');

        $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
    }

    public function test_kolong_bacang_pegawai_cannot_attend_at_kantor_pdam_kota(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai(Pegawai::LOKASI_KANTOR_KOLONG_BACANG);

        $this->actingAs($user)
            ->from(route('pegawai.absensi.index'))
            ->post(route('pegawai.absensi.store'), $this->attendancePayload('masuk'))
            ->assertRedirect(route('pegawai.absensi.index'))
            ->assertSessionHas('error', 'Presensi ditolak. Penempatan kantor Anda adalah Kantor Bacang; absensi hanya dapat dilakukan di kantor tersebut.');

        $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
    }

    public function test_regular_attendance_is_rejected_outside_office(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();

        $this->actingAs($user)
            ->from(route('pegawai.absensi.index'))
            ->post(route('pegawai.absensi.store'), array_merge($this->attendancePayload('masuk'), [
                'latitude' => -2.1500000,
                'status' => 'hadir',
            ]))
            ->assertRedirect(route('pegawai.absensi.index'))
            ->assertSessionHas('error', 'Presensi ditolak. Lokasi berada di luar area kantor. Jika menggunakan laptop, periksa Layanan lokasi Windows dan Wi-Fi; jangan kirim presensi sampai titik lokasi valid.');

        $this->assertDatabaseMissing('absensis', [
            'pegawai_id' => $pegawai->id,
        ]);
    }

    public function test_attendance_is_locked_and_rejected_on_a_holiday(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        Carbon::setTestNow('2026-09-26 08:00:00');

        try {
            $this->actingAs($user)
                ->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('Hari Libur')
                ->assertSee('<fieldset class="manual-disabled" disabled>', false);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('error', 'Presensi tidak tersedia pada hari libur akhir pekan (Sabtu).');

            $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_attendance_is_open_on_a_regular_workday(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        $pegawai->update(['jenis_pegawai' => 'operator']);
        $this->createOperatorShiftAssignment($pegawai, '2026-09-28', 'I');
        $this->createOperatorShiftMasterSchedule($pegawai, 1);
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $this->actingAs($user)
                ->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertDontSee('Hadir (Bekerja Di Luar)')
                ->assertDontSee('<option value="dinas_luar"', false)
                ->assertDontSee('value="alpa"', false)
                ->assertSee('value="izin"', false)
                ->assertSeeInOrder(['<option value="shift_1"', '<option value="izin"'], false)
                ->assertSee('Shift 1 (Operator)')
                ->assertDontSee('Shift 2 (Operator)')
                ->assertDontSee('Shift 3 (Operator)')
                ->assertSee('value="shift_1"', false)
                ->assertSee('Kantor Kolom Utama')
                ->assertSee('Kantor Kolong Bacang')
                ->assertDontSee('id="holidayDialog"', false)
                ->assertDontSee('<fieldset class="manual-disabled"', false)
                ->assertDontSee('class="manual-page manual-atasan-page"', false)
                ->assertDontSee('manual-calendar-card', false)
                ->assertSee('data-show-on-load="false"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_regular_employee_cannot_submit_operator_shift_status(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $this->actingAs($user)
                ->from(route('pegawai.absensi.index'))
                ->post(route('pegawai.absensi.store'), array_merge($this->attendancePayload('masuk'), [
                    'status' => 'shift_1',
                ]))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('error', 'Status presensi tidak sesuai dengan jenis pegawai Anda.');

            $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_operator_cannot_submit_a_shift_other_than_the_one_assigned_by_atasan(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        $pegawai->update(['jenis_pegawai' => 'operator']);
        $this->createOperatorShiftAssignment($pegawai, '2026-09-28', 'I');
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $this->actingAs($user)
                ->from(route('pegawai.absensi.index'))
                ->post(route('pegawai.absensi.store'), array_merge($this->attendancePayload('masuk'), [
                    'status' => 'shift_2',
                ]))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('error', 'Status presensi tidak sesuai dengan jadwal shift yang ditetapkan Atasan.');

            $this->assertDatabaseMissing('absensis', ['pegawai_id' => $pegawai->id]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pegawai_can_record_pulang_without_recording_masuk(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_masuk' => '06:30:00',
            'batas_absen_masuk' => '07:45:00',
            'jam_buka_absen_pulang' => '16:00:00',
            'jam_tutup_absen_pulang' => '18:00:00',
        ]);
        Carbon::setTestNow('2026-09-28 17:00:00');

        try {
            $this->actingAs($user)
                ->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-presensi="pulang"', false)
                ->assertSee('data-available="true"', false)
                ->assertSee('Absen masuk tidak tercatat')
                ->assertSee('class="selected"', false);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('pulang'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->assertDatabaseHas('absensis', [
                'pegawai_id' => $pegawai->id,
                'jam_masuk' => null,
                'jam_pulang' => '17:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_successful_attendance_is_displayed_once_in_a_dialog(): void
    {
        [$user] = $this->createPegawai();

        $response = $this->actingAs($user)
            ->withSession(['success' => 'Presensi berhasil disimpan.'])
            ->get(route('pegawai.absensi.index'));

        $response->assertOk()
            ->assertSee('id="attendanceSuccessDialog"', false)
            ->assertSee('Presensi Berhasil!')
            ->assertSee('Presensi berhasil disimpan.');

        $this->assertSame(1, substr_count($response->getContent(), 'Presensi berhasil disimpan.'));

        $this->app['session']->forget('success');

        $this->get(route('pegawai.absensi.index'))
            ->assertOk()
            ->assertDontSee('id="attendanceSuccessDialog"', false);
    }

    public function test_employee_profile_dropdown_contains_the_saved_photo_url(): void
    {
        [$user, $pegawai] = $this->createPegawai();

        $this->actingAs($user)->get(route('pegawai.absensi.index'))
            ->assertOk()
            ->assertSee('data-account-avatar-image', false)
            ->assertDontSee('src="/storage/foto-profil/avatar-uji.webp"', false);

        $pegawai->update(['foto_profil' => 'foto-profil/avatar-uji.webp']);

        $this->get(route('pegawai.absensi.index'))
            ->assertOk()
            ->assertSee('src="/storage/foto-profil/avatar-uji.webp"', false);
    }

    public function test_entry_button_remains_waiting_until_the_entry_window_has_closed(): void
    {
        [$user] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_masuk' => '06:30:00',
            'batas_absen_masuk' => '10:30:00',
        ]);

        try {
            foreach (['06:00:00', '07:30:00', '10:30:00'] as $time) {
                Carbon::setTestNow(Carbon::parse('2026-09-28 '.$time, 'Asia/Jakarta'));
                $this->actingAs($user)->get(route('pegawai.absensi.index'))
                    ->assertOk()
                    ->assertSee('data-entry-state="waiting"', false);
            }

            Carbon::setTestNow(Carbon::parse('2026-09-28 10:30:01', 'Asia/Jakarta'));
            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-entry-state="missed"', false)
                ->assertSee('<span data-entry-label>Tidak absen</span>', false)
                ->assertSee('data-completed="false"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_entry_button_displays_fixed_lateness_in_minutes_and_seconds_after_tolerance(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        Carbon::setTestNow(Carbon::parse('2026-09-28 11:00:00', 'Asia/Jakarta'));

        try {
            $absensi = $pegawai->absensis()->create([
                'tanggal' => '2026-09-28',
                'jenis_presensi' => 'masuk',
                'jam_masuk' => '07:45:00',
                'status' => 'hadir',
                'sumber' => 'manual',
            ]);

            $this->actingAs($user)->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-entry-state="present"', false)
                ->assertSee('<span data-entry-label>Hadir</span>', false)
                ->assertSee('data-record-time="07:45:00 WIB"', false);

            $absensi->update(['jam_masuk' => '08:00:32']);
            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-entry-state="late"', false)
                ->assertSee('data-entry-duration="15 menit 32 detik"', false)
                ->assertSee('<span data-entry-label>Kamu terlambat</span>', false)
                ->assertSee('data-record-time="08:00:32 WIB"', false)
                ->assertSee('data-record-date="28 September 2026"', false);

            $absensi->update(['jam_masuk' => '07:45:01']);
            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-entry-duration="0 menit 1 detik"', false);

            $absensi->update(['status' => 'dinas_luar', 'jam_masuk' => '08:00:32']);
            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-entry-state="present"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_entry_button_does_not_mark_authorized_leave_or_holiday_as_missed(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        $this->setAttendanceWindows(['batas_absen_masuk' => '10:30:00']);

        try {
            Carbon::setTestNow(Carbon::parse('2026-09-28 12:00:00', 'Asia/Jakarta'));
            $pegawai->absensis()->create([
                'tanggal' => '2026-09-28',
                'status' => 'cuti',
                'sumber' => 'manual',
            ]);

            $this->actingAs($user)->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-missing-after=""', false)
                ->assertDontSee('data-entry-state="missed"', false);

            Carbon::setTestNow(Carbon::parse('2026-09-26 12:00:00', 'Asia/Jakarta'));
            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-missing-after=""', false)
                ->assertDontSee('data-entry-state="missed"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_attendance_type_buttons_are_selectable_outside_their_time_windows(): void
    {
        [$user] = $this->createPegawai();
        $this->setAttendanceWindows([
            'jam_buka_absen_masuk' => '06:30:00',
            'batas_absen_masuk' => '07:45:00',
            'jam_buka_absen_pulang' => '16:00:00',
            'jam_tutup_absen_pulang' => '18:00:00',
        ]);
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $response = $this->actingAs($user)->get(route('pegawai.absensi.index'));

            $response->assertOk()
                ->assertSee('data-presensi="masuk"', false)
                ->assertSee('data-presensi="pulang"', false)
                ->assertSee('Di luar rentang');

            $content = $response->getContent();
            $this->assertSame(
                0,
                preg_match('/<button(?=[^>]*data-presensi="masuk")(?=[^>]*\sdisabled(?:\s|>))[^>]*>/s', $content)
            );
            $this->assertSame(
                0,
                preg_match('/<button(?=[^>]*data-presensi="pulang")(?=[^>]*\sdisabled(?:\s|>))[^>]*>/s', $content)
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pegawai_can_submit_attendance_as_working_outside_office(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $payload = array_merge($this->attendancePayload('masuk'), [
                'status' => 'dinas_luar',
            ]);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $payload)
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->assertDatabaseHas('absensis', [
                'pegawai_id' => $pegawai->id,
                'status' => 'dinas_luar',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pegawai_can_submit_attendance_with_a_selected_shift(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        $pegawai->update(['jenis_pegawai' => 'operator']);
        $this->createOperatorShiftAssignment($pegawai, '2026-09-28', 'I');
        $this->createOperatorShiftMasterSchedule($pegawai, 1);
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $payload = array_merge($this->attendancePayload('masuk'), [
                'status' => 'shift_1',
            ]);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $payload)
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->assertDatabaseHas('absensis', [
                'pegawai_id' => $pegawai->id,
                'status' => 'shift_1',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_operator_attendance_uses_the_replaced_operator_shift(): void
    {
        [, $operatorAsli] = $this->createPegawai();
        $operatorAsli->update(['jenis_pegawai' => 'operator']);
        $penggantiUser = User::create([
            'name' => 'Operator Pengganti',
            'email' => 'operator.pengganti.absensi@example.test',
            'password' => bcrypt('password'),
            'role' => 'pegawai',
        ]);
        $operatorPengganti = Pegawai::create([
            'user_id' => $penggantiUser->id,
            'nama' => 'Operator Pengganti',
            'jenis_pegawai' => 'operator',
            'jabatan_id' => $operatorAsli->jabatan_id,
            'status' => 'aktif',
        ]);
        $jadwal = $this->createOperatorShiftAssignment($operatorAsli, '2026-09-28', 'II');
        PergantianOperator::create([
            'jadwal_operator_id' => $jadwal->id,
            'operator_asli_id' => $operatorAsli->id,
            'operator_pengganti_id' => $operatorPengganti->id,
            'dicatat_oleh' => $jadwal->atasan_id,
            'tanggal' => '2026-09-28',
            'shift_digantikan' => 'II',
            'alasan' => 'Operator asli berhalangan.',
        ]);
        $this->createOperatorShiftMasterSchedule($operatorPengganti, 2);
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $this->actingAs($penggantiUser)
                ->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('value="shift_2"', false)
                ->assertSee('Shift 2 (Operator)')
                ->assertDontSee('value="shift_1"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_shift_three_attendance_can_be_completed_after_midnight(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        $pegawai->update(['jenis_pegawai' => 'operator']);
        $this->createOperatorShiftAssignment($pegawai, '2026-09-28', 'III');
        $this->createOperatorShiftMasterSchedule($pegawai, 3, 'Senin', [
            'jam_masuk' => '23:00:00',
            'jam_pulang' => '07:00:00',
            'jam_buka_absen_masuk' => '22:00:00',
            'batas_absen_masuk' => '23:30:00',
            'jam_buka_absen_pulang' => '06:30:00',
            'jam_tutup_absen_pulang' => '08:00:00',
        ]);
        Carbon::setTestNow('2026-09-28 23:10:00');

        try {
            $payloadMasuk = array_merge($this->attendancePayload('masuk'), [
                'status' => 'shift_3',
            ]);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $payloadMasuk)
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->assertTrue(Absensi::query()
                ->where('pegawai_id', $pegawai->id)
                ->whereDate('tanggal', '2026-09-28')
                ->where('status', 'shift_3')
                ->where('jam_masuk', '23:10:00')
                ->exists());

            Carbon::setTestNow('2026-09-29 07:00:00');
            $this->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertViewHas('ringkasanAbsensiHariIni', ['label' => 'Sudah Absen Masuk', 'warna' => 'partial']);

            $this->actingAs($user)
                ->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('name="status" value="shift_3"', false)
                ->assertSee('Pulang');

            $payloadPulang = array_merge($this->attendancePayload('pulang'), [
                'status' => 'shift_3',
            ]);

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $payloadPulang)
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->assertTrue(Absensi::query()
                ->where('pegawai_id', $pegawai->id)
                ->whereDate('tanggal', '2026-09-28')
                ->where('status', 'shift_3')
                ->where('jam_pulang', '07:00:00')
                ->exists());

            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertViewHas('absensiMasukHariIni', true)
                ->assertViewHas('absensiPulangHariIni', true)
                ->assertViewHas('detailPresensiHariIni', [
                    'masuk' => ['tanggal' => '28 September 2026', 'jam' => '23:10:00 WIB'],
                    'pulang' => ['tanggal' => '29 September 2026', 'jam' => '07:00:00 WIB'],
                ]);

            $this->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertViewHas('ringkasanAbsensiHariIni', ['label' => 'Sudah Absen', 'warna' => 'complete']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_shows_wib_greeting_and_daily_attendance_progress(): void
    {
        [$user, $pegawai] = $this->createPegawai();
        $originalTimezone = date_default_timezone_get();
        date_default_timezone_set('UTC');
        Carbon::setTestNow(Carbon::create(2026, 9, 28, 0, 28, 35, 'UTC'));

        try {
            $this->actingAs($user)
                ->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertSee('Selamat Pagi, Pegawai Uji')
                ->assertSee('hero-status-pill--missing', false)
                ->assertSee('Belum Absen');

            $absensi = $pegawai->absensis()->create([
                'tanggal' => '2026-09-28',
                'jenis_presensi' => 'masuk',
                'jam_masuk' => '07:28:35',
                'status' => 'hadir',
                'sumber' => 'manual',
            ]);

            Carbon::setTestNow(Carbon::create(2026, 9, 28, 5, 0, 0, 'UTC'));
            $this->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertSee('Selamat Siang, Pegawai Uji')
                ->assertSee('hero-status-pill--partial', false)
                ->assertSee('Sudah Absen Pagi');

            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertViewHas('absensiMasukHariIni', true)
                ->assertViewHas('absensiPulangHariIni', false)
                ->assertSee('data-record-date="28 September 2026"', false)
                ->assertSee('data-record-time="07:28:35 WIB"', false);

            $absensi->update(['jenis_presensi' => 'pulang', 'jam_pulang' => '16:02:48']);

            Carbon::setTestNow(Carbon::create(2026, 9, 28, 9, 2, 48, 'UTC'));
            $this->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertSee('Selamat Sore, Pegawai Uji')
                ->assertSee('hero-status-pill--complete', false)
                ->assertViewHas('ringkasanAbsensiHariIni', ['label' => 'Sudah Absen', 'warna' => 'complete']);

            $this->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertViewHas('absensiMasukHariIni', true)
                ->assertViewHas('absensiPulangHariIni', true)
                ->assertSee('data-record-time="16:02:48 WIB"', false);

            Carbon::setTestNow(Carbon::create(2026, 9, 28, 12, 0, 0, 'UTC'));
            $this->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertSee('Selamat Malam, Pegawai Uji');

            $absensi->update(['jam_masuk' => null]);
            $this->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertViewHas('ringkasanAbsensiHariIni', ['label' => 'Sudah Absen Pulang', 'warna' => 'partial']);

            $absensi->update(['status' => 'izin']);
            $this->get(route('pegawai.dashboard'))
                ->assertOk()
                ->assertViewHas('ringkasanAbsensiHariIni', ['label' => 'Izin', 'warna' => 'neutral']);
        } finally {
            Carbon::setTestNow();
            date_default_timezone_set($originalTimezone);
        }
    }

    public function test_pegawai_can_submit_masuk_and_pulang_only_once_per_day(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createPegawai();
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('masuk'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->actingAs($user)
                ->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-completed="true"', false)
                ->assertSee('Sudah tercatat');

            $duplicateMasuk = $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('masuk'));
            $duplicateMasuk->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('attendance_warning')
                ->assertSessionHas('attendance_warning_type', 'masuk');

            $this->actingAs($user)
                ->get(route('pegawai.absensi.index'))
                ->assertOk()
                ->assertSee('data-show-on-load="true"', false)
                ->assertSee('Presensi Sudah Tercatat');

            $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('pulang'))
                ->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $duplicatePulang = $this->actingAs($user)
                ->post(route('pegawai.absensi.store'), $this->attendancePayload('pulang'));
            $duplicatePulang->assertRedirect(route('pegawai.absensi.index'))
                ->assertSessionHas('attendance_warning');

            $this->assertDatabaseHas('absensis', [
                'pegawai_id' => $pegawai->id,
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '08:00:00',
            ]);
            $this->assertCount(2, Storage::disk('public')->allFiles('absensi'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_atasan_can_open_dashboard_and_record_their_own_attendance(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->createAtasan();
        Carbon::setTestNow('2026-09-28 08:00:00');

        try {
            $this->actingAs($user)
                ->get(route('atasan.dashboard'))
                ->assertOk()
                ->assertSee('Presensi Atasan')
                ->assertSee(route('atasan.absensi-saya.index'), false)
                ->assertSee('Isi Absensi');

            $this->actingAs($user)
                ->get(route('atasan.absensi-saya.index'))
                ->assertOk()
                ->assertSee('Presensi Atasan')
                ->assertSee(route('atasan.absensi-saya.store'), false)
                ->assertDontSee('manual-atasan-page', false)
                ->assertSee('desktop-atasan-attendance', false)
                ->assertSee('Waktu Sistem Server')
                ->assertSee('Validasi Geolokasi GPS')
                ->assertSee('Foto Absensi')
                ->assertSee('manual-attendance-layout', false)
                ->assertDontSee('Tanggal Absensi')
                ->assertDontSee('manual-calendar-card', false);

            $this->actingAs($user)
                ->post(route('atasan.absensi-saya.store'), $this->attendancePayload('masuk'))
                ->assertRedirect(route('atasan.absensi-saya.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->actingAs($user)
                ->get(route('atasan.dashboard'))
                ->assertOk()
                ->assertSee('Isi Absensi Pulang')
                ->assertSee(route('atasan.absensi-saya.index'), false)
                ->assertDontSee('is-attendance-complete');

            $this->actingAs($user)
                ->post(route('atasan.absensi-saya.store'), $this->attendancePayload('pulang'))
                ->assertRedirect(route('atasan.absensi-saya.index'))
                ->assertSessionHas('success', 'Presensi berhasil disimpan.');

            $this->actingAs($user)
                ->get(route('atasan.absensi-saya.index'))
                ->assertOk()
                ->assertSee('is-today is-complete', false);

            $this->actingAs($user)
                ->get(route('atasan.dashboard'))
                ->assertOk()
                ->assertSee('Sudah Absensi')
                ->assertSee('is-attendance-complete')
                ->assertSee('Presensi masuk dan pulang hari ini sudah tercatat.')
                ->assertSee(route('atasan.absensi-saya.index'), false);

            $absensi = $pegawai->absensis()->firstOrFail();
            $this->actingAs($user)
                ->get(route('atasan.absensi-saya.show', $absensi))
                ->assertOk()
                ->assertSee('Detail Absensi')
                ->assertSee(route('atasan.dashboard'), false)
                ->assertSee(route('atasan.absensi-saya.index'), false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_atasan_attendance_uses_atasan_navigation_without_pegawai_items(): void
    {
        [$user] = $this->createAtasan();

        $this->actingAs($user)
            ->get(route('atasan.absensi-saya.index'))
            ->assertOk()
            ->assertSee('class="navbar navbar-sikinerja navbar-expand"', false)
            ->assertSee('id="sidebar"', false)
            ->assertSee('mobile-bottom-nav', false)
            ->assertSee('attendance-dashboard-page', false)
            ->assertDontSee('manual-atasan-page', false)
            ->assertSee(route('atasan.dashboard'), false)
            ->assertSee(route('atasan.laporan.index'), false)
            ->assertSee(route('atasan.absensi.index'), false)
            ->assertSee(route('atasan.pegawai.index'), false)
            ->assertSee(route('atasan.hasil-penilaian.index'), false)
            ->assertDontSee('pegawai-navigation', false)
            ->assertDontSee(route('pegawai.dashboard'), false)
            ->assertDontSee(route('pegawai.laporan-harian.create'), false)
            ->assertDontSee('id="pegawaiProfileTrigger"', false)
            ->assertDontSee('id="pegawaiNotificationTrigger"', false)
            ->assertDontSee('manual-calendar-card', false);
    }

    public function test_atasan_attendance_does_not_show_operator_shift_options(): void
    {
        [$user] = $this->createAtasan();

        $this->actingAs($user)
            ->get(route('atasan.absensi-saya.index'))
            ->assertOk()
            ->assertSee('Hadir (Bekerja Normal)')
            ->assertDontSee('Shift 1 (Operator)')
            ->assertDontSee('Shift 2 (Operator)')
            ->assertDontSee('Shift 3 (Operator)')
            ->assertDontSee('value="shift_1"', false)
            ->assertDontSee('value="shift_2"', false)
            ->assertDontSee('value="shift_3"', false);
    }

    public function test_kepala_bagian_attendance_does_not_show_operator_shift_options(): void
    {
        $divisi = Divisi::create(['nama_divisi' => 'Divisi Kepala Bagian']);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Kepala Bagian Uji',
            'grade' => 'Grade 2',
            'base_tukin' => 2500000,
        ]);
        $user = User::create([
            'name' => 'Kepala Bagian Uji',
            'email' => 'kepala.bagian.absensi@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'kepala_bagian',
        ]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Kepala Bagian Uji',
            'jabatan_id' => $jabatan->id,
            'tanggal_masuk' => '2020-01-01',
            'status' => 'aktif',
        ]);
        $this->createAttendanceSchedule();

        $this->actingAs($user)
            ->get(route('kepala_bagian.absensi-saya.index'))
            ->assertOk()
            ->assertSee('Hadir (Bekerja Normal)')
            ->assertDontSee('Shift 1 (Operator)')
            ->assertDontSee('Shift 2 (Operator)')
            ->assertDontSee('Shift 3 (Operator)')
            ->assertDontSee('value="shift_1"', false)
            ->assertDontSee('value="shift_2"', false)
            ->assertDontSee('value="shift_3"', false);
    }

    public function test_atasan_dashboard_marks_both_attendance_records_with_red_state(): void
    {
        [$user, $pegawai] = $this->createAtasan();
        Absensi::create([
            'pegawai_id' => $pegawai->id,
            'tanggal' => now()->toDateString(),
            'status' => 'hadir',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '16:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('atasan.dashboard'))
            ->assertOk()
            ->assertSee('is-attendance-complete', false)
            ->assertSee('Sudah Absensi')
            ->assertSee('Presensi masuk dan pulang hari ini sudah tercatat.')
            ->assertDontSee('Isi Absensi');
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

    private function createPegawai(string $lokasiKantor = Pegawai::LOKASI_KANTOR_KOLOM_UTAMA): array
    {
        $divisi = Divisi::create(['nama_divisi' => 'Divisi Uji']);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Pegawai Uji',
            'grade' => 'Grade 1',
            'base_tukin' => 1500000,
        ]);
        $user = User::create([
            'name' => 'Pegawai Uji',
            'email' => 'pegawai.absensi@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'pegawai',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Pegawai Uji',
            'jabatan_id' => $jabatan->id,
            'lokasi_kantor' => $lokasiKantor,
            'tanggal_masuk' => '2021-01-01',
            'status' => 'aktif',
        ]);
        $this->createAttendanceSchedule();

        return [$user, $pegawai];
    }

    private function createAtasan(): array
    {
        $divisi = Divisi::create(['nama_divisi' => 'Divisi Uji']);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Atasan Uji',
            'grade' => 'Grade 2',
            'base_tukin' => 2500000,
        ]);
        $user = User::create([
            'name' => 'Atasan Uji',
            'email' => 'atasan.absensi@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'atasan',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Atasan Uji',
            'jabatan_id' => $jabatan->id,
            'tanggal_masuk' => '2020-01-01',
            'status' => 'aktif',
        ]);
        $this->createAttendanceSchedule();

        return [$user, $pegawai];
    }

    private function createAttendanceSchedule(): void
    {
        MasterJamKerja::create([
            'hari' => 'Kerja',
            'jam_masuk' => '07:30:00',
            'jam_pulang' => '16:00:00',
            'toleransi_menit' => 15,
            'jam_buka_absen_masuk' => '00:00:00',
            'batas_absen_masuk' => '23:59:00',
            'jam_buka_absen_pulang' => '00:00:00',
            'jam_tutup_absen_pulang' => '23:59:00',
        ]);
    }

    private function createOperatorShiftAssignment(Pegawai $pegawai, string $date, string $shift): JadwalOperator
    {
        $tanggal = Carbon::parse($date);
        $atasanUser = User::create([
            'name' => 'Atasan Shift ' . $pegawai->id,
            'email' => 'atasan.shift.' . $pegawai->id . '@contoh.test',
            'password' => bcrypt('password'),
            'role' => 'atasan',
        ]);
        $atasan = Pegawai::create([
            'user_id' => $atasanUser->id,
            'nama' => 'Atasan Shift ' . $pegawai->id,
            'jabatan_id' => $pegawai->jabatan_id,
            'status' => 'aktif',
        ]);
        $jadwal = JadwalOperator::create([
            'atasan_id' => $atasan->id,
            'pegawai_id' => $pegawai->id,
            'lokasi_ipa' => 'bacang',
            'bulan' => $tanggal->month,
            'tahun' => $tanggal->year,
            'status' => 'published',
            'published_at' => now(),
            'jam_lembur' => 0,
        ]);
        JadwalOperatorDetail::create([
            'jadwal_operator_id' => $jadwal->id,
            'tanggal' => $date,
            'kode_shift' => $shift,
        ]);

        return $jadwal;
    }

    private function createOperatorShiftMasterSchedule(
        Pegawai $pegawai,
        int $shift,
        string $day = 'Kerja',
        array $overrides = []
    ): void {
        MasterJamKerja::create(array_merge([
            'jabatan_id' => $pegawai->jabatan_id,
            'hari' => $day,
            'jenis_jadwal' => 'shift',
            'nomor_shift' => $shift,
            'jam_masuk' => '07:30:00',
            'jam_pulang' => '16:00:00',
            'toleransi_menit' => 15,
            'jam_buka_absen_masuk' => '00:00:00',
            'batas_absen_masuk' => '23:59:00',
            'jam_buka_absen_pulang' => '00:00:00',
            'jam_tutup_absen_pulang' => '23:59:00',
        ], $overrides));
    }

    private function setAttendanceWindows(array $values): void
    {
        MasterJamKerja::where('hari', 'Kerja')->update($values);
    }
}
