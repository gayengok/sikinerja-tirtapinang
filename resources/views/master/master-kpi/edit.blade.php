@extends('layouts.app')
@section('title', 'Edit Master KPI')
@section('content')
    <div class="master-kpi-edit">

        <header class="master-kpi-edit-heading">
            <div>
                <nav class="master-kpi-edit-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.master-kpi.index') }}">Master KPI</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Edit</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-pen-to-square"></i>
                    Edit Master KPI
                </h1>
                <p>Kelola data parameter target kinerja organisasi</p>
            </div>
        </header>

        <aside class="master-kpi-rule"><i class="fa-solid fa-circle-info"></i>
            <div><strong>Informasi Ketentuan Bobot:</strong>
                <p>Total bobot KPI untuk satu jabatan harus tepat <b>60% atau 100%</b>; bobot dinormalisasi sebelum porsi KPI 60% diterapkan.</p>
            </div>
        </aside>
        <section class="master-kpi-edit-card">
            <div class="master-kpi-edit-card-title"><span><i class="fa-solid fa-pen-to-square"></i></span>
                <h2>Formulir Indikator</h2><code>ID: KPI-{{ str_pad($masterKpi->id, 3, '0', STR_PAD_LEFT) }}</code>
            </div>
            <form action="{{ route('master.master-kpi.update', $masterKpi) }}" method="POST">@csrf @method('PUT')
                <div class="master-kpi-edit-field"><label for="jabatan_id">Jabatan
                        <em>*</em><small>{{ $masterKpi->jabatan->divisi->nama_divisi ?? '-' }}</small></label><select
                        name="jabatan_id" id="jabatan_id" class="@error('jabatan_id') invalid @enderror">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id }}"
                                {{ old('jabatan_id', $masterKpi->jabatan_id) == $jabatan->id ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }} ({{ $jabatan->divisi->nama_divisi ?? '-' }})</option>
                        @endforeach
                    </select>
                    @error('jabatan_id')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kpi-edit-field"><label for="indikator">Indikator Kinerja <em>*</em><small>Nama Metrik
                            Utama</small></label>
                    <div class="edit-kpi-input"><input type="text" name="indikator" id="indikator"
                            value="{{ old('indikator', $masterKpi->indikator) }}"
                            class="@error('indikator') invalid @enderror"><i class="fa-solid fa-pen"></i></div>
                    @error('indikator')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kpi-edit-two">
                    <div class="master-kpi-edit-field"><label for="target_default">Target</label>
                        <input type="number" step="0.01" name="target_default" id="target_default"
                            value="{{ old('target_default', $masterKpi->target_default) }}"
                            class="@error('target_default') invalid @enderror">
                        @error('target_default')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                    <div class="master-kpi-edit-field"><label for="bobot">Bobot (%) <em>*</em></label>
                        <div class="suffix-input"><input type="number" step="0.01" min="0" max="100"
                                name="bobot" id="bobot" value="{{ old('bobot', $masterKpi->bobot) }}"
                                class="@error('bobot') invalid @enderror"><span>%</span></div>
                        @error('bobot')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                    <div class="master-kpi-edit-two">
                        <div class="master-kpi-edit-field"><label for="arah_capaian">Arah Capaian</label>
                            <select name="arah_capaian" id="arah_capaian">
                                <option value="maksimal" @selected(old('arah_capaian', $masterKpi->arah_capaian) === 'maksimal')>Maksimal</option>
                                <option value="minimal" @selected(old('arah_capaian', $masterKpi->arah_capaian) === 'minimal')>Minimal</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="master-kpi-accumulation">
                    <div><span>Bobot indikator ini:</span><strong>{{ number_format($masterKpi->bobot, 2) }}%
                            (Tersimpan)</strong></div>
                    <div class="master-kpi-progress"><i style="width:{{ min((float) $masterKpi->bobot, 100) }}%"></i></div>
                    <p><b>Arah capaian:</b> <em>{{ ucfirst($masterKpi->arah_capaian) }}</em> berarti
                        {{ $masterKpi->arah_capaian === 'maksimal' ? 'semakin tinggi realisasi capaian, semakin baik.' : 'semakin rendah realisasi capaian, semakin baik.' }}
                    </p>
                </div>
                <div class="master-kpi-edit-actions"><button type="submit"><i class="fa-regular fa-floppy-disk"></i>
                        Update</button><a href="{{ route('master.master-kpi.index') }}">Batal</a></div>
            </form>

        </section>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kpi/edit.css') }}?v={{ file_exists(public_path('css/master/master-kpi/edit.css')) ? filemtime(public_path('css/master/master-kpi/edit.css')) : now()->timestamp }}">
@endpush
