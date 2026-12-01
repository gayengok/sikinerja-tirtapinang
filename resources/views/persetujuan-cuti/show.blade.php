@extends('layouts.app')
@section('title', 'Detail Persetujuan Cuti')
@section('content')
<div class="container-fluid py-3">
    <a href="{{ route($prefix . 'index') }}">Kembali</a>
    <h1>Detail Persetujuan Cuti</h1>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div class="card p-3 mb-3">
        <h3>{{ $item->pegawai?->nama }}</h3>
        <p>{{ $item->nomor_pengajuan }} | {{ $item->jenisCuti?->nama }} | {{ $item->status_label }}</p>
        <p>{{ $item->tanggal_mulai->format('d/m/Y') }} – {{ $item->tanggal_selesai->format('d/m/Y') }} ({{ $item->jumlah_hari_diajukan }} hari)</p>
        <p>Alasan: {{ $item->alasan }}</p>
        @if($item->suratPermohonanFinal)<a href="{{ route($prefix . 'surat', $item->id) }}">Unduh surat permohonan</a>@endif
        @if($item->skCutiTerbit)<a href="{{ route($prefix . 'sk', $item->id) }}">Unduh SK {{ $item->skCutiTerbit->nomor_sk }}</a>@endif
    </div>
    <div class="card p-3 mb-3"><h3>Riwayat persetujuan</h3>
        @foreach($item->persetujuans as $p)
            <p>{{ $p->role_label }} — {{ $p->approver?->nama }} — {{ $p->status_label }} | Disetujui: {{ $p->jumlah_hari_disetujui }} | Ditolak: {{ $p->jumlah_hari_ditolak }}<br>{{ $p->catatan }}</p>
        @endforeach
        <h3>Detail tanggal</h3>
        @foreach($item->details as $detail)<div>{{ $detail->tanggal->format('d/m/Y') }} — {{ $detail->status }}</div>@endforeach
    </div>
    @if($aktif && $item->status === 'pending_' . auth()->user()->role)
        <form class="card p-3" method="POST" enctype="multipart/form-data" action="{{ route($prefix . 'proses', $item->id) }}">
            @csrf
            <h3>Pilih tanggal yang disetujui</h3>
            <p>Tanggal yang tidak dicentang akan ditolak. Catatan wajib untuk penolakan.</p>
            @foreach($aktif->tanggal_diterima ?? [] as $tanggal)
                <label class="d-block"><input type="checkbox" name="tanggal_disetujui[]" value="{{ $tanggal }}" @checked(in_array($tanggal, old('tanggal_disetujui', $aktif->tanggal_diterima ?? [])))> {{ $tanggal }}</label>
            @endforeach
            <label class="mt-3">Catatan</label><textarea class="form-control" name="catatan" rows="3">{{ old('catatan') }}</textarea>
            @if(auth()->user()->role === 'direktur')
                <p class="mt-3">Isi data SK untuk menyetujui cuti. Penolakan seluruhnya tidak memerlukan SK.</p>
                <label>Nomor SK</label><input class="form-control" name="nomor_sk" value="{{ old('nomor_sk') }}">
                <label>Tanggal SK</label><input class="form-control" type="date" name="tanggal_sk" value="{{ old('tanggal_sk', now('Asia/Jakarta')->toDateString()) }}">
                <label>File SK (PDF maksimal 10 MB)</label><input class="form-control" type="file" name="file_sk" accept="application/pdf">
            @endif
            <div class="mt-3"><button class="btn btn-primary" name="keputusan" value="proses" onclick="return confirm('Simpan keputusan tanggal terpilih?')">{{ auth()->user()->role === 'direktur' ? 'Finalisasi SK' : 'Simpan Persetujuan' }}</button> <button class="btn btn-danger" name="keputusan" value="tolak" onclick="return confirm('Tolak seluruh tanggal pada tahapan ini?')">Tolak Seluruhnya</button></div>
        </form>
    @endif
</div>
@endsection
