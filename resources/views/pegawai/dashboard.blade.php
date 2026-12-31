@extends('layouts.apps')

@section('title', 'Dashboard Saya')

@php
    $user = auth()->user();
    $pegawaiName = $user?->name ?? 'Pegawai Demo';
    $periodeNama = $periodeAktif?->nama_periode ?? 'Belum ada periode penilaian';

    $labelAbsen = $ringkasanAbsensiHariIni['label'];
    $warnaAbsen = $ringkasanAbsensiHariIni['warna'];

    $jumlahKehadiran = max(0, (int) ($jumlahKehadiranBulanIni ?? 0));
    $jumlahLaporan = max(0, (int) ($jumlahLaporanBulanIni ?? 0));

    $persentaseAbsensi = $totalHariKerja > 0
        ? round(min(100, $jumlahKehadiran / $totalHariKerja * 100), 2)
        : 0;

    $persentaseLaporan = $totalHariKerja > 0
        ? round(min(100, $jumlahLaporan / $totalHariKerja * 100), 2)
        : 0;

    $nilaiAkhir = $hasilTerakhir
        ? max(0, min(110, (float) ($hasilTerakhir->nilai_akhir ?? 0)))
        : 0;

    $skorKpiTerakhir = $hasilTerakhir
        ? max(0, min(110, (float) ($hasilTerakhir->rata_skor_kpi ?? 0)))
        : 0;

@endphp

