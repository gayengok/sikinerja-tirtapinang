<?php

namespace App\Services;

use App\Models\Pegawai;

class PegawaiNotificationService
{
    public function send(
        Pegawai $pegawai,
        string $jenis,
        string $judul,
        string $pesan,
        string $url
    ): void {
        $user = $pegawai->user;

        if (!$user) return;
        if ($user->role === 'pegawai') {
            $notification = $user->pegawaiNotifications()->create([
                'jenis' => $jenis, 'judul' => $judul, 'pesan' => $pesan, 'url' => $url,
            ]);
        }
        if (!WebPushService::configured() || ($jenis === 'absensi' && $judul === 'Absensi terverifikasi')) return;
        if ($judul === 'Izin lembur aktif' && WebPushService::personalAttendanceEligible($user)) {
            $url = route(WebPushService::attendanceRoute($user).'.index', [], false);
        }
        if ($jenis === 'laporan') {
            parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
            $url = route($user->role.'.laporan-harian.create', array_intersect_key($query, ['tanggal'=>true]), false);
        }
        $kind = $jenis === 'laporan' ? 'report' : 'information';
        $event = isset($notification) ? 'pegawai-notification:'.$notification->id
            : 'account-notification:'.hash('sha256',$jenis.'|'.$judul.'|'.$pesan.'|'.now()->format('Y-m-d H:i'));
        app(WebPushService::class)->enqueue($user,$event,$kind,now('Asia/Jakarta')->toDateString(),$judul,$pesan,$url,now()->addDay());
    }
}
