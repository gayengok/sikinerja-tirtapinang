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
            <td class="brand-report">
                <strong class="report-title">LAPORAN ABSENSI KARYAWAN</strong>
                <span>PERUMDA AIR MINUM TIRTA PINANG KOTA PANGKAL PINANG</span>
                <span>BULAN : {{ strtoupper($namaBulan) }} {{ $tahun }}</span>
            </td>
            <td class="brand-spacer"></td>
        </tr>
    </table>

    @include('master.report.partials.rk_absensi_table')
    @include('master.report.partials.rk_absensi_approval')
    <p class="printed">Dicetak {{ $tanggalCetak->format('d-m-Y H:i') }}</p>
</body>
</html>
