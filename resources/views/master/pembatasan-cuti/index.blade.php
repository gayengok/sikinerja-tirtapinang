@extends('layouts.app')
@section('title', 'Aturan Pembatasan Cuti')
@section('content')
<div class="master-potongan-page">
<h1>Aturan Pembatasan Cuti</h1>
<p>Perubahan hanya tersedia sebelum kuota atau pengajuan tercatat.</p>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@if(session('success'))<p>{{ session('success') }}</p>@endif
<details><summary>Tambah data</summary>
<form method="POST" action="{{ route('master.pembatasan-cuti.store') }}" style="display:grid;gap:8px">@csrf
@include('master.pembatasan-cuti._form', ['item'=>null])
</form></details>
@forelse($items as $item)
<details style="margin:16px 0"><summary>#{{ $item->id }} — {{ $item->pemicu?->nama }} — {{ $item->target?->nama }}</summary>
<form method="POST" action="{{ route('master.pembatasan-cuti.update',$item) }}" style="display:grid;gap:8px">@csrf @method('PUT')
@include('master.pembatasan-cuti._form')
</form>
<form method="POST" action="{{ route('master.pembatasan-cuti.destroy',$item) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button>Hapus</button></form>
</details>
@empty<p>Belum ada data.</p>@endforelse
{{ $items->links() }}
</div>
@endsection
