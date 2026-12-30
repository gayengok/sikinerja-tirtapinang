@extends('layouts.app')

@section('title', 'Rekap Absensi')

@section('content')
    @php
        $summaryItems = [
            ['Jumlah Pegawai Terlambat', $jumlahPegawaiTerlambat, 'fa-clock', 'is-late'],
            ['Tidak Absen Pagi', $jumlahPegawaiTidakAbsenPagi, 'fa-right-to-bracket', 'is-late'],
            ['Tidak Absen Pulang', $jumlahPegawaiTidakAbsenPulang, 'fa-right-from-bracket', 'is-late'],
            ['Tanpa Keterangan', $jumlahPegawaiTanpaKeterangan, 'fa-user-xmark', 'is-absent'],
            ['Sakit', $jumlahPegawaiSakit, 'fa-kit-medical', 'is-health'],
            ['Izin', $jumlahPegawaiIzin, 'fa-clipboard-check', 'is-permission'],
            ['Cuti', $jumlahPegawaiCuti, 'fa-calendar-days', 'is-leave'],
            ['Dinas Luar', $jumlahPegawaiDinasLuar, 'fa-plane', 'is-outside'],
        ];
    @endphp

    <main class="master-attendance-report">
        <header class="master-attendance-report__header">
            <div>
                <h1><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Rekap Absensi</h1>
                <p>Pantau rekap kehadiran pegawai berdasarkan periode bulanan.</p>
            </div>
            <span class="master-attendance-report__period">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> {{ $namaBulan }} {{ $tahun }}
            </span>
        </header>

        <section class="master-attendance-report__filter-card" aria-label="Filter periode dan ekspor laporan">
            <form method="GET" action="{{ route('master.report.rk-absensi') }}" class="master-attendance-report__filters">
                <label>
                    <span>Bulan</span>
                    <select name="bulan">
                        @foreach ([
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                        ] as $nomorBulan => $labelBulan)
                            <option value="{{ $nomorBulan }}" @selected($bulan === $nomorBulan)>{{ $labelBulan }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Tahun</span>
                    <select name="tahun" aria-label="Pilih tahun">
                        @foreach ($tahunOptions as $tahunPilihan)
                            <option value="{{ $tahunPilihan }}" @selected($tahun === $tahunPilihan)>{{ $tahunPilihan }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="master-attendance-report__button master-attendance-report__button--filter">
                    <i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan
                </button>
                <div class="master-attendance-report__exports">
                    <a class="master-attendance-report__button master-attendance-report__button--pdf"
                        href="{{ route('master.report.rk-absensi.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}">
                        <i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Cetak PDF
                    </a>
                    <a class="master-attendance-report__button master-attendance-report__button--excel"
                        href="{{ route('master.report.rk-absensi.excel', ['bulan' => $bulan, 'tahun' => $tahun]) }}">
                        <i class="fa-solid fa-file-excel" aria-hidden="true"></i> Ekspor Excel
                    </a>
                </div>
            </form>
        </section>

        <section class="master-attendance-report__summary" aria-label="Ringkasan absensi {{ $namaBulan }} {{ $tahun }}">
            @foreach ($summaryItems as [$label, $jumlah, $icon, $class])
                <article class="master-attendance-report__stat">
                    <span class="master-attendance-report__stat-icon {{ $class }}">
                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                    </span>
                    <div><small>{{ $label }}</small><strong>{{ number_format($jumlah, 0, ',', '.') }}</strong><span>pegawai</span></div>
                </article>
            @endforeach
        </section>

        <section class="master-attendance-report__table-card">
            <div class="master-attendance-report__table-heading">
                <div>
                    <h2>Absensi Pegawai</h2>
                    <p>Periode {{ $namaBulan }} {{ $tahun }} &middot; {{ $pegawais->count() }} pegawai</p>
                </div>
            </div>
            @include('master.report.partials.rk_absensi_table', ['webReport' => true])
            <p class="master-attendance-report__scroll-hint"><i class="fa-solid fa-arrows-left-right" aria-hidden="true"></i> Geser tabel untuk melihat seluruh kolom.</p>
        </section>
    </main>
@endsection

@push('styles')
    <link href="{{ asset('css/master/report-rk-absensi.css') }}?v={{ file_exists(public_path('css/master/report-rk-absensi.css')) ? md5_file(public_path('css/master/report-rk-absensi.css')) : now()->timestamp }}" rel="stylesheet">
@endpush
