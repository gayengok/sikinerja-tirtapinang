
@extends('layouts.app')

@section('title', 'Kategori Cuti')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/master/cuti-category.css') }}?v={{ file_exists(public_path('css/master/cuti-category.css')) ? filemtime(public_path('css/master/cuti-category.css')) : now()->timestamp }}">
@endpush

@section('content')
@php
    $isPaginated = $kategoris instanceof \Illuminate\Contracts\Pagination\Paginator;

    $daftarKategori = $isPaginated
        ? collect($kategoris->items())
        : collect($kategoris);

    $totalKategori = $daftarKategori->count();

    $kategoriAktif = $daftarKategori
        ->filter(fn ($kategori) => (bool) $kategori->is_active)
        ->count();

    $kategoriNonaktif = $totalKategori - $kategoriAktif;

    $statistik = [
        [
            'label' => 'Total Kategori',
            'value' => $totalKategori,
            'description' => 'Kategori terdaftar',
            'icon' => 'fa-layer-group',
            'class' => '',
        ],
        [
            'label' => 'Kategori Aktif',
            'value' => $kategoriAktif,
            'description' => 'Dapat digunakan',
            'icon' => 'fa-circle-check',
            'class' => 'is-active',
        ],
        [
            'label' => 'Kategori Nonaktif',
            'value' => $kategoriNonaktif,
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

            <h1>Kategori Cuti</h1>

            <p>Kelola pengelompokan jenis cuti berdasarkan kebijakan perusahaan.</p>
        </div>

        <div class="cc-header-badge">
            <i class="fa-solid fa-layer-group"></i>
            <span>{{ number_format($totalKategori, 0, ',', '.') }} total kategori</span>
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

            <h2>Ringkasan Kategori Cuti</h2>

            <p>Informasi jumlah dan status kategori cuti yang tersedia.</p>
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

            <h2>Pengelolaan Kategori Cuti</h2>

            <p>Tambah, ubah, dan kelola status kategori cuti pegawai.</p>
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
                        placeholder="Cari kode atau nama kategori..."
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
                <label for="ccStatusFilter">Status Kategori</label>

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
                <h3>Daftar Kategori Cuti</h3>
                <p>Daftar kategori cuti yang terdaftar dalam sistem.</p>
            </div>

            <div class="cc-table-tools">
                <span class="cc-count" id="ccResultCount" aria-live="polite">
                    {{ $totalKategori }} kategori
                </span>

                <button
                    type="button"
                    class="cc-button cc-button-primary"
                    id="ccAddButton"
                >
                    <i class="fa-solid fa-plus"></i>
                    Tambah Kategori
                </button>
            </div>
        </div>

        <div class="cc-table-wrap">
            <table class="cc-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kategori Cuti</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($daftarKategori as $kategori)
                        <tr
                            class="cc-data-row"
                            data-search="{{ $kategori->kode }} {{ $kategori->nama }} {{ $kategori->deskripsi }}"
                            data-status="{{ $kategori->is_active ? 'active' : 'inactive' }}"
                        >
                            <td class="cc-row-number">
                                {{ $loop->iteration }}
                            </td>

                            <td class="cc-identity-cell">
                                <div class="cc-category-identity">
                                    <div class="cc-category-icon">
                                        <i class="fa-solid fa-folder-open"></i>
                                    </div>

                                    <div>
                                        <div class="cc-category-name">
                                            {{ $kategori->nama }}
                                        </div>

                                        <div class="cc-category-code">
                                            {{ $kategori->kode }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="cc-description-cell">
                                <span class="cc-mobile-label">Deskripsi</span>

                                <div class="cc-description">
                                    {{ $kategori->deskripsi ?: '—' }}
                                </div>
                            </td>

                            <td>
                                <span class="cc-mobile-label">Status</span>

                                <span class="cc-status {{ $kategori->is_active ? 'is-active' : '' }}">
                                    {{ $kategori->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="cc-action-cell">
                                <div class="cc-actions">
                                    <button
                                        type="button"
                                        class="cc-action"
                                        data-edit
                                        data-id="{{ $kategori->id }}"
                                        data-url="{{ route('master.kategori-cuti.update', $kategori) }}"
                                        data-code="{{ $kategori->kode }}"
                                        data-name="{{ $kategori->nama }}"
                                        data-description="{{ $kategori->deskripsi }}"
                                        data-active="{{ $kategori->is_active ? '1' : '0' }}"
                                        title="Ubah kategori"
                                        aria-label="Ubah {{ $kategori->nama }}"
                                    >
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="cc-action is-danger"
                                        data-delete
                                        data-url="{{ route('master.kategori-cuti.destroy', $kategori) }}"
                                        data-name="{{ $kategori->nama }}"
                                        title="Hapus kategori"
                                        aria-label="Hapus {{ $kategori->nama }}"
                                    >
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <tr
                        class="cc-empty-row"
                        id="ccEmptyRow"
                        @if($totalKategori > 0) hidden @endif
                    >
                        <td colspan="5">
                            <div class="cc-empty">
                                <div class="cc-empty-icon">
                                    <i class="fa-regular fa-folder-open"></i>
                                </div>

                                <h4 id="ccEmptyTitle">
                                    Belum ada kategori cuti
                                </h4>

                                <p id="ccEmptyDescription">
                                    Tambahkan kategori cuti untuk mulai mengelola data.
                                </p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="cc-footer">
            <span id="ccResultInfo" aria-live="polite">
                Menampilkan {{ $totalKategori }} dari {{ $totalKategori }} kategori
            </span>

            @if($isPaginated)
                <div>
                    {{ $kategoris->links() }}
                </div>
            @endif
        </div>
    </section>

    <dialog class="cc-dialog" id="ccFormDialog" aria-labelledby="ccFormTitle">
        <form
            method="POST"
            action="{{ route('master.kategori-cuti.store') }}"
            id="ccCategoryForm"
            data-store-url="{{ route('master.kategori-cuti.store') }}"
        >
            @csrf

            <input type="hidden" name="_method" id="ccFormMethod" value="PUT" disabled>
            <input type="hidden" name="_form_mode" id="ccFormMode" value="create">
            <input type="hidden" name="_kategori_id" id="ccCategoryId">

            <div class="cc-dialog-header">
                <div class="cc-dialog-heading">
                    <div class="cc-dialog-icon">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>

                    <div>
                        <h3 id="ccFormTitle">Tambah Kategori Cuti</h3>

                        <p id="ccFormDescription">
                            Lengkapi informasi kategori cuti baru.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="cc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="cc-dialog-body">
                <div class="cc-form-grid">
                    <div>
                        <label class="cc-form-label" for="ccCode">
                            Kode Kategori <span class="cc-required">*</span>
                        </label>

                        <input
                            type="text"
                            class="cc-input"
                            name="kode"
                            id="ccCode"
                            placeholder="Masukkan kode kategori"
                            required
                        >
                    </div>

                    <div>
                        <label class="cc-form-label" for="ccName">
                            Nama Kategori <span class="cc-required">*</span>
                        </label>

                        <input
                            type="text"
                            class="cc-input"
                            name="nama"
                            id="ccName"
                            placeholder="Masukkan nama kategori"
                            required
                        >
                    </div>

                    <div>
                        <label class="cc-form-label" for="ccDescription">
                            Deskripsi
                        </label>

                        <textarea
                            class="cc-textarea"
                            name="deskripsi"
                            id="ccDescription"
                            placeholder="Masukkan deskripsi kategori cuti"
                        ></textarea>
                    </div>

                    <div class="cc-switch-field">
                        <div>
                            <div class="cc-switch-title">
                                Status Aktif
                            </div>

                            <div class="cc-switch-description">
                                Aktifkan kategori agar dapat digunakan.
                            </div>
                        </div>

                        <input type="hidden" name="is_active" value="0">

                        <label class="cc-switch">
                            <input
                                type="checkbox"
                                name="is_active"
                                id="ccActive"
                                value="1"
                                aria-label="Status aktif kategori"
                                checked
                            >

                            <span class="cc-switch-track"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="cc-dialog-footer">
                <button
                    type="button"
                    class="cc-button cc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="cc-button cc-button-primary"
                    id="ccSaveButton"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span id="ccSaveLabel">Simpan Kategori</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog class="cc-dialog" id="ccDeleteDialog" aria-labelledby="ccDeleteTitle">
        <form method="POST" id="ccDeleteForm">
            @csrf
            @method('DELETE')

            <div class="cc-dialog-header">
                <div class="cc-dialog-heading">
                    <div class="cc-dialog-icon is-danger">
                        <i class="fa-solid fa-trash-can"></i>
                    </div>

                    <div>
                        <h3 id="ccDeleteTitle">Hapus Kategori Cuti</h3>
                        <p>Konfirmasi penghapusan kategori.</p>
                    </div>
                </div>

                <button
                    type="button"
                    class="cc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="cc-dialog-body">
                <p class="cc-delete-message">
                    Apakah kamu yakin ingin menghapus kategori
                    <span class="cc-delete-name" id="ccDeleteName"></span>?
                </p>

                <div class="cc-delete-warning">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <span>
                        Kategori yang masih digunakan oleh jenis cuti
                        dapat ditolak oleh sistem saat penghapusan.
                    </span>
                </div>
            </div>

            <div class="cc-dialog-footer">
                <button
                    type="button"
                    class="cc-button cc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="cc-button cc-button-danger"
                    id="ccDeleteButton"
                >
                    <i class="fa-solid fa-trash-can"></i>
                    Hapus Kategori
                </button>
            </div>
        </form>
    </dialog>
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
                numberFormat.format(visibleCount) + ' kategori';

            resultInfo.textContent =
                'Menampilkan ' + numberFormat.format(visibleCount)
                + ' dari ' + numberFormat.format(rows.length)
                + ' kategori';

            emptyRow.hidden = visibleCount !== 0;

            if (rows.length === 0) {
                emptyTitle.textContent = 'Belum ada kategori cuti';

                emptyDescription.textContent =
                    'Tambahkan kategori cuti untuk mulai mengelola data.';
            } else {
                emptyTitle.textContent = 'Kategori tidak ditemukan';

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

        const formDialog = document.getElementById('ccFormDialog');
        const deleteDialog = document.getElementById('ccDeleteDialog');

        const categoryForm = document.getElementById('ccCategoryForm');
        const deleteForm = document.getElementById('ccDeleteForm');

        const formMethod = document.getElementById('ccFormMethod');
        const formMode = document.getElementById('ccFormMode');
        const categoryId = document.getElementById('ccCategoryId');

        const formTitle = document.getElementById('ccFormTitle');
        const formDescription = document.getElementById('ccFormDescription');

        const codeInput = document.getElementById('ccCode');
        const nameInput = document.getElementById('ccName');
        const descriptionInput = document.getElementById('ccDescription');
        const activeInput = document.getElementById('ccActive');

        const saveButton = document.getElementById('ccSaveButton');
        const saveLabel = document.getElementById('ccSaveLabel');

        const deleteButton = document.getElementById('ccDeleteButton');
        const deleteName = document.getElementById('ccDeleteName');

        function openCreate() {
            categoryForm.reset();

            categoryForm.action = categoryForm.dataset.storeUrl;

            formMethod.disabled = true;
            formMode.value = 'create';
            categoryId.value = '';

            codeInput.value = '';
            nameInput.value = '';
            descriptionInput.value = '';
            activeInput.checked = true;

            formTitle.textContent = 'Tambah Kategori Cuti';

            formDescription.textContent =
                'Lengkapi informasi kategori cuti baru.';

            saveLabel.textContent = 'Simpan Kategori';
            saveButton.disabled = false;

            if (!formDialog.open) {
                formDialog.showModal();
            }
        }

        function openEdit(button) {
            categoryForm.reset();

            categoryForm.action = button.dataset.url;

            formMethod.disabled = false;
            formMode.value = 'edit';
            categoryId.value = button.dataset.id;

            codeInput.value = button.dataset.code || '';
            nameInput.value = button.dataset.name || '';
            descriptionInput.value = button.dataset.description || '';
            activeInput.checked = button.dataset.active === '1';

            formTitle.textContent = 'Ubah Kategori Cuti';

            formDescription.textContent =
                'Perbarui informasi kategori cuti yang dipilih.';

            saveLabel.textContent = 'Simpan Perubahan';
            saveButton.disabled = false;

            if (!formDialog.open) {
                formDialog.showModal();
            }
        }

        document.getElementById('ccAddButton')
            .addEventListener('click', openCreate);

        root.querySelectorAll('[data-edit]').forEach(function (button) {
            button.addEventListener('click', function () {
                openEdit(button);
            });
        });

        root.querySelectorAll('[data-delete]').forEach(function (button) {
            button.addEventListener('click', function () {
                deleteForm.action = button.dataset.url;
                deleteName.textContent = button.dataset.name;
                deleteButton.disabled = false;

                if (!deleteDialog.open) {
                    deleteDialog.showModal();
                }
            });
        });

        root.querySelectorAll('[data-close-dialog]').forEach(function (button) {
            button.addEventListener('click', function () {
                const dialog = button.closest('dialog');

                if (dialog && dialog.open) {
                    dialog.close();
                }
            });
        });

        [formDialog, deleteDialog].forEach(function (dialog) {
            dialog.addEventListener('click', function (event) {
                if (event.target !== dialog) {
                    return;
                }

                const rect = dialog.getBoundingClientRect();

                const outside =
                    event.clientX < rect.left
                    || event.clientX > rect.right
                    || event.clientY < rect.top
                    || event.clientY > rect.bottom;

                if (outside) {
                    dialog.close();
                }
            });
        });

        categoryForm.addEventListener('submit', function () {
            saveButton.disabled = true;
            saveLabel.textContent = 'Menyimpan...';
        });

        deleteForm.addEventListener('submit', function () {
            deleteButton.disabled = true;
        });

        window.addEventListener('pageshow', function () {
            saveButton.disabled = false;
            deleteButton.disabled = false;

            saveLabel.textContent = formMode.value === 'edit'
                ? 'Simpan Perubahan'
                : 'Simpan Kategori';
        });

        const oldForm = {{ \Illuminate\Support\Js::from([
            'hasErrors' => $errors->any(),
            'mode' => old('_form_mode'),
            'id' => old('_kategori_id'),
            'kode' => old('kode', ''),
            'nama' => old('nama', ''),
            'deskripsi' => old('deskripsi', ''),
            'is_active' => old('is_active', '1'),
        ]) }};

        if (oldForm.hasErrors && oldForm.mode) {
            if (oldForm.mode === 'edit') {
                const editButton = Array.from(
                    root.querySelectorAll('[data-edit]')
                ).find(function (button) {
                    return button.dataset.id === String(oldForm.id);
                });

                if (editButton) {
                    openEdit(editButton);
                }
            } else if (oldForm.mode === 'create') {
                openCreate();
            }

            if (formDialog.open) {
                codeInput.value = oldForm.kode || '';
                nameInput.value = oldForm.nama || '';
                descriptionInput.value = oldForm.deskripsi || '';

                activeInput.checked =
                    String(oldForm.is_active) === '1';
            }
        }

        applyFilter();
    });
</script>
@endpush
