@extends('layouts.app')

@section('title', 'Master Kompetensi')

@section('content')
    @php
        $kompetensi = $masterKompetensis->getCollection();
    @endphp
    <div class="master-kompetensi-page">

        <header class="master-kompetensi-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-user-check"></i>
                    Master Kompetensi
                </h1>
                <p>Kelola standar perilaku &amp; penilaian pegawai</p>
            </div>
            <a href="{{ route('master.master-kompetensi.create') }}">
                <i class="fa-solid fa-plus"></i> Tambah
            </a>
        </header>


        <div class="master-kompetensi-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search"
                placeholder="Cari indikator atau kompetensi..."></div>
        <div class="master-kompetensi-tabs"><span class="active">Semua ({{ $masterKompetensis->total() }})</span><span>Semua
                Jabatan ({{ $kompetensi->count() }})</span><span>Struktural</span><span>Fungsional</span></div>
        <div class="master-kompetensi-list-head"><span>DAFTAR KOMPETENSI AKTIF</span><span>URUTAN 1 -
                {{ $masterKompetensis->total() }}</span></div>

        <div class="master-kompetensi-table-wrap">
            <table class="master-kompetensi-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama Kompetensi</th>
                        <th scope="col">Target Jabatan</th>
                        <th scope="col">Urutan Tampil</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="master-kompetensi-table-actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($masterKompetensis as $komp)
                        <tr>
                            <td><span
                                    class="master-kompetensi-table-number">{{ $loop->iteration + ($masterKompetensis->currentPage() - 1) * $masterKompetensis->perPage() }}</span>
                            </td>
                            <td><strong class="master-kompetensi-table-name">{{ $komp->nama_kompetensi }}</strong></td>
                            <td><span
                                    class="master-kompetensi-table-role">{{ $komp->jabatan_id ? $komp->jabatan->nama_jabatan ?? '-' : 'Semua Jabatan' }}</span>
                            </td>
                            <td><span class="master-kompetensi-table-order">Urutan ke-{{ $komp->urutan }}</span></td>
                            <td><span class="master-kompetensi-table-status"><i class="fa-solid fa-circle"></i> Aktif</span>
                            </td>
                            <td>
                                <div class="master-kompetensi-table-actions">
                                    <a href="{{ route('master.master-kompetensi.edit', $komp) }}"
                                        aria-label="Edit {{ $komp->nama_kompetensi }}" title="Edit"><i
                                            class="fa-regular fa-pen-to-square"></i></a>
                                    <form action="{{ route('master.master-kompetensi.destroy', $komp) }}" method="POST"
                                        class="form-delete" data-confirm-message="Yakin ingin menghapus kompetensi ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $komp->nama_kompetensi }}"
                                            title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="master-kompetensi-table-empty" colspan="6">Belum ada data kompetensi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="master-kompetensi-list">
            @forelse($masterKompetensis as $komp)
                <article class="master-kompetensi-card">
                    <div class="master-kompetensi-card-main"><span
                            class="master-kompetensi-number">{{ $loop->iteration + ($masterKompetensis->currentPage() - 1) * $masterKompetensis->perPage() }}</span>
                        <div class="master-kompetensi-content">
                            <h2>{{ $komp->nama_kompetensi }}</h2>
                            <div>
                                <b>{{ $komp->jabatan_id ? $komp->jabatan->nama_jabatan ?? '-' : 'Semua Jabatan' }}</b><span>Urutan
                                    ke-{{ $komp->urutan }}</span>
                            </div>
                        </div>
                        <div class="master-kompetensi-actions"><a
                                href="{{ route('master.master-kompetensi.edit', $komp) }}" aria-label="Edit"><i
                                    class="fa-solid fa-pen-to-square"></i></a>
                            <form action="{{ route('master.master-kompetensi.destroy', $komp) }}" method="POST"
                                class="form-delete" data-confirm-message="Yakin ingin menghapus kompetensi ini?">@csrf
                                @method('DELETE')<button type="submit" aria-label="Hapus"><i
                                        class="fa-regular fa-trash-can"></i></button></form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="master-kompetensi-empty"><i class="fa-regular fa-folder-open"></i><strong>Belum ada data
                        kompetensi.</strong></div>
            @endforelse
        </div>
        <aside class="master-kompetensi-note"><span><i class="fa-solid fa-circle-info"></i></span>
            <div><strong>Ketentuan Penilaian Kompetensi</strong>
                <p>Kompetensi dasar berlaku untuk seluruh jenjang jabatan pegawai Perumdam Tirta Pinang dan dinilai secara
                    periodik beriringan dengan capaian target KPI.</p>
            </div>
        </aside>
        <div class="master-kompetensi-pagination">{{ $masterKompetensis->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kompetensi/index.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi/index.css')) ? filemtime(public_path('css/master/master-kompetensi/index.css')) : now()->timestamp }}">
@endpush

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/master/master-kompetensi.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi.css')) ? filemtime(public_path('css/master/master-kompetensi.css')) : now()->timestamp }}">
@endpush
