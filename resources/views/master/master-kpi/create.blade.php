@extends('layouts.app')
@section('title', 'Tambah Master KPI')
@section('content')
    <div class="master-kpi-create">
        <header class="master-kpi-create-heading">
            <div>
                <nav class="master-kpi-create-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.master-kpi.index') }}">Master KPI</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Tambah</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-bullseye"></i>
                    Tambah Master KPI
                </h1>
                <p>Tambahkan indikator kinerja utama baru untuk jabatan target.</p>
            </div>
        </header>


        <section class="master-kpi-create-card">
            <div class="master-kpi-create-card-title"><span><i class="fa-solid fa-bullseye"></i></span>
                <h2>Indikator Kinerja Utama (KPI)</h2><b>Mode Input</b>
            </div>



            <form action="{{ route('master.master-kpi.store') }}" method="POST">@csrf
                <div class="master-kpi-create-field"><label for="jabatan_id">Jabatan <em>*</em><small>Wajib
                            dipilih</small></label><select name="jabatan_id" id="jabatan_id"
                        class="@error('jabatan_id') invalid @enderror">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id }}"
                                {{ old('jabatan_id', $jabatanId) == $jabatan->id ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }} ({{ $jabatan->divisi->nama_divisi ?? '-' }})</option>
                        @endforeach
                    </select>
                    <p>Pilih jabatan yang akan dievaluasi melalui indikator ini.</p>
                    @error('jabatan_id')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kpi-create-field"><label for="indikator">Indikator Kinerja Utama (KPI)
                        <em>*</em><small>Wajib
                            diisi</small></label><input type="text" name="indikator" id="indikator"
                        value="{{ old('indikator') }}" placeholder="Contoh: Jumlah Meter Dibaca"
                        class="@error('indikator') invalid @enderror">
                    @error('indikator')
                        <b>{{ $message }}</b>
                    @enderror
                </div>


                <div class="master-kpi-create-two">
                    <div class="master-kpi-create-field"><label for="target_default">Target <em>*</em></label><input
                            type="number" step="0.01" name="target_default" id="target_default"
                            value="{{ old('target_default') }}" placeholder="0"
                            class="@error('target_default') invalid @enderror">
                        @error('target_default')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>


                    <div class="master-kpi-create-field"><label for="bobot">Bobot (%) <em>*</em></label>
                        <div class="suffix-input"><input type="number" step="0.01" min="0" max="100"
                                name="bobot" id="bobot" value="{{ old('bobot') }}" placeholder="0"
                                class="@error('bobot') invalid @enderror"><span>%</span></div>
                        @error('bobot')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                </div><small class="master-kpi-total">Total bobot seluruh KPI per jabatan wajib tepat 100% saat perhitungan.</small>

                <div class="master-kpi-create-two">
                    <div class="master-kpi-create-field"><label for="arah_capaian">Arah Capaian</label>
                        <select name="arah_capaian" id="arah_capaian">
                            <option value="maksimal" @selected(old('arah_capaian', 'maksimal') === 'maksimal')>Maksimal</option>
                            <option value="minimal" @selected(old('arah_capaian') === 'minimal')>Minimal</option>
                        </select>
                    </div>
                    <div class="master-kpi-create-field"><label for="batas_capaian">Batas Capaian (%)</label>
                        <div class="suffix-input"><input type="number" step="0.01" min="0" max="110"
                                name="batas_capaian" id="batas_capaian"
                                value="{{ old('batas_capaian', $batasCapaianDefault) }}"><span>%</span></div>
                        @error('batas_capaian')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                </div>

                <div class="master-kpi-create-two">
                    <div class="master-kpi-create-field"><label for="realisasi">Realisasi</label><input type="number"
                            step="0.01" min="0" name="realisasi" id="realisasi" value="{{ old('realisasi') }}"
                            placeholder="0" class="@error('realisasi') invalid @enderror">
                        @error('realisasi')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                    <div class="master-kpi-create-field"><label for="persen_capaian">% Capaian</label>
                        <div class="suffix-input"><input type="number" step="0.01" min="0" name="persen_capaian"
                                id="persen_capaian" value="{{ old('persen_capaian') }}" placeholder="0"
                                class="@error('persen_capaian') invalid @enderror"><span>%</span></div>
                        @error('persen_capaian')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                </div>

                <div class="master-kpi-create-two">
                    <div class="master-kpi-create-field"><label for="skor">Skor (1–5)</label><input type="number"
                            min="1" max="5" name="skor" id="skor" value="{{ old('skor') }}"
                            placeholder="1 - 5" class="@error('skor') invalid @enderror">
                        @error('skor')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                    <div class="master-kpi-create-field"><label for="keterangan">Keterangan</label>
                        <textarea name="keterangan" id="keterangan" rows="3" placeholder="Tambahkan keterangan KPI..."
                            class="@error('keterangan') invalid @enderror">{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <b>{{ $message }}</b>
                        @enderror
                    </div>
                </div>

                <div class="master-kpi-direction-note"><strong>Keterangan Arah:</strong> <span>Maksimal</span> = semakin
                    tinggi capaian semakin baik. <b>Minimal</b> = semakin rendah capaian semakin baik (misal angka
                    kebocoran).</div>
                <div class="master-kpi-create-actions"><button type="submit"><i class="fa-regular fa-floppy-disk"></i>
                        Simpan Master KPI</button><a href="{{ route('master.master-kpi.index') }}">Batal</a></div>


            </form>

        </section>


        <aside class="master-kpi-tip"><span><i class="fa-regular fa-circle-check"></i></span>
            <div><strong>Standar Indikator KPI</strong>
                <p>Setiap indikator yang disimpan akan langsung terhubung ke modul penilaian kinerja bulanan pegawai pada
                    unit jabatan terkait.</p>
            </div>
        </aside>
    </div>
@endsection




@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kpi/create.css') }}?v={{ file_exists(public_path('css/master/master-kpi/create.css')) ? filemtime(public_path('css/master/master-kpi/create.css')) : now()->timestamp }}">
@endpush
