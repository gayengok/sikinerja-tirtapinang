<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Jadwal Shift {{ $lokasi_label }}</title>
    <style>
        @page {
            size: A3 landscape;
            margin: 18px 20px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #263445;
            font-size: 8px;
            margin: 0;
        }

        .brand {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #16834e;
            margin-bottom: 12px;
        }

        .brand td {
            vertical-align: middle;
            padding: 5px 0 10px;
        }

        .brand .logo {
            width: 85px;
            text-align: left;
        }

        .brand img {
            width: 65px;
            height: auto;
        }

        .brand .company {
            text-align: center;
        }

        .brand strong {
            display: block;
            font-size: 11px;
            line-height: 1.5;
            color: #142b45;
        }

        .brand small {
            display: block;
            font-size: 7px;
            color: #64748b;
            margin-top: 4px;
            letter-spacing: 1px;
        }

        .heading {
            text-align: center;
            margin: 12px 0 14px;
        }

        .heading h1 {
            margin: 0;
            font-size: 16px;
            color: #176b43;
            letter-spacing: 1px;
        }

        .heading .period {
            display: inline-block;
            margin: 5px 0 0;
            padding: 4px 12px;
            background: #e8f4ec;
            color: #176b43;
            font-weight: bold;
            font-size: 8px;
        }

        .schedule {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .schedule th,
        .schedule td {
            border: 1px solid #cbd5df;
            text-align: center;
            padding: 5px 2px;
            vertical-align: middle;
        }

        .schedule thead th {
            background: #eaf0f5;
            color: #25384d;
            font-size: 6.5px;
            font-weight: bold;
            line-height: 1.4;
        }

        .schedule thead tr:first-child th {
            padding: 7px 2px;
        }

        .schedule .operator {
            width: 500px;
            text-align: left;
            padding-left: 7px;
        }

        .schedule tbody td {
            font-size: 7px;
            height: 27px;
        }

        .schedule tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .schedule .hours {
            width: 48px;
        }

        .schedule .code-I {
            background: #d9f0df;
            color: #176b36;
            font-weight: bold;
        }

        .schedule .code-II {
            background: #dceafa;
            color: #245a9a;
            font-weight: bold;
        }

        .schedule .code-III {
            background: #fce3d9;
            color: #a34826;
            font-weight: bold;
        }

        .schedule .code-L {
            background: #edf0f3;
            color: #64748b;
        }

        .schedule .weekend {
            background: #fff5e8;
        }

        .schedule .missing {
            background: #fff0bd !important;
            color: #895c00;
            font-weight: bold;
        }

        .schedule .empty {
            padding: 18px;
            text-align: center;
            color: #64748b;
        }

        .legend {
            margin-top: 12px;
            padding: 9px 10px;
            background: #f4f7f9;
            border: 1px solid #e2e8f0;
            font-size: 7px;
        }

        .legend strong {
            color: #263445;
        }

        .footer {
            margin-top: 18px;
            padding-top: 7px;
            border-top: 1px solid #dbe2e8;
            text-align: right;
            font-size: 7px;
            color: #64748b;
        }
    </style>
</head>

<body>

    <table class="brand">
        <tr>
            @if ($logo)
                <td class="logo">
                    <img src="{{ $logo }}" alt="Logo Tirta Pinang">
                </td>
            @endif

            <td class="company">
                <strong>PERUSAHAAN UMUM DAERAH AIR MINUM</strong>
                <strong>TIRTA PINANG KOTA PANGKALPINANG</strong>
                <small>JADWAL SHIFT PETUGAS OPERATOR</small>
            </td>

            @if ($logo)
                <td style="width: 85px"></td>
            @endif
        </tr>
    </table>

    <div class="heading">
        <h1>{{ strtoupper($lokasi_label) }}</h1>
        <p class="period">
            {{ strtoupper($nama_bulan) }} {{ $tahun }}
        </p>
    </div>

    <table class="schedule">
        <colgroup>
            <col style="width: 500px">
            @foreach ($days as $day)
                <col style="width: 25px">
            @endforeach
            <col style="width: 48px">
            <col style="width: 48px">
        </colgroup>
        <thead>
            <tr>
                <th class="operator" rowspan="2">
                    NAMA OPERATOR
                </th>

                @foreach ($days as $day)
                    <th>{{ $day['hari'] }}</th>
                @endforeach

                <th class="hours" rowspan="2">
                    JUMLAH<br>(JAM)
                </th>

                <th class="hours" rowspan="2">
                    LEMBUR<br>(JAM)
                </th>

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
                    <td class="operator">
                        {{ $schedule->pegawai->nama }}
                    </td>

                    @foreach ($days as $day)
                        @php
                            $details = $schedule->detailsByShiftDate
                                ->get($day['date'])
                                ?->sortBy('shift_ke');
                            $codes = $details?->pluck('kode_shift')->all() ?? [];
                            $code = $codes === [] ? 'L' : implode('/', $codes);
                            $primaryCode = $codes[0] ?? 'L';

                            $class = match ($primaryCode) {
                                'I' => 'code-I',
                                'II' => 'code-II',
                                'III' => 'code-III',
                                default => 'code-L',
                            };

                            $isWeekend = in_array($day['hari'], ['Sab', 'Min', 'Sabtu', 'Minggu'], true);

                            if ($isWeekend && $code === 'L') {
                                $class .= ' weekend';
                            }

                            if (in_array($day['date'], $summaries[$schedule->id]['konfigurasi_kurang'] ?? [], true)) {
                                $class .= ' missing';
                            }
                        @endphp

                        <td class="{{ $class }}">
                            {{ $code }}
                        </td>
                    @endforeach

                    <td>
                        {{ number_format($summaries[$schedule->id]['jam_kerja'] ?? 0, 2, ',', '.') }}
                    </td>

                    <td>
                        {{ number_format((float) $schedule->jam_lembur, 2, ',', '.') }}
                    </td>

                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($days) + 3 }}">
                        Belum ada jadwal pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="legend">
        <strong>KETERANGAN:</strong>
        <span style="color:#176b36">I = Shift 1</span> &nbsp; · &nbsp;
        <span style="color:#245a9a">II = Shift 2</span> &nbsp; · &nbsp;
        <span style="color:#a34826">III = Shift 3</span> &nbsp; · &nbsp;
        L = Libur &nbsp; · &nbsp;
        <span style="background:#fff0bd">Warna kuning = Master Jam Kerja belum tersedia.</span>
    </div>

    <div class="footer">
        Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }}
        · SIKINERJA Perumda Air Minum Tirta Pinang
    </div>

</body>

</html>
