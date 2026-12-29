<?php
namespace App\Services;

use App\Models\User;

class NotificationPolicy
{
    public const ROLES = ['pegawai','atasan','kepala_bagian','direktur','master'];
    public const TYPES = [
        'masuk'=>'Pengingat masuk', 'pulang'=>'Pengingat pulang', 'attendance_closed'=>'Penutupan presensi',
        'personal_punch'=>'Apresiasi presensi', 'verified'=>'Verifikasi absensi',
        'team_attendance'=>'Presensi bawahan', 'review_reminder'=>'Pengingat verifikasi',
        'team_missing'=>'Bawahan belum absen', 'operator_shift'=>'Jadwal operator',
        'weather'=>'Cuaca', 'information'=>'Informasi aktivitas',
        'motivation'=>'Motivasi harian', 'leave_event'=>'Pengajuan dan persetujuan cuti',
        'leave_daily'=>'Ucapan cuti', 'overtime'=>'Motivasi lembur',
        'holiday'=>'Libur dan kembali bekerja', 'birthday'=>'Ulang tahun',
        'report'=>'Laporan harian', 'assessment'=>'KPI dan Tukin', 'announcement'=>'Pengumuman',
    ];
    public const TIMES = [
        'motivation'=>['06:00','12:00','15:30'], 'leave_daily'=>['07:00'],
        'holiday'=>['07:00','17:00'], 'birthday'=>['08:00'], 'report'=>['16:00'],
        'weather'=>['06:05','12:05','15:35'],
    ];
    // All supported categories run automatically; device consent and recipient
    // eligibility are still enforced by WebPushService and the event producers.
    public function allows(User $user, string $kind): bool
    {
        return in_array($user->role, self::ROLES, true);
    }

    public function times(string $kind): array
    {
        return self::TIMES[$kind] ?? [];
    }

    public function message(string $kind, array $defaults): string
    {
        return $defaults[array_rand($defaults)];
    }
}
