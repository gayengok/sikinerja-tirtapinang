<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Absensi {{ $namaBulan }} {{ $tahun }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { margin: 0 0 5px; font-size: 18px; text-align: center; }
        .period { margin: 0 0 18px; color: #475569; text-align: center; }
        .summary { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .summary td { width: 25%; padding: 8px; border: 1px solid #cbd5e1; text-align: center; }
        .summary strong { display: block; margin-top: 4px; font-size: 15px; }
        .master-attendance-report__table { width: 100%; border-collapse: collapse; }
        .master-attendance-report__table th, .master-attendance-report__table td { padding: 7px; border: 1px solid #cbd5e1; text-align: left; }
        .master-attendance-report__table thead { display: table-header-group; }
        .master-attendance-report__table tfoot { display: table-row-group; }
        .master-attendance-report__table th { background: #e2e8f0; }
        .master-attendance-report__table td:first-child, .master-attendance-report__table td:nth-child(n+5) { text-align: center; }
        .master-attendance-report__table small { display: block; color: #64748b; }
        .master-attendance-report__empty { text-align: center !important; }
        .printed { margin-top: 18px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <h1>REKAPITULASI ABSENSI PEGAWAI</h1>
    <p class="period">Periode {{ $namaBulan }} {{ $tahun }} ({{ $tanggalMulai->format('d-m-Y') }} s/d {{ $tanggalSelesai->format('d-m-Y') }})</p>
    <table class="summary">
        <tr>
            <td>Hadir<strong>{{ $totalHadir }}</strong></td>
            <td>Terlambat<strong>{{ $totalTerlambat }}</strong></td>
            <td>Izin<strong>{{ $totalIzin }}</strong></td>
            <td>Tidak Hadir<strong>{{ $totalTidakHadir }}</strong></td>
        </tr>
    </table>
    @include('master.report.partials.rk_absensi_table')
    <p class="printed">Dicetak {{ $tanggalCetak->format('d-m-Y H:i') }}</p>
</body>
</html>
