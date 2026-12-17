@extends('layouts.app')
@section('title', 'Detail Periode Penilaian')
@section('content')
    <div class="master-periode-detail-page">

        <header class="master-periode-detail-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-calendar-check"></i>
                    Detail Periode Penilaian
                </h1>
                <p>Informasi lengkap konfigurasi siklus penilaian kinerja pegawai.</p>
            </div>
        </header>

        <section class="master-periode-detail-card">
            <div class="master-periode-detail-title"><span><i class="fa-regular fa-calendar"></i></span><strong>INFORMASI
                    PERIODE</strong><code>DATA MASTER</code></div>
            <div class="master-periode-detail-divider"></div>
            <div class="master-periode-detail-name"><label>Nama
                    Periode</label><strong>{{ $periodePenilaian->nama_periode }}</strong><small>Siklus penilaian kinerja
                    pegawai</small></div>
            <div class="master-periode-detail-dates">
                <div><label>Tanggal
                        Mulai</label><strong>{{ \Carbon\Carbon::parse($periodePenilaian->tanggal_mulai)->translatedFormat('d F Y') }}</strong><small>Awal
                        periode aktif</small></div>
                <div><label>Tanggal
                        Selesai</label><strong>{{ \Carbon\Carbon::parse($periodePenilaian->tanggal_selesai)->translatedFormat('d F Y') }}</strong><small>Batas
                        akhir periode</small></div>
            </div>
            <div class="master-periode-detail-cycle"><i class="fa-regular fa-clock"></i><span>Durasi
                    Periode</span><strong>{{ \Carbon\Carbon::parse($periodePenilaian->tanggal_mulai)->diffInDays(\Carbon\Carbon::parse($periodePenilaian->tanggal_selesai)) + 1 }}
                    Hari</strong></div>
            <div class="master-periode-detail-state"><label>Status
                    Periode</label><strong>{{ ucfirst($periodePenilaian->status) }}</strong>
                <p>{{ $periodePenilaian->status === 'berjalan' ? 'Periode ini menjadi acuan aktif untuk proses penilaian.' : 'Periode ini tersimpan sebagai riwayat konfigurasi penilaian.' }}
                </p>
            </div>
        </section>
        <div class="master-periode-detail-stats">
            <div><strong>{{ $periodePenilaian->penilaianKpis->count() }}</strong><span>Penilaian KPI</span></div>
            <div><strong>{{ $periodePenilaian->penilaianKompetensis->count() }}</strong><span>Kompetensi</span></div>
            <div><strong>{{ $periodePenilaian->hasilPenilaians->count() }}</strong><span>Hasil Penilaian</span></div>
        </div>
        <aside class="master-periode-detail-note"><i class="fa-solid fa-circle-info"></i>
            <p><strong>Informasi Siklus:</strong> Periode aktif menjadi acuan langsung perhitungan absensi, pengisian
                logbook harian, dan kalkulasi Tukin pegawai.</p>
        </aside>
        <a href="{{ route('master.periode-penilaian.edit', $periodePenilaian) }}" class="master-periode-detail-primary"><i
                class="fa-solid fa-pen"></i> Edit</a>
        <a href="{{ route('master.periode-penilaian.index') }}" class="master-periode-detail-secondary"><i
                class="fa-solid fa-arrow-left"></i> Kembali</a>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/periode-penilaian/show.css') }}?v={{ file_exists(public_path('css/master/periode-penilaian/show.css')) ? filemtime(public_path('css/master/periode-penilaian/show.css')) : now()->timestamp }}">
@endpush
