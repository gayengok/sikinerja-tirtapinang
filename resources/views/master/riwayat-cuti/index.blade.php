
@extends('layouts.app')

@section('title', 'Master Riwayat Cuti')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/master/riwayat-cuti/index.css') }}?v={{ file_exists(public_path('css/master/riwayat-cuti/index.css')) ? filemtime(public_path('css/master/riwayat-cuti/index.css')) : now()->timestamp }}">
@endpush

@section('content')
@php
    $number = fn ($value) => number_format((int) $value, 0, ',', '.');

    $hasFilter = request()->filled('search')
        || request()->filled('pegawai_id')
        || request()->filled('jenis_cuti_id')
        || request()->filled('tahun');

    $pageUrl = function ($page) {
        return route('master.riwayat-cuti.index', [], false)
            . '?'
            . http_build_query(array_merge(
                request()->only([
                    'search',
                    'pegawai_id',
                    'jenis_cuti_id',
                    'tahun',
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
@endphp

<div class="rc-page" id="riwayatCutiPage">
    <header class="rc-header">
        <div>
            <div class="rc-eyebrow">
                <span class="rc-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Master Riwayat Cuti</h1>

            <p>
                Kelola riwayat cuti pegawai sebelum penerapan sistem.
            </p>
        </div>

        <button
            type="button"
            class="rc-button rc-button-primary"
            id="rcAddButton"
            data-open-create
            @disabled($isLocked)
        >
            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-plus' }}"></i>
            Tambah Riwayat
        </button>
    </header>

    @if(session('success'))
        <div class="rc-notice rc-notice-success" role="alert">
            <i class="fa-solid fa-circle-check"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="rc-notice rc-notice-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="rc-notice rc-notice-danger" role="alert">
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

    <section class="rc-panel">
        <div class="rc-panel-heading">
            <div class="rc-section-label">
                <i class="fa-solid fa-clock-rotate-left"></i>
                Pengelolaan Riwayat
            </div>

            <h2>Riwayat Cuti Pegawai</h2>

            <p>
                Informasi riwayat cuti yang tercatat sebelum penggunaan sistem.
            </p>
        </div>

        <div class="rc-stats" id="rcStats">
            <div class="rc-stat rc-stat-blue">
                <div class="rc-stat-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>

                <div class="rc-stat-content">
                    <div class="rc-stat-label">Total Riwayat</div>

                    <div class="rc-stat-value">
                        {{ $number($statistik['total']) }}
                    </div>

                    <div class="rc-stat-description">
                        Data hasil filter
                    </div>
                </div>
            </div>

            <div class="rc-stat rc-stat-green">
                <div class="rc-stat-icon">
                    <i class="fa-solid fa-users"></i>
                </div>

                <div class="rc-stat-content">
                    <div class="rc-stat-label">Pegawai</div>

                    <div class="rc-stat-value">
                        {{ $number($statistik['pegawai']) }}
                    </div>

                    <div class="rc-stat-description">
                        Memiliki riwayat
                    </div>
                </div>
            </div>

            <div class="rc-stat rc-stat-yellow">
                <div class="rc-stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>

                <div class="rc-stat-content">
                    <div class="rc-stat-label">Jenis Cuti</div>

                    <div class="rc-stat-value">
                        {{ $number($statistik['jenis_cuti']) }}
                    </div>

                    <div class="rc-stat-description">
                        Jenis tercatat
                    </div>
                </div>
            </div>
        </div>

        <div id="rcLockNotice" data-locked="{{ $isLocked ? 1 : 0 }}">
            @if($isLocked)
                <div class="rc-notice rc-notice-warning">
                    <i class="fa-solid fa-lock"></i>

                    <div>
                        <strong>Perubahan Riwayat Dikunci</strong>

                        Data kuota atau pengajuan cuti telah tercatat.
                        Penambahan, perubahan, dan penghapusan riwayat
                        memerlukan rekonsiliasi terlebih dahulu.
                    </div>
                </div>
            @else
                <div class="rc-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        <strong>Pencatatan Riwayat Cuti</strong>

                        Masukkan riwayat cuti terdahulu sebelum
                        penerbitan kuota dan pengajuan cuti dilakukan.
                    </div>
                </div>
            @endif
        </div>

        <form
            method="GET"
            action="{{ route('master.riwayat-cuti.index', [], false) }}"
            class="rc-filter"
            id="rcFilterForm"
        >
            <div class="rc-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    id="rcSearchInput"
                    class="rc-input"
                    value="{{ request('search') }}"
                    maxlength="150"
                    placeholder="Cari pegawai atau dokumen"
                    aria-label="Cari riwayat cuti"
                    autocomplete="off"
                >

                <button
                    type="button"
                    class="rc-search-clear"
                    id="rcClearSearch"
                    aria-label="Hapus pencarian"
                    @if(!request()->filled('search')) hidden @endif
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <select
                name="pegawai_id"
                class="rc-select"
                aria-label="Filter pegawai"
            >
                <option value="">Semua pegawai</option>

                @foreach($pegawai as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('pegawai_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="jenis_cuti_id"
                class="rc-select"
                aria-label="Filter jenis cuti"
            >
                <option value="">Semua jenis cuti</option>

                @foreach($jenis as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('jenis_cuti_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="tahun"
                class="rc-select rc-filter-year"
                aria-label="Filter tahun"
            >
                <option value="">Semua tahun</option>

                @foreach($daftarTahun as $tahun)
                    <option
                        value="{{ $tahun }}"
                        @selected(request('tahun') == $tahun)
                    >
                        {{ $tahun }}
                    </option>
                @endforeach

                @if(request()->filled('tahun') && !in_array((int) request('tahun'), $daftarTahun))
                    <option value="{{ request('tahun') }}" selected>
                        {{ request('tahun') }}
                    </option>
                @endif
            </select>

            <a
                href="{{ route('master.riwayat-cuti.index', [], false) }}"
                class="rc-reset"
                id="rcResetFilter"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-left"></i>
            </a>

            <button type="submit" hidden>
                Terapkan Filter
            </button>
        </form>

        <div class="rc-loading" id="rcLoading" role="status" hidden>
            <i class="fa-solid fa-spinner fa-spin"></i>
            Memuat riwayat cuti...
        </div>

        <div class="rc-notice rc-notice-danger" id="rcAjaxError" role="alert" hidden>
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Gagal memuat riwayat cuti.</strong>

                <button
                    type="button"
                    class="rc-button rc-button-secondary"
                    id="rcRetryButton"
                >
                    Coba Lagi
                </button>
            </div>
        </div>

        <div class="rc-results" id="rcResults" aria-busy="false">
            <div class="rc-table-heading">
                <div>
                    <h3>Daftar Riwayat Cuti</h3>

                    <p>
                        Riwayat cuti pegawai yang telah didokumentasikan.
                    </p>
                </div>

                <span class="rc-count">
                    <i class="fa-solid fa-database"></i>
                    {{ $number($items->total()) }} data
                </span>
            </div>

            <div class="rc-table-wrap">
                <table class="rc-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Pegawai</th>
                            <th>Jenis Cuti</th>
                            <th>Periode Cuti</th>
                            <th>Durasi</th>
                            <th>Nomor Dokumen</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($items as $item)
                            @php
                                $employeeName = $item->pegawai?->nama ?? '-';

                                $initials = collect(
                                    preg_split('/\s+/', trim($employeeName))
                                )->filter()->take(2)->map(
                                    fn ($part) => mb_strtoupper(mb_substr($part, 0, 1))
                                )->implode('');

                                $duration = $item->tanggal_mulai
                                    && $item->tanggal_selesai
                                    && $item->tanggal_selesai->greaterThanOrEqualTo($item->tanggal_mulai)
                                    ? (int) $item->tanggal_mulai->diffInDays($item->tanggal_selesai) + 1
                                    : null;

                                $historyData = [
                                    'id' => $item->id,
                                    'pegawai_id' => $item->pegawai_id,
                                    'jenis_cuti_id' => $item->jenis_cuti_id,
                                    'pegawai' => $employeeName,
                                    'nip' => $item->pegawai?->nip ?? '-',
                                    'jenis' => $item->jenisCuti?->nama ?? '-',
                                    'kode' => $item->jenisCuti?->kode ?? '-',
                                    'initials' => $initials ?: '?',
                                    'photo_url' => \App\Services\ProfilePhotoService::url($item->pegawai),
                                    'tanggal_mulai' => $item->tanggal_mulai?->format('Y-m-d'),
                                    'tanggal_selesai' => $item->tanggal_selesai?->format('Y-m-d'),
                                    'mulai_label' => $item->tanggal_mulai?->format('d/m/Y') ?? '-',
                                    'selesai_label' => $item->tanggal_selesai?->format('d/m/Y') ?? '-',
                                    'durasi' => $duration,
                                    'nomor_dokumen' => $item->nomor_dokumen ?? '',
                                    'keterangan' => $item->keterangan ?? '',
                                    'update_url' => route('master.riwayat-cuti.update', $item, false),
                                    'delete_url' => route('master.riwayat-cuti.destroy', $item, false),
                                ];
                            @endphp

                            <tr data-history="{{ json_encode($historyData, JSON_INVALID_UTF8_SUBSTITUTE) }}">
                                <td class="rc-number-cell">
                                    {{ $items->firstItem() + $loop->index }}
                                </td>

                                <td class="rc-employee-cell">
                                    <div class="rc-employee">
                                        <x-person-avatar :pegawai="$item->pegawai" avatar-class="rc-avatar" />

                                        <div>
                                            <div class="rc-name">
                                                {{ $employeeName }}
                                            </div>

                                            <span class="rc-subtext">
                                                NIP: {{ $item->pegawai?->nip ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Jenis Cuti</span>

                                    <div class="rc-name">
                                        {{ $item->jenisCuti?->nama ?? '-' }}
                                    </div>

                                    <span class="rc-subtext">
                                        {{ $item->jenisCuti?->kode ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Periode Cuti</span>

                                    <div class="rc-period">
                                        <span class="rc-period-start">
                                            {{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                                        </span>

                                        <span class="rc-period-end">
                                            s.d. {{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Durasi Kalender</span>

                                    @if($duration !== null)
                                        <span class="rc-duration">
                                            <i class="fa-regular fa-calendar"></i>
                                            {{ $number($duration) }} hari
                                        </span>

                                        <span class="rc-subtext">
                                            Hari kalender
                                        </span>
                                    @else
                                        <span class="rc-subtext">—</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Nomor Dokumen</span>

                                    @if($item->nomor_dokumen)
                                        <div class="rc-document">
                                            <i class="fa-regular fa-file-lines"></i>
                                            <span>{{ $item->nomor_dokumen }}</span>
                                        </div>
                                    @else
                                        <span class="rc-subtext">—</span>
                                    @endif
                                </td>

                                <td class="rc-description-cell">
                                    <span class="rc-mobile-label">Keterangan</span>

                                    <div class="rc-description">
                                        {{ $item->keterangan ?: '—' }}
                                    </div>
                                </td>

                                <td class="rc-actions-cell">
                                    <span class="rc-mobile-label">Aksi</span>

                                    <div class="rc-actions">
                                        <button
                                            type="button"
                                            class="rc-icon-button"
                                            data-history-action="detail"
                                            title="Lihat detail"
                                            aria-label="Lihat detail riwayat"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </button>

                                        @if($isLocked)
                                            <button
                                                type="button"
                                                class="rc-icon-button"
                                                title="Perubahan riwayat dikunci"
                                                aria-label="Perubahan riwayat dikunci"
                                                disabled
                                            >
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="rc-icon-button"
                                                data-history-action="edit"
                                                title="Ubah riwayat"
                                                aria-label="Ubah riwayat"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>

                                            <button
                                                type="button"
                                                class="rc-icon-button is-danger"
                                                data-history-action="delete"
                                                title="Hapus riwayat"
                                                aria-label="Hapus riwayat"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="rc-empty-row">
                                <td colspan="8">
                                    <div class="rc-empty">
                                        <div class="rc-empty-icon">
                                            <i class="fa-solid {{ $hasFilter ? 'fa-magnifying-glass' : 'fa-clock-rotate-left' }}"></i>
                                        </div>

                                        <h4>
                                            {{ $hasFilter ? 'Riwayat tidak ditemukan' : 'Belum ada riwayat cuti' }}
                                        </h4>

                                        <p>
                                            @if($hasFilter)
                                                Coba gunakan kata kunci atau filter yang berbeda.
                                            @else
                                                Belum terdapat riwayat cuti pegawai yang tercatat.
                                            @endif
                                        </p>

                                        @if($hasFilter)
                                            <button
                                                type="button"
                                                class="rc-button rc-button-secondary rc-create-action"
                                                data-reset-filter
                                            >
                                                <i class="fa-solid fa-rotate-left"></i>
                                                Reset Filter
                                            </button>
                                        @elseif(!$isLocked)
                                            <button
                                                type="button"
                                                class="rc-button rc-button-primary rc-create-action"
                                                data-open-create
                                            >
                                                <i class="fa-solid fa-plus"></i>
                                                Tambah Riwayat
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rc-pagination">
                <div class="rc-pagination-info">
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
                    <nav class="rc-pagination-links" aria-label="Pagination riwayat cuti">
                        @if($items->onFirstPage())
                            <span class="rc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $pageUrl($items->currentPage() - 1) }}"
                                class="rc-page-link"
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
                                <span class="rc-page-ellipsis">…</span>
                            @endif

                            @if($page === $items->currentPage())
                                <span class="rc-page-link is-current" aria-current="page">
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $pageUrl($page) }}"
                                    class="rc-page-link"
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
                                class="rc-page-link"
                                data-page="{{ $items->currentPage() + 1 }}"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span class="rc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>

    <dialog
        class="rc-dialog"
        id="rcFormDialog"
        aria-labelledby="rcFormTitle"
    >
        <form
            method="POST"
            action="{{ route('master.riwayat-cuti.store', [], false) }}"
            id="rcHistoryForm"
            data-mutation-form
        >
            @csrf

            <input
                type="hidden"
                name="_method"
                id="rcFormMethod"
                value="PUT"
                disabled
            >

            <input
                type="hidden"
                name="_form_mode"
                id="rcFormMode"
                value="create"
            >

            <input
                type="hidden"
                name="_history_id"
                id="rcHistoryId"
                value=""
            >

            <div class="rc-dialog-heading">
                <div class="rc-dialog-icon">
                    <i class="fa-solid fa-calendar-plus" id="rcFormIcon"></i>
                </div>

                <div class="rc-dialog-title">
                    <h3 id="rcFormTitle">Tambah Riwayat Cuti</h3>

                    <p id="rcFormSubtitle">
                        Catat riwayat cuti terdahulu milik pegawai.
                    </p>
                </div>

                <button
                    type="button"
                    class="rc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="rc-dialog-body">
                <div class="rc-notice rc-notice-danger" id="rcFormErrors" hidden>
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div data-form-error-text></div>
                </div>

                @include('master.riwayat-cuti._form', ['item' => null])
            </div>

            <div class="rc-dialog-footer">
                <button
                    type="button"
                    class="rc-button rc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="rc-button rc-button-primary"
                    id="rcFormSubmit"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Riwayat</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="rc-dialog"
        id="rcDetailDialog"
        aria-labelledby="rcDetailTitle"
    >
        <div class="rc-dialog-heading">
            <div class="rc-dialog-icon">
                <i class="fa-solid fa-file-lines"></i>
            </div>

            <div class="rc-dialog-title">
                <h3 id="rcDetailTitle">Detail Riwayat Cuti</h3>

                <p>
                    Informasi lengkap riwayat cuti pegawai.
                </p>
            </div>

            <button
                type="button"
                class="rc-dialog-close"
                data-close-dialog
                aria-label="Tutup"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="rc-dialog-body">
            <div class="rc-detail-summary">
                <div class="rc-avatar" data-detail="initials"></div>

                <div>
                    <div class="rc-name" data-detail="pegawai"></div>

                    <span class="rc-subtext" data-detail="nip"></span>
                </div>
            </div>

            <div class="rc-detail-grid">
                <div class="rc-form-full">
                    <span class="rc-detail-label">Jenis Cuti</span>

                    <div class="rc-detail-value" data-detail="jenis"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Tanggal Mulai</span>

                    <div class="rc-detail-value" data-detail="mulai_label"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Tanggal Selesai</span>

                    <div class="rc-detail-value" data-detail="selesai_label"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Durasi Kalender</span>

                    <div class="rc-detail-value" data-detail="durasi"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Nomor Dokumen</span>

                    <div class="rc-detail-value" data-detail="nomor_dokumen"></div>
                </div>
            </div>

            <div>
                <span class="rc-detail-label">Keterangan</span>

                <div
                    class="rc-detail-description"
                    data-detail="keterangan"
                ></div>
            </div>
        </div>

        <div class="rc-dialog-footer">
            <button
                type="button"
                class="rc-button rc-button-secondary"
                data-close-dialog
            >
                Tutup
            </button>
        </div>
    </dialog>

    <dialog
        class="rc-dialog"
        id="rcDeleteDialog"
        aria-labelledby="rcDeleteTitle"
    >
        <form method="POST" id="rcDeleteForm" data-mutation-form>
            @csrf
            @method('DELETE')

            <div class="rc-dialog-heading">
                <div class="rc-dialog-icon is-danger">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <div class="rc-dialog-title">
                    <h3 id="rcDeleteTitle">Hapus Riwayat Cuti</h3>

                    <p>
                        Konfirmasi penghapusan data riwayat pegawai.
                    </p>
                </div>

                <button
                    type="button"
                    class="rc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="rc-dialog-body">
                <div class="rc-detail-summary">
                    <div class="rc-avatar" data-delete="initials"></div>

                    <div>
                        <div class="rc-name" data-delete="pegawai"></div>

                        <span class="rc-subtext" data-delete="jenis"></span>

                        <span class="rc-subtext" data-delete="periode"></span>
                    </div>
                </div>

                <div class="rc-notice rc-notice-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <div>
                        Riwayat cuti yang dihapus tidak dapat dikembalikan.
                        Pastikan data yang dipilih sudah benar.
                    </div>
                </div>
            </div>

            <div class="rc-dialog-footer">
                <button
                    type="button"
                    class="rc-button rc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="rc-button rc-button-danger"
                >
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Hapus Riwayat</span>
                </button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('riwayatCutiPage');

        if (!root) {
            return;
        }

        const filterForm = document.getElementById('rcFilterForm');
        const searchInput = document.getElementById('rcSearchInput');
        const clearSearch = document.getElementById('rcClearSearch');
        const resetFilter = document.getElementById('rcResetFilter');
        const loading = document.getElementById('rcLoading');
        const ajaxError = document.getElementById('rcAjaxError');
        const retryButton = document.getElementById('rcRetryButton');

        const formDialog = document.getElementById('rcFormDialog');
        const historyForm = document.getElementById('rcHistoryForm');
        const formMethod = document.getElementById('rcFormMethod');
        const formMode = document.getElementById('rcFormMode');
        const historyId = document.getElementById('rcHistoryId');
        const formTitle = document.getElementById('rcFormTitle');
        const formSubtitle = document.getElementById('rcFormSubtitle');
        const formIcon = document.getElementById('rcFormIcon');
        const formErrors = document.getElementById('rcFormErrors');
        const formSubmit = document.getElementById('rcFormSubmit');

        const detailDialog = document.getElementById('rcDetailDialog');
        const deleteDialog = document.getElementById('rcDeleteDialog');
        const deleteForm = document.getElementById('rcDeleteForm');

        const storeUrl = {{ \Illuminate\Support\Js::from(route('master.riwayat-cuti.store', [], false)) }};

        const oldInput = {{ \Illuminate\Support\Js::from(session()->getOldInput()) }};

        const validationErrors = {{ \Illuminate\Support\Js::from($errors->all()) }};

        const today = {{ \Illuminate\Support\Js::from(now()->format('Y-m-d')) }};

        const numberFormat = new Intl.NumberFormat('id-ID');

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
            const results = document.getElementById('rcResults');

            loading.hidden = !active;

            results.classList.toggle('is-loading', active);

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
                    'rcStats',
                    'rcResults',
                    'rcLockNotice',
                    'rcAddButton'
                ];

                if (requiredIds.some(id => !parsed.getElementById(id))) {
                    throw new Error('Respons halaman riwayat tidak valid.');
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
                    'rcLockNotice'
                ).dataset.locked === '1';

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
                    'Gagal memuat riwayat cuti:',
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

        function getHistory(button) {
            const row = button.closest('[data-history]');

            if (!row) {
                return null;
            }

            try {
                return JSON.parse(row.dataset.history);
            } catch (error) {
                console.error('Data riwayat tidak valid:', error);

                return null;
            }
        }

        function setField(name, value) {
            const field = historyForm.elements.namedItem(name);

            if (field) {
                field.value = value ?? '';
            }
        }

        function updateDuration() {
            const startInput = historyForm.elements.namedItem(
                'tanggal_mulai'
            );

            const endInput = historyForm.elements.namedItem(
                'tanggal_selesai'
            );

            const preview = document.getElementById(
                'rcDurationValue'
            );

            if (!startInput || !endInput) {
                return;
            }

            startInput.max = today;
            endInput.max = today;
            endInput.min = startInput.value || '';

            endInput.setCustomValidity('');

            if (preview) {
                preview.textContent = '—';
            }

            if (!startInput.value || !endInput.value) {
                return;
            }

            if (endInput.value < startInput.value) {
                endInput.setCustomValidity(
                    'Tanggal selesai tidak boleh sebelum tanggal mulai.'
                );

                return;
            }

            const start = Date.parse(
                startInput.value + 'T00:00:00Z'
            );

            const end = Date.parse(
                endInput.value + 'T00:00:00Z'
            );

            const duration = Math.round(
                (end - start) / 86400000
            ) + 1;

            if (preview && Number.isFinite(duration)) {
                preview.textContent =
                    numberFormat.format(duration) + ' hari kalender';
            }
        }

        function openHistoryForm(mode, data = null, restored = null) {
            if (isLocked) {
                return;
            }

            const editing = mode === 'edit';

            if (editing && !data) {
                return;
            }

            historyForm.reset();

            formErrors.hidden = true;

            formMode.value = mode;

            historyId.value = editing ? data.id : '';

            formMethod.disabled = !editing;

            historyForm.action = normalizeUrl(
                editing ? data.update_url : storeUrl
            ).toString();

            formTitle.textContent = editing
                ? 'Ubah Riwayat Cuti'
                : 'Tambah Riwayat Cuti';

            formSubtitle.textContent = editing
                ? 'Perbarui informasi riwayat cuti pegawai.'
                : 'Catat riwayat cuti terdahulu milik pegawai.';

            formIcon.className = editing
                ? 'fa-solid fa-pen-to-square'
                : 'fa-solid fa-calendar-plus';

            formSubmit.querySelector('span').textContent = editing
                ? 'Simpan Perubahan'
                : 'Simpan Riwayat';

            const values = restored || data || {};

            [
                'pegawai_id',
                'jenis_cuti_id',
                'tanggal_mulai',
                'tanggal_selesai',
                'nomor_dokumen',
                'keterangan'
            ].forEach(function (name) {
                setField(name, values[name]);
            });

            if (restored && validationErrors.length > 0) {
                formErrors.querySelector(
                    '[data-form-error-text]'
                ).textContent = validationErrors.join(' ');

                formErrors.hidden = false;
            }

            updateDuration();

            openDialog(formDialog);
        }

        function renderHistoryAvatar(element, data) {
            element.textContent = data.initials || '?';
            element.style.position = 'relative';
            if (!data.photo_url) return;
            const url = new URL(data.photo_url, location.origin);
            if (url.origin !== location.origin) return;
            const image = document.createElement('img');
            image.alt = '';
            image.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;object-fit:cover;border-radius:inherit;display:none';
            image.onload = () => { image.style.display = 'block'; };
            image.onerror = () => image.remove();
            element.append(image);
            image.src = url.href;
        }

        function openDetail(data) {
            detailDialog.querySelectorAll(
                '[data-detail]'
            ).forEach(function (element) {
                const key = element.dataset.detail;

                let value = data[key];

                if (key === 'durasi') {
                    value = data.durasi !== null
                        ? numberFormat.format(data.durasi) + ' hari kalender'
                        : '—';
                }

                if (key === 'nip') {
                    value = 'NIP: ' + (data.nip || '-');
                }

                if (key === 'initials') { renderHistoryAvatar(element, data); return; }
                element.textContent = value || '—';
            });

            openDialog(detailDialog);
        }

        function openDelete(data) {
            if (isLocked) {
                return;
            }

            deleteForm.action = normalizeUrl(
                data.delete_url
            ).toString();

            renderHistoryAvatar(deleteDialog.querySelector('[data-delete="initials"]'), data);

            deleteDialog.querySelector(
                '[data-delete="pegawai"]'
            ).textContent = data.pegawai;

            deleteDialog.querySelector(
                '[data-delete="jenis"]'
            ).textContent = data.jenis;

            deleteDialog.querySelector(
                '[data-delete="periode"]'
            ).textContent =
                data.mulai_label + ' s.d. ' + data.selesai_label;

            openDialog(deleteDialog);
        }

        root.addEventListener('click', function (event) {
            const pageLink = event.target.closest('a[data-page]');

            if (
                pageLink
                && !event.ctrlKey
                && !event.metaKey
                && !event.shiftKey
                && !event.altKey
            ) {
                event.preventDefault();

                window.clearTimeout(debounceTimer);

                loadResults(pageLink.href, 'push');

                return;
            }

            if (event.target.closest('[data-reset-filter]')) {
                resetFilters();

                return;
            }

            if (event.target.closest('[data-open-create]')) {
                openHistoryForm('create');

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
                '[data-history-action]'
            );

            if (!actionButton) {
                return;
            }

            const data = getHistory(actionButton);

            if (!data) {
                return;
            }

            switch (actionButton.dataset.historyAction) {
                case 'detail':
                    openDetail(data);
                    break;

                case 'edit':
                    openHistoryForm('edit', data);
                    break;

                case 'delete':
                    openDelete(data);
                    break;
            }
        });

        historyForm.querySelectorAll(
            '[name="tanggal_mulai"], [name="tanggal_selesai"]'
        ).forEach(function (input) {
            input.addEventListener('change', updateDuration);
            input.addEventListener('input', updateDuration);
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

                if (form === historyForm) {
                    updateDuration();

                    if (!form.reportValidity()) {
                        event.preventDefault();

                        return;
                    }
                }

                form.dataset.submitting = 'true';

                form.querySelectorAll(
                    'button[type="submit"]'
                ).forEach(function (button) {
                    button.dataset.originalHtml = button.innerHTML;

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
                        button.innerHTML = button.dataset.originalHtml;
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
                openHistoryForm(
                    'create',
                    null,
                    oldInput
                );
            } else if (oldInput._form_mode === 'edit') {
                const rows = Array.from(
                    root.querySelectorAll('[data-history]')
                );

                const row = rows.find(function (element) {
                    try {
                        const data = JSON.parse(
                            element.dataset.history
                        );

                        return String(data.id)
                            === String(oldInput._history_id);
                    } catch (error) {
                        return false;
                    }
                });

                if (row) {
                    openHistoryForm(
                        'edit',
                        JSON.parse(row.dataset.history),
                        oldInput
                    );
                }
            }
        }
    });
</script>
@endpush
