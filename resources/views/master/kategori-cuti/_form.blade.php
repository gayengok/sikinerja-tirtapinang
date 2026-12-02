
<div class="kc-form-field">
    <label class="kc-form-label" for="kcKode">
        Kode Kategori <span class="kc-required">*</span>
    </label>

    <input
        type="text"
        class="kc-form-control"
        name="kode"
        id="kcKode"
        maxlength="30"
        value="{{ old('kode', $kategori?->kode) }}"
        placeholder="Contoh: CT"
        autocomplete="off"
        required
    >

    <span class="kc-form-hint">
        Kode unik untuk mengidentifikasi kategori cuti.
    </span>

    @error('kode')
        <span class="kc-form-error">{{ $message }}</span>
    @enderror
</div>

<div class="kc-form-field">
    <label class="kc-form-label" for="kcNama">
        Nama Kategori <span class="kc-required">*</span>
    </label>

    <input
        type="text"
        class="kc-form-control"
        name="nama"
        id="kcNama"
        maxlength="150"
        value="{{ old('nama', $kategori?->nama) }}"
        placeholder="Masukkan nama kategori"
        autocomplete="off"
        required
    >

    @error('nama')
        <span class="kc-form-error">{{ $message }}</span>
    @enderror
</div>

<div class="kc-form-field">
    <label class="kc-form-label" for="kcDeskripsi">
        Deskripsi
    </label>

    <textarea
        class="kc-form-control"
        name="deskripsi"
        id="kcDeskripsi"
        rows="4"
        placeholder="Masukkan deskripsi kategori cuti..."
    >{{ old('deskripsi', $kategori?->deskripsi) }}</textarea>

    <span class="kc-form-hint">
        Berikan penjelasan singkat mengenai kategori cuti ini.
    </span>

    @error('deskripsi')
        <span class="kc-form-error">{{ $message }}</span>
    @enderror
</div>

<div class="kc-form-field">
    <span class="kc-form-label">
        Status <span class="kc-required">*</span>
    </span>

    <div class="kc-radio-group">
        <label class="kc-radio-option">
            <input
                type="radio"
                name="is_active"
                value="1"
                @checked((string) old('is_active', $kategori?->is_active ? '1' : ($kategori ? '0' : '1')) === '1')
                required
            >
            Aktif
        </label>

        <label class="kc-radio-option">
            <input
                type="radio"
                name="is_active"
                value="0"
                @checked((string) old('is_active', $kategori?->is_active ? '1' : ($kategori ? '0' : '1')) === '0')
                required
            >
            Nonaktif
        </label>
    </div>

    <span class="kc-form-hint">
        Tentukan status penggunaan kategori dalam sistem.
    </span>

    @error('is_active')
        <span class="kc-form-error">{{ $message }}</span>
    @enderror
</div>
