<div class="pc-form-grid">
    <div class="pc-field">
        <label for="pcJenisPemicu">
            Jenis Cuti Pemicu <span class="pc-required">*</span>
        </label>

        <select
            name="jenis_cuti_pemicu_id"
            id="pcJenisPemicu"
            class="pc-select"
            required
        >
            <option value="">Pilih jenis cuti pemicu</option>

            @foreach($jenis as $option)
                <option
                    value="{{ $option->id }}"
                    @selected(old('jenis_cuti_pemicu_id', $item?->jenis_cuti_pemicu_id) == $option->id)
                >
                    {{ $option->nama }}
                </option>
            @endforeach
        </select>

        <span class="pc-field-help">
            Jenis cuti yang menjadi pemicu pembatasan hak cuti lainnya.
        </span>
    </div>

    <div class="pc-field">
        <label for="pcJenisTarget">
            Jenis Cuti Terdampak <span class="pc-required">*</span>
        </label>

        <select
            name="jenis_cuti_target_id"
            id="pcJenisTarget"
            class="pc-select"
            required
        >
            <option value="">Pilih jenis cuti terdampak</option>

            @foreach($jenis as $option)
                <option
                    value="{{ $option->id }}"
                    @selected(old('jenis_cuti_target_id', $item?->jenis_cuti_target_id) == $option->id)
                >
                    {{ $option->nama }}
                </option>
            @endforeach
        </select>

        <span class="pc-field-help">
            Jenis cuti yang haknya akan dibatasi apabila aturan berlaku.
        </span>
    </div>

    <div class="pc-field">
        <label>Hubungan Pembatasan</label>

        <div class="pc-relation">
            <div class="pc-relation-card">
                <div class="pc-type-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>

                <span class="pc-relation-label">
                    Jenis Cuti Pemicu
                </span>

                <div
                    class="pc-relation-name"
                    id="pcTriggerPreview"
                >
                    Pilih jenis cuti pemicu
                </div>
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

                <div
                    class="pc-relation-name"
                    id="pcTargetPreview"
                >
                    Pilih jenis cuti target
                </div>
            </div>
        </div>
    </div>

    <div class="pc-detail-grid">
        <div class="pc-detail-item">
            <span class="pc-detail-label">
                Periode Pembatasan
            </span>

            <div class="pc-detail-value">
                <i class="fa-regular fa-calendar"></i>
                Tahun Berjalan
            </div>
        </div>

        <div class="pc-detail-item">
            <span class="pc-detail-label">
                Tindakan Pembatasan
            </span>

            <div class="pc-detail-value">
                <span class="pc-rule-badge">
                    <i class="fa-solid fa-ban"></i>
                    Hilangkan Hak
                </span>
            </div>
        </div>
    </div>

    <div class="pc-notice">
        <i class="fa-solid fa-circle-info"></i>

        <div>
            <strong>Simulasi Aturan Pembatasan</strong>

            <span id="pcRulePreviewText" aria-live="polite">
                Pilih jenis cuti pemicu dan target untuk melihat
                hubungan pembatasan.
            </span>
        </div>
    </div>

    <div class="pc-field">
        <label>
            Status Aturan <span class="pc-required">*</span>
        </label>

        <div
            class="pc-status-options"
            role="group"
            aria-label="Status aturan pembatasan"
        >
            <div class="pc-status-option">
                <input
                    type="radio"
                    name="is_active"
                    id="pcStatusActive"
                    value="1"
                    @checked((string) old('is_active', (int) ($item?->is_active ?? false)) === '1')
                    required
                >

                <label for="pcStatusActive">
                    <i class="fa-solid fa-circle-check"></i>

                    <div>
                        <strong>Aktif</strong>

                        <small>
                            Aturan diberlakukan
                        </small>
                    </div>
                </label>
            </div>

            <div class="pc-status-option">
                <input
                    type="radio"
                    name="is_active"
                    id="pcStatusInactive"
                    value="0"
                    @checked((string) old('is_active', (int) ($item?->is_active ?? false)) === '0')
                    required
                >

                <label for="pcStatusInactive">
                    <i class="fa-solid fa-circle-minus"></i>

                    <div>
                        <strong>Nonaktif</strong>

                        <small>
                            Aturan tidak diberlakukan
                        </small>
                    </div>
                </label>
            </div>
        </div>

        <span class="pc-field-help">
            Hanya aturan aktif yang digunakan dalam pemeriksaan
            pembatasan hak cuti pegawai.
        </span>
    </div>

    <div class="pc-notice pc-notice-warning">
        <i class="fa-solid fa-triangle-exclamation"></i>

        <div>
            <strong>Perhatian</strong>

            Pastikan hubungan pembatasan sesuai dengan peraturan
            perusahaan. Perubahan aturan akan dikunci setelah
            data kuota atau pengajuan cuti selain draft tercatat.
        </div>
    </div>
</div>
