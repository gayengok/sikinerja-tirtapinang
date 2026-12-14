<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Absensi {{ $namaBulan }} {{ $tahun }}</title>
    <link rel="stylesheet" href="{{ public_path('css/master/report/rk_absensi_pdf.css') }}">
</head>
<body>
    <table class="brand">
        <tr>
            <td class="brand-logo"><img src="{{ $logo }}" alt="Logo Tirta Pinang"></td>
            <td class="brand-name">
                <strong class="organization">PERUMDA AIR MINUM</strong>
                <strong class="organization-name">TIRTA PINANG KOTA PANGKAL PINANG</strong>
                <span class="report-label">LAPORAN ABSENSI KARYAWAN</span>
            </td>
        </tr>
    </table>
    <header class="report-heading">
        <h1>REKAP ABSENSI KARYAWAN</h1>
        <p class="period">
            Rekapitulasi keterlambatan dan ketidakhadiran pegawai. Periode: {{ strtoupper($namaBulan) }} {{ $tahun }}
        </p>
    </header>

    @include('master.report.partials.rk_absensi_table')
    @include('master.report.partials.rk_absensi_approval')
    <p class="printed">Dicetak {{ $tanggalCetak->format('d-m-Y H:i') }}</p>
</body>
</html>
