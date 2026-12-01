@extends('layouts.app')
@section('title', 'Persetujuan Cuti')
@section('content')
<div class="container-fluid py-3">
    <h1>Persetujuan Cuti</h1>
    <p>Daftar pengajuan yang telah diteruskan kepada Anda.</p>
    <div class="card p-3"><div class="table-responsive"><table class="table">
        <thead><tr><th>Pemohon</th><th>Jenis cuti</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($items as $item)
            <tr><td>{{ $item->pegawai?->nama }}</td><td>{{ $item->jenisCuti?->nama }}</td><td>{{ $item->tanggal_mulai->format('d/m/Y') }} – {{ $item->tanggal_selesai->format('d/m/Y') }}</td><td>{{ $item->status_label }}</td><td><a class="btn btn-primary btn-sm" href="{{ route($prefix . 'show', $item->id) }}">Detail</a></td></tr>
        @empty
            <tr><td colspan="5">Belum ada pengajuan.</td></tr>
        @endforelse
        </tbody>
    </table></div>{{ $items->links() }}</div>
</div>
@endsection
