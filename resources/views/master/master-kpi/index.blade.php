@extends('layouts.app')

@section('title', 'Master KPI')

@section('content')
    @php
        $kpiGroups = $masterKpis->getCollection()->groupBy('jabatan_id');
        $validGroups = $kpiGroups->filter(fn($items) => $items->sum('bobot') <= 60);
    @endphp
    <div class="master-kpi-page">
        <header class="master-kpi-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-bullseye"></i>
                    Master KPI
                </h1>
                <p>Total bobot KPI harus tepat 100% per jabatan saat dihitung</p>
            </div>

            <a href="{{ route('master.master-kpi.create') }}">
                <i class="fa-solid fa-plus"></i>
                Tambah
            </a>
        </header>

        <section class="master-kpi-summary" aria-label="Ringkasan Master KPI">
            <article><span class="master-kpi-summary-icon blue"><i class="fa-solid fa-bullseye"></i></span>
                <div><small>Total Indikator</small><strong>{{ $masterKpis->total() }}</strong></div>
            </article>
            <article><span class="master-kpi-summary-icon cyan"><i class="fa-solid fa-briefcase"></i></span>
                <div><small>Jabatan Ditampilkan</small><strong>{{ $kpiGroups->count() }}</strong></div>
            </article>
            <article><span class="master-kpi-summary-icon green"><i class="fa-solid fa-circle-check"></i></span>
                <div><small>Bobot Valid</small><strong>{{ $validGroups->count() }}</strong></div>
            </article>
            <article><span class="master-kpi-summary-icon orange"><i class="fa-solid fa-triangle-exclamation"></i></span>
                <div><small>Perlu Ditinjau</small><strong>{{ $kpiGroups->count() - $validGroups->count() }}</strong></div>
            </article>
        </section>

        <div class="master-kpi-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search"
                placeholder="Cari indikator KPI..."><i class="fa-solid fa-sliders"></i></div>
        <div class="master-kpi-tabs"><span class="active">Semua Jabatan ({{ $kpiGroups->count() }})</span>
            @foreach ($kpiGroups->take(4) as $items)
                <span>{{ $items->first()->jabatan->nama_jabatan }}</span>
            @endforeach
        </div>
        {{-- Tabel Master KPI: tampilan desktop mengikuti Data Divisi; mobile dapat digeser horizontal --}}
        <div class="master-kpi-table-wrap">
            <table class="master-kpi-table">
                <thead>
                    <tr>
                        <th scope="col">NO</th>
                        <th scope="col">INDIKATOR KPI</th>
                        <th scope="col">JABATAN / DIVISI</th>
                        <th scope="col">TARGET / REALISASI</th>
                        <th scope="col">CAPAIAN / SKOR</th>
                        <th scope="col">BOBOT</th>
                        <th scope="col">ARAH CAPAIAN</th>
                        <th scope="col" class="master-kpi-table-actions-head">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($masterKpis as $kpi)
                        <tr>
                            <td><span class="master-kpi-table-number">{{ $kpi->urutan ?? $loop->iteration }}</span></td>
                            <td>
                                <strong class="master-kpi-table-indicator">{{ $kpi->indikator }}</strong>
                                @if ($kpi->keterangan)
                                    <small class="master-kpi-table-note">{{ $kpi->keterangan }}</small>
                                @endif
                            </td>
                            <td>
                                <strong class="master-kpi-table-job">{{ $kpi->jabatan->nama_jabatan ?? '-' }}</strong>
                                <small class="master-kpi-table-note">{{ $kpi->jabatan->divisi->nama_divisi ?? '-' }}</small>
                            </td>
                            <td>
                                <span class="master-kpi-table-metric">Target: <b>{{ $kpi->target_default !== null ? number_format($kpi->target_default, 2) : '-' }}</b></span>
                                <span class="master-kpi-table-metric">Realisasi: <b>{{ $kpi->realisasi !== null ? number_format($kpi->realisasi, 2) : '-' }}</b></span>
                            </td>
                            <td>
                                <span class="master-kpi-table-metric">{{ $kpi->persen_capaian !== null ? number_format($kpi->persen_capaian, 2) . '%' : '-' }}</span>
                                <small class="master-kpi-table-note">Skor: {{ $kpi->skor ?? '-' }}</small>
                            </td>
                            <td><span class="master-kpi-table-weight">{{ number_format($kpi->bobot, 2) }}%</span></td>
                            <td><span class="master-kpi-table-badge {{ $kpi->arah_capaian === 'minimal' ? 'is-minimal' : '' }}">{{ ucfirst($kpi->arah_capaian) }}</span></td>
                            <td>
                                <div class="master-kpi-table-actions">
                                    <a href="{{ route('master.master-kpi.show', $kpi) }}" title="Detail" aria-label="Detail KPI"><i class="fa-regular fa-eye"></i></a>
                                    <a href="{{ route('master.master-kpi.edit', $kpi) }}" title="Edit" aria-label="Edit KPI"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <form action="{{ route('master.master-kpi.destroy', $kpi) }}" method="POST" class="form-delete" data-confirm-message="Yakin ingin menghapus KPI ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus" aria-label="Hapus KPI"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="master-kpi-table-empty">Belum ada data KPI.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="master-kpi-pagination">{{ $masterKpis->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kpi/index.css') }}?v={{ file_exists(public_path('css/master/master-kpi/index.css')) ? filemtime(public_path('css/master/master-kpi/index.css')) : now()->timestamp }}">
@endpush
