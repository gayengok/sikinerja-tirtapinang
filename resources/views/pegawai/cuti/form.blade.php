@extends(auth()->user()->role === 'pegawai' ? 'layouts.apps' : 'layouts.app')
@section('title', 'Pengajuan Cuti')
@section('content')
<div class="container py-3">
    <a href="{{ route(auth()->user()->role . '.cuti.index') }}">Kembali</a>
    <h1>{{ $draft ? 'Ubah Draft' : 'Ajukan Cuti' }}</h1>
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $draft ? route(auth()->user()->role . '.cuti.update', $draft->id) : route(auth()->user()->role . '.cuti.store') }}">
        @csrf
        @if ($draft) @method('PUT') @endif
        <label class="form-label">Jenis Cuti</label>
        <select class="form-select mb-3" name="jenis_cuti_id" required>
            <option value="">Pilih jenis cuti</option>
            @foreach ($jenis as $item)
                <option value="{{ $item->id }}" @selected(old('jenis_cuti_id', $draft?->jenis_cuti_id) == $item->id)>{{ $item->nama }}</option>
            @endforeach
        </select>
        <label class="form-label">Tanggal Mulai</label><input class="form-control mb-3" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $draft?->tanggal_mulai?->format('Y-m-d')) }}" required>
        <label class="form-label">Tanggal Selesai</label><input class="form-control mb-3" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $draft?->tanggal_selesai?->format('Y-m-d')) }}" required>
        <label class="form-label">Alasan</label><textarea class="form-control mb-3" name="alasan" required>{{ old('alasan', $draft?->alasan) }}</textarea>
        <label class="form-label">Lampiran (PDF/JPG/PNG, maks. 10 MB)</label><input class="form-control mb-3" type="file" name="lampiran" accept=".pdf,.jpg,.jpeg,.png">
        @if ($draft?->lampiran) <p>Lampiran lama tetap disimpan jika tidak diganti.</p> @endif
        <button class="btn btn-primary">Simpan Draft</button>
    </form>
</div>
@endsection
