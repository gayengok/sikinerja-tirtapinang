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
                <span class="master-attendance-report__eyebrow">LAPORAN ABSENSI KARYAWAN</span>
                <h1>Rekap Absensi</h1>
                <p>{{ $namaBulan }} {{ $tahun }}</p>
            </div>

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
                <a class="master-attendance-report__button master-attendance-report__button--pdf"
                    href="{{ route('master.report.rk-absensi.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}">
                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i> PDF
                </a>
                <a class="master-attendance-report__button master-attendance-report__button--excel"
                    href="{{ route('master.report.rk-absensi.excel', ['bulan' => $bulan, 'tahun' => $tahun]) }}">
                    <i class="fa-solid fa-file-excel" aria-hidden="true"></i> Excel
                </a>
            </form>
        </header>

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
                    <h2>Absensi Karyawan</h2>
                    <p>Periode {{ $namaBulan }} {{ $tahun }} &middot; {{ $pegawais->count() }} pegawai</p>
                </div>
            </div>
            @include('master.report.partials.rk_absensi_table')
        </section>
    </main>
@endsection

@push('styles')
    <link href="{{ asset('css/master/report-rk-absensi.css') }}?v={{ file_exists(public_path('css/master/report-rk-absensi.css')) ? filemtime(public_path('css/master/report-rk-absensi.css')) : now()->timestamp }}" rel="stylesheet">
@endpush