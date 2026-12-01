@extends('layouts.app')
@section('title', 'Jenis Cuti')
@section('content')
<div class="master-potongan-page">
    <header class="master-potongan-heading">
        <div><h1>Master Jenis Cuti</h1><a href="{{ route('master.kategori-cuti.index') }}">Kategori Cuti</a><p>Kelola kebijakan cuti pegawai.</p></div>
        <a href="{{ route('master.jenis-cuti.create') }}" class="master-potongan-add-desktop">Tambah Jenis Cuti</a>
    </header>
    <a href="{{ route('master.jenis-cuti.create') }}" class="master-potongan-add">Tambah Jenis Cuti</a>
    @foreach(['success', 'error'] as $type)
        @if(session($type))<p role="alert">{{ session($type) }}</p>@endif
    @endforeach
    <form method="GET" class="master-potongan-search">
        <div><input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kode"></div>
        <button type="submit">Cari</button>
    </form>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;text-align:left">
            <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Periode</th><th>Kuota</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($jenisCutis as $item)
                <tr>
                    <td>{{ $item->kode }}</td><td>{{ $item->nama }}</td><td>{{ $item->kategoriCuti?->nama ?? '-' }}</td><td>{{ str_replace('_', ' ', $item->periode_kuota) }}</td><td>{{ $item->kuota_hari ?? 'Tanpa batas' }}</td><td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td style="padding:12px">
                        <a href="{{ route('master.jenis-cuti.edit', $item) }}">Ubah</a>
                        <form method="POST" action="{{ route('master.jenis-cuti.status', $item) }}" style="display:inline">
                            @csrf @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $item->is_active ? 0 : 1 }}">
                            <button type="submit">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                        @if(!$item->kuota_cutis_count && !$item->pengajuan_cutis_count && !$item->aturan_pemicu_count && !$item->aturan_target_count && !$item->riwayat_cuti_count)
                            <form method="POST" action="{{ route('master.jenis-cuti.destroy', $item) }}" style="display:inline" onsubmit="return confirm('Hapus jenis cuti ini?')">
                                @csrf @method('DELETE')
                                <button type="submit">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada jenis cuti.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $jenisCutis->links() }}
</div>
@endsection
