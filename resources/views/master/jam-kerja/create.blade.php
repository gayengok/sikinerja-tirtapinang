@extends('layouts.app')

@section('title', 'Tambah Jam ' . ($jenisJadwal === 'shift' ? 'Shift' : 'Normal'))

@section('content')
    <header class="master-jam-create-heading">
        <div>
            <nav class="master-jam-create-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('master.dashboard') }}">Beranda</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="{{ route('master.jam-kerja.index') }}">Jam Kerja</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Tambah</span>
            </nav>
            <h1><i class="fa-regular fa-clock" aria-hidden="true"></i> Tambah Jam
                {{ $jenisJadwal === 'shift' ? 'Shift' : 'Normal' }}</h1>
            <p class="master-jam-create-subtitle">Atur jam kerja dan lihat pratinjau rentang absen untuk jadwal ini.
            </p>
        </div>
    </header>

    <div class="card border-0 shadow-sm master-jam-create-card">
        <div class="master-jam-create-card-header">
            <span><i class="fa-regular fa-clock"></i></span>
            <div><strong>FORMULIR PENGATURAN</strong><small>Lengkapi jadwal kerja dengan teliti</small></div>
            <b>Mode Tambah</b>
        </div>
        <div class="card-body">
            <form id="masterJamKerjaForm" action="{{ route('master.jam-kerja.store') }}" method="POST"
                class="master-jam-create-form">
                @csrf
                <input type="hidden" name="jenis_jadwal" value="{{ $jenisJadwal }}">

                @if ($jenisJadwal === 'shift')
                    <div class="mb-3">
                        <label for="nomor_shift" class="form-label">Shift</label>
                        <select name="nomor_shift" id="nomor_shift"
                            class="form-select @error('nomor_shift') is-invalid @enderror" required>
                            <option value="">-- Pilih Shift --</option>
                            @foreach ($shiftOptions as $nomorShift)
                                <option value="{{ $nomorShift }}" @selected((int) old('nomor_shift') === $nomorShift)>
                                    Shift {{ $nomorShift }} (Operator)
                                </option>
                            @endforeach
                        </select>
                        @error('nomor_shift')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                <div class="mb-3">
                    <label for="jabatan_id" class="form-label">Jabatan (Opsional)</label>
                    <select name="jabatan_id" id="jabatan_id" class="form-select @error('jabatan_id') is-invalid @enderror">
                        <option value="">Semua Jabatan</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id }}" {{ old('jabatan_id') == $jabatan->id ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }}
                            </option>
                        @endforeach
                    </select>
                    @error('jabatan_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="hari" class="form-label">Hari</label>
                    <select name="hari" id="hari" class="form-select @error('hari') is-invalid @enderror">
                        <option value="">-- Pilih Hari --</option>
                        @foreach ($hariOptions as $hari)
                            <option value="{{ $hari }}" {{ old('hari') === $hari ? 'selected' : '' }}>
                                {{ $hari }}</option>
                        @endforeach
                    </select>
                    @error('hari')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="jam_masuk" class="form-label">Jam Masuk Kerja</label>
                        <input type="time" name="jam_masuk" id="jam_masuk"
                            class="form-control @error('jam_masuk') is-invalid @enderror" value="{{ old('jam_masuk') }}">
                        @error('jam_masuk')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="jam_pulang" class="form-label">Jam Pulang Kerja</label>
                        <input type="time" name="jam_pulang" id="jam_pulang"
                            class="form-control @error('jam_pulang') is-invalid @enderror" value="{{ old('jam_pulang') }}">
                        @error('jam_pulang')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="toleransi_menit" class="form-label">Toleransi Keterlambatan (menit)</label>
                        <input type="number" min="0" name="toleransi_menit" id="toleransi_menit"
                            class="form-control @error('toleransi_menit') is-invalid @enderror"
                            value="{{ old('toleransi_menit', 15) }}">
                        @error('toleransi_menit')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Digunakan untuk perhitungan keterlambatan; batas absen masuk diatur terpisah.
                        </div>
                    </div>
                </div>

                @include('master.jam-kerja.partials.window-fields')
                @include('master.jam-kerja.partials.window-preview')

                @if ($jenisJadwal === 'shift')
                    <p class="form-text">Jadwal shift dapat melewati tengah malam, misalnya masuk pukul 23.00 dan pulang
                        pukul 07.00.</p>
                @endif

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
                </button>
                <a href="{{ route('master.jam-kerja.index', ['jenis_jadwal' => $jenisJadwal]) }}"
                    class="btn btn-outline-secondary">Batal</a>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/master/jam-kerja/create.css') }}?v={{ file_exists(public_path('css/master/jam-kerja/create.css')) ? filemtime(public_path('css/master/jam-kerja/create.css')) : now()->timestamp }}">
@endpush
