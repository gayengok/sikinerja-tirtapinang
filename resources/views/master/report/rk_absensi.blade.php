@extends('layouts.app')

@section('title', 'Rekap Absensi')

@section('content')
    <main class="master-attendance-report">
        <header class="master-attendance-report__header">
            <div>
                <span class="master-attendance-report__eyebrow">LAPORAN KEPEGAWAIAN</span>
                <h1>Rekap Absensi</h1>
                <p>Ringkasan kehadiran pegawai berdasarkan periode bulanan.</p>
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
                    <input type="number" name="tahun" min="2000" max="{{ now()->year + 1 }}" value="{{ $tahun }}">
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
            <article class="master-attendance-report__stat">
                <span class="master-attendance-report__stat-icon is-present"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
                <div><small>Total Hadir</small><strong>{{ number_format($totalHadir, 0, ',', '.') }}</strong><span>hari</span></div>
            </article>
            <article class="master-attendance-report__stat">
                <span class="master-attendance-report__stat-icon is-late"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                <div><small>Total Terlambat</small><strong>{{ number_format($totalTerlambat, 0, ',', '.') }}</strong><span>hari</span></div>
            </article>
            <article class="master-attendance-report__stat">
                <span class="master-attendance-report__stat-icon is-permission"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></span>
                <div><small>Total Izin</small><strong>{{ number_format($totalIzin, 0, ',', '.') }}</strong><span>hari</span></div>
            </article>
            <article class="master-attendance-report__stat">
                <span class="master-attendance-report__stat-icon is-absent"><i class="fa-solid fa-user-xmark" aria-hidden="true"></i></span>
                <div><small>Total Tidak Hadir</small><strong>{{ number_format($totalTidakHadir, 0, ',', '.') }}</strong><span>hari</span></div>
            </article>
        </section>

        <section class="master-attendance-report__table-card">
            <div class="master-attendance-report__table-heading">
                <div>
                    <h2>Rincian per Pegawai</h2>
                    <p>Periode {{ $namaBulan }} {{ $tahun }} &middot; {{ $pegawais->count() }} pegawai</p>
                </div>
            </div>
            @include('master.report.partials.rk_absensi_table')
            <p class="master-attendance-report__note">
                Terlambat dihitung dari jam masuk setelah jam kerja dan toleransi. Tidak hadir meliputi status alpa/tidak hadir yang tercatat.
            </p>
        </section>
    </main>
@endsection

@push('styles')
    <link href="{{ asset('css/master/report-rk-absensi.css') }}?v={{ file_exists(public_path('css/master/report-rk-absensi.css')) ? filemtime(public_path('css/master/report-rk-absensi.css')) : '1' }}" rel="stylesheet">
@endpush