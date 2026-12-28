@extends('layouts.app')

@section('title', 'Detail Master KPI')

@section('content')
    @php
        $isMinimal = $masterKpi->arah_capaian === 'minimal';
    @endphp
    <div class="master-kpi-show">
        <header class="master-kpi-show-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-circle-info"></i>
                    Detail Master KPI
                </h1>
                <p>Informasi lengkap indikator kinerja jabatan.</p>
            </div>
        </header>

        <section class="master-kpi-show-card">
            <div class="master-kpi-show-card-title">
                <span><i class="fa-solid fa-bullseye"></i></span>
                <div>
                    <strong>{{ $masterKpi->indikator }}</strong>
                    <small>{{ $masterKpi->jabatan->nama_jabatan ?? '-' }}</small>
                </div>
                <em class="{{ $isMinimal ? 'minimal' : '' }}">{{ ucfirst($masterKpi->arah_capaian) }}</em>
            </div>

            <div class="master-kpi-show-grid">
                <div><small>Jabatan</small><strong>{{ $masterKpi->jabatan->nama_jabatan ?? '-' }}</strong></div>
                <div><small>Divisi</small><strong>{{ $masterKpi->jabatan->divisi->nama_divisi ?? '-' }}</strong></div>
                <div><small>Target
                        Default</small><strong>{{ $masterKpi->target_default !== null ? number_format($masterKpi->target_default, 2) : '-' }}</strong>
                </div>
                <div><small>Batas Capaian</small><strong>{{ number_format((float) ($masterKpi->batas_capaian ?? 110), 2) }}%</strong></div>
                <div><small>Urutan Tampil</small><strong>{{ $masterKpi->urutan }}</strong></div>
                <div>
                    <small>Realisasi</small><strong>{{ $masterKpi->realisasi !== null ? number_format($masterKpi->realisasi, 2) : '-' }}</strong>
                </div>
                <div><small>%
                        Capaian</small><strong>{{ $masterKpi->persen_capaian !== null ? number_format($masterKpi->persen_capaian, 2) . '%' : '-' }}</strong>
                </div>
                <div><small>Skor (1–5)</small><strong>{{ $masterKpi->skor ?? '-' }}</strong></div>
                <div><small>Keterangan</small><strong>{{ $masterKpi->keterangan ?: '-' }}</strong></div>
            </div>

            <div class="master-kpi-show-weight">
                <div>
                    <small>Bobot Indikator</small>
                    <strong>{{ number_format($masterKpi->bobot, 2) }}%</strong>
                </div>
                <div class="master-kpi-show-progress"><i style="width: {{ min((float) $masterKpi->bobot, 100) }}%"></i>
                </div>
                <p>Total bobot semua indikator harus tepat <b>100%</b> saat kalkulasi.</p>
            </div>

            <div class="master-kpi-show-direction">
                <i class="fa-solid fa-circle-info"></i>
                <p><strong>Arah capaian {{ ucfirst($masterKpi->arah_capaian) }}:</strong>
                    {{ $isMinimal ? 'semakin rendah realisasi capaian, semakin baik.' : 'semakin tinggi realisasi capaian, semakin baik.' }}
                </p>
            </div>
        </section>

        <section class="master-kpi-show-usage">
            <div class="master-kpi-show-section-title"><i class="fa-solid fa-link"></i><strong>Penggunaan Data</strong>
            </div>
            <div class="master-kpi-show-usage-row"><span>Penilaian KPI</span><b>{{ $masterKpi->penilaianKpis->count() }}
                    data</b></div>
            <div class="master-kpi-show-usage-row"><span>Template
                    Laporan</span><b>{{ $masterKpi->templateLaporans->count() }} data</b></div>
        </section>

        <div class="master-kpi-show-actions">
            <a href="{{ route('master.master-kpi.index') }}">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Master KPI
            </a>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kpi/show.css') }}?v={{ file_exists(public_path('css/master/master-kpi/show.css')) ? filemtime(public_path('css/master/master-kpi/show.css')) : now()->timestamp }}">
@endpush
