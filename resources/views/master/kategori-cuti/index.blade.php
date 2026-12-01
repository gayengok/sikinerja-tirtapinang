@extends('layouts.app')
@section('title', 'Kategori Cuti')
@section('content')
<div class="master-potongan-page">
<h1>Master Kategori Cuti</h1>
<a href="{{ route('master.jenis-cuti.index') }}">Jenis Cuti</a>
@foreach(['success','error'] as $type)
@if(session($type))<p role="alert">{{ session($type) }}</p>@endif
@endforeach
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<h2>Tambah kategori</h2>
<form method="POST" action="{{ route('master.kategori-cuti.store') }}">
@csrf
@include('master.kategori-cuti._form', ['kategori' => null])
</form>
@foreach($kategoris as $kategori)
<section class="master-potongan-create-card">
<h2>{{ $kategori->nama }} ({{ $kategori->jenis_cutis_count }} jenis)</h2>
<form method="POST" action="{{ route('master.kategori-cuti.update', $kategori) }}">
@csrf @method('PUT')
@include('master.kategori-cuti._form')
</form>
@if(!$kategori->jenis_cutis_count)
<form method="POST" action="{{ route('master.kategori-cuti.destroy', $kategori) }}" onsubmit="return confirm('Hapus kategori?')">
@csrf @method('DELETE')
<button type="submit">Hapus</button>
</form>
@endif
</section>
@endforeach
</div>
@endsection
