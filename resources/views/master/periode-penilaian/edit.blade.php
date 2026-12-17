@extends('layouts.app')
@section('title', 'Edit Periode Penilaian')
@section('content')
    <div class="master-periode-form-page">

        <header class="master-periode-form-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-calendar-check"></i>
                    Edit Periode Penilaian
                </h1>
                <p>Perbarui rentang waktu dan konfigurasi siklus penilaian kinerja pegawai.</p>
            </div>
        </header>

        <section class="master-periode-form-card">
            <form action="{{ route('master.periode-penilaian.update', $periodePenilaian) }}" method="POST">@csrf
                @method('PUT')
                <div class="master-periode-form-field"><label for="nama_periode">Nama Periode <b>*</b><small>Format: Bulan
                            Tahun</small></label><input type="text" name="nama_periode" id="nama_periode"
                        value="{{ old('nama_periode', $periodePenilaian->nama_periode) }}"
                        class="@error('nama_periode') is-invalid @enderror">
                    @error('nama_periode')
                        <em>{{ $message }}</em>
                    @enderror
                </div>
                <div class="master-periode-form-date">
                    <div class="master-periode-form-field"><label for="tanggal_mulai">Tanggal Mulai <b>*</b></label><input
                            type="date" name="tanggal_mulai" id="tanggal_mulai"
                            value="{{ old('tanggal_mulai', \Carbon\Carbon::parse($periodePenilaian->tanggal_mulai)->format('Y-m-d')) }}"
                            class="@error('tanggal_mulai') is-invalid @enderror">
                        <p>Mulai aktif</p>
                        @error('tanggal_mulai')
                            <em>{{ $message }}</em>
                        @enderror
                    </div>
                    <div class="master-periode-form-field"><label for="tanggal_selesai">Tanggal Selesai
                            <b>*</b></label><input type="date" name="tanggal_selesai" id="tanggal_selesai"
                            value="{{ old('tanggal_selesai', \Carbon\Carbon::parse($periodePenilaian->tanggal_selesai)->format('Y-m-d')) }}"
                            class="@error('tanggal_selesai') is-invalid @enderror">
                        <p>Batas akhir</p>
                        @error('tanggal_selesai')
                            <em>{{ $message }}</em>
                        @enderror
                    </div>
                </div>
                <div class="master-periode-estimate"><i class="fa-regular fa-clock"></i><span>Estimasi
                        Durasi:</span><strong>Perbarui tanggal</strong></div>
                <div class="master-periode-form-field"><label for="status">Status <b>*</b></label><select name="status"
                        id="status" class="@error('status') is-invalid @enderror">
                        <option value="draft" {{ old('status', $periodePenilaian->status) === 'draft' ? 'selected' : '' }}>
                            Draft (Belum
                            Dipublikasi)</option>
                        <option value="berjalan"
                            {{ old('status', $periodePenilaian->status) === 'berjalan' ? 'selected' : '' }}>Berjalan
                        </option>
                        <option value="final" {{ old('status', $periodePenilaian->status) === 'final' ? 'selected' : '' }}>
                            Final</option>
                    </select>
                    <p>Status menentukan apakah periode dapat menjadi acuan penilaian aktif.</p>
                    @error('status')
                        <em>{{ $message }}</em>
                    @enderror
                </div>
                <div class="master-periode-info"><i class="fa-solid fa-circle-info"></i>
                    <p><strong>Informasi Siklus:</strong> Perubahan periode akan digunakan sebagai acuan absensi, logbook,
                        dan kalkulasi Tukin sesuai statusnya.</p>
                </div>
                <div class="master-periode-form-actions"><button type="submit"><i class="fa-solid fa-floppy-disk"></i>
                        Perbarui Periode</button><a href="{{ route('master.periode-penilaian.index') }}">Batal</a></div>
            </form>
        </section>

    </div>
@endsection


@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/periode-penilaian/edit.css') }}?v={{ file_exists(public_path('css/master/periode-penilaian/edit.css')) ? filemtime(public_path('css/master/periode-penilaian/edit.css')) : now()->timestamp }}">
@endpush
