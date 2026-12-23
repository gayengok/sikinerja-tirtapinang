
@extends('layouts.app')

@section('title', 'Master Aturan Pembatasan Cuti')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/master/pembatasan-cuti/index.css') }}?v={{ file_exists(public_path('css/master/pembatasan-cuti/index.css')) ? filemtime(public_path('css/master/pembatasan-cuti/index.css')) : now()->timestamp }}">
@endpush

@section('content')
@php
    $number = fn ($value) => number_format((int) $value, 0, ',', '.');

    $hasFilter = request()->filled('search')
        || request()->filled('jenis_cuti_pemicu_id')
        || request()->filled('jenis_cuti_target_id')
        || request()->filled('status');

    $pageUrl = function ($page) {
        return route('master.pembatasan-cuti.index', [], false)
            . '?'
            . http_build_query(array_merge(
                request()->only([
                    'search',
                    'jenis_cuti_pemicu_id',
                    'jenis_cuti_target_id',
                    'status',
                ]),
                ['page' => $page]
            ));
    };

    $paginationPages = collect([
        1,
        $items->currentPage() - 2,
        $items->currentPage() - 1,
        $items->currentPage(),
        $items->currentPage() + 1,
        $items->currentPage() + 2,
        $items->lastPage(),
    ])->filter(
        fn ($page) => $page >= 1 && $page <= $items->lastPage()
    )->unique()->sort()->values();

    $periodLabels = [
        'tahun_berjalan' => 'Tahun Berjalan',
    ];

    $actionLabels = [
        'hilangkan_hak' => 'Hilangkan Hak',
    ];
@endphp

