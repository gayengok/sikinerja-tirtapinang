@extends('layouts.app')

@section('title', 'Tambah Jenis Potongan')

@section('content')
    @php
        $tipe = old('tipe_pelanggaran', 'terlambat');
    @endphp

    <div class="master-potongan-create-page">


        <header class="master-potongan-create-heading">
            <div>
                <nav class="master-potongan-create-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.jenis-potongan.index') }}">Master Data</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Tambah Potongan</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-file-circle-plus"></i>
                    Tambah Jenis Potongan
                </h1>
                <p>Atur parameter formula pemotongan tunjangan kinerja pegawai berdasarkan kategori disiplin.</p>
            </div>
        </header>



        <section class="master-potongan-create-card">
            <div class="master-potongan-create-card-header">
                <span><i class="fa-solid fa-sliders"></i></span>
                <div><strong>FORMULIR ATURAN POTONGAN</strong><small>Atur kategori dan formula pemotongan Tukin</small>
                </div>
                <b>Mode Tambah</b>
            </div>
            <form action="{{ route('master.jenis-potongan.store') }}" method="POST">
                @csrf
                <div class="master-potongan-create-field">
                    <label for="nama_potongan">Nama Potongan <b>*</b></label>
                    <input type="text" name="nama_potongan" id="nama_potongan"
                        class="@error('nama_potongan') is-invalid @enderror" value="{{ old('nama_potongan') }}"
                        placeholder="Contoh: Terlambat Tingkat I (1–15 Menit)">
                    <p class="master-potongan-create-help">Deskripsi singkat yang tampil pada slip tunjangan kinerja
                        bulanan.</p>
                    @error('nama_potongan')
                        <div class="master-potongan-create-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-create-field">
                    <label for="tipe_pelanggaran">Tipe Pelanggaran <b>*</b></label>
                    <select name="tipe_pelanggaran" id="tipe_pelanggaran"
                        class="@error('tipe_pelanggaran') is-invalid @enderror">
                        <option value="terlambat" {{ $tipe === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="tidak_absen" {{ $tipe === 'tidak_absen' ? 'selected' : '' }}>Tidak Absen</option>
                        <option value="alpa" {{ $tipe === 'alpa' ? 'selected' : '' }}>Alpa</option>
                        <option value="pulang_awal" {{ $tipe === 'pulang_awal' ? 'selected' : '' }}>Pulang Sebelum Waktu
                        </option>
                    </select>
                    @error('tipe_pelanggaran')
                        <div class="master-potongan-create-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-create-section-title"><strong>PARAMETER BATAS WAKTU</strong><span>Unit
                        Menit</span></div>
                <div class="master-potongan-create-range">
                    <div class="master-potongan-create-field">
                        <label for="menit_min">Menit Minimum <small>(Opsional)</small></label>
                        <div class="master-potongan-create-unit"><input type="number" min="0" name="menit_min"
                                id="menit_min" class="@error('menit_min') is-invalid @enderror"
                                value="{{ old('menit_min') }}" placeholder="0"><span>Mnt</span></div>
                        @error('menit_min')
                            <div class="master-potongan-create-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="master-potongan-create-field">
                        <label for="menit_max">Menit Maksimum <small>(Opsional)</small></label>
                        <div class="master-potongan-create-unit"><input type="number" min="0" name="menit_max"
                                id="menit_max" class="@error('menit_max') is-invalid @enderror"
                                value="{{ old('menit_max') }}" placeholder="15"><span>Mnt</span></div>
                        @error('menit_max')
                            <div class="master-potongan-create-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="master-potongan-create-field">
                    <label for="persen_potongan">Persentase Potongan Tunjangan <b>*</b></label>
                    <div class="master-potongan-create-unit"><input type="number" step="0.01" min="0"
                            max="100" name="persen_potongan" id="persen_potongan"
                            class="@error('persen_potongan') is-invalid @enderror" value="{{ old('persen_potongan') }}"
                            placeholder="Contoh: 1.50"><span>%</span></div>
                    <p class="master-potongan-create-help">Persen potongan yang diterapkan terhadap komponen Tukin reguler.
                    </p>
                    @error('persen_potongan')
                        <div class="master-potongan-create-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-create-field">
                    <label for="keterangan">Keterangan <small>(Opsional)</small><em>Maks. 500 Karakter</em></label>
                    <textarea name="keterangan" id="keterangan" rows="3" maxlength="500"
                        class="@error('keterangan') is-invalid @enderror"
                        placeholder="Tambahkan catatan khusus, nomor SK Direksi, atau ketentuan pengecualian...">{{ old('keterangan') }}</textarea>
                    @error('keterangan')
                        <div class="master-potongan-create-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-create-info"><i class="fa-solid fa-sun"></i>
                    <p><strong>Info Perhitungan:</strong> Potongan ini akan secara otomatis dikurangkan dari Tunjangan
                        Kinerja (Tukin) bruto pegawai pada kalkulasi rekapitulasi bulanan.</p>
                </div>
                <div class="master-potongan-create-actions"><button type="submit"><i
                            class="fa-regular fa-square-check"></i> Simpan Jenis Potongan</button><a
                        href="{{ route('master.jenis-potongan.index') }}">Batal</a></div>
            </form>
        </section>

        <aside class="master-potongan-create-standard">
            <div><i class="fa-regular fa-circle-question"></i> <strong>Standar Potongan SIKINERJA</strong></div><span>SK
                Direksi 2024</span>
            <p>Potongan berlaku kumulatif dalam satu periode siklus penilaian (tanggal 26 hingga 25 bulan berikutnya).</p>
        </aside>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/jenis-potongan/create.css') }}?v={{ file_exists(public_path('css/master/jenis-potongan/create.css')) ? filemtime(public_path('css/master/jenis-potongan/create.css')) : now()->timestamp }}">
@endpush
