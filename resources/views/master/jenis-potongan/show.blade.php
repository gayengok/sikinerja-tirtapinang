@extends('layouts.app')

@section('title', 'Detail Jenis Potongan')

@section('content')
    @php
        $tipe = str_replace('_', ' ', ucfirst($jenisPotongan->tipe_pelanggaran));
        $rentang =
            $jenisPotongan->menit_min !== null || $jenisPotongan->menit_max !== null
                ? ($jenisPotongan->menit_min ?? 0) . ' – ' . ($jenisPotongan->menit_max ?? '∞') . ' menit'
                : '- (Tanpa Keterangan)';
    @endphp

    <div class="master-potongan-show-page">


        <header class="master-potongan-show-heading">
            <div>
                <nav class="master-potongan-show-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.jenis-potongan.index') }}">Jenis Potongan</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Detail</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    Detail Jenis Potongan
                </h1>
                <p>Informasi lengkap aturan potongan presensi dan kedisiplinan pegawai.</p>
            </div>
        </header>



        <section class="master-potongan-show-card">
            <div class="master-potongan-show-card-title">
                <span><i class="fa-solid fa-receipt"></i></span>
                <strong>INFORMASI POTONGAN</strong>
                <code>DATA MASTER</code>
            </div>
            <div class="master-potongan-show-divider"></div>

            <div class="master-potongan-show-name">
                <label>Nama Potongan</label>
                <strong>{{ $jenisPotongan->nama_potongan }}</strong>
                <span>Aturan potongan presensi pegawai</span>
            </div>

            <div class="master-potongan-show-type">
                <div><label>Tipe Pelanggaran</label><strong>{{ $tipe }}</strong></div>
                <span
                    class="badge">{{ match ($jenisPotongan->tipe_pelanggaran) {
                        'alpa' => 'Tanpa Keterangan',
                        'tidak_absen' => 'Tidak Absen',
                        'pulang_awal' => 'Pulang Sebelum Waktu',
                        default => 'Terlambat',
                    } }}</span>
            </div>

            <div class="master-potongan-show-grid">
                <div><label>Rentang Menit</label><strong>{{ $rentang }}</strong></div>
                <div><label>Persentase Potongan</label><strong
                        class="rate">{{ number_format((float) $jenisPotongan->persen_potongan, 2) }}%</strong><small>Potongan
                        Tukin</small></div>
            </div>

            <div class="master-potongan-show-description">
                <label>Keterangan</label>
                <p>{{ $jenisPotongan->keterangan ?: 'Tidak ada keterangan tambahan untuk aturan ini.' }}</p>
            </div>
        </section>

        <aside class="master-potongan-show-note">
            <i class="fa-solid fa-circle-info"></i>
            <p><strong>Catatan Perhitungan:</strong> Potongan presensi akan otomatis mengurangi kalkulasi Tunjangan Kinerja
                (Tukin) bruto pegawai sesuai periode berjalan.</p>
        </aside>

        <div class="master-potongan-show-actions">
            <a href="{{ route('master.jenis-potongan.index') }}" class="master-potongan-show-secondary"><i
                    class="fa-solid fa-arrow-left"></i> Kembali</a>
            <a href="{{ route('master.jenis-potongan.edit', $jenisPotongan) }}" class="master-potongan-show-primary"><i
                    class="fa-solid fa-pen"></i> Edit</a>
        </div>

    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/jenis-potongan/show.css') }}?v={{ file_exists(public_path('css/master/jenis-potongan/show.css')) ? filemtime(public_path('css/master/jenis-potongan/show.css')) : now()->timestamp }}">
@endpush
