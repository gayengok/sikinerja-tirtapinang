@php
    $statusLaporanKepalaBagian = $laporanKepalaBagianHariIni?->status;
    $laporanKepalaBagianLabel = match ($statusLaporanKepalaBagian) {
        'draft' => 'Lanjutkan Laporan',
        'diajukan' => 'Laporan Terkirim',
        'disetujui', 'diverifikasi' => 'Sudah Diverifikasi',
        'ditolak' => 'Perbaiki Laporan',
        default => 'Buat Laporan',
    };
    $laporanKepalaBagianDescription = match ($statusLaporanKepalaBagian) {
        'draft' => 'Draf laporan belum dikirim. Lanjutkan pengisian untuk mengajukannya.',
        'diajukan' => 'Laporan sudah dikirim dan sedang menunggu verifikasi.',
        'disetujui', 'diverifikasi' => 'Laporan sudah diverifikasi dan disetujui.',
        'ditolak' => 'Laporan perlu diperbaiki sebelum dikirim kembali.',
        default => 'Isi dan ajukan laporan kegiatan harian Anda.',
    };
    $laporanKepalaBagianUrl = in_array($statusLaporanKepalaBagian, ['draft', 'ditolak'], true)
        ? route('kepala_bagian.laporan-harian.edit', $laporanKepalaBagianHariIni)
        : route('kepala_bagian.laporan-harian.create');

    $absensiKepalaBagianLengkap = filled($absensiKepalaBagianHariIni?->jam_masuk)
        && filled($absensiKepalaBagianHariIni?->jam_pulang);
    $absensiKepalaBagianLabel = $absensiKepalaBagianLengkap
        ? ($absensiKepalaBagianHariIni?->status_verifikasi === 'terverifikasi'
            ? 'Sudah Diverifikasi'
            : 'Absensi Lengkap')
        : (filled($absensiKepalaBagianHariIni?->jam_masuk)
            ? 'Isi Absensi Pulang'
            : 'Isi Absensi');
    $absensiKepalaBagianDescription = $absensiKepalaBagianLengkap
        ? ($absensiKepalaBagianHariIni?->status_verifikasi === 'terverifikasi'
            ? 'Absensi harian sudah diverifikasi Direktur.'
            : 'Presensi masuk dan pulang hari ini sudah tercatat.')
        : (filled($absensiKepalaBagianHariIni?->jam_masuk)
            ? 'Presensi masuk tercatat. Lengkapi dengan presensi pulang.'
            : 'Catat kehadiran harian Anda dengan verifikasi lokasi dan foto.');
    $activities = [
        ['url' => route('kepala_bagian.absensi-saya.index'), 'title' => 'Presensi Anda', 'description' => $absensiKepalaBagianDescription,
            'icon' => 'fa-calendar-check', 'action' => $absensiKepalaBagianLabel,
            'state' => $absensiKepalaBagianLengkap ? 'attendance-complete' : ''],
        ['url' => $laporanKepalaBagianUrl, 'title' => 'Laporan Harian', 'description' => $laporanKepalaBagianDescription,
            'icon' => 'fa-file-lines', 'action' => $laporanKepalaBagianLabel,
            'state' => match ($statusLaporanKepalaBagian) {
                'diajukan', 'disetujui', 'diverifikasi' => 'report-submitted', 'ditolak' => 'report-rejected', default => '',
            }],
    ];
@endphp

@include('components.team-dashboard-shortcuts', ['activities' => $activities])
