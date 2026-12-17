@extends('layouts.app')

@section('title', 'Template Laporan')

@section('content')
    @php
        $templateSections = $templateLaporans
            ->getCollection()
            ->map(fn($template) => $template->divisi->nama_divisi ?? null)
            ->filter()
            ->unique();
    @endphp
    <div class="master-template-page">
        <header class="master-template-heading">
            <div>
                <h1>
                    <i class="fas fa-file-lines"></i>
                    Template Laporan
                </h1>
                <p>Kelola konfigurasi template pelaporan harian kinerja divisi</p>
            </div>
            <a href="{{ route('master.template-laporan.create') }}" class="master-template-add">
                <i class="fa-solid fa-plus"></i> Tambah Template
            </a>
        </header>

        <section class="master-template-tools">
            <div class="master-template-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" placeholder="Cari field, divisi, atau KPI...">
            </div>
            <div class="master-template-tools-footer">
                <div class="master-template-section-filters" aria-label="Filter seksi">
                    <button type="button" class="active">Semua Seksi</button>
                    @foreach ($templateSections as $section)
                        <button type="button">{{ $section }}</button>
                    @endforeach
                </div>
                <span class="master-template-total">Total: <strong>{{ $templateLaporans->total() }} Template</strong></span>
            </div>
        </section>

        <div class="master-template-table-wrap">
            <table class="master-template-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Jabatan / Divisi</th>
                        <th scope="col">Nama Field / Template</th>
                        <th scope="col">Tipe</th>
                        <th scope="col">Satuan</th>
                        <th scope="col">Terhubung KPI</th>
                        <th scope="col" class="master-template-actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templateLaporans as $template)
                        <tr>
                            <td><span
                                    class="master-template-table-number">{{ $loop->iteration + ($templateLaporans->currentPage() - 1) * $templateLaporans->perPage() }}</span>
                            </td>
                            <td><span class="master-template-table-section">
                                    {{ $template->jabatan?->nama_jabatan ?? 'Semua jabatan' }} /
                                    {{ $template->divisi->nama_divisi ?? '-' }}
                                </span>
                            </td>
                            <td><strong class="master-template-table-name">{{ $template->nama_field }}</strong></td>
                            <td><span class="master-template-table-type">{{ ucfirst($template->tipe_field) }}</span></td>
                            <td>{{ $template->satuan ?: '-' }}</td>
                            <td>
                                @if ($template->masterKpi)
                                    <span class="master-template-table-kpi">{{ $template->masterKpi->indikator }}</span>
                                @else
                                    <span class="master-template-table-muted">- (Tidak Ada)</span>
                                @endif
                            </td>
                            <td>
                                <div class="master-template-table-actions">
                                    <a href="{{ route('master.template-laporan.edit', $template) }}"
                                        aria-label="Edit {{ $template->nama_field }}" title="Edit"><i
                                            class="fa-regular fa-pen-to-square"></i></a>
                                    <form action="{{ route('master.template-laporan.destroy', $template) }}" method="POST"
                                        class="form-delete" data-confirm-message="Yakin ingin menghapus template ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $template->nama_field }}"
                                            title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="master-template-table-empty" colspan="7">Belum ada template laporan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="master-template-list">
            @forelse ($templateLaporans as $template)
                <article class="master-template-card">
                    <div class="master-template-card-top">
                        <span
                            class="master-template-number">{{ $loop->iteration + ($templateLaporans->currentPage() - 1) * $templateLaporans->perPage() }}</span>
                        <span class="master-template-section">{{ $template->jabatan?->nama_jabatan ?? 'Semua jabatan' }}</span>
                        <span class="master-template-type">{{ ucfirst($template->tipe_field) }}</span>
                    </div>
                    <h2>{{ $template->nama_field }}</h2>
                    <div class="master-template-meta">
                        <div><label>SATUAN</label><strong>{{ $template->satuan ?: '-' }}</strong></div>
                        <div><label>TERHUBUNG KPI</label><strong
                                class="{{ $template->masterKpi ? 'linked' : 'muted' }}">{{ $template->masterKpi->indikator ?? '- (Tidak Ada)' }}</strong>
                        </div>
                    </div>
                    <div class="master-template-actions">
                        <a href="{{ route('master.template-laporan.edit', $template) }}" class="edit"><i
                                class="fa-regular fa-pen-to-square"></i> Edit</a>
                        <form action="{{ route('master.template-laporan.destroy', $template) }}" method="POST"
                            class="form-delete" data-confirm-message="Yakin ingin menghapus template ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit"><i class="fa-regular fa-trash-can"></i> Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="master-template-empty"><i class="fa-regular fa-folder-open"></i><strong>Belum ada template
                        laporan.</strong><span>Tambahkan template untuk mulai mengatur pelaporan harian.</span></div>
            @endforelse
        </div>

        <div class="master-template-footer">
            Menampilkan {{ $templateLaporans->firstItem() ?? 0 }}–{{ $templateLaporans->lastItem() ?? 0 }} dari
            {{ $templateLaporans->total() }} template laporan
        </div>
        <div class="master-template-pagination">{{ $templateLaporans->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/template-laporan/index.css') }}?v={{ file_exists(public_path('css/master/template-laporan/index.css')) ? filemtime(public_path('css/master/template-laporan/index.css')) : now()->timestamp }}">
@endpush
