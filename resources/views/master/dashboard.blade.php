@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
    @php
        $masterOverview = [
            [
                'label' => 'Divisi',
                'count' => $totalDivisi,
                'route' => 'master.divisi.index',
                'icon' => 'fa-sitemap',
                'tone' => 'blue',
            ],
            [
                'label' => 'Jabatan',
                'count' => $totalJabatan,
                'route' => 'master.jabatan.index',
                'icon' => 'fa-id-badge',
                'tone' => 'cyan',
            ],
            [
                'label' => 'Pegawai aktif',
                'count' => $totalPegawaiAktif,
                'route' => 'master.pegawai.index',
                'icon' => 'fa-users',
                'tone' => 'green',
            ],
            [
                'label' => 'Master KPI',
                'count' => $totalKpi,
                'route' => 'master.master-kpi.index',
                'icon' => 'fa-bullseye',
                'tone' => 'violet',
            ],
            [
                'label' => 'Kompetensi',
                'count' => $totalKompetensi,
                'route' => 'master.master-kompetensi.index',
                'icon' => 'fa-star',
                'tone' => 'orange',
            ],
            [
                'label' => 'Periode penilaian',
                'count' => $totalPeriode,
                'route' => 'master.periode-penilaian.index',
                'icon' => 'fa-calendar-days',
                'tone' => 'mint',
            ],
        ];
        $largestMasterCount = max(1, ...array_column($masterOverview, 'count'));
    @endphp

    <div class="master-dashboard-desktop">
        <header class="master-desktop-heading">
            <div>
                <span class="master-desktop-eyebrow">SIKINERJA / ADMIN</span>
                <h1>Dashboard</h1>
                <p>Ringkasan pengelolaan data Perumdam Tirta Pinang.</p>
            </div>
            <a href="{{ route('master.pegawai.index') }}" class="master-desktop-primary">
                <i class="fa-solid fa-users"></i> Kelola Pegawai
            </a>
        </header>

        <div class="master-desktop-greeting">
            <div>
                <span>PORTAL ADMINISTRATOR</span>
                <h2>Selamat datang, {{ auth()->user()->name }}</h2>
                <p>Perumdam Air Minum Tirta Pinang</p>
            </div>
            <div class="master-greeting-date"><i class="fa-regular fa-calendar"></i> {{ now()->translatedFormat('l, d F Y') }}
            </div>
        </div>

        <section class="master-desktop-stats" aria-label="Ringkasan dashboard">
            <article class="master-desktop-stat">
                <span class="master-desktop-stat-icon blue"><i class="fa-solid fa-sitemap"></i></span>
                <div><small>Total Divisi</small><strong>{{ $totalDivisi }}</strong><span>Data terdaftar</span></div>
                <i class="master-stat-watermark fa-solid fa-sitemap"></i>
            </article>
            <article class="master-desktop-stat">
                <span class="master-desktop-stat-icon cyan"><i class="fa-solid fa-id-badge"></i></span>
                <div><small>Total Jabatan</small><strong>{{ $totalJabatan }}</strong><span>Data terdaftar</span></div>
                <i class="master-stat-watermark fa-solid fa-id-badge"></i>
            </article>
            <article class="master-desktop-stat">
                <span class="master-desktop-stat-icon green"><i class="fa-solid fa-users"></i></span>
                <div><small>Pegawai Aktif</small><strong>{{ $totalPegawaiAktif }}</strong><span>Status aktif</span></div>
                <i class="master-stat-watermark fa-solid fa-users"></i>
            </article>
            <article class="master-desktop-stat">
                <span class="master-desktop-stat-icon orange"><i class="fa-solid fa-file-lines"></i></span>
                <div><small>Laporan Hari Ini</small><strong>{{ $laporanHariIni }}</strong><span>Berdasarkan tanggal
                        laporan</span></div>
                <i class="master-stat-watermark fa-solid fa-file-lines"></i>
            </article>
        </section>

        <section class="master-desktop-overview">
            <article class="master-desktop-panel master-data-overview">
                <div class="master-desktop-panel-heading">
                    <div>
                        <h2>Ringkasan Data Utama</h2>
                        <p>Jumlah data pada setiap kategori</p>
                    </div>
                    <i class="fa-solid fa-chart-column"></i>
                </div>
                <div class="master-chart-container">
                    <canvas id="masterOverviewChart" role="img" aria-label="Grafik batang jumlah data administrasi"></canvas>
                </div>
                <div class="master-chart-links" aria-label="Tautan pengelolaan kategori">
                    @foreach ($masterOverview as $item)
                        <a href="{{ route($item['route']) }}" class="master-chart-link">
                            <span class="master-desktop-stat-icon {{ $item['tone'] }}"><i class="fa-solid {{ $item['icon'] }}"></i></span>
                            <span>{{ $item['label'] }}</span>
                            <strong>{{ $item['count'] }}</strong>
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    @endforeach
                </div>
            </article>

            <article class="master-desktop-panel master-desktop-period">
                <div class="master-desktop-panel-heading">
                    <div>
                        <h2>Periode Penilaian</h2>
                        <p>Status periode saat ini</p>
                    </div>
                    <i class="fa-regular fa-calendar-check"></i>
                </div>
                @if ($periodeAktif)
                    <span class="master-period-status is-active"><i class="fa-solid fa-circle"></i> BERJALAN</span>
                    <h3>{{ $periodeAktif->nama_periode }}</h3>
                    <p class="master-period-dates">
                        <i class="fa-regular fa-calendar"></i>
                        {{ \Carbon\Carbon::parse($periodeAktif->tanggal_mulai)->translatedFormat('d F Y') }}
                        <span>sampai</span>
                        {{ \Carbon\Carbon::parse($periodeAktif->tanggal_selesai)->translatedFormat('d F Y') }}
                    </p>
                @else
                    <span class="master-period-status is-inactive"><i class="fa-solid fa-circle"></i> BELUM ADA</span>
                    <h3>Belum ada periode aktif</h3>
                    <p class="master-period-dates">Atur periode penilaian untuk memulai siklus evaluasi.</p>
                @endif
                <a href="{{ route('master.periode-penilaian.index') }}" class="master-period-link">
                    Kelola periode <i class="fa-solid fa-arrow-right"></i>
                </a>
            </article>
        </section>

        <section class="master-desktop-modules">
            <div class="master-desktop-panel-heading">
                <div>
                    <h2>Akses Pengelolaan Data</h2>
                    <p>Pilih modul untuk melihat atau mengelola data.</p>
                </div>
                <a href="{{ route('master.divisi.index') }}">Lihat semua <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="master-desktop-module-grid">
                <a href="{{ route('master.divisi.index') }}"><span class="blue"><i
                            class="fa-solid fa-sitemap"></i></span><strong>Divisi</strong><small>{{ $totalDivisi }}
                        data</small><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.jabatan.index') }}"><span class="cyan"><i
                            class="fa-solid fa-id-badge"></i></span><strong>Jabatan</strong><small>{{ $totalJabatan }}
                        data</small><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.pegawai.index') }}"><span class="green"><i
                            class="fa-solid fa-users"></i></span><strong>Pegawai</strong><small>{{ $totalPegawaiAktif }}
                        aktif</small><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.master-kpi.index') }}"><span class="violet"><i
                            class="fa-solid fa-bullseye"></i></span><strong>Master KPI</strong><small>{{ $totalKpi }}
                        indikator</small><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.master-kompetensi.index') }}"><span class="orange"><i
                            class="fa-solid fa-star"></i></span><strong>Kompetensi</strong><small>{{ $totalKompetensi }}
                        data</small><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.periode-penilaian.index') }}"><span class="mint"><i
                            class="fa-regular fa-calendar"></i></span><strong>Periode
                        Penilaian</strong><small>{{ $totalPeriode }} periode</small><i
                        class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.template-laporan.index') }}"><span class="teal"><i
                            class="fa-solid fa-file-lines"></i></span><strong>Template Laporan</strong><small>Kelola
                        template</small><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.jam-kerja.index') }}"><span class="blue"><i
                            class="fa-regular fa-clock"></i></span><strong>Jam Kerja</strong><small>Atur jadwal</small><i
                        class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="{{ route('master.jenis-potongan.index') }}"><span class="red"><i
                            class="fa-solid fa-scissors"></i></span><strong>Jenis Potongan</strong><small>Atur
                        presensi</small><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
            </div>
        </section>
    </div>

    <div class="master-dashboard-mobile">
        <div class="master-dashboard-page">
            <section class="master-welcome">
                <span><i class="fa-solid fa-shield-halved"></i> PORTAL UTAMA ADMINISTRATOR</span>
                <h1>Selamat Datang, {{ auth()->user()->name }}</h1>
                <p>Administrator SIKINERJA &mdash; Perumdam Air Minum Tirta Pinang</p>
            </section>

            <section class="master-stat-grid">
                <div><span class="master-stat-icon blue"><i
                            class="fa-solid fa-sitemap"></i></span><strong>{{ $totalDivisi }}</strong><small>Total
                        Divisi</small></div>
                <div><span class="master-stat-icon cyan"><i
                            class="fa-solid fa-id-badge"></i></span><strong>{{ $totalJabatan }}</strong><small>Total
                        Jabatan</small></div>
                <div><span class="master-stat-icon green"><i
                            class="fa-solid fa-users"></i></span><strong>{{ $totalPegawaiAktif }}</strong><small>Pegawai
                        Aktif</small></div>
                <div><span class="master-stat-icon mint"><i
                            class="fa-solid fa-file-lines"></i></span><strong>{{ $laporanHariIni }}</strong><small>Laporan
                        Hari
                        Ini</small></div>
            </section>

            <section class="master-period-card">
                <div class="master-card-heading"><span><i class="fa-regular fa-calendar-check"></i> Periode Penilaian
                        Aktif</span><b><i class="fa-solid fa-circle"></i>
                        {{ $periodeAktif ? 'BERJALAN' : 'BELUM ADA' }}</b>
                </div>
                @if ($periodeAktif)
                    <h2>{{ $periodeAktif->nama_periode }}</h2>
                    <p><i class="fa-regular fa-calendar"></i>
                        {{ \Carbon\Carbon::parse($periodeAktif->tanggal_mulai)->translatedFormat('d F Y') }} &ndash;
                        {{ \Carbon\Carbon::parse($periodeAktif->tanggal_selesai)->translatedFormat('d F Y') }}</p>
                @else
                    <h2>Belum ada periode aktif</h2>
                    <p>Silakan atur periode penilaian melalui menu Pengelolaan Data.</p>
                @endif
            </section>

            <div class="master-section-heading">
                <div>
                    <h2>Pengelolaan Data SIKINERJA</h2>
                    <p>Kelola struktur dan konfigurasi aplikasi</p>
                </div><a href="{{ route('master.divisi.index') }}"><i class="fa-solid fa-plus"></i> Tambah</a>
            </div>
            <div class="master-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search"
                    placeholder="Cari menu master data..."></div>
            <section class="master-menu-grid">
                <a href="{{ route('master.divisi.index') }}"><span class="blue"><i
                            class="fa-solid fa-sitemap"></i></span><strong>Divisi</strong><small>{{ $totalDivisi }}
                        data</small></a>
                <a href="{{ route('master.jabatan.index') }}"><span class="cyan"><i
                            class="fa-solid fa-id-badge"></i></span><strong>Jabatan</strong><small>{{ $totalJabatan }}
                        data</small></a>
                <a href="{{ route('master.pegawai.index') }}"><span class="green"><i
                            class="fa-solid fa-users"></i></span><strong>Pegawai</strong><small>{{ $totalPegawaiAktif }}
                        aktif</small></a>
                <a href="{{ route('master.master-kpi.index') }}"><span class="violet"><i
                            class="fa-solid fa-bullseye"></i></span><strong>Master KPI</strong><small>{{ $totalKpi }}
                        indikator</small></a>
                <a href="{{ route('master.master-kompetensi.index') }}"><span class="orange"><i
                            class="fa-solid fa-star"></i></span><strong>Kompetensi</strong><small>{{ $totalKompetensi }}
                        data</small></a>
                <a href="{{ route('master.periode-penilaian.index') }}"><span class="mint"><i
                            class="fa-regular fa-calendar"></i></span><strong>Periode</strong><small>{{ $totalPeriode }}
                        periode</small></a>
                <a href="{{ route('master.jam-kerja.index') }}"><span class="teal"><i
                            class="fa-regular fa-clock"></i></span><strong>Jam Kerja</strong><small>Atur jadwal</small></a>
                <a href="{{ route('master.jenis-potongan.index') }}"><span class="red"><i
                            class="fa-solid fa-scissors"></i></span><strong>Potongan</strong><small>Atur
                        presensi</small></a>
            </section>
            <div class="master-dashboard-note"><i class="fa-solid fa-circle-info"></i><span>Gunakan menu di atas untuk
                    mengelola
                    data utama dan konfigurasi SIKINERJA.</span></div>

        </div>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/dashboard-page.css') }}?v={{ file_exists(public_path('css/master/dashboard-page.css')) ? filemtime(public_path('css/master/dashboard-page.css')) : now()->timestamp }}">
@endpush





@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/dashboard-unified.css') }}?v={{ file_exists(public_path('css/master/dashboard-unified.css')) ? filemtime(public_path('css/master/dashboard-unified.css')) : now()->timestamp }}">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('masterOverviewChart');
            if (!canvas || typeof Chart === 'undefined') return;

            const items = @json($masterOverview);
            const labels = items.map(item => item.label);
            const counts = items.map(item => Number(item.count) || 0);
            const colors = ['#087db5', '#159ec3', '#149b80', '#7972cf', '#e6a23c', '#38a89a'];

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Jumlah data',
                        data: counts,
                        backgroundColor: colors,
                        hoverBackgroundColor: colors,
                        borderRadius: 8,
                        borderSkipped: false,
                        maxBarThickness: 24
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: context => 'Jumlah: ' + context.parsed.x
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { precision: 0, color: '#718399' },
                            grid: { color: '#edf2f7' },
                            border: { display: false }
                        },
                        y: {
                            ticks: { color: '#334155', font: { family: 'Inter', size: 12, weight: '600' } },
                            grid: { display: false },
                            border: { display: false }
                        }
                    }
                }
            });
        });
    </script>
@endpush
