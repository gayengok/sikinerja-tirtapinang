@extends('layouts.app')

@section('title', 'Riwayat Penilaian')

@section('content')
    @php
        $routePrefix = $routePrefix ?? 'pegawai';
        $statusLabel = fn ($hasil) => $hasil->periode?->status === 'final' ? 'Final' : 'Sementara';
        $predicateClass = fn ($predikat) => match ($predikat) {
            'Istimewa' => 'assessment-excellent',
            'Baik' => 'assessment-good',
            'Cukup' => 'assessment-fair',
            'Kurang' => 'assessment-poor',
            default => 'assessment-neutral',
        };
    @endphp

    <div class="pegawai-page assessment-history-page">
        <div class="pegawai-page-heading">
            <div>
                <span class="assessment-breadcrumb">Dashboard / <strong>Riwayat Penilaian</strong></span>
                <h1>Riwayat Penilaian</h1>
                <p>Rekap capaian kinerja dan pencairan tunjangan kinerja.</p>
            </div>
        </div>

        @if (!$currentResult && $calculationIssues !== [])
            <section class="assessment-current-card">
                <div class="assessment-current-top"><span><i class="fa-solid fa-circle-info"></i> TUKIN PERIODE INI</span><b>Belum tersedia</b></div>
                <div class="assessment-current-details">
                    <div><span>Base Tukin Jabatan (Tukin Penuh)</span><strong>{{ $baseTukin > 0 ? 'Rp ' . number_format($baseTukin, 0, ',', '.') : 'Belum diisi' }}</strong></div>
                    <div><span>Tukin diterima</span><strong>Belum tersedia</strong></div>
                </div>
                <ul>
                    @foreach ($calculationIssues as $issue)
                        <li>{{ $issue }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="assessment-filter-tabs" aria-label="Filter periode">
            <span class="active">Tahun {{ now()->year }}</span>
            <span>Tahun {{ now()->year - 1 }}</span>
            <span>Triwulan III</span>
            <span>Semua</span>
        </div>

        @if ($currentResult && $currentResult->status !== 'dikirim')
            <section class="assessment-current-card">
                <div class="assessment-current-top">
                    <span><i class="fa-solid fa-circle"></i> PENILAIAN TERBARU</span>
                    <b>{{ $statusLabel($currentResult) }}</b>
                </div>
                <div class="assessment-current-main">
                    <div>
                        <span>{{ $currentResult->periode->nama_periode ?? 'Periode Penilaian' }}</span>
                        <strong>Rp {{ number_format($currentResult->tukin_neto ?? 0, 0, ',', '.') }}</strong>
                        <small>Tukin diterima</small>
                    </div>
                    <div class="assessment-score">
                        <span>Nilai Akhir</span>
                        <strong>{{ $currentResult->nilai_akhir ?? '-' }}</strong>
                        <em>{{ $currentResult->predikat ?? '-' }}</em>
                    </div>
                </div>
                <div class="assessment-current-details">
                    <div><span>Base Tukin Jabatan (Tukin Penuh)</span><strong>{{ $currentResult->base_tukin_digunakan !== null ? 'Rp ' . number_format($currentResult->base_tukin_digunakan, 0, ',', '.') : 'Belum tersedia' }}</strong></div>
                    <div><span>Tunjangan KPI</span><strong>{{ $currentResult->tunjangan_kpi !== null ? 'Rp ' . number_format($currentResult->tunjangan_kpi, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong></div>
                    <div><span>Tunjangan Disiplin</span><strong>{{ $currentResult->tunjangan_disiplin !== null ? 'Rp ' . number_format($currentResult->tunjangan_disiplin, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong></div>
                    <div><span>Potongan Disiplin</span><strong>{{ number_format((float) ($currentResult->total_potongan_presensi ?? 0), 2) }}% · {{ $currentResult->potongan_disiplin_nominal !== null ? 'Rp ' . number_format($currentResult->potongan_disiplin_nominal, 0, ',', '.') : 'Rincian nominal lama tidak tersedia' }}</strong></div>
                    @if (($currentResult->jumlah_laporan_disetujui ?? 0) > 0)
                        <div><span>Laporan disetujui</span><strong>{{ $currentResult->jumlah_laporan_disetujui }} hari</strong></div>
                    @endif
                </div>
                <div class="assessment-current-footer">
                    <span><i class="fa-regular fa-calendar"></i> {{ $currentResult->periode->nama_periode ?? '-' }}</span>
                    <a href="{{ route($routePrefix . '.riwayat-penilaian.show', $currentResult) }}">Lihat detail <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </section>
        @endif

        <div class="assessment-history-heading">
            <h2><i class="fa-regular fa-clipboard"></i> Riwayat Periode Selesai</h2>
            <span>Menampilkan {{ $hasilPenilaians->count() }} periode terakhir</span>
        </div>

        <div class="assessment-history-list">
            @forelse ($hasilPenilaians as $hasil)
                <article class="assessment-history-card">
                    <div class="assessment-card-heading">
                        <div>
                            <h3>{{ $hasil->periode->nama_periode ?? '-' }}</h3>
                            <span>{{ $hasil->dikirim_at?->translatedFormat('d F Y') ?? 'Tanggal penetapan belum tersedia' }}</span>
                        </div>
                        <div class="assessment-final-score">
                            <span>Nilai Akhir</span>
                            <strong>{{ $hasil->nilai_akhir ?? '-' }}</strong>
                        </div>
                    </div>
                    <div class="assessment-card-tags">
                        <span class="{{ $predicateClass($hasil->predikat) }}">{{ $hasil->predikat ?? '-' }}</span>
                        <span class="assessment-status-{{ $hasil->status }}">{{ $statusLabel($hasil) }}</span>
                    </div>
                    <div class="assessment-money-row">
                        <div><span>Tunjangan KPI</span><strong>{{ $hasil->tunjangan_kpi !== null ? 'Rp ' . number_format($hasil->tunjangan_kpi, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong></div>
                        <div><span>Tunjangan Disiplin</span><strong>{{ $hasil->tunjangan_disiplin !== null ? 'Rp ' . number_format($hasil->tunjangan_disiplin, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong></div>
                        <div><span>Potongan Disiplin</span><strong class="deduction">{{ $hasil->potongan_disiplin_nominal !== null ? '-Rp ' . number_format($hasil->potongan_disiplin_nominal, 0, ',', '.') : 'Rincian nominal lama tidak tersedia' }}</strong></div>
                        @if (($hasil->jumlah_laporan_disetujui ?? 0) > 0)
                            <div><span>Laporan disetujui</span><strong>{{ $hasil->jumlah_laporan_disetujui }} hari</strong></div>
                        @endif
                        <div><span>Base Tukin Jabatan (Tukin Penuh)</span><strong>{{ $hasil->base_tukin_digunakan !== null ? 'Rp ' . number_format($hasil->base_tukin_digunakan, 0, ',', '.') : 'Belum tersedia' }}</strong></div>
                        <div><span>Tukin diterima</span><strong>Rp {{ number_format($hasil->tukin_neto ?? 0, 0, ',', '.') }}</strong></div>
                    </div>
                    <a href="{{ route($routePrefix . '.riwayat-penilaian.show', $hasil) }}" class="assessment-detail-button">
                        <i class="fa-regular fa-eye"></i> Lihat Rincian Nilai & Tukin
                    </a>
                </article>
            @empty
                <div class="assessment-empty">
                    <i class="fa-regular fa-folder-open"></i>
                    <strong>Belum ada riwayat penilaian</strong>
                    <span>Data hasil penilaian akan tampil di halaman ini.</span>
                </div>
            @endforelse
        </div>

        <div class="assessment-help"><i class="fa-regular fa-circle-question"></i><span>Contoh tampilan jika periode kosong</span><i class="fa-solid fa-chevron-down"></i></div>
        <a href="#" class="assessment-download"><i class="fa-solid fa-download"></i> Unduh Rekapitulasi Tahunan (PDF)</a>
        <div class="assessment-pagination">{{ $hasilPenilaians->links() }}</div>
    </div>
@endsection
