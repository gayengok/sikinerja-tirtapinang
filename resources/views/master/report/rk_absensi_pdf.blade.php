<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Absensi {{ $namaBulan }} {{ $tahun }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 7px; }
        .brand { width: 100%; margin-bottom: 8px; border-bottom: 2px solid #008b55; border-collapse: collapse; }
        .brand-logo { width: 90px; padding: 3px 12px 8px 0; vertical-align: middle; }
        .brand-logo img { width: 78px; height: 45px; }
        .brand-name { padding: 0 20px 8px 0; text-align: center; vertical-align: middle; }
        .brand-name strong, .brand-name span { display: block; }
        .brand-name .organization { color: #008b55; font-size: 8px; }
        .brand-name .organization-name { margin-top: 5px; color: #111827; font-size: 12px; }
        .brand-name .report-label { margin: 5px auto 0; padding: 3px 10px; border: 1px solid #d5e5d7; border-radius: 12px; background: #edf5ee; color: #176b44; font-size: 6px; }
        .report-heading { margin: 10px 0 8px; }
        .report-heading h1 { margin: 0 0 3px; font-size: 10px; }
        .period { margin: 0; color: #475569; font-size: 7px; }
        .master-attendance-report__table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .master-attendance-report__table th, .master-attendance-report__table td { padding: 4px 3px; border: 1px solid #6b7280; text-align: center; vertical-align: middle; }
        .master-attendance-report__table th { background: #e5e7eb; font-size: 6px; }
        .master-attendance-report__table td:nth-child(2) { text-align: left; }
        .master-attendance-report__table thead { display: table-header-group; }
        .master-attendance-report__table tfoot { display: table-row-group; }
        .master-attendance-report__table tbody tr { page-break-inside: avoid; }
        .master-attendance-report__table tfoot th { background: #e5e7eb; }
        .master-attendance-report__empty { text-align: center !important; }
        .printed { margin-top: 10px; text-align: right; color: #475569; }
    </style>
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
    <p class="printed">Dicetak {{ $tanggalCetak->format('d-m-Y H:i') }}</p>
</body>
</html>
