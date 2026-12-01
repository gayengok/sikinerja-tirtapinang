@extends('layouts.app')
@section('title', 'Template Surat Cuti')
@section('content')
<div class="master-potongan-page">
    <h1>{{ $versiBaru ? 'Buat Versi Baru' : ($template->exists ? 'Ubah Template' : 'Tambah Template') }}</h1>
    @foreach($errors->all() as $error) <p role="alert">{{ $error }}</p> @endforeach
    <form method="POST" enctype="multipart/form-data" action="{{ $versiBaru ? route('master.template-surat-cuti.versi', $template) : ($template->exists ? route('master.template-surat-cuti.update', $template) : route('master.template-surat-cuti.store')) }}">
        @csrf
        @if($template->exists && !$versiBaru) @method('PUT') @endif
        @php
            $fields = ['nama_template'=>'Nama Template','nama_perusahaan'=>'Nama Perusahaan','alamat_perusahaan'=>'Alamat','telepon_perusahaan'=>'Telepon','email_perusahaan'=>'Email','website_perusahaan'=>'Website','judul_surat'=>'Judul Surat','format_nomor_surat'=>'Format Nomor','isi_pembuka'=>'Isi Pembuka','isi_penutup'=>'Isi Penutup','tempat_terbit'=>'Tempat Terbit','footer_surat'=>'Footer'];
            $defaults = ['nama_perusahaan'=>'PDAM Tirta Pinang','judul_surat'=>'SURAT PERMOHONAN CUTI','format_nomor_surat'=>'{nomor_pengajuan}'];
        @endphp
        @foreach($fields as $field => $label)
            <div style="margin-bottom:12px">
                <label for="{{ $field }}">{{ $label }}</label>
                @if(in_array($field, ['alamat_perusahaan','isi_pembuka','isi_penutup','footer_surat']))
                    <textarea style="display:block;width:100%" id="{{ $field }}" name="{{ $field }}" rows="3">{{ old($field, $template->$field ?? '') }}</textarea>
                @else
                    <input style="display:block;width:100%" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $template->$field ?? ($defaults[$field] ?? '')) }}">
                @endif
            </div>
        @endforeach
        <label for="tindakan_logo">Logo</label>
        <select id="tindakan_logo" name="tindakan_logo">
            @foreach(($template->exists ? ['tetap'=>'Pertahankan'] : []) + ['tanpa_logo'=>'Tanpa logo','bawaan'=>'Logo bawaan','upload'=>'Unggah logo'] as $value => $label)
                <option value="{{ $value }}" @selected(old('tindakan_logo', $template->exists ? 'tetap' : 'tanpa_logo') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="file" name="logo" accept="image/png,image/jpeg">
        <div style="margin:12px 0">
            <label for="pengaturan_json">Pengaturan Tampilan (JSON)</label>
            <textarea id="pengaturan_json" name="pengaturan_json" rows="16" style="display:block;width:100%">{{ old('pengaturan_json', json_encode($template->pengaturan_tampilan ?? $template->pengaturanDefault(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
        </div>
        <button type="submit">Simpan</button>
        <a href="{{ route('master.template-surat-cuti.index') }}">Kembali</a>
    </form>
</div>
@endsection
