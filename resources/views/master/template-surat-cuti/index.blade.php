
@extends('layouts.app')

@section('title', 'Template Surat Cuti')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/master/cuti-category.css') }}?v={{ file_exists(public_path('css/master/cuti-category.css')) ? filemtime(public_path('css/master/cuti-category.css')) : now()->timestamp }}">
@endpush

@section('content')
@php
    $isPaginated = $templates instanceof \Illuminate\Contracts\Pagination\Paginator;

    $daftarTemplate = $isPaginated
        ? collect($templates->items())
        : collect($templates);

    $totalTemplate = $daftarTemplate->count();

    $templateAktif = $daftarTemplate
        ->filter(fn ($template) => (bool) $template->is_active)
        ->count();

    $templateNonaktif = $totalTemplate - $templateAktif;

    $statistik = [
        [
            'label' => 'Total Template',
            'value' => $totalTemplate,
            'description' => 'Template pada halaman ini',
            'icon' => 'fa-layer-group',
            'class' => '',
        ],
        [
            'label' => 'Template Aktif',
            'value' => $templateAktif,
            'description' => 'Dapat digunakan',
            'icon' => 'fa-circle-check',
            'class' => 'is-active',
        ],
        [
            'label' => 'Template Nonaktif',
            'value' => $templateNonaktif,
            'description' => 'Tidak digunakan',
            'icon' => 'fa-circle-pause',
            'class' => 'is-inactive',
        ],
    ];
@endphp

