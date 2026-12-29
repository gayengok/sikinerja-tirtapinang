@extends('layouts.app')

@section('title', 'Hari Libur')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/hari-libur.css') }}?v={{ filemtime(public_path('css/master/hari-libur.css')) }}">
@endpush

@section('content')
@php
    // Reopen the same form with its old values if server validation fails.
    $formFailed = $errors->any() && old('holiday_form_submission') === '1';
    $formEdit = $formFailed ? $liburs->firstWhere('id', (int) old('holiday_form_id')) : $edit;
    $defaultDate = $awal->toDateString();
@endphp
<div class="holiday-master">
    <header class="holiday-heading">
        <div>
            <h1><i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i> Hari Libur</h1>
            <p>Kelola kalender libur pegawai non-shift. Operator tetap mengikuti jadwal shift.</p>
        </div>
        @if ($siap)
            <div class="holiday-import-actions"><button class="holiday-primary holiday-add" type="button" id="holidayImportButton"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Impor Excel</button>
            <button class="holiday-primary holiday-add" type="button" id="holidayAddButton">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Hari Libur
            </button></div>
        @endif
    </header>

    @if (!$siap)
        <div class="alert alert-warning" role="alert">Master hari libur belum siap. Hubungi administrator sistem untuk menjalankan migrasi.</div>
    @else
        <form class="holiday-filter" id="holidayFilter" method="GET" action="{{ route('master.hari-libur.index') }}">
            <div class="holiday-field">
                <label for="holidayMonth">Bulan</label>
                <select name="bulan" id="holidayMonth" class="form-select">
                    <option value="0" @selected($bulan === 0)>Semua Bulan</option>
                    @foreach (range(1, 12) as $nomorBulan)
                        <option value="{{ $nomorBulan }}" @selected($bulan === $nomorBulan)>{{ $awal->copy()->month($nomorBulan)->locale('id')->translatedFormat('F') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="holiday-field holiday-year-field">
                <label for="holidayYear">Tahun</label>
                <select name="tahun" id="holidayYear" class="form-select">
                    @foreach (range(1900, 2100) as $nomorTahun)
                        <option value="{{ $nomorTahun }}" @selected($tahun === $nomorTahun)>{{ $nomorTahun }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="holiday-primary" type="submit">Tampilkan</button></noscript>
        </form>

        <div class="holiday-list-heading">
            <span>Daftar Hari Libur · {{ $bulan === 0 ? 'Tahun ' . $tahun : $awal->locale('id')->translatedFormat('F Y') }}</span>
            <span class="holiday-count">{{ $liburs->where('aktif', true)->count() }} aktif / {{ $liburs->count() }} tanggal</span>
        </div>

        <div class="holiday-table-wrap">
            <table class="holiday-table">
                <thead>
                    <tr><th scope="col">Tanggal</th><th scope="col">Keterangan</th><th scope="col">Jenis Libur</th><th scope="col">Sumber</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($liburs as $libur)
                        <tr>
                            <td data-label="Tanggal">
                                <div class="holiday-date">
                                    <span class="holiday-date-number">{{ $libur->tanggal->format('d') }}</span>
                                    <div>
                                        <strong>{{ $libur->tanggal->locale('id')->translatedFormat('l') }}</strong>
                                        <small>{{ $libur->tanggal->locale('id')->translatedFormat('d M Y') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Keterangan"><strong class="holiday-name">{{ $libur->keterangan }}</strong></td>
                            <td data-label="Jenis Libur"><span class="holiday-type">{{ \App\Models\MasterHariLibur::JENIS[$libur->jenis] ?? $libur->jenis }}</span></td>
                            <td data-label="Sumber" class="holiday-source">
                                {{ $libur->sumber }}
                                @if ($libur->tautan_sumber && preg_match('~^https?://~i', $libur->tautan_sumber))
                                    <small><a href="{{ $libur->tautan_sumber }}" rel="noopener noreferrer" target="_blank">Lihat sumber <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></small>
                                @endif
                            </td>
                            <td data-label="Status">
                                <span class="holiday-status {{ $libur->aktif ? 'is-active' : 'is-inactive' }}"><i class="fa-solid fa-circle" aria-hidden="true"></i> {{ $libur->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td data-label="Aksi">
                                <div class="holiday-row-actions">
                                    <a class="holiday-edit"
                                        href="{{ route('master.hari-libur.index', ['bulan' => $bulan, 'tahun' => $tahun, 'edit' => $libur->id]) }}"
                                        data-holiday-edit
                                        data-id="{{ $libur->id }}"
                                        data-url="{{ route('master.hari-libur.update', $libur) }}"
                                        data-date="{{ $libur->tanggal->toDateString() }}"
                                        data-type="{{ $libur->jenis }}"
                                        data-description="{{ $libur->keterangan }}"
                                        data-source="{{ $libur->sumber }}"
                                        data-link="{{ $libur->tautan_sumber }}"
                                        data-active="{{ $libur->aktif ? '1' : '0' }}"
                                        aria-label="Ubah {{ $libur->keterangan }}" title="Ubah hari libur">
                                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                    <button type="button" class="holiday-delete"
                                        data-holiday-delete
                                        data-url="{{ route('master.hari-libur.destroy', $libur) }}"
                                        data-name="{{ $libur->keterangan }}"
                                        data-date="{{ $libur->tanggal->locale('id')->translatedFormat('d F Y') }}"
                                        aria-label="Hapus {{ $libur->keterangan }}" title="Hapus hari libur">
                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="holiday-empty"><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i> Belum ada tanggal libur untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <dialog class="holiday-dialog" id="holidayImportDialog" aria-labelledby="holidayImportTitle">
            <div class="holiday-dialog-header">
                <span class="holiday-dialog-icon"><i class="fa-solid fa-file-excel"></i></span>
                <div><h2 id="holidayImportTitle">Impor Hari Libur</h2><p>Tambahkan beberapa tanggal sekaligus menggunakan file Excel (.xlsx).</p></div>
                <button type="button" class="holiday-dialog-close" data-import-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('master.hari-libur.import') }}" enctype="multipart/form-data" class="holiday-form">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <div class="holiday-field holiday-wide">
                    <a class="holiday-template-download" href="{{ route('master.hari-libur.template') }}">
                        <span class="holiday-template-icon"><i class="fa-solid fa-file-excel" aria-hidden="true"></i></span>
                        <span class="holiday-template-copy">
                            <strong>Unduh Template Excel</strong>
                            <small>Format .xlsx · dilengkapi contoh pengisian</small>
                        </span>
                        <span class="holiday-template-cta"><i class="fa-solid fa-download" aria-hidden="true"></i><span>Unduh</span></span>
                    </a>
                    <p class="holiday-template-hint">Lihat sheet <strong>Contoh Pengisian</strong>, lalu masukkan data sebenarnya pada sheet <strong>Hari Libur</strong>. Contoh tidak ikut diimpor.</p>
                    <label for="holidayExcel">File Excel (maks. 2 MB)</label>
                    <input type="file" id="holidayExcel" name="file" accept=".xlsx" class="form-control" required>
                    @error('file') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <p class="holiday-warning holiday-wide">Tanggal yang sudah ada dilewati. File hanya dibaca sementara dan tidak disimpan. Maksimal 1.000 baris data. Data lampau dapat memengaruhi perhitungan presensi dan cuti.</p>
                <div class="holiday-dialog-actions holiday-wide">
                    <button type="button" class="holiday-cancel" data-import-close>Batal</button>
                    <button type="submit" class="holiday-primary"><i class="fa-solid fa-file-import"></i> Impor Hari Libur</button>
                </div>
            </form>
        </dialog>

        <dialog class="holiday-dialog" id="holidayDialog" aria-labelledby="holidayDialogTitle" data-open="{{ ($formFailed || $formEdit) ? '1' : '0' }}">
            <div class="holiday-dialog-header">
                <span class="holiday-dialog-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                <div>
                    <h2 id="holidayDialogTitle">{{ $formEdit ? 'Ubah Hari Libur' : 'Tambah Hari Libur' }}</h2>
                    <p>Libur berlaku khusus pegawai non-shift.</p>
                </div>
                <button type="button" class="holiday-dialog-close" data-holiday-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>

            @if ($formFailed)
                <div class="holiday-form-errors" id="holidayFormErrors" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $formEdit ? route('master.hari-libur.update', $formEdit) : route('master.hari-libur.store') }}"
                class="holiday-form" id="holidayForm" data-store-url="{{ route('master.hari-libur.store') }}" data-default-date="{{ $defaultDate }}">
                @csrf
                <input type="hidden" name="_method" id="holidayFormMethod" value="PUT" @disabled(!$formEdit)>
                <input type="hidden" name="holiday_form_submission" value="1">
                <input type="hidden" name="holiday_form_id" id="holidayFormId" value="{{ $formEdit?->id }}">

                <div class="holiday-field">
                    <label for="holidayDate">Tanggal libur</label>
                    <input type="date" id="holidayDate" name="tanggal" class="form-control" min="1900-01-01" max="2100-12-31" value="{{ $formFailed ? old('tanggal') : ($formEdit?->tanggal->toDateString() ?? $defaultDate) }}" required>
                </div>
                <div class="holiday-field">
                    <label for="holidayType">Jenis libur</label>
                    <select name="jenis" id="holidayType" class="form-select" required>
                        @foreach (\App\Models\MasterHariLibur::JENIS as $value => $label)
                            <option value="{{ $value }}" @selected(($formFailed ? old('jenis') : ($formEdit?->jenis ?? 'nasional')) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="holiday-field holiday-wide">
                    <label for="holidayDescription">Keterangan</label>
                    <input type="text" id="holidayDescription" name="keterangan" class="form-control" maxlength="200" value="{{ $formFailed ? old('keterangan') : $formEdit?->keterangan }}" placeholder="Nama hari libur" required>
                </div>
                <div class="holiday-field holiday-wide">
                    <label for="holidaySource">Sumber / dasar penetapan</label>
                    <input type="text" id="holidaySource" name="sumber" class="form-control" maxlength="255" value="{{ $formFailed ? old('sumber') : $formEdit?->sumber }}" placeholder="Nomor SKB atau surat edaran" required>
                </div>
                <div class="holiday-field holiday-wide">
                    <label for="holidaySourceLink">Tautan sumber (opsional)</label>
                    <input type="url" id="holidaySourceLink" name="tautan_sumber" class="form-control" maxlength="2048" value="{{ $formFailed ? old('tautan_sumber') : $formEdit?->tautan_sumber }}" placeholder="https://...">
                </div>
                <div class="holiday-field">
                    <label for="holidayActive">Status</label>
                    <select name="aktif" id="holidayActive" class="form-select">
                        <option value="1" @selected((string) ($formFailed ? old('aktif') : ($formEdit ? (int) $formEdit->aktif : 1)) === '1')>Aktif</option>
                        <option value="0" @selected((string) ($formFailed ? old('aktif') : ($formEdit ? (int) $formEdit->aktif : 1)) === '0')>Nonaktif</option>
                    </select>
                </div>
                <p class="holiday-warning holiday-wide"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Perubahan tanggal lampau dapat memengaruhi perhitungan ulang presensi dan cuti.</p>
                <div class="holiday-dialog-actions holiday-wide">
                    <button class="holiday-cancel" type="button" data-holiday-close>Batal</button>
                    <button class="holiday-primary" type="submit">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span id="holidaySaveLabel">{{ $formEdit ? 'Simpan Perubahan' : 'Simpan Hari Libur' }}</span>
                    </button>
                </div>
            </form>
        </dialog>

        <dialog class="holiday-dialog holiday-delete-dialog" id="holidayDeleteDialog" aria-labelledby="holidayDeleteTitle" aria-describedby="holidayDeleteDescription">
            <div class="holiday-dialog-header">
                <span class="holiday-dialog-icon holiday-delete-icon"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></span>
                <div>
                    <h2 id="holidayDeleteTitle">Hapus Hari Libur?</h2>
                    <p id="holidayDeleteDescription">Tanggal ini akan dihapus dari master hari libur.</p>
                </div>
                <button type="button" class="holiday-dialog-close" data-holiday-delete-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <div class="holiday-delete-detail">
                <strong id="holidayDeleteName"></strong>
                <span id="holidayDeleteDate"></span>
            </div>
            <p class="holiday-delete-warning">Tanggal tersebut akan mengikuti aturan hari kerja normal, kecuali akhir pekan. Penghapusan tanggal lampau dapat memengaruhi perhitungan ulang presensi dan cuti.</p>
            <form method="POST" action="{{ route('master.hari-libur.index') }}" id="holidayDeleteForm" class="holiday-dialog-actions">
                @csrf
                @method('DELETE')
                <button type="button" class="holiday-cancel" data-holiday-delete-close autofocus>Batal</button>
                <button type="submit" class="holiday-danger" id="holidayDeleteConfirm" disabled>
                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i> Hapus Hari Libur
                </button>
            </form>
        </dialog>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const filter = document.getElementById('holidayFilter');
        filter?.addEventListener('change', () => {
            if (typeof filter.requestSubmit === 'function') filter.requestSubmit();
            else filter.submit();
        });

        const importDialog = document.getElementById('holidayImportDialog');
        document.getElementById('holidayImportButton')?.addEventListener('click', () => importDialog.showModal());
        importDialog?.querySelectorAll('[data-import-close]').forEach(button => button.addEventListener('click', () => importDialog.close()));
        @if ($errors->has('file'))
            importDialog?.showModal();
        @endif

        const dialog = document.getElementById('holidayDialog');
        const form = document.getElementById('holidayForm');
        const add = document.getElementById('holidayAddButton');
        if (!dialog || !form || !add) return;

        const fields = {
            date: document.getElementById('holidayDate'),
            type: document.getElementById('holidayType'),
            description: document.getElementById('holidayDescription'),
            source: document.getElementById('holidaySource'),
            link: document.getElementById('holidaySourceLink'),
            active: document.getElementById('holidayActive'),
        };
        const method = document.getElementById('holidayFormMethod');
        const formId = document.getElementById('holidayFormId');
        const title = document.getElementById('holidayDialogTitle');
        const saveLabel = document.getElementById('holidaySaveLabel');
        const errors = document.getElementById('holidayFormErrors');
        let opener = null;

        function openDialog(button = null) {
            if (dialog.open) return;
            opener = button;
            if (typeof dialog.showModal === 'function') dialog.showModal();
            else dialog.setAttribute('open', '');
        }

        function closeDialog() {
            if (typeof dialog.close === 'function' && dialog.open) dialog.close();
            else {
                dialog.removeAttribute('open');
                opener?.focus();
            }
        }

        function fillForm(data = {}) {
            const editing = !!data.id;
            form.action = editing ? data.url : form.dataset.storeUrl;
            method.disabled = !editing;
            formId.value = editing ? data.id : '';
            fields.date.value = data.date || form.dataset.defaultDate;
            fields.type.value = data.type || 'nasional';
            fields.description.value = data.description || '';
            fields.source.value = data.source || '';
            fields.link.value = data.link || '';
            fields.active.value = data.active === '0' ? '0' : '1';
            title.textContent = editing ? 'Ubah Hari Libur' : 'Tambah Hari Libur';
            saveLabel.textContent = editing ? 'Simpan Perubahan' : 'Simpan Hari Libur';
            if (errors) errors.hidden = true;
        }

        add.addEventListener('click', () => {
            fillForm();
            openDialog(add);
        });
        document.querySelectorAll('[data-holiday-edit]').forEach(link => {
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                fillForm(link.dataset);
                openDialog(link);
            });
        });
        dialog.querySelectorAll('[data-holiday-close]').forEach(button => {
            button.addEventListener('click', closeDialog);
        });
        dialog.addEventListener('close', () => opener?.focus());
        const deleteDialog = document.getElementById('holidayDeleteDialog');
        const deleteForm = document.getElementById('holidayDeleteForm');
        const confirmDelete = document.getElementById('holidayDeleteConfirm');
        if (deleteDialog && deleteForm && confirmDelete) {
            let deleteOpener = null;
            const name = document.getElementById('holidayDeleteName');
            const date = document.getElementById('holidayDeleteDate');
            document.querySelectorAll('[data-holiday-delete]').forEach(button => {
                button.addEventListener('click', () => {
                    if (deleteDialog.open) return;
                    deleteOpener = button;
                    deleteForm.action = button.dataset.url;
                    name.textContent = button.dataset.name;
                    date.textContent = button.dataset.date;
                    confirmDelete.disabled = false;
                    if (typeof deleteDialog.showModal === 'function') deleteDialog.showModal();
                    else deleteDialog.setAttribute('open', '');
                });
            });
            const resetDelete = () => {
                confirmDelete.disabled = true;
                deleteForm.action = filter.action;
                deleteOpener?.focus();
            };
            deleteDialog.querySelectorAll('[data-holiday-delete-close]').forEach(button => {
                button.addEventListener('click', () => {
                    if (typeof deleteDialog.close === 'function' && deleteDialog.open) deleteDialog.close();
                    else {
                        deleteDialog.removeAttribute('open');
                        resetDelete();
                    }
                });
            });
            deleteDialog.addEventListener('close', resetDelete);
            deleteForm.addEventListener('submit', event => {
                if (!deleteDialog.open || confirmDelete.disabled) {
                    event.preventDefault();
                    return;
                }
                confirmDelete.disabled = true;
            });
        }

        if (dialog.dataset.open === '1') openDialog();
    })();
</script>
@endpush
