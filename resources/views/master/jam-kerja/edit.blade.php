@extends('layouts.app')

@section('title', 'Edit Jam ' . ($jenisJadwal === 'shift' ? 'Shift' : 'Normal'))

@section('content')
    <div class="master-jam-edit-page">


        <header class="master-jam-edit-heading">
            <div>
                <nav class="master-jam-edit-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.jam-kerja.index', ['jenis_jadwal' => $jenisJadwal]) }}">Jam Kerja</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Edit</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-pen-to-square"></i>
                    Edit Jam {{ $jenisJadwal === 'shift' ? 'Shift' : 'Normal' }}
                </h1>
                <p>Perbarui jam kerja dan lihat pratinjau rentang absen untuk jadwal ini.</p>
            </div>
        </header>



        <section class="master-jam-edit-form-card">
            <div class="master-jam-edit-form-title">
                <span><i class="fa-regular fa-clock"></i></span>
                <strong>FORMULIR PENGATURAN</strong>
                <code>ID: JAD-{{ str_pad($jamKerja->id, 2, '0', STR_PAD_LEFT) }}</code>
            </div>
            <div class="master-jam-edit-divider"></div>

            <form id="masterJamKerjaForm" action="{{ route('master.jam-kerja.update', $jamKerja) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="jenis_jadwal" value="{{ $jenisJadwal }}">

                @if ($jenisJadwal === 'shift')
                    <div class="master-jam-edit-field">
                        <label for="nomor_shift">Shift</label>
                        <select name="nomor_shift" id="nomor_shift" class="@error('nomor_shift') is-invalid @enderror" required>
                            @foreach ($shiftOptions as $nomorShift)
                                <option value="{{ $nomorShift }}"
                                    @selected((int) old('nomor_shift', $jamKerja->nomor_shift) === $nomorShift)>
                                    Shift {{ $nomorShift }} (Operator)
                                </option>
                            @endforeach
                        </select>
                        @error('nomor_shift')
                            <div class="master-jam-edit-error">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                <div class="master-jam-edit-field">
                    <label for="jabatan_id">Jabatan <small>(Opsional)</small></label>
                    <select name="jabatan_id" id="jabatan_id" class="@error('jabatan_id') is-invalid @enderror">
                        <option value="">Semua Jabatan</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id }}"
                                {{ old('jabatan_id', $jamKerja->jabatan_id) == $jabatan->id ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }}</option>
                        @endforeach
                    </select>
                    <p class="master-jam-edit-help"><i class="fa-regular fa-circle-question"></i> Berlaku umum untuk semua
                        jabatan apabila tidak dipilih spesifik.</p>
                    @error('jabatan_id')
                        <div class="master-jam-edit-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-jam-edit-field">
                    <label for="hari">Hari</label>
                    <select name="hari" id="hari" class="@error('hari') is-invalid @enderror">
                        <option value="">-- Pilih Hari --</option>
                        @foreach ($hariOptions as $hari)
                            <option value="{{ $hari }}"
                                {{ old('hari', $jamKerja->hari) === $hari ? 'selected' : '' }}>{{ $hari }}
                            </option>
                        @endforeach
                    </select>
                    @error('hari')
                        <div class="master-jam-edit-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="master-jam-edit-time-grid">
                    <div class="master-jam-edit-field">
                        <label for="jam_masuk">Jam Masuk Kerja</label>
                        <input type="time" name="jam_masuk" id="jam_masuk"
                            class="@error('jam_masuk') is-invalid @enderror"
                            value="{{ old('jam_masuk', \Carbon\Carbon::parse($jamKerja->jam_masuk)->format('H:i')) }}">
                        @error('jam_masuk')
                            <div class="master-jam-edit-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="master-jam-edit-field">
                        <label for="jam_pulang">Jam Pulang Kerja</label>
                        <input type="time" name="jam_pulang" id="jam_pulang"
                            class="@error('jam_pulang') is-invalid @enderror"
                            value="{{ old('jam_pulang', \Carbon\Carbon::parse($jamKerja->jam_pulang)->format('H:i')) }}">
                        @error('jam_pulang')
                            <div class="master-jam-edit-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="master-jam-edit-field">
                    <label for="toleransi_menit">Toleransi Keterlambatan (menit)</label>
                    <div class="master-jam-edit-number">
                        <input type="number" min="0" name="toleransi_menit" id="toleransi_menit"
                            class="@error('toleransi_menit') is-invalid @enderror"
                            value="{{ old('toleransi_menit', $jamKerja->toleransi_menit) }}">
                        <span>Menit</span>
                    </div>
                    <p class="master-jam-edit-help">Digunakan untuk perhitungan keterlambatan; batas absen masuk diatur terpisah.</p>
                    @error('toleransi_menit')
                        <div class="master-jam-edit-error">{{ $message }}</div>
                    @enderror
                </div>

                @include('master.jam-kerja.partials.window-fields')
                @include('master.jam-kerja.partials.window-preview')

                <div class="master-jam-edit-submit">
                    <button type="submit"><i class="fa-solid fa-download"></i> Update</button>
                    <a href="{{ route('master.jam-kerja.index', ['jenis_jadwal' => $jenisJadwal]) }}">Batal</a>
                </div>
            </form>
        </section>

        <aside class="master-jam-edit-note">
            <i class="fa-solid fa-circle-info"></i>
            <p><strong>Catatan Rentang Presensi:</strong> Jam buka dan batas absen masuk serta jam buka dan tutup absen
                pulang dapat diatur mandiri untuk jadwal <b>{{ $jamKerja->hari }}</b>. Presensi di luar rentang akan
                ditolak. @if ($jenisJadwal === 'shift') Jam pulang sebelum jam masuk berarti jadwal melewati tengah malam. @endif</p>
        </aside>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/jam-kerja/edit.css') }}?v={{ file_exists(public_path('css/master/jam-kerja/edit.css')) ? filemtime(public_path('css/master/jam-kerja/edit.css')) : now()->timestamp }}">
@endpush