<div class="cuti-category" id="cutiCategory">
    <header class="cc-header">
        <div>
            <div class="cc-eyebrow">
                <span class="cc-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Template Surat Cuti</h1>

            <p>Kelola template surat permohonan cuti dan riwayat versinya.</p>
        </div>

        <div class="cc-header-badge">
            <i class="fa-solid fa-layer-group"></i>
            <span>{{ number_format($totalTemplate, 0, ',', '.') }} template pada halaman ini</span>
        </div>
    </header>

    @if(session('success'))
        <div class="cc-alert" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="cc-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="cc-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="cc-panel">
        <div class="cc-section-heading">
            <div class="cc-section-label">
                <i class="fa-solid fa-chart-pie"></i>
                Ringkasan
            </div>

            <h2>Ringkasan Template Surat Cuti</h2>

            <p>Informasi jumlah dan status template cuti yang tersedia.</p>
        </div>

        <div class="cc-stats">
            @foreach($statistik as $stat)
                <div class="cc-stat {{ $stat['class'] }}">
                    <div class="cc-stat-icon">
                        <i class="fa-solid {{ $stat['icon'] }}"></i>
                    </div>

                    <div class="cc-stat-content">
                        <div class="cc-stat-label">
                            {{ $stat['label'] }}
                        </div>

                        <div class="cc-stat-value">
                            {{ number_format($stat['value'], 0, ',', '.') }}
                        </div>

                        <div class="cc-stat-description">
                            {{ $stat['description'] }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="cc-panel">
        <div class="cc-section-heading">
            <div class="cc-section-label">
                <i class="fa-solid fa-list"></i>
                Data Master
            </div>

            <h2>Pengelolaan Template Surat Cuti</h2>

            <p>Tambah, ubah, dan kelola status template cuti pegawai.</p>
        </div>

        <div class="cc-toolbar">
            <div class="cc-field">
                <label for="ccSearch">Pencarian</label>

                <div class="cc-search">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="text"
                        id="ccSearch"
                        class="cc-input"
                        placeholder="Cari kode atau nama template..."
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        class="cc-clear"
                        id="ccClear"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                        hidden
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="cc-field">
                <label for="ccStatusFilter">Status Template</label>

                <select id="ccStatusFilter" class="cc-select">
                    <option value="all">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <button
                type="button"
                id="ccReset"
                class="cc-reset"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>

        <div class="cc-table-heading">
            <div>
                <h3>Daftar Template Surat Cuti</h3>
                <p>Daftar template cuti yang terdaftar dalam sistem.</p>
            </div>

            <div class="cc-table-tools">
                <span class="cc-count" id="ccResultCount" aria-live="polite">
                    {{ $totalTemplate }} template
                </span>

                <a href="{{ route('master.template-surat-cuti.create') }}" class="cc-button cc-button-primary">
                    <i class="fa-solid fa-plus"></i> Tambah Template
                </a>
            </div>
        </div>

        <div class="cc-table-wrap">
            <table class="cc-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Template Surat Cuti</th>
                        <th>Versi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($daftarTemplate as $template)
                        <tr
                            class="cc-data-row"
                            data-search="{{ $template->kode_template }} {{ $template->nama_template }} {{ $template->versi }}"
                            data-status="{{ $template->is_active ? 'active' : 'inactive' }}"
                        >
                            <td class="cc-row-number">
                                {{ $loop->iteration }}
                            </td>

                            <td class="cc-identity-cell">
                                <div class="cc-category-identity">
                                    <div class="cc-category-icon">
                                        <i class="fa-solid fa-file-lines"></i>
                                    </div>

                                    <div>
                                        <div class="cc-category-name">
                                            {{ $template->nama_template }}
                                        </div>

                                        <div class="cc-category-code">
                                            {{ $template->kode_template }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="cc-description-cell">
                                <span class="cc-mobile-label">Versi</span>

                                <div class="cc-description">
                                    {{ $template->versi ?: '—' }}
                                </div>
                            </td>

                            <td>
                                <span class="cc-mobile-label">Status</span>

                                <span class="cc-status {{ $template->is_active ? 'is-active' : '' }}">
                                    {{ $template->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="cc-action-cell">
                                <div class="cc-actions">
                                    @php($terkunci = $template->is_active || $template->diaktifkan_pada || $template->sudahDigunakan())
                                    <a class="cc-action" href="{{ route('master.template-surat-cuti.edit', $template) }}" title="{{ $terkunci ? 'Buat Versi Baru' : 'Ubah' }}" aria-label="{{ $terkunci ? 'Buat Versi Baru' : 'Ubah' }}">
                                        <i class="fa-solid {{ $terkunci ? 'fa-copy' : 'fa-pen-to-square' }}"></i>
                                    </a>
                                    <form method="POST" action="{{ route('master.template-surat-cuti.status', $template) }}" onsubmit="return confirm('Ubah status template ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="aktif" value="{{ $template->is_active ? 0 : 1 }}">
                                        <button class="cc-action" title="{{ $template->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $template->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="fa-solid {{ $template->is_active ? 'fa-circle-pause' : 'fa-circle-check' }}"></i></button>
                                    </form>
                                    @if(!$terkunci)
                                        <form method="POST" action="{{ route('master.template-surat-cuti.destroy', $template) }}" onsubmit="return confirm('Hapus template ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="cc-action is-danger" title="Hapus" aria-label="Hapus"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <tr
                        class="cc-empty-row"
                        id="ccEmptyRow"
                        @if($totalTemplate > 0) hidden @endif
                    >
                        <td colspan="5">
                            <div class="cc-empty">
                                <div class="cc-empty-icon">
                                    <i class="fa-regular fa-file-lines"></i>
                                </div>

                                <h4 id="ccEmptyTitle">
                                    Belum ada template cuti
                                </h4>

                                <p id="ccEmptyDescription">
                                    Tambahkan template cuti untuk mulai mengelola data.
                                </p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="cc-footer">
            <span id="ccResultInfo" aria-live="polite">
                Menampilkan {{ $totalTemplate }} dari {{ $totalTemplate }} template
            </span>

            @if($isPaginated)
                <div>
                    {{ $templates->links() }}
                </div>
            @endif
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('cutiCategory');

        if (!root) {
            return;
        }

        const search = document.getElementById('ccSearch');
        const statusFilter = document.getElementById('ccStatusFilter');
        const clearButton = document.getElementById('ccClear');
        const resetButton = document.getElementById('ccReset');
        const resultCount = document.getElementById('ccResultCount');
        const resultInfo = document.getElementById('ccResultInfo');
        const emptyRow = document.getElementById('ccEmptyRow');
        const emptyTitle = document.getElementById('ccEmptyTitle');
        const emptyDescription = document.getElementById('ccEmptyDescription');

        const rows = Array.from(root.querySelectorAll('.cc-data-row'));

        const numberFormat = new Intl.NumberFormat('id-ID');

        function applyFilter() {
            const keyword = search.value.trim().toLowerCase();
            const status = statusFilter.value;

            let visibleCount = 0;

            rows.forEach(function (row) {
                const searchable = (row.dataset.search || '').toLowerCase();

                const matchesSearch = searchable.includes(keyword);

                const matchesStatus = status === 'all'
                    || row.dataset.status === status;

                const visible = matchesSearch && matchesStatus;

                row.hidden = !visible;

                if (visible) {
                    visibleCount++;

                    const number = row.querySelector('.cc-row-number');

                    if (number) {
                        number.textContent = visibleCount;
                    }
                }
            });

            clearButton.hidden = search.value.length === 0;

            resultCount.textContent =
                numberFormat.format(visibleCount) + ' template';

            resultInfo.textContent =
                'Menampilkan ' + numberFormat.format(visibleCount)
                + ' dari ' + numberFormat.format(rows.length)
                + ' template';

            emptyRow.hidden = visibleCount !== 0;

            if (rows.length === 0) {
                emptyTitle.textContent = 'Belum ada template cuti';

                emptyDescription.textContent =
                    'Tambahkan template cuti untuk mulai mengelola data.';
            } else {
                emptyTitle.textContent = 'Template tidak ditemukan';

                emptyDescription.textContent =
                    'Coba gunakan kata kunci atau filter status yang berbeda.';
            }
        }

        search.addEventListener('input', applyFilter);

        statusFilter.addEventListener('change', applyFilter);

        clearButton.addEventListener('click', function () {
            search.value = '';
            applyFilter();
            search.focus();
        });

        resetButton.addEventListener('click', function () {
            search.value = '';
            statusFilter.value = 'all';
            applyFilter();
        });

        applyFilter();
    });
</script>
@endpush
