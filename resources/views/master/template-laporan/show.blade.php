@extends('layouts.app')
@section('title', 'Detail Template Laporan')
@section('content')
    <div class="master-template-detail-page">

        <header class="master-template-detail-heading">
            <div>
                <nav class="master-template-detail-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.template-laporan.index') }}">Template Laporan</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Detail</span>
                </nav>
                <h1>
                    <i class="fas fa-file-circle-check"></i>
                    Detail Template Laporan
                </h1>
                <p>Informasi konfigurasi field pelaporan harian dan integrasi KPI.</p>
            </div>
        </header>


        <section class="master-template-detail-card">
            <div class="master-template-detail-title"><span><i class="fa-regular fa-file-lines"></i></span><strong>INFORMASI
                    TEMPLATE</strong><code>DATA MASTER</code></div>
            <div class="master-template-detail-divider"></div>
            <div class="master-template-detail-name"><label>Nama
                    Field</label><strong>{{ $templateLaporan->nama_field }}</strong><small>Indikator aktivitas pada laporan
                    harian divisi</small></div>
            <div class="master-template-detail-row">
                <div><label>Divisi</label><strong>{{ $templateLaporan->divisi->nama_divisi }}</strong></div>
                <span>{{ $templateLaporan->divisi->nama_divisi }}</span>
            </div>
            <div class="master-template-detail-row">
                <div><label>Jabatan</label><strong>{{ $templateLaporan->jabatan?->nama_jabatan ?? 'Semua jabatan (template lama)' }}</strong></div>
                <span>{{ $templateLaporan->jabatan?->nama_jabatan ?? 'Semua jabatan' }}</span>
            </div>
            <div class="master-template-detail-grid">
                <div><label>Tipe Field</label><strong>{{ ucfirst($templateLaporan->tipe_field) }}</strong></div>
                <div><label>Satuan</label><strong>{{ $templateLaporan->satuan ?: '-' }}</strong></div>
            </div>
            <div class="master-template-detail-kpi"><label>KPI
                    Terhubung</label><strong>{{ $templateLaporan->masterKpi->indikator ?? '- (Tidak Terhubung)' }}</strong><small>{{ $templateLaporan->masterKpi ? 'Nilai field diakumulasi ke penilaian KPI terkait.' : 'Field ini belum terhubung dengan indikator KPI.' }}</small>
            </div>
            <div class="master-template-detail-used"><i class="fa-solid fa-chart-line"></i><span>Digunakan pada
                    laporan</span><strong>{{ $templateLaporan->laporanHarianDetails->count() }} detail</strong></div>
        </section>
        <aside class="master-template-detail-note"><i class="fa-solid fa-circle-info"></i>
            <p><strong>Catatan:</strong> Template laporan digunakan sebagai konfigurasi field input harian divisi. Hubungkan
                dengan KPI agar nilai dapat mendukung perhitungan kinerja bulanan.</p>
        </aside>
        <div class="master-template-detail-actions">
            <a href="{{ route('master.template-laporan.index') }}" class="master-template-detail-secondary"><i
                    class="fa-solid fa-arrow-left"></i> Kembali</a>
            <a href="{{ route('master.template-laporan.edit', $templateLaporan) }}"
                class="master-template-detail-primary"><i class="fa-solid fa-pen"></i> Edit</a>
        </div>

    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/template-laporan/show.css') }}?v={{ file_exists(public_path('css/master/template-laporan/show.css')) ? filemtime(public_path('css/master/template-laporan/show.css')) : now()->timestamp }}">
@endpush
