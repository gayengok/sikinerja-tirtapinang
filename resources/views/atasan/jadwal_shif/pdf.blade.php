<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jadwal Shift {{ $lokasi_label }}</title>
    <style>
        @page { margin: 18px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 8px; }
        .brand { width: 100%; border-bottom: 2px solid #19734a; padding-bottom: 8px; margin-bottom: 8px; }
        .brand td { vertical-align: middle; text-align: center; }
        .brand img { width: 62px; height: auto; }
        .brand strong { display: block; font-size: 12px; }
        .brand small { display: block; color: #526170; margin-top: 3px; }
        h1 { margin: 8px 0 2px; text-align: center; font-size: 14px; }
        .period { margin: 0 0 10px; text-align: center; font-weight: bold; color: #405166; }
        table.schedule { border-collapse: collapse; width: 100%; table-layout: fixed; }
        .schedule th, .schedule td { border: 1px solid #7d8791; padding: 3px 1px; text-align: center; }
        .schedule thead th { background: #e4edf2; font-size: 7px; }
        .schedule .operator { width: 130px; text-align: left; padding-left: 5px; }
        .schedule .hours { width: 45px; }
        .schedule .code-I { background: #d7eddf; }
        .schedule .code-II { background: #dceafa; }
        .schedule .code-III { background: #f9ded4; }
        .schedule .code-L { background: #e8eaed; }
        .schedule .missing { background: #fff0c2; }
        .legend { margin-top: 8px; font-size: 8px; }
        .footer { margin-top: 18px; text-align: right; color: #526170; }
        .empty { padding: 20px; text-align: center; color: #526170; }
    </style>
</head>
<body>
    <table class="brand">
        <tr>
            @if ($logo)
                <td style="width: 80px"><img src="{{ $logo }}" alt="Logo Tirta Pinang"></td>
            @endif
            <td>
                <strong>PERUSAHAAN UMUM DAERAH AIR MINUM</strong>
                <strong>TIRTA PINANG KOTA PANGKALPINANG</strong>
                <small>JADWAL SHIFT PETUGAS OPERATOR</small>
            </td>
        </tr>
    </table>
    <h1>{{ strtoupper($lokasi_label) }}</h1>
    <p class="period">{{ strtoupper($nama_bulan) }} {{ $tahun }}</p>

    <table class="schedule">
        <thead>
            <tr>
                <th class="operator" rowspan="2">NAMA OPERATOR</th>
                @foreach ($days as $day)
                    <th>{{ $day['hari'] }}</th>
                @endforeach
                <th class="hours" rowspan="2">JUMLAH<br>(JAM)</th>
                <th class="hours" rowspan="2">LEMBUR<br>(JAM)</th>
                <th class="hours" rowspan="2">STATUS</th>
            </tr>
            <tr>
                @foreach ($days as $day)
                    <th>{{ $day['tanggal'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($schedules as $schedule)
                <tr>
                    <td class="operator">{{ $schedule->pegawai->nama }}</td>
                    @foreach ($days as $day)
                        @php
                            $detail = $schedule->detailsByDate->get($day['date']);
                            $code = $detail?->kode_shift ?? 'L';
                            $class = match ($code) {
                                'I' => 'code-I',
                                'II' => 'code-II',
                                'III' => 'code-III',
                                default => 'code-L',
                            };
                            if (in_array($day['date'], $summaries[$schedule->id]['konfigurasi_kurang'] ?? [], true)) {
                                $class .= ' missing';
                            }
                        @endphp
                        <td class="{{ $class }}">{{ $code }}</td>
                    @endforeach
                    <td>{{ number_format($summaries[$schedule->id]['jam_kerja'] ?? 0, 2, ',', '.') }}</td>
                    <td>{{ number_format((float) $schedule->jam_lembur, 2, ',', '.') }}</td>
                    <td>{{ $status_labels[$schedule->status] ?? $schedule->status }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="{{ count($days) + 4 }}">Belum ada jadwal pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="legend"><strong>Keterangan:</strong> I = Shift 1 · II = Shift 2 · III = Shift 3 · L = Libur. Sel berwarna kuning menandakan Master Jam Kerja belum tersedia.</p>
    <p class="footer">Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }} · SIKINERJA Perumda Air Minum Tirta Pinang</p>
</body>
</html>
