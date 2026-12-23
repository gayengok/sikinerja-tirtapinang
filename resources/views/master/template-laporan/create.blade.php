@extends('layouts.app')
@section('title', 'Tambah Template Laporan')

@section('content')
    <div class="master-template-form-page">
        <header class="master-template-form-heading">
            <div>
                <nav class="master-template-form-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.template-laporan.index') }}">Master Data</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Tambah Template</span>
                </nav>
                <h1>
                    <i class="fas fa-file-circle-plus"></i>
                    Tambah Template Laporan
                </h1>
                <p>Atur konfigurasi field pelaporan harian kinerja divisi dan integrasi KPI.</p>
            </div>
        </header>


        <section class="master-template-form-card">
            <div class="master-template-form-card-heading">
                <span><i class="fa-regular fa-file-lines"></i></span>
                <div>
                    <h2>Formulir Template Laporan</h2>
                    <p>Silakan lengkapi data konfigurasi atribut pelaporan dengan teliti</p>
                </div>
                <b>Mode Tambah</b>
            </div>
            <form action="{{ route('master.template-laporan.store') }}" method="POST">@csrf
                <div class="master-template-field"><label for="jabatan_id">Jabatan <b>*</b></label><select name="jabatan_id"
                        id="jabatan_id" class="@error('jabatan_id') is-invalid @enderror">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id }}"
                                {{ old('jabatan_id') == $jabatan->id ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }} ({{ $jabatan->divisi->nama_divisi }})</option>
                        @endforeach
                    </select>
                    <p>Pilih jabatan yang akan mengisi field laporan ini.</p>
                    @error('jabatan_id')
                        <em>{{ $message }}</em>
                    @enderror
                </div>
                <div class="master-template-field"><label for="nama_field">Nama Field <b>*</b></label><input type="text"
                        name="nama_field" id="nama_field" value="{{ old('nama_field') }}"
                        placeholder="Contoh: Jumlah Pelanggan Dilayani" class="@error('nama_field') is-invalid @enderror">
                    <p>Nama indikator aktivitas harian yang muncul pada form staf.</p>
                    @error('nama_field')
                        <em>{{ $message }}</em>
                    @enderror
                </div>
                <div class="master-template-split">
                    <div class="master-template-field"><label for="tipe_field">Tipe Field <b>*</b></label><select
                            name="tipe_field" id="tipe_field" class="@error('tipe_field') is-invalid @enderror">
                            <option value="angka" {{ old('tipe_field', 'angka') === 'angka' ? 'selected' : '' }}>Angka
                            </option>
                            <option value="teks" {{ old('tipe_field') === 'teks' ? 'selected' : '' }}>Teks</option>
                            <option value="dropdown" {{ old('tipe_field') === 'dropdown' ? 'selected' : '' }}>Dropdown
                            </option>
                        </select>
                        @error('tipe_field')
                            <em>{{ $message }}</em>
                        @enderror
                    </div>
                    <div class="master-template-field"><label for="satuan">Satuan <small>(Opsional)</small></label><input
                            type="text" name="satuan" id="satuan" value="{{ old('satuan') }}"
                            placeholder="pelanggan, meter" class="@error('satuan') is-invalid @enderror">
                        @error('satuan')
                            <em>{{ $message }}</em>
                        @enderror
                    </div>
                </div>

                <div class="master-template-dropdown-options" data-dropdown-options>
                    <label>Daftar Opsi Dropdown <small>(Opsional)</small></label>
                    <p>Isi pilihan yang dapat dipilih pegawai. Kosongkan jika field bukan Dropdown.</p>
                    <div data-option-list>
                        @foreach (old('opsi', ['']) as $option)
                            <div class="master-template-option">
                                <input type="text" name="opsi[]" value="{{ $option }}" maxlength="100"
                                    placeholder="Contoh: Selesai">
                                <button type="button" data-remove-option aria-label="Hapus opsi">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="master-template-add-option" data-add-option>
                        <i class="fa-solid fa-plus"></i> Tambah Opsi
                    </button>
                    @error('opsi')
                        <em>{{ $message }}</em>
                    @enderror
                </div>


                <div class="master-template-field"><label for="terhubung_ke_kpi_id">KPI Terhubung
                        <small>(Opsional)</small></label><select name="terhubung_ke_kpi_id" id="terhubung_ke_kpi_id"
                        class="@error('terhubung_ke_kpi_id') is-invalid @enderror">
                        <option value="">-- Tidak Terhubung --</option>
                        @foreach ($masterKpis->groupBy(fn($kpi) => $kpi->jabatan_id) as $jabatanKpis)
                            <optgroup
                                label="{{ $jabatanKpis->first()->jabatan?->nama_jabatan ?? 'Jabatan belum ditentukan' }}">
                                @foreach ($jabatanKpis as $kpi)
                                    <option value="{{ $kpi->id }}" data-jabatan-id="{{ $kpi->jabatan_id }}"
                                        {{ old('terhubung_ke_kpi_id') == $kpi->id ? 'selected' : '' }}>
                                        {{ $kpi->indikator }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <p>Pilih KPI dari jabatan yang sama agar nilai angka laporan ini dapat diakumulasi ke penilaian
                        kinerja bulanan. Pilihan akan menyesuaikan jabatan di atas.</p>
                    <p class="master-template-kpi-empty" data-kpi-empty-state hidden>
                        Belum ada KPI untuk jabatan ini.
                        <a href="{{ route('master.master-kpi.create') }}"
                            data-base-url="{{ route('master.master-kpi.create') }}" data-create-kpi-link>
                            Tambahkan KPI untuk jabatan ini
                        </a>
                    </p>
                    @error('terhubung_ke_kpi_id')
                        <em>{{ $message }}</em>
                    @enderror
                </div>


                <div class="master-template-actions"><button type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan
                    </button><a href="{{ route('master.template-laporan.index') }}">Batal</a></div>
            </form>
        </section>

    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/template-laporan/create.css') }}?v={{ file_exists(public_path('css/master/template-laporan/create.css')) ? filemtime(public_path('css/master/template-laporan/create.css')) : now()->timestamp }}">
@endpush
@push('scripts')
    <script>
        (() => {
            const typeField = document.getElementById('tipe_field');
            const wrapper = document.querySelector('[data-dropdown-options]');
            const list = wrapper?.querySelector('[data-option-list]');
            const addButton = wrapper?.querySelector('[data-add-option]');
            const jobField = document.getElementById('jabatan_id');
            const kpiField = document.getElementById('terhubung_ke_kpi_id');
            const emptyState = document.querySelector('[data-kpi-empty-state]');
            const createKpiLink = document.querySelector('[data-create-kpi-link]');

            const syncVisibility = () => {
                if (!typeField || !wrapper) return;
                wrapper.classList.toggle('is-visible', typeField.value === 'dropdown');
            };

            addButton?.addEventListener('click', () => {
                const option = document.createElement('div');
                option.className = 'master-template-option';
                option.innerHTML =
                    '<input type="text" name="opsi[]" maxlength="100" placeholder="Contoh: Selesai">' +
                    '<button type="button" data-remove-option aria-label="Hapus opsi">&times;</button>';
                list.appendChild(option);
            });

            list?.addEventListener('click', (event) => {
                if (event.target.matches('[data-remove-option]')) {
                    event.target.closest('.master-template-option').remove();
                }
            });

            typeField?.addEventListener('change', syncVisibility);
            syncVisibility();

            const filterKpis = () => {
                if (!jobField || !kpiField || !emptyState || !createKpiLink) return;

                const jobId = jobField.value;
                let selectedIsVisible = false;
                let matchingKpiCount = 0;

                [...kpiField.options].forEach((option, index) => {
                    if (index === 0) return;

                    const visible = option.dataset.jabatanId === jobId;
                    option.hidden = !visible;
                    option.disabled = !visible;
                    selectedIsVisible = selectedIsVisible || (visible && option.selected);
                    if (visible) matchingKpiCount += 1;
                });

                if (!selectedIsVisible) kpiField.value = '';
                emptyState.hidden = !jobId || matchingKpiCount > 0;
                createKpiLink.href = `${createKpiLink.dataset.baseUrl}?jabatan_id=${encodeURIComponent(jobId)}`;
            };

            jobField?.addEventListener('change', filterKpis);
            filterKpis();
        })();
    </script>
@endpush
