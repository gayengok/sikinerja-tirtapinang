@extends('layouts.app')

@section('title', 'Edit Jenis Potongan')

@section('content')
    @php
        $tipe = old('tipe_pelanggaran', $jenisPotongan->tipe_pelanggaran);
    @endphp

    <div class="master-potongan-edit-page">
        <header class="master-potongan-edit-heading">
            <div>
                <nav class="master-potongan-edit-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.jenis-potongan.index') }}">Master Data</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Edit Potongan</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-pen-to-square"></i>
                    Edit Jenis Potongan
                </h1>
                <p>Perbarui aturan potongan presensi dan pelanggaran kedisiplinan pegawai.</p>
            </div>
        </header>

        <section class="master-potongan-edit-card">
            <div class="master-potongan-edit-card-title">
                <span><i class="fa-solid fa-sliders"></i></span>
                <strong>FORMULIR ATURAN POTONGAN</strong>
                <b class="master-potongan-edit-mode">Mode Edit</b>
            </div>
            <div class="master-potongan-edit-divider"></div>

            <form action="{{ route('master.jenis-potongan.update', $jenisPotongan) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="master-potongan-edit-field">
                    <label for="nama_potongan">Nama Potongan <b>*</b></label>
                    <input type="text" name="nama_potongan" id="nama_potongan"
                        class="@error('nama_potongan') is-invalid @enderror"
                        value="{{ old('nama_potongan', $jenisPotongan->nama_potongan) }}"
                        placeholder="Contoh: Terlambat Ringan">
                    <p class="master-potongan-edit-help">Nama aturan yang tampil pada perhitungan potongan Tukin.</p>
                    @error('nama_potongan')
                        <div class="master-potongan-edit-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-edit-field">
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
                        <div class="master-potongan-edit-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-edit-range">
                    <div class="master-potongan-edit-field">
                        <label for="menit_min">Menit Minimum <small>(Opsional)</small></label>
                        <input type="number" min="0" name="menit_min" id="menit_min"
                            class="@error('menit_min') is-invalid @enderror"
                            value="{{ old('menit_min', $jenisPotongan->menit_min) }}" placeholder="0">
                        @error('menit_min')
                            <div class="master-potongan-edit-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="master-potongan-edit-field">
                        <label for="menit_max">Menit Maksimum <small>(Opsional)</small></label>
                        <input type="number" min="0" name="menit_max" id="menit_max"
                            class="@error('menit_max') is-invalid @enderror"
                            value="{{ old('menit_max', $jenisPotongan->menit_max) }}" placeholder="60">
                        @error('menit_max')
                            <div class="master-potongan-edit-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="master-potongan-edit-field">
                    <label for="persen_potongan">Persentase Potongan <b>*</b> <a href="#">Maksimal 100%</a></label>
                    <div class="master-potongan-edit-percent">
                        <input type="number" step="0.01" min="0" max="100" name="persen_potongan"
                            id="persen_potongan" class="@error('persen_potongan') is-invalid @enderror"
                            value="{{ old('persen_potongan', $jenisPotongan->persen_potongan) }}" placeholder="0.00">
                        <span>%</span>
                    </div>
                    @error('persen_potongan')
                        <div class="master-potongan-edit-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-edit-field">
                    <label for="keterangan">Keterangan <small>(Opsional)</small></label>
                    <textarea name="keterangan" id="keterangan" rows="3" maxlength="500"
                        class="@error('keterangan') is-invalid @enderror" placeholder="Tambahkan keterangan aturan potongan...">{{ old('keterangan', $jenisPotongan->keterangan) }}</textarea>
                    @error('keterangan')
                        <div class="master-potongan-edit-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-potongan-edit-actions">
                    <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Perbarui</button>
                    <a href="{{ route('master.jenis-potongan.index') }}">Batal</a>
                </div>
            </form>
        </section>

        <aside class="master-potongan-edit-note">
            <i class="fa-solid fa-circle-info"></i>
            <p><strong>Catatan Perhitungan:</strong> Perubahan persentase akan diterapkan pada kalkulasi potongan Tukin
                periode berjalan sesuai tipe pelanggaran dan rentang menit yang ditentukan.</p>
        </aside>

        <aside class="master-potongan-edit-standard">
            <div><i class="fa-regular fa-circle-question"></i> <strong>Standar Potongan SIKINERJA</strong></div>
            <span>SK Direksi 2024</span>
            <p>Potongan berlaku kumulatif dalam satu periode siklus penilaian (tanggal 26 hingga 25 bulan berikutnya).</p>
        </aside>
    </div>
@endsection



@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/jenis-potongan/edit.css') }}?v={{ file_exists(public_path('css/master/jenis-potongan/edit.css')) ? filemtime(public_path('css/master/jenis-potongan/edit.css')) : now()->timestamp }}">
@endpush