@section('content')
<div class="pegawai-dashboard-shell">

    <section class="pegawai-hero-panel live-weather-hero" data-live-weather data-weather-account="{{ auth()->id() }}" data-weather-push-url="{{ route('web-push.weather-location', [], false) }}" data-weather-csrf="{{ csrf_token() }}">
        @include('components.live-weather-scene')
        <div class="hero-topline">
            <span class="hero-chip">
                Tahun Buku {{ now()->year }}
            </span>
            <span class="hero-chip" data-weather-reading>Memuat cuaca...</span>
        </div>

        <div class="weather-office"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <span data-weather-location>Menunggu lokasi GPS</span></div>

        <h1><span data-weather-greeting>{{ ucwords($greeting) }}</span>, {{ $pegawaiName }}</h1>

        <p>
            <span data-weather-message>Tetap semangat beraktivitas.</span>
        </p>

        <div class="hero-bottom-row">
            <span class="hero-status-label">Absensi Hari Ini:</span>

            <span class="hero-status-pill hero-status-pill--{{ $warnaAbsen }}">
                <i class="{{ $warnaAbsen === 'complete' ? 'fa-solid fa-circle-check' : ($warnaAbsen === 'partial' ? 'fa-solid fa-check' : 'fa-regular fa-clock') }}" aria-hidden="true"></i>
                <span>{{ $labelAbsen }}</span>
            </span>
            @if ($tanggalAbsensiAktif && $tanggalAbsensiAktif !== $tanggalHariIni)
                <span class="hero-status-label">Shift {{ \Carbon\Carbon::parse($tanggalAbsensiAktif)->locale('id')->translatedFormat('d F Y') }}</span>
            @endif
        </div>
    </section>

    <div class="pegawai-dashboard-content">

        <section class="pegawai-summary-panel">
            <div class="summary-header">
                <div>
                    <h3>Ringkasan Aktivitas</h3>
                    <p>Monitoring aktivitas pegawai bulan berjalan</p>
                </div>
            </div>

            <div class="summary-visual-card">
                <div class="summary-card-topbar">
                    <span class="summary-month">
                        <i class="fa-regular fa-calendar"></i>
                        {{ now()->translatedFormat('F Y') }}
                    </span>
                </div>

                <div class="activity-chart-grid" id="activityChartCarousel">

                    <article class="activity-gauge-card gauge-attendance">
                        <div class="gauge-card-heading">
                            <span class="gauge-card-icon">
                                <i class="fa-solid fa-calendar-check"></i>
                            </span>

                            <div>
                                <h4>Absensi Bulanan</h4>
                                <p>Persentase kehadiran</p>
                            </div>
                        </div>

                        <div
                            class="gauge-chart"
                            role="img"
                            aria-label="Absensi {{ number_format($persentaseAbsensi, 2, ',', '.') }} persen"
                        >
                            <svg viewBox="0 0 240 190" aria-hidden="true">
                                <path
                                    class="gauge-track"
                                    d="M 25 155 A 95 95 0 1 1 215 155"
                                    pathLength="100"
                                />

                                <path
                                    class="gauge-progress"
                                    d="M 25 155 A 95 95 0 1 1 215 155"
                                    pathLength="100"
                                    stroke-dasharray="{{ $persentaseAbsensi }} 100"
                                />
                            </svg>

                            <div class="gauge-chart-value">
                                <strong>{{ number_format($persentaseAbsensi, 2, ',', '.') }}%</strong>
                                <span>{{ $jumlahKehadiran }} dari {{ $totalHariKerja }} hari</span>
                            </div>
                        </div>

                        <div class="gauge-card-footer">
                            <div>
                                <span>Hari Hadir</span>
                                <strong>{{ $jumlahKehadiran }} Hari</strong>
                            </div>

                            <div>
                                <span>Target Bulanan</span>
                                <strong>{{ $totalHariKerja }} Hari Kerja</strong>
                            </div>
                        </div>
                    </article>

                    <article class="activity-gauge-card gauge-report">
                        <div class="gauge-card-heading">
                            <span class="gauge-card-icon">
                                <i class="fa-solid fa-file-circle-check"></i>
                            </span>

                            <div>
                                <h4>Laporan Harian</h4>
                                <p>Persentase laporan bulanan</p>
                            </div>
                        </div>

                        <div
                            class="gauge-chart"
                            role="img"
                            aria-label="Laporan harian {{ number_format($persentaseLaporan, 2, ',', '.') }} persen"
                        >
                            <svg viewBox="0 0 240 190" aria-hidden="true">
                                <path
                                    class="gauge-track"
                                    d="M 25 155 A 95 95 0 1 1 215 155"
                                    pathLength="100"
                                />

                                <path
                                    class="gauge-progress"
                                    d="M 25 155 A 95 95 0 1 1 215 155"
                                    pathLength="100"
                                    stroke-dasharray="{{ $persentaseLaporan }} 100"
                                />
                            </svg>

                            <div class="gauge-chart-value">
                                <strong>{{ number_format($persentaseLaporan, 2, ',', '.') }}%</strong>
                                <span>{{ $jumlahLaporan }} dari {{ $totalHariKerja }} hari</span>
                            </div>
                        </div>

                        <div class="gauge-card-footer">
                            <div>
                                <span>Laporan Dibuat</span>
                                <strong>{{ $jumlahLaporan }} Laporan</strong>
                            </div>

                            <div>
                                <span>Target Bulanan</span>
                                <strong>{{ $totalHariKerja }} Hari Kerja</strong>
                            </div>
                        </div>
                    </article>

                </div>

                <div class="activity-carousel-pagination" aria-label="Navigasi grafik">
                    <button
                        type="button"
                        class="activity-carousel-dot is-active"
                        aria-label="Tampilkan grafik Absensi Bulanan"
                        aria-current="true"
                    ></button>

                    <button
                        type="button"
                        class="activity-carousel-dot"
                        aria-label="Tampilkan grafik Laporan Harian"
                    ></button>
                </div>

                <div class="summary-workday-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>
                        Target dihitung berdasarkan hari Senin–Jumat pada bulan
                        {{ now()->translatedFormat('F Y') }}.
                    </span>
                </div>
            </div>
        </section>

        <div class="pegawai-dashboard-right">

            <section class="pegawai-period-panel">
                <div class="period-header-row">
                    <div class="panel-title-wrap">
                        <span class="panel-icon">
                            <i class="fa-regular fa-clipboard"></i>
                        </span>
                        <h3>Periode Penilaian Aktif</h3>
                    </div>

                    <span class="period-running-badge">
                        {{ $periodeStatusLabel ?? 'Belum Aktif' }}
                    </span>
                </div>

                <h2>{{ $periodeNama }}</h2>

                <div class="period-date-range">
                    <i class="fa-regular fa-calendar"></i>

                    @if (($periodeMulai ?? null) && ($periodeSelesai ?? null))
                        <span>
                            {{ $periodeMulai->translatedFormat('d F Y') }}
                            &ndash;
                            {{ $periodeSelesai->translatedFormat('d F Y') }}
                        </span>
                    @else
                        <span>Tanggal periode belum tersedia</span>
                    @endif
                </div>

                <div class="progress-track">
                    <span
                        class="progress-fill"
                        style="width: {{ max(0, min(100, (float) ($periodeProgress ?? 0))) }}%;"
                    ></span>
                </div>

                <div class="progress-meta">
                    @if (($periodeTotalHari ?? 0) > 0)
                        <span>
                            Hari ke-{{ $periodeHariBerjalan }}
                            dari {{ $periodeTotalHari }} hari
                        </span>
                        <span>{{ $periodeHariTersisa }} hari tersisa</span>
                    @else
                        <span>Data progres belum tersedia</span>
                    @endif
                </div>
            </section>

            <section class="pegawai-evaluation-panel">
                @if ($hasilTerakhir)
                    <div class="evaluation-result-card">
                        <div class="evaluation-result-heading">
                            <div class="evaluation-title">
                                <span class="evaluation-title-icon">
                                    <i class="fa-solid fa-circle-info"></i>
                                </span>

                                <div>
                                    <strong>Penilaian Terakhir</strong>
                                    <small>
                                        {{ $hasilTerakhir->periode?->nama_periode ?? 'Periode tidak tersedia' }}
                                    </small>
                                </div>
                            </div>

                            <span class="evaluation-status-badge">
                                {{ $hasilTerakhir->periode?->status === 'final' ? 'Final' : 'Sementara' }}
                            </span>
                        </div>

                        <div class="evaluation-score-panel">
                            <div
                                class="evaluation-score-ring"
                                style="--score-progress: {{ $nilaiAkhir / 110 * 360 }}deg;"
                            >
                                <div class="evaluation-score-ring-inner">
                                    <small>TOTAL SKOR</small>

                                    <div>
                                        <strong>{{ number_format($nilaiAkhir, 1) }}</strong>
                                        <span>/110</span>
                                    </div>

                                    <b>{{ $hasilTerakhir->predikat ?? '-' }}</b>
                                </div>
                            </div>

                            <div class="evaluation-meta-grid">
                                <div class="evaluation-metric">
                                    <div>
                                        <span>Skor KPI</span>
                                        <strong>{{ number_format($skorKpiTerakhir, 1) }}</strong>
                                    </div>
                                    <i><b style="width: {{ $skorKpiTerakhir / 110 * 100 }}%;"></b></i>
                                </div>

                            </div>
                        </div>

                        <div class="evaluation-tukin">
                            <span class="evaluation-tukin-icon">
                                <i class="fa-regular fa-money-bill-1"></i>
                            </span>

                            <div>
                                <small>BASE TUKIN (TUKIN PENUH)</small>
                                <strong>Rp {{ number_format($baseTukin, 0, ',', '.') }}</strong>
                                <small>Tukin diterima</small>
                            </div>

                            <b>
                                {{ $tukinNeto !== null ? 'Rp ' . number_format((float) $tukinNeto, 0, ',', '.') : 'Belum tersedia' }}
                            </b>
                        </div>
                    </div>
                @else
                    <div class="panel-title-wrap">
                        <span class="panel-icon">
                            <i class="fa-solid fa-circle-info"></i>
                        </span>
                        <h3>Penilaian Terakhir</h3>
                    </div>

                    <div class="evaluation-empty-state">
                        <p>Belum ada penilaian.</p>
                        <small>Base Tukin Jabatan (Tukin Penuh):
                            {{ $baseTukin > 0 ? 'Rp ' . number_format($baseTukin, 0, ',', '.') : 'Belum diisi' }}
                        </small>
                        <small>Tukin diterima belum tersedia sampai data penilaian dan verifikasi lengkap.</small>
                        @if ($calculationIssues !== [])
                            <ul>
                                @foreach ($calculationIssues as $issue)
                                    <li>{{ $issue }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <small>
                            Hasil periode berjalan ditampilkan sementara dan diperbarui otomatis setelah data diverifikasi.
                        </small>
                    </div>
                @endif
            </section>

        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pegawai/weather-card.css') }}?v={{ filemtime(public_path('css/pegawai/weather-card.css')) }}">
<link rel="stylesheet" href="{{ asset('css/pegawai/dashboard.css') }}?v={{ file_exists(public_path('css/pegawai/dashboard.css')) ? filemtime(public_path('css/pegawai/dashboard.css')) : '1' }}">
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const carousel = document.getElementById('activityChartCarousel');
    const dots = Array.from(document.querySelectorAll('.activity-carousel-dot'));

    if (!carousel || !dots.length) {
        return;
    }

    const slides = Array.from(carousel.querySelectorAll('.activity-gauge-card'));

    function updateCarousel() {
        if (!slides.length) {
            return;
        }

        const carouselLeft = carousel.getBoundingClientRect().left;
        let activeIndex = 0;
        let nearestDistance = Infinity;

        slides.forEach((slide, index) => {
            const distance = Math.abs(
                slide.getBoundingClientRect().left - carouselLeft
            );

            if (distance < nearestDistance) {
                nearestDistance = distance;
                activeIndex = index;
            }
        });

        dots.forEach((dot, index) => {
            const active = index === activeIndex;
            dot.classList.toggle('is-active', active);

            if (active) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    }

    dots.forEach((dot, index) => {
        dot.addEventListener('click', function () {
            if (!slides[index]) {
                return;
            }

            carousel.scrollTo({
                left: slides[index].offsetLeft - carousel.offsetLeft,
                behavior: 'smooth'
            });
        });
    });

    carousel.addEventListener('scroll', updateCarousel, { passive: true });
    window.addEventListener('resize', updateCarousel);

    updateCarousel();
});
</script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('css/live-weather.css') }}?v=1">
@endpush
@push('scripts')
<script src="{{ asset('js/live-weather.js') }}?v={{ filemtime(public_path('js/live-weather.js')) }}" defer></script>
@endpush
