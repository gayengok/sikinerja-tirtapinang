@extends('layouts.app')
@section('title', 'Template Surat Cuti')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/master/cuti-category.css') }}?v={{ file_exists(public_path('css/master/cuti-category.css')) ? filemtime(public_path('css/master/cuti-category.css')) : now()->timestamp }}">
@endpush

@section('content')
<div class="cuti-category">
    <header class="cc-header">
        <div>
            <div class="cc-eyebrow"><span class="cc-eyebrow-dot"></span> MANAJEMEN CUTI</div>
            <h1>{{ $versiBaru ? 'Buat Versi Baru' : ($template->exists ? 'Ubah Template' : 'Tambah Template') }}</h1>
            <p>Kelola identitas perusahaan, isi surat dan pengaturan tampilan.</p>
        </div>
        <a class="cc-button cc-button-secondary" href="{{ route('master.template-surat-cuti.index') }}"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
    </header>
    @if($errors->any())
        <div class="cc-alert is-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $versiBaru ? route('master.template-surat-cuti.versi', $template) : ($template->exists ? route('master.template-surat-cuti.update', $template) : route('master.template-surat-cuti.store')) }}">
        @csrf
        @if($template->exists && !$versiBaru) @method('PUT') @endif
        @php
            $groups = [
                'Identitas Perusahaan' => ['nama_template'=>'Nama Template','nama_perusahaan'=>'Nama Perusahaan','alamat_perusahaan'=>'Alamat','telepon_perusahaan'=>'Telepon','email_perusahaan'=>'Email','website_perusahaan'=>'Website'],
                'Isi Surat' => ['judul_surat'=>'Judul Surat','format_nomor_surat'=>'Format Nomor','isi_pembuka'=>'Isi Pembuka','isi_penutup'=>'Isi Penutup','tempat_terbit'=>'Tempat Terbit','footer_surat'=>'Footer'],
            ];
            $defaults = ['nama_perusahaan'=>'PDAM Tirta Pinang','judul_surat'=>'SURAT PERMOHONAN CUTI','format_nomor_surat'=>'{nomor_pengajuan}'];
        @endphp
        @foreach($groups as $heading => $fields)
            <section class="cc-panel">
                <div class="cc-section-heading"><div class="cc-section-label"><i class="fa-solid fa-file-lines"></i> Konfigurasi</div><h2>{{ $heading }}</h2></div>
                <div class="cc-form-grid">
                    @foreach($fields as $field => $label)
                        <div>
                            <label class="cc-form-label" for="{{ $field }}">{{ $label }}</label>
                            @if(in_array($field, ['alamat_perusahaan','isi_pembuka','isi_penutup','footer_surat']))
                                <textarea class="cc-textarea" id="{{ $field }}" name="{{ $field }}" rows="3">{{ old($field, $template->$field ?? '') }}</textarea>
                            @else
                                <input class="cc-input" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $template->$field ?? ($defaults[$field] ?? '')) }}">
                            @endif
                            @error($field)<div class="cc-alert is-error">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        <section class="cc-panel">
            <div class="cc-section-heading"><div class="cc-section-label"><i class="fa-solid fa-image"></i> Identitas Visual</div><h2>Logo dan Pengaturan Tampilan</h2></div>
            <div class="cc-form-grid">
                <div>
                    <label class="cc-form-label" for="tindakan_logo">Logo</label>
                    <select class="cc-select" id="tindakan_logo" name="tindakan_logo">
                        @foreach(($template->exists ? ['tetap'=>'Pertahankan'] : []) + ['tanpa_logo'=>'Tanpa logo','bawaan'=>'Logo bawaan','upload'=>'Unggah logo'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('tindakan_logo', $template->exists ? 'tetap' : 'tanpa_logo') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="cc-form-label" for="logo">File Logo</label><input id="logo" type="file" name="logo" accept="image/png,image/jpeg"></div>
                <div><label class="cc-form-label" for="pengaturan_json">Pengaturan Tampilan (JSON)</label><textarea class="cc-textarea" id="pengaturan_json" name="pengaturan_json" rows="16">{{ old('pengaturan_json', json_encode($template->pengaturan_tampilan ?? $template->pengaturanDefault(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea></div>
            </div>
        </section>
        <div class="cc-panel"><div class="cc-actions cc-actions--end"><a class="cc-button cc-button-secondary" href="{{ route('master.template-surat-cuti.index') }}">Batal</a><button class="cc-button cc-button-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Template</button></div></div>
    </form>
</div>
@endsection
