@extends('layouts.app')

@section('title', 'Periode Penilaian')

@section('content')
    @php
        $periodeAktif = $periodePenilaians->getCollection()->firstWhere('status', 'berjalan');
    @endphp

    <div class="master-periode-page">
        <header class="master-periode-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-calendar-check"></i>
                    Periode Penilaian
                </h1>
                <p>Kelola periode penilaian kinerja pegawai</p>
            </div>
            <a href="{{ route('master.periode-penilaian.create') }}" class="master-periode-add-desktop">
                <i class="fa-solid fa-plus"></i> Tambah Periode
            </a>
        </header>

        <a href="{{ route('master.periode-penilaian.create') }}" class="master-periode-add">
            <i class="fa-solid fa-plus"></i> Tambah Periode
        </a>

        <section class="master-periode-summary" aria-label="Ringkasan periode penilaian">
            <article><span class="master-periode-summary-icon blue"><i class="fa-regular fa-calendar"></i></span>
                <div><small>Total Periode</small><strong>{{ $statusCounts['semua'] }}</strong><span>Periode</span></div>
            </article>
            <article><span class="master-periode-summary-icon orange"><i class="fa-solid fa-arrows-rotate"></i></span>
                <div><small>Periode Berjalan</small><strong>{{ $statusCounts['berjalan'] }}</strong><span>Aktif</span></div>
            </article>
            <article><span class="master-periode-summary-icon green"><i class="fa-solid fa-circle-check"></i></span>
                <div><small>Selesai</small><strong>{{ $statusCounts['selesai'] }}</strong><span>Selesai</span></div>
            </article>
            <article><span class="master-periode-summary-icon gray"><i class="fa-regular fa-file-lines"></i></span>
                <div><small>Draft</small><strong>{{ $statusCounts['draft'] }}</strong><span>Draft</span></div>
            </article>
        </section>

        @if ($periodeAktif)
            <section class="master-periode-active">
                <div class="master-periode-active-top">
                    <span>PERIODE SEDANG AKTIF</span>
                    <b><i class="fa-solid fa-circle"></i> Berjalan</b>
                </div>
                <h2>{{ $periodeAktif->nama_periode }}</h2>
                <div class="master-periode-active-footer">
                    <span><i class="fa-regular fa-calendar"></i>
                        {{ \Carbon\Carbon::parse($periodeAktif->tanggal_mulai)->translatedFormat('d M Y') }} -
                        {{ \Carbon\Carbon::parse($periodeAktif->tanggal_selesai)->translatedFormat('d M Y') }}</span>
                    <strong>Aktif</strong>
                </div>
            </section>
        @endif

        <div class="master-periode-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" placeholder="Cari nama periode atau bulan...">
        </div>

        <div class="master-periode-tabs">
            <span class="active">Semua ({{ $statusCounts['semua'] }})</span>
            <span>Berjalan ({{ $statusCounts['berjalan'] }})</span>
            <span>Selesai ({{ $statusCounts['selesai'] }})</span>
            <span>Draft ({{ $statusCounts['draft'] }})</span>
            <label class="master-periode-status-filter">Filter Arsip:
                <select aria-label="Filter status arsip">
                    <option>Semua Status</option>
                    <option>Aktif</option>
                    <option>Arsip</option>
                </select>
            </label>
        </div>

        <div class="master-periode-table-wrap">
            <table class="master-periode-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama Periode</th>
                        <th scope="col">Tanggal Mulai</th>
                        <th scope="col">Tanggal Selesai</th>
                        <th scope="col">Durasi</th>
                        <th scope="col">Status</th>
                        <th scope="col">Status Arsip</th>
                        <th scope="col" class="master-periode-table-actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($periodePenilaians as $periode)
                        @php
                            $isActive = $periode->status === 'berjalan';
                            $isFinished = in_array($periode->status, ['final', 'selesai'], true);
                            $statusLabel = $isFinished ? 'Selesai' : ucfirst($periode->status);
                            $durationDays =
                                \Carbon\Carbon::parse($periode->tanggal_mulai)->diffInDays(
                                    \Carbon\Carbon::parse($periode->tanggal_selesai),
                                ) + 1;
                        @endphp
                        <tr>
                            <td><span
                                    class="master-periode-table-number">#{{ $loop->iteration + ($periodePenilaians->currentPage() - 1) * $periodePenilaians->perPage() }}</span>
                            </td>
                            <td><strong class="master-periode-table-name">{{ $periode->nama_periode }}</strong></td>
                            <td><span class="master-periode-table-date start"><i class="fa-regular fa-calendar"></i>
                                    {{ \Carbon\Carbon::parse($periode->tanggal_mulai)->translatedFormat('d M Y') }}</span>
                            </td>
                            <td><span class="master-periode-table-date end"><i class="fa-regular fa-calendar"></i>
                                    {{ \Carbon\Carbon::parse($periode->tanggal_selesai)->translatedFormat('d M Y') }}</span>
                            </td>
                            <td><span class="master-periode-table-duration">{{ $durationDays }} Hari</span></td>
                            <td><span
                                    class="master-periode-table-status {{ $isActive ? 'is-running' : ($isFinished ? 'is-finished' : 'is-draft') }}"><i
                                        class="fa-solid fa-circle"></i> {{ $statusLabel }}</span></td>
                            <td><span
                                    class="master-periode-table-archive {{ $isFinished ? 'is-archived' : '' }}">{{ $isFinished ? 'Arsip' : ($isActive ? 'Aktif' : 'Draft') }}</span>
                            </td>
                            <td>
                                <div class="master-periode-table-actions">
                                    <a href="{{ route('master.periode-penilaian.show', $periode) }}"
                                        aria-label="Detail {{ $periode->nama_periode }}" title="Detail"><i
                                            class="fa-regular fa-eye"></i></a>
                                    <a href="{{ route('master.periode-penilaian.edit', $periode) }}"
                                        aria-label="Edit {{ $periode->nama_periode }}" title="Edit"><i
                                            class="fa-regular fa-pen-to-square"></i></a>
                                    <form action="{{ route('master.periode-penilaian.destroy', $periode) }}" method="POST"
                                        class="form-delete" data-confirm-message="Yakin ingin menghapus periode ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $periode->nama_periode }}"
                                            title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="master-periode-table-empty" colspan="8">Belum ada data periode penilaian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="master-periode-list">
            @forelse ($periodePenilaians as $periode)
                @php
                    $isActive = $periode->status === 'berjalan';
                    $statusLabel = $periode->status === 'final' ? 'Selesai' : ucfirst($periode->status);
                @endphp
                <article class="master-periode-card">
                    <div class="master-periode-card-top">
                        <span
                            class="master-periode-number">#{{ $loop->iteration + ($periodePenilaians->currentPage() - 1) * $periodePenilaians->perPage() }}</span>
                        <span class="master-periode-status {{ $isActive ? 'running' : 'finished' }}"><i
                                class="fa-solid fa-circle"></i> {{ $statusLabel }}</span>
                        <span class="master-periode-kind">{{ $isActive ? 'Bulan Aktif' : 'Arsip' }}</span>
                    </div>
                    <h2>{{ $periode->nama_periode }}</h2>
                    <div class="master-periode-dates">
                        <div><label><i class="fa-regular fa-calendar"></i> TANGGAL
                                MULAI</label><strong>{{ \Carbon\Carbon::parse($periode->tanggal_mulai)->translatedFormat('d M Y') }}</strong>
                        </div>
                        <div><label><i class="fa-regular fa-calendar"></i> TANGGAL
                                SELESAI</label><strong>{{ \Carbon\Carbon::parse($periode->tanggal_selesai)->translatedFormat('d M Y') }}</strong>
                        </div>
                    </div>
                    <div class="master-periode-actions">
                        <a href="{{ route('master.periode-penilaian.show', $periode) }}"><i class="fa-regular fa-eye"></i>
                            Detail</a>
                        <a href="{{ route('master.periode-penilaian.edit', $periode) }}" class="edit"><i
                                class="fa-regular fa-pen-to-square"></i> Edit</a>
                        <form action="{{ route('master.periode-penilaian.destroy', $periode) }}" method="POST"
                            class="form-delete" data-confirm-message="Yakin ingin menghapus periode ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit"><i class="fa-regular fa-trash-can"></i> Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="master-periode-empty"><i class="fa-regular fa-calendar-xmark"></i><strong>Belum ada data periode
                        penilaian.</strong><span>Tambahkan periode untuk memulai pengelolaan penilaian.</span></div>
            @endforelse
        </div>

        <div class="master-periode-pagination">{{ $periodePenilaians->links('pagination::bootstrap-5') }}</div>
        <aside class="master-periode-note">
            <i class="fa-solid fa-circle-info"></i>
            <p><strong>Ketentuan Periode Penilaian Kinerja</strong> Periode penilaian menentukan rentang waktu pengisian
                capaian KPI harian, evaluasi kompetensi perilaku, dan kalkulasi potongan presensi pegawai secara otomatis.
            </p>
        </aside>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/periode-penilaian/index.css') }}?v={{ file_exists(public_path('css/master/periode-penilaian/index.css')) ? filemtime(public_path('css/master/periode-penilaian/index.css')) : now()->timestamp }}">
@endpush
