<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

class TeamDashboardMenu
{
    public static function canManageShift(?User $user): bool
    {
        $employee = $user?->role === 'atasan' ? $user->pegawai : null;

        return (bool) ($employee
            && $employee->status === 'aktif'
            && $employee->jabatan?->divisi_id
            && $employee->bawahans()
                ->where('status', 'aktif')
                ->where('jenis_pegawai', 'operator')
                ->whereHas('user', fn ($query) => $query->where('role', 'pegawai'))
                ->whereHas('jabatan', fn ($query) => $query->where('divisi_id', $employee->jabatan->divisi_id))
                ->exists());
    }

    private static function item(string $route, string $title, string $description, string $icon, array $parameters = [], ?string $active = null): array
    {
        return [
            'url' => route($route, $parameters),
            'title' => $title,
            'description' => $description,
            'icon' => $icon,
            'action' => 'Buka',
            'active' => $active ?? Str::beforeLast($route, '.').'.*',
        ];
    }

    public static function links(User $user): array
    {
        $role = $user->role;
        if (!in_array($role, ['atasan', 'kepala_bagian'], true)) {
            return [];
        }

        $items = [
            self::item($role.'.pegawai.index', 'Kelola Pegawai', 'Lihat dan kelola anggota tim Anda.', 'fa-users'),
            self::item($role.'.absensi.index', 'Kelola Absen Pegawai', 'Pantau dan verifikasi presensi tim Anda.', 'fa-calendar-check'),
            self::reports($role),
            self::item($role === 'atasan' ? 'atasan.hasil-penilaian.index' : 'kepala_bagian.penilaian-atasan.index',
                'Hasil Penilaian Pegawai', 'Lihat hasil penilaian kinerja tim Anda.', 'fa-chart-line'),
            self::item($role.'.persetujuan-cuti.index', 'Persetujuan Cuti Pegawai', 'Proses pengajuan cuti tim Anda.', 'fa-calendar-days'),
        ];

        if (self::canManageShift($user)) {
            $items[] = self::item('atasan.jadwal-shift.index', 'Atur Jadwal Shift', 'Atur jadwal shift operator dalam tim Anda.', 'fa-calendar-days');
        }

        if ($role === 'kepala_bagian') {
            $items[] = self::item('kepala_bagian.rekap-data.index', 'Rekap Data', 'Lihat rekap data tim Anda.', 'fa-table-list');
        }

        return $items;
    }

    private static function home(string $role): array
    {
        return self::item($role.'.dashboard', 'Beranda', '', 'fa-house', [], $role.'.dashboard');
    }

    private static function attendance(string $role): array
    {
        return self::item($role.'.absensi-saya.index', 'Presensi Anda', '', 'fa-calendar-day');
    }

    private static function dailyReport(string $role): array
    {
        return self::item($role.'.laporan-harian.create', 'Laporan Harian', '', 'fa-file-lines');
    }

    private static function reports(string $role): array
    {
        return self::item($role.'.laporan.index', 'Kelola Laporan Pegawai', 'Tinjau laporan harian tim Anda.', 'fa-file-circle-check',
            $role === 'kepala_bagian' ? ['status' => 'diajukan'] : []);
    }

    public static function sidebarLinks(User $user): array
    {
        $role = $user->role;
        if (!in_array($role, ['atasan', 'kepala_bagian'], true)) {
            return [];
        }

        return [
            self::home($role),
            self::attendance($role),
            self::dailyReport($role),
            ...self::links($user),
        ];
    }

    public static function mobileLinks(User $user): array
    {
        $role = $user->role;
        if (!in_array($role, ['atasan', 'kepala_bagian'], true)) {
            return [];
        }

        return [
            self::home($role),
            array_replace(self::attendance($role), ['title' => 'Presensi', 'label' => 'Presensi Anda']),
            array_replace(self::dailyReport($role), ['title' => 'Laporan Harian', 'compact' => 'Laporan']),
            array_replace(self::item($role.'.absensi.index', 'Absen Pegawai', '', 'fa-calendar-check'), ['compact' => 'Absen Tim']),
            array_replace(self::reports($role), ['title' => 'Laporan Pegawai', 'compact' => 'Laporan Tim']),
        ];
    }
}
