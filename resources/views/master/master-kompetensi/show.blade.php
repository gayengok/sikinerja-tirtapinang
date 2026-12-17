@extends('layouts.app')
@section('title', 'Detail Kompetensi')

@section('content')
    <div class="master-kompetensi-show">

        <header class="master-kompetensi-show-heading">
            <div>
                <nav class="master-kompetensi-show-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.master-kompetensi.index') }}">Master Kompetensi</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Detail</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-clipboard-check"></i>
                    Detail Kompetensi
                </h1>
                <p>Parameter standar perilaku pegawai</p>
            </div>

            <div>
                <a href="{{ route('master.master-kompetensi.index') }}">
                    <i class="fa-solid fa-arrow-left"></i> Kembali
                </a>
            </div>
        </header>

        <section class="master-kompetensi-detail-card">
            <div class="master-kompetensi-detail-accent"></div>
            <div class="master-kompetensi-detail-top"><span
                    class="master-kompetensi-detail-number">{{ $masterKompetensi->urutan }}</span>
                <div><small>NAMA KOMPETENSI</small>
                    <h2>{{ $masterKompetensi->nama_kompetensi }}</h2>
                </div><b><i class="fa-solid fa-users"></i>
                    {{ $masterKompetensi->jabatan->nama_jabatan ?? 'Semua Jabatan' }}</b>
            </div>
            <div class="master-kompetensi-detail-stats">
                <div><small>Urutan Prioritas</small><strong><i class="fa-solid fa-arrow-down-wide-short"></i>
                        Ke-{{ $masterKompetensi->urutan }}
                        <em>({{ $masterKompetensi->urutan == 1 ? 'Pertama' : 'Prioritas' }})</em></strong></div>
                <div><small>Sudah Dinilai</small><strong class="count"><i class="fa-solid fa-circle"></i>
                        {{ $masterKompetensi->penilaianKompetensis->count() }} kali</strong><span>Periode ini</span></div>
            </div>
            <div class="master-kompetensi-definition"><strong><i class="fa-regular fa-circle-info"></i> DEFINISI
                    PERILAKU</strong>
                <blockquote>“{{ $masterKompetensi->definisi_perilaku ?: 'Definisi perilaku belum diatur.' }}”</blockquote>
            </div>
        </section>
        <section class="master-kompetensi-rubric">
            <header>
                <h2><i class="fa-regular fa-circle-check"></i> Rubrik &amp; Ketentuan Penilaian</h2><span>Skala 1 - 4</span>
            </header>
            <div class="rubric good"><span>4 • Selalu memenuhi standar perilaku</span><strong>Sangat Baik</strong></div>
            <div class="rubric normal"><span>3 • Memenuhi standar dengan konsisten</span><strong>Baik</strong></div>
            <div class="rubric warn"><span>2 • Terkadang memerlukan arahan</span><strong>Cukup</strong></div>
        </section>
        <aside class="master-kompetensi-note"><span><i class="fa-solid fa-circle-info"></i></span>
            <div><strong>Ketentuan Penilaian Kompetensi</strong>
                <p>Kompetensi dasar berlaku untuk seluruh jenjang jabatan pegawai Perumdam Tirta Pinang dan dinilai secara
                    periodik beriringan dengan capaian target KPI.</p>
            </div>
        </aside>
        <a class="master-kompetensi-history" href="#"><i class="fa-regular fa-clipboard"></i> Lihat Riwayat Penilaian
            {{ $masterKompetensi->nama_kompetensi }}</a>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kompetensi/show.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi/show.css')) ? filemtime(public_path('css/master/master-kompetensi/show.css')) : now()->timestamp }}">
@endpush

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/master/master-kompetensi.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi.css')) ? filemtime(public_path('css/master/master-kompetensi.css')) : now()->timestamp }}">
@endpush