<div class="pc-page" id="pembatasanCutiPage">
    <header class="pc-header">
        <div>
            <div class="pc-eyebrow">
                <span class="pc-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Master Aturan Pembatasan Cuti</h1>

            <p>
                Kelola aturan pembatasan hak cuti antarjenis cuti pegawai.
            </p>
        </div>

        <button
            type="button"
            class="pc-button pc-button-primary"
            id="pcAddButton"
            data-open-create
            @disabled($isLocked)
        >
            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-plus' }}"></i>
            Tambah Aturan
        </button>
    </header>

    @if(session('success'))
        <div class="pc-notice pc-notice-success" role="alert">
            <i class="fa-solid fa-circle-check"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="pc-notice pc-notice-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="pc-notice pc-notice-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Periksa kembali data yang dimasukkan.</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <section class="pc-panel">
        <div class="pc-panel-heading">
            <div class="pc-section-label">
                <i class="fa-solid fa-shield-halved"></i>
                Pengelolaan Pembatasan
            </div>

            <h2>Aturan Pembatasan Hak Cuti</h2>

            <p>
                Pengaturan hubungan antara jenis cuti pemicu
                dan jenis cuti terdampak.
            </p>
        </div>

        <div class="pc-stats" id="pcStats">
            <div class="pc-stat pc-stat-blue">
                <div class="pc-stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>

                <div class="pc-stat-content">
                    <div class="pc-stat-label">Total Aturan</div>

                    <div class="pc-stat-value">
                        {{ $number($statistik['total']) }}
                    </div>

                    <div class="pc-stat-description">
                        Aturan terdaftar
                    </div>
                </div>
            </div>

            <div class="pc-stat pc-stat-green">
                <div class="pc-stat-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <div class="pc-stat-content">
                    <div class="pc-stat-label">Aturan Aktif</div>

                    <div class="pc-stat-value">
                        {{ $number($statistik['aktif']) }}
                    </div>

                    <div class="pc-stat-description">
                        Pembatasan berlaku
                    </div>
                </div>
            </div>

            <div class="pc-stat pc-stat-yellow">
                <div class="pc-stat-icon">
                    <i class="fa-solid fa-circle-minus"></i>
                </div>

                <div class="pc-stat-content">
                    <div class="pc-stat-label">Nonaktif</div>

                    <div class="pc-stat-value">
                        {{ $number($statistik['nonaktif']) }}
                    </div>

                    <div class="pc-stat-description">
                        Tidak diberlakukan
                    </div>
                </div>
            </div>
        </div>

        <div id="pcLockNotice" data-locked="{{ $isLocked ? 1 : 0 }}">
            @if($isLocked)
                <div class="pc-notice pc-notice-warning">
                    <i class="fa-solid fa-lock"></i>

                    <div>
                        <strong>Perubahan Aturan Dikunci</strong>

                        Data kuota atau pengajuan cuti telah tercatat.
                        Penambahan, perubahan, dan penghapusan aturan
                        memerlukan rekonsiliasi terlebih dahulu.
                    </div>
                </div>
            @else
                <div class="pc-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        <strong>Ketentuan Pembatasan Hak Cuti</strong>

                        Aturan aktif digunakan untuk membatasi hak cuti
                        yang menjadi target berdasarkan jenis cuti pemicu
                        pada tahun berjalan.
                    </div>
                </div>
            @endif
        </div>

        <form
            method="GET"
            action="{{ route('master.pembatasan-cuti.index', [], false) }}"
            class="pc-filter"
            id="pcFilterForm"
        >
            <div class="pc-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    id="pcSearchInput"
                    class="pc-input"
                    value="{{ request('search') }}"
                    maxlength="150"
                    placeholder="Cari nama atau kode cuti"
                    aria-label="Cari aturan pembatasan"
                    autocomplete="off"
                >

                <button
                    type="button"
                    class="pc-search-clear"
                    id="pcClearSearch"
                    aria-label="Hapus pencarian"
                    @if(!request()->filled('search')) hidden @endif
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <select
                name="jenis_cuti_pemicu_id"
                class="pc-select"
                aria-label="Filter jenis cuti pemicu"
            >
                <option value="">Semua pemicu</option>

                @foreach($jenis as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('jenis_cuti_pemicu_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="jenis_cuti_target_id"
                class="pc-select"
                aria-label="Filter jenis cuti target"
            >
                <option value="">Semua target</option>

                @foreach($jenis as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('jenis_cuti_target_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="status"
                class="pc-select pc-filter-status"
                aria-label="Filter status aturan"
            >
                <option value="">Semua status</option>

                <option
                    value="aktif"
                    @selected(request('status') === 'aktif')
                >
                    Aktif
                </option>

                <option
                    value="nonaktif"
                    @selected(request('status') === 'nonaktif')
                >
                    Nonaktif
                </option>
            </select>

            <a
                href="{{ route('master.pembatasan-cuti.index', [], false) }}"
                class="pc-reset"
                id="pcResetFilter"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-left"></i>
            </a>

            <button type="submit" hidden>
                Terapkan Filter
            </button>
        </form>

        <div class="pc-loading" id="pcLoading" role="status" hidden>
            <i class="fa-solid fa-spinner fa-spin"></i>
            Memuat aturan pembatasan...
        </div>

        <div class="pc-notice pc-notice-danger" id="pcAjaxError" role="alert" hidden>
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Gagal memuat aturan pembatasan cuti.</strong>

                <button
                    type="button"
                    class="pc-button pc-button-secondary"
                    id="pcRetryButton"
                >
                    Coba Lagi
                </button>
            </div>
        </div>

        <div class="pc-results" id="pcResults" aria-busy="false">
            <div class="pc-table-heading">
                <div>
                    <h3>Daftar Aturan Pembatasan</h3>

                    <p>
                        Hubungan pembatasan hak cuti yang terdaftar.
                    </p>
                </div>

                <span class="pc-count">
                    <i class="fa-solid fa-database"></i>
                    {{ $number($items->total()) }} data
                </span>
            </div>

            <div class="pc-table-wrap">
                <table class="pc-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Jenis Cuti Pemicu</th>
                            <th></th>
                            <th>Jenis Cuti Target</th>
                            <th>Pembatasan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($items as $item)
                            @php
                                $periodLabel = $periodLabels[$item->periode]
                                    ?? ($item->periode ?: '-');

                                $actionLabel = $actionLabels[$item->tindakan]
                                    ?? ($item->tindakan ?: '-');

                                $ruleData = [
                                    'id' => $item->id,
                                    'jenis_cuti_pemicu_id' => $item->jenis_cuti_pemicu_id,
                                    'jenis_cuti_target_id' => $item->jenis_cuti_target_id,
                                    'pemicu' => $item->pemicu?->nama ?? '-',
                                    'kode_pemicu' => $item->pemicu?->kode ?? '-',
                                    'target' => $item->target?->nama ?? '-',
                                    'kode_target' => $item->target?->kode ?? '-',
                                    'periode' => $periodLabel,
                                    'tindakan' => $actionLabel,
                                    'periode_raw' => $item->periode,
                                    'tindakan_raw' => $item->tindakan,
                                    'is_active' => (bool) $item->is_active,
                                    'update_url' => route('master.pembatasan-cuti.update', $item, false),
                                    'delete_url' => route('master.pembatasan-cuti.destroy', $item, false),
                                ];
                            @endphp

                            <tr data-rule="{{ json_encode($ruleData, JSON_INVALID_UTF8_SUBSTITUTE) }}">
                                <td class="pc-number-cell">
                                    {{ $items->firstItem() + $loop->index }}
                                </td>

                                <td class="pc-trigger-cell">
                                    <span class="pc-mobile-label">
                                        Jenis Cuti Pemicu
                                    </span>

                                    <div class="pc-type">
                                        <div class="pc-type-icon">
                                            <i class="fa-solid fa-calendar-check"></i>
                                        </div>

                                        <div>
                                            <div class="pc-type-name">
                                                {{ $item->pemicu?->nama ?? '-' }}
                                            </div>

                                            <span class="pc-subtext">
                                                {{ $item->pemicu?->kode ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="pc-direction-cell">
                                    <div class="pc-direction">
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </div>
                                </td>

                                <td class="pc-target-cell">
                                    <span class="pc-mobile-label">
                                        Jenis Cuti Terdampak
                                    </span>

                                    <div class="pc-type">
                                        <div class="pc-type-icon is-target">
                                            <i class="fa-solid fa-calendar-xmark"></i>
                                        </div>

                                        <div>
                                            <div class="pc-type-name">
                                                {{ $item->target?->nama ?? '-' }}
                                            </div>

                                            <span class="pc-subtext">
                                                {{ $item->target?->kode ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="pc-mobile-label">
                                        Pembatasan
                                    </span>

                                    <span class="pc-rule-badge">
                                        <i class="fa-solid fa-ban"></i>
                                        {{ $actionLabel }}
                                    </span>

                                    <span class="pc-subtext">
                                        {{ $periodLabel }}
                                    </span>
                                </td>

                                <td>
                                    <span class="pc-mobile-label">
                                        Status Aturan
                                    </span>

                                    <span class="pc-status {{ $item->is_active ? 'pc-status-active' : 'pc-status-inactive' }}">
                                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <td class="pc-actions-cell">
                                    <span class="pc-mobile-label">Aksi</span>

                                    <div class="pc-actions">
                                        <button
                                            type="button"
                                            class="pc-icon-button"
                                            data-rule-action="detail"
                                            title="Lihat detail"
                                            aria-label="Lihat detail aturan"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </button>

                                        @if($isLocked)
                                            <button
                                                type="button"
                                                class="pc-icon-button"
                                                title="Perubahan aturan dikunci"
                                                aria-label="Perubahan aturan dikunci"
                                                disabled
                                            >
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="pc-icon-button"
                                                data-rule-action="edit"
                                                title="Ubah aturan"
                                                aria-label="Ubah aturan"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>

                                            <button
                                                type="button"
                                                class="pc-icon-button is-danger"
                                                data-rule-action="delete"
                                                title="Hapus aturan"
                                                aria-label="Hapus aturan"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="pc-empty-row">
                                <td colspan="7">
                                    <div class="pc-empty">
                                        <div class="pc-empty-icon">
                                            <i class="fa-solid {{ $hasFilter ? 'fa-magnifying-glass' : 'fa-shield-halved' }}"></i>
                                        </div>

                                        <h4>
                                            {{ $hasFilter ? 'Aturan tidak ditemukan' : 'Belum ada aturan pembatasan' }}
                                        </h4>

                                        <p>
                                            @if($hasFilter)
                                                Coba gunakan kata kunci atau filter yang berbeda.
                                            @else
                                                Belum terdapat aturan pembatasan hak cuti yang terdaftar.
                                            @endif
                                        </p>

                                        @if($hasFilter)
                                            <button
                                                type="button"
                                                class="pc-button pc-button-secondary"
                                                data-reset-filter
                                            >
                                                <i class="fa-solid fa-rotate-left"></i>
                                                Reset Filter
                                            </button>
                                        @elseif(!$isLocked)
                                            <button
                                                type="button"
                                                class="pc-button pc-button-primary"
                                                data-open-create
                                            >
                                                <i class="fa-solid fa-plus"></i>
                                                Tambah Aturan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pc-pagination">
                <div class="pc-pagination-info">
                    @if($items->count() > 0)
                        Menampilkan
                        {{ $number($items->firstItem()) }}
                        –
                        {{ $number($items->lastItem()) }}
                        dari
                        {{ $number($items->total()) }}
                        data
                    @else
                        Menampilkan 0 data
                    @endif
                </div>

                @if($items->hasPages())
                    <nav
                        class="pc-pagination-links"
                        aria-label="Pagination aturan pembatasan"
                    >
                        @if($items->onFirstPage())
                            <span class="pc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $pageUrl($items->currentPage() - 1) }}"
                                class="pc-page-link"
                                data-page="{{ $items->currentPage() - 1 }}"
                                aria-label="Halaman sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        @endif

                        @php
                            $previousPage = null;
                        @endphp

                        @foreach($paginationPages as $page)
                            @if($previousPage !== null && $page > $previousPage + 1)
                                <span class="pc-page-ellipsis">…</span>
                            @endif

                            @if($page === $items->currentPage())
                                <span
                                    class="pc-page-link is-current"
                                    aria-current="page"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $pageUrl($page) }}"
                                    class="pc-page-link"
                                    data-page="{{ $page }}"
                                >
                                    {{ $page }}
                                </a>
                            @endif

                            @php
                                $previousPage = $page;
                            @endphp
                        @endforeach

                        @if($items->hasMorePages())
                            <a
                                href="{{ $pageUrl($items->currentPage() + 1) }}"
                                class="pc-page-link"
                                data-page="{{ $items->currentPage() + 1 }}"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span class="pc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>

    <dialog
        class="pc-dialog"
        id="pcFormDialog"
        aria-labelledby="pcFormTitle"
    >
        <form
            method="POST"
            action="{{ route('master.pembatasan-cuti.store', [], false) }}"
            id="pcRuleForm"
            data-mutation-form
        >
            @csrf

            <input
                type="hidden"
                name="_method"
                id="pcFormMethod"
                value="PUT"
                disabled
            >

            <input
                type="hidden"
                name="_form_mode"
                id="pcFormMode"
                value="create"
            >

            <input
                type="hidden"
                name="_rule_id"
                id="pcRuleId"
                value=""
            >

            <div class="pc-dialog-heading">
                <div class="pc-dialog-icon">
                    <i class="fa-solid fa-shield-halved" id="pcFormIcon"></i>
                </div>

                <div class="pc-dialog-title">
                    <h3 id="pcFormTitle">
                        Tambah Aturan Pembatasan
                    </h3>

                    <p id="pcFormSubtitle">
                        Tentukan hubungan pembatasan antarjenis cuti.
                    </p>
                </div>

                <button
                    type="button"
                    class="pc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="pc-dialog-body">
                <div
                    class="pc-notice pc-notice-danger"
                    id="pcFormErrors"
                    hidden
                >
                    <i class="fa-solid fa-circle-exclamation"></i>

                    <div data-form-error-text></div>
                </div>

                @include('master.pembatasan-cuti._form', ['item' => null])
            </div>

            <div class="pc-dialog-footer">
                <button
                    type="button"
                    class="pc-button pc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="pc-button pc-button-primary"
                    id="pcFormSubmit"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Aturan</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="pc-dialog"
        id="pcDetailDialog"
        aria-labelledby="pcDetailTitle"
    >
        <div class="pc-dialog-heading">
            <div class="pc-dialog-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>

            <div class="pc-dialog-title">
                <h3 id="pcDetailTitle">
                    Detail Aturan Pembatasan
                </h3>

                <p>
                    Informasi hubungan pembatasan hak cuti.
                </p>
            </div>

            <button
                type="button"
                class="pc-dialog-close"
                data-close-dialog
                aria-label="Tutup"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="pc-dialog-body">
            <div class="pc-relation">
                <div class="pc-relation-card">
                    <div class="pc-type-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <span class="pc-relation-label">
                        Jenis Cuti Pemicu
                    </span>

                    <div class="pc-relation-name" data-detail="pemicu"></div>

                    <span class="pc-subtext" data-detail="kode_pemicu"></span>
                </div>

                <div class="pc-relation-arrow">
                    <i class="fa-solid fa-arrow-right"></i>
                </div>

                <div class="pc-relation-card is-target">
                    <div class="pc-type-icon is-target">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </div>

                    <span class="pc-relation-label">
                        Jenis Cuti Terdampak
                    </span>

                    <div class="pc-relation-name" data-detail="target"></div>

                    <span class="pc-subtext" data-detail="kode_target"></span>
                </div>
            </div>

            <div class="pc-detail-grid">
                <div class="pc-detail-item">
                    <span class="pc-detail-label">
                        Periode Pembatasan
                    </span>

                    <div class="pc-detail-value" data-detail="periode"></div>
                </div>

                <div class="pc-detail-item">
                    <span class="pc-detail-label">
                        Tindakan Pembatasan
                    </span>

                    <div class="pc-detail-value" data-detail="tindakan"></div>
                </div>
            </div>

            <div class="pc-detail-item">
                <span class="pc-detail-label">
                    Status Aturan
                </span>

                <span class="pc-status" id="pcDetailStatus"></span>
            </div>

            <div class="pc-notice" id="pcDetailNotice">
                <i class="fa-solid fa-circle-info"></i>

                <div>
                    <strong>Ketentuan Aturan</strong>

                    <span id="pcDetailExplanation"></span>
                </div>
            </div>
        </div>

        <div class="pc-dialog-footer">
            <button
                type="button"
                class="pc-button pc-button-secondary"
                data-close-dialog
            >
                Tutup
            </button>
        </div>
    </dialog>

    <dialog
        class="pc-dialog"
        id="pcDeleteDialog"
        aria-labelledby="pcDeleteTitle"
    >
        <form
            method="POST"
            id="pcDeleteForm"
            data-mutation-form
        >
            @csrf
            @method('DELETE')

            <div class="pc-dialog-heading">
                <div class="pc-dialog-icon is-danger">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <div class="pc-dialog-title">
                    <h3 id="pcDeleteTitle">
                        Hapus Aturan Pembatasan
                    </h3>

                    <p>
                        Konfirmasi penghapusan aturan pembatasan cuti.
                    </p>
                </div>

                <button
                    type="button"
                    class="pc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="pc-dialog-body">
                <div class="pc-relation">
                    <div class="pc-relation-card">
                        <span class="pc-relation-label">
                            Jenis Cuti Pemicu
                        </span>

                        <div
                            class="pc-relation-name"
                            data-delete="pemicu"
                        ></div>
                    </div>

                    <div class="pc-relation-arrow">
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <div class="pc-relation-card is-target">
                        <span class="pc-relation-label">
                            Jenis Cuti Terdampak
                        </span>

                        <div
                            class="pc-relation-name"
                            data-delete="target"
                        ></div>
                    </div>
                </div>

                <div class="pc-notice pc-notice-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <div>
                        Aturan pembatasan yang dihapus tidak dapat
                        dikembalikan. Pastikan aturan yang dipilih
                        sudah benar.
                    </div>
                </div>
            </div>

            <div class="pc-dialog-footer">
                <button
                    type="button"
                    class="pc-button pc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="pc-button pc-button-danger"
                >
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Hapus Aturan</span>
                </button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('pembatasanCutiPage');

        if (!root) {
            return;
        }

        const filterForm = document.getElementById('pcFilterForm');
        const searchInput = document.getElementById('pcSearchInput');
        const clearSearch = document.getElementById('pcClearSearch');
        const resetFilter = document.getElementById('pcResetFilter');
        const loading = document.getElementById('pcLoading');
        const ajaxError = document.getElementById('pcAjaxError');
        const retryButton = document.getElementById('pcRetryButton');

        const formDialog = document.getElementById('pcFormDialog');
        const ruleForm = document.getElementById('pcRuleForm');
        const formMethod = document.getElementById('pcFormMethod');
        const formMode = document.getElementById('pcFormMode');
        const ruleId = document.getElementById('pcRuleId');
        const formTitle = document.getElementById('pcFormTitle');
        const formSubtitle = document.getElementById('pcFormSubtitle');
        const formIcon = document.getElementById('pcFormIcon');
        const formErrors = document.getElementById('pcFormErrors');
        const formSubmit = document.getElementById('pcFormSubmit');

        const detailDialog = document.getElementById('pcDetailDialog');
        const detailStatus = document.getElementById('pcDetailStatus');
        const detailExplanation = document.getElementById('pcDetailExplanation');

        const deleteDialog = document.getElementById('pcDeleteDialog');
        const deleteForm = document.getElementById('pcDeleteForm');

        const storeUrl = {{ \Illuminate\Support\Js::from(route('master.pembatasan-cuti.store', [], false)) }};

        const oldInput = {{ \Illuminate\Support\Js::from(session()->getOldInput()) }};

        const validationErrors = {{ \Illuminate\Support\Js::from($errors->all()) }};

        let isLocked = {{ \Illuminate\Support\Js::from($isLocked) }};
        let debounceTimer = null;
        let requestController = null;
        let requestSequence = 0;
        let lastRequestedUrl = null;
        let lastHistoryMode = 'replace';

        function normalizeUrl(value) {
            const source = new URL(
                value,
                window.location.origin
            );

            return new URL(
                source.pathname + source.search,
                window.location.origin
            );
        }

        function buildUrl(page = 1) {
            const url = new URL(
                window.location.pathname,
                window.location.origin
            );

            const data = new FormData(filterForm);

            for (const [name, value] of data.entries()) {
                const normalized = String(value).trim();

                if (normalized !== '') {
                    url.searchParams.set(name, normalized);
                }
            }

            if (page > 1) {
                url.searchParams.set('page', page);
            }

            return url;
        }

        function syncFilterFromUrl() {
            const params = new URLSearchParams(
                window.location.search
            );

            filterForm.querySelectorAll(
                'input[name], select[name]'
            ).forEach(function (input) {
                input.value = params.get(input.name) || '';
            });

            clearSearch.hidden = searchInput.value === '';
        }

        function setLoading(active) {
            const results = document.getElementById('pcResults');

            loading.hidden = !active;

            results.classList.toggle(
                'is-loading',
                active
            );

            results.setAttribute(
                'aria-busy',
                active ? 'true' : 'false'
            );
        }

        async function loadResults(value, historyMode = 'replace') {
            const url = normalizeUrl(value);

            lastRequestedUrl = url;
            lastHistoryMode = historyMode;

            if (requestController) {
                requestController.abort();
            }

            const sequence = ++requestSequence;

            requestController = new AbortController();

            ajaxError.hidden = true;

            setLoading(true);

            try {
                const response = await fetch(url.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'text/html'
                    },
                    signal: requestController.signal
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const html = await response.text();

                const parsed = new DOMParser().parseFromString(
                    html,
                    'text/html'
                );

                const requiredIds = [
                    'pcStats',
                    'pcResults',
                    'pcLockNotice',
                    'pcAddButton'
                ];

                if (
                    requiredIds.some(
                        id => !parsed.getElementById(id)
                    )
                ) {
                    throw new Error(
                        'Respons halaman pembatasan tidak valid.'
                    );
                }

                if (sequence !== requestSequence) {
                    return;
                }

                requiredIds.forEach(function (id) {
                    document.getElementById(id).replaceWith(
                        document.importNode(
                            parsed.getElementById(id),
                            true
                        )
                    );
                });

                isLocked = document.getElementById(
                    'pcLockNotice'
                ).dataset.locked === '1';

                if (isLocked) {
                    if (
                        formDialog.open
                        && ruleForm.dataset.submitting !== 'true'
                    ) {
                        formDialog.close();
                    }

                    if (
                        deleteDialog.open
                        && deleteForm.dataset.submitting !== 'true'
                    ) {
                        deleteDialog.close();
                    }
                }

                if (historyMode === 'push') {
                    window.history.pushState(
                        {},
                        '',
                        url.pathname + url.search
                    );
                } else if (historyMode === 'replace') {
                    window.history.replaceState(
                        {},
                        '',
                        url.pathname + url.search
                    );
                }
            } catch (error) {
                if (
                    error.name === 'AbortError'
                    || sequence !== requestSequence
                ) {
                    return;
                }

                console.error(
                    'Gagal memuat aturan pembatasan:',
                    error
                );

                ajaxError.hidden = false;
            } finally {
                if (sequence === requestSequence) {
                    setLoading(false);
                }
            }
        }

        function applyFilters() {
            window.clearTimeout(debounceTimer);

            if (!filterForm.checkValidity()) {
                return;
            }

            loadResults(buildUrl(), 'replace');
        }

        function resetFilters() {
            filterForm.querySelectorAll(
                'input[name], select[name]'
            ).forEach(function (input) {
                input.value = '';
            });

            clearSearch.hidden = true;

            applyFilters();
        }

        searchInput.addEventListener('input', function () {
            clearSearch.hidden = searchInput.value === '';

            window.clearTimeout(debounceTimer);

            debounceTimer = window.setTimeout(
                applyFilters,
                350
            );
        });

        filterForm.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', applyFilters);
        });

        filterForm.addEventListener('submit', function (event) {
            event.preventDefault();

            applyFilters();
        });

        clearSearch.addEventListener('click', function () {
            searchInput.value = '';

            clearSearch.hidden = true;

            searchInput.focus();

            applyFilters();
        });

        resetFilter.addEventListener('click', function (event) {
            event.preventDefault();

            resetFilters();
        });

        retryButton.addEventListener('click', function () {
            if (lastRequestedUrl) {
                loadResults(
                    lastRequestedUrl,
                    lastHistoryMode
                );
            }
        });

        window.addEventListener('popstate', function () {
            window.clearTimeout(debounceTimer);

            syncFilterFromUrl();

            loadResults(
                window.location.href,
                'none'
            );
        });

        function openDialog(dialog) {
            if (dialog && !dialog.open) {
                dialog.showModal();
            }
        }

        function getRule(button) {
            const row = button.closest('[data-rule]');

            if (!row) {
                return null;
            }

            try {
                return JSON.parse(row.dataset.rule);
            } catch (error) {
                console.error(
                    'Data aturan tidak valid:',
                    error
                );

                return null;
            }
        }

        function setField(name, value) {
            const field = ruleForm.elements.namedItem(name);

            if (field) {
                field.value = value ?? '';
            }
        }

        function updateRulePreview() {
            const trigger = ruleForm.elements.namedItem(
                'jenis_cuti_pemicu_id'
            );

            const target = ruleForm.elements.namedItem(
                'jenis_cuti_target_id'
            );

            if (!trigger || !target) {
                return;
            }

            const triggerPreview = document.getElementById(
                'pcTriggerPreview'
            );

            const targetPreview = document.getElementById(
                'pcTargetPreview'
            );

            const explanation = document.getElementById(
                'pcRulePreviewText'
            );

            const triggerName = trigger.value
                ? trigger.options[trigger.selectedIndex]?.textContent.trim()
                : '';

            const targetName = target.value
                ? target.options[target.selectedIndex]?.textContent.trim()
                : '';

            const sameType = trigger.value
                && target.value
                && trigger.value === target.value;

            target.setCustomValidity(
                sameType
                    ? 'Jenis cuti target harus berbeda dari jenis cuti pemicu.'
                    : ''
            );

            if (triggerPreview) {
                triggerPreview.textContent =
                    triggerName || 'Pilih jenis cuti pemicu';
            }

            if (targetPreview) {
                targetPreview.textContent =
                    targetName || 'Pilih jenis cuti target';
            }

            if (!explanation) {
                return;
            }

            if (sameType) {
                explanation.textContent =
                    'Jenis cuti pemicu dan target tidak boleh sama.';

                return;
            }

            if (triggerName && targetName) {
                explanation.textContent =
                    'Jika aturan ini aktif, pengambilan '
                    + triggerName
                    + ' dapat menghilangkan hak '
                    + targetName
                    + ' pada tahun berjalan sesuai ketentuan sistem.';
            } else {
                explanation.textContent =
                    'Pilih jenis cuti pemicu dan target untuk melihat hubungan pembatasan.';
            }
        }

        function openRuleForm(mode, data = null, restored = null) {
            if (isLocked) {
                return;
            }

            const editing = mode === 'edit';

            if (editing && !data) {
                return;
            }

            ruleForm.reset();

            formErrors.hidden = true;

            formMode.value = mode;

            ruleId.value = editing ? data.id : '';

            formMethod.disabled = !editing;

            ruleForm.action = normalizeUrl(
                editing ? data.update_url : storeUrl
            ).toString();

            formTitle.textContent = editing
                ? 'Ubah Aturan Pembatasan'
                : 'Tambah Aturan Pembatasan';

            formSubtitle.textContent = editing
                ? 'Perbarui hubungan pembatasan antarjenis cuti.'
                : 'Tentukan hubungan pembatasan antarjenis cuti.';

            formIcon.className = editing
                ? 'fa-solid fa-pen-to-square'
                : 'fa-solid fa-shield-halved';

            formSubmit.querySelector('span').textContent = editing
                ? 'Simpan Perubahan'
                : 'Simpan Aturan';

            const values = restored || data || {};

            setField(
                'jenis_cuti_pemicu_id',
                values.jenis_cuti_pemicu_id
            );

            setField(
                'jenis_cuti_target_id',
                values.jenis_cuti_target_id
            );

            const active = values.is_active === true
                || values.is_active === 1
                || values.is_active === '1';

            setField(
                'is_active',
                active ? '1' : '0'
            );

            if (restored && validationErrors.length > 0) {
                formErrors.querySelector(
                    '[data-form-error-text]'
                ).textContent = validationErrors.join(' ');

                formErrors.hidden = false;
            }

            updateRulePreview();

            openDialog(formDialog);
        }

        function openDetail(data) {
            detailDialog.querySelectorAll(
                '[data-detail]'
            ).forEach(function (element) {
                element.textContent =
                    data[element.dataset.detail] || '—';
            });

            detailStatus.className = data.is_active
                ? 'pc-status pc-status-active'
                : 'pc-status pc-status-inactive';

            detailStatus.textContent = data.is_active
                ? 'Aktif'
                : 'Nonaktif';

            if (!data.is_active) {
                detailExplanation.textContent =
                    'Aturan ini tidak aktif sehingga tidak diberlakukan sebagai pembatasan hak cuti.';
            } else if (
                data.periode_raw === 'tahun_berjalan'
                && data.tindakan_raw === 'hilangkan_hak'
            ) {
                detailExplanation.textContent =
                    'Pengambilan '
                    + data.pemicu
                    + ' dapat menghilangkan hak '
                    + data.target
                    + ' pada tahun berjalan sesuai ketentuan dan validasi sistem.';
            } else {
                detailExplanation.textContent =
                    'Aturan ini aktif dengan periode '
                    + data.periode
                    + ' dan tindakan '
                    + data.tindakan
                    + '.';
            }

            openDialog(detailDialog);
        }

        function openDelete(data) {
            if (isLocked) {
                return;
            }

            deleteForm.action = normalizeUrl(
                data.delete_url
            ).toString();

            deleteDialog.querySelector(
                '[data-delete="pemicu"]'
            ).textContent = data.pemicu;

            deleteDialog.querySelector(
                '[data-delete="target"]'
            ).textContent = data.target;

            openDialog(deleteDialog);
        }

        root.addEventListener('click', function (event) {
            const pageLink = event.target.closest(
                'a[data-page]'
            );

            if (
                pageLink
                && !event.ctrlKey
                && !event.metaKey
                && !event.shiftKey
                && !event.altKey
            ) {
                event.preventDefault();

                window.clearTimeout(debounceTimer);

                loadResults(
                    pageLink.href,
                    'push'
                );

                return;
            }

            if (event.target.closest('[data-reset-filter]')) {
                resetFilters();

                return;
            }

            if (event.target.closest('[data-open-create]')) {
                openRuleForm('create');

                return;
            }

            const closeButton = event.target.closest(
                '[data-close-dialog]'
            );

            if (closeButton) {
                closeButton.closest('dialog')?.close();

                return;
            }

            const actionButton = event.target.closest(
                '[data-rule-action]'
            );

            if (!actionButton) {
                return;
            }

            const data = getRule(actionButton);

            if (!data) {
                return;
            }

            switch (actionButton.dataset.ruleAction) {
                case 'detail':
                    openDetail(data);
                    break;

                case 'edit':
                    openRuleForm('edit', data);
                    break;

                case 'delete':
                    openDelete(data);
                    break;
            }
        });

        ruleForm.querySelectorAll(
            '[name="jenis_cuti_pemicu_id"], [name="jenis_cuti_target_id"]'
        ).forEach(function (input) {
            input.addEventListener(
                'change',
                updateRulePreview
            );
        });

        root.querySelectorAll('dialog').forEach(function (dialog) {
            dialog.addEventListener('cancel', function (event) {
                if (
                    dialog.querySelector(
                        '[data-mutation-form][data-submitting="true"]'
                    )
                ) {
                    event.preventDefault();
                }
            });
        });

        root.querySelectorAll(
            '[data-mutation-form]'
        ).forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (
                    isLocked
                    || form.dataset.submitting === 'true'
                ) {
                    event.preventDefault();

                    return;
                }

                if (form === ruleForm) {
                    updateRulePreview();

                    if (!form.reportValidity()) {
                        event.preventDefault();

                        return;
                    }
                }

                form.dataset.submitting = 'true';

                form.querySelectorAll(
                    'button[type="submit"]'
                ).forEach(function (button) {
                    button.dataset.originalHtml =
                        button.innerHTML;

                    button.disabled = true;

                    button.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin"></i>'
                        + '<span>Memproses...</span>';
                });

                form.querySelectorAll(
                    '[data-close-dialog]'
                ).forEach(function (button) {
                    button.disabled = true;
                });
            });
        });

        function restoreMutationForms() {
            root.querySelectorAll(
                '[data-mutation-form][data-submitting="true"]'
            ).forEach(function (form) {
                delete form.dataset.submitting;

                form.querySelectorAll(
                    'button[type="submit"]'
                ).forEach(function (button) {
                    if (button.dataset.originalHtml) {
                        button.innerHTML =
                            button.dataset.originalHtml;
                    }

                    button.disabled = false;
                });

                form.querySelectorAll(
                    '[data-close-dialog]'
                ).forEach(function (button) {
                    button.disabled = false;
                });
            });
        }

        window.addEventListener('pageshow', function (event) {
            restoreMutationForms();

            if (event.persisted) {
                root.querySelectorAll(
                    'dialog[open]'
                ).forEach(function (dialog) {
                    dialog.close();
                });

                syncFilterFromUrl();

                loadResults(
                    window.location.href,
                    'none'
                );
            }
        });

        if (
            !isLocked
            && validationErrors.length > 0
            && oldInput
            && oldInput._form_mode
        ) {
            if (oldInput._form_mode === 'create') {
                openRuleForm(
                    'create',
                    null,
                    oldInput
                );
            } else if (oldInput._form_mode === 'edit') {
                const rows = Array.from(
                    root.querySelectorAll('[data-rule]')
                );

                const row = rows.find(function (element) {
                    try {
                        const data = JSON.parse(
                            element.dataset.rule
                        );

                        return String(data.id)
                            === String(oldInput._rule_id);
                    } catch (error) {
                        return false;
                    }
                });

                if (row) {
                    openRuleForm(
                        'edit',
                        JSON.parse(row.dataset.rule),
                        oldInput
                    );
                }
            }
        }
    });
</script>
@endpush
