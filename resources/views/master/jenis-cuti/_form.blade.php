
@php
    $isEdit = $jenisCuti !== null;

    $sections = [
        [
            'title' => 'Ketentuan Kuota',
            'description' => 'Tentukan jumlah kuota, periode berlaku, dan metode perhitungan hari cuti.',
            'icon' => 'fa-calendar-days',
            'fields' => [
                ['periode_kuota', 'Periode kuota', 'select', 'tahunan', 'Periode pemberian hak cuti pegawai.', [
                    'tahunan' => 'Tahunan',
                    'per_kejadian' => 'Per kejadian',
                    'seumur_kerja' => 'Seumur kerja',
                    'tanpa_batas' => 'Tanpa batas',
                ]],
                ['kuota_hari', 'Jumlah kuota (hari)', 'number', 12, 'Jumlah dasar hak cuti pegawai.'],
                ['metode_hitung_hari', 'Metode perhitungan', 'select', 'hari_kerja', 'Dasar perhitungan jumlah hari cuti.', [
                    'hari_kerja' => 'Hari kerja',
                    'hari_kalender' => 'Hari kalender',
                ]],
                ['maksimal_hari_pengajuan', 'Maksimal durasi cuti (hari)', 'number', '', 'Kosongkan apabila tidak dibatasi.'],
                ['kebijakan.minimal_durasi_hari', 'Minimal durasi cuti (hari)', 'number', '', 'Batas minimal durasi dalam satu pengajuan.'],
                ['kebijakan.satuan_durasi', 'Satuan durasi', 'select', 'hari', 'Satuan yang digunakan dalam ketentuan durasi.', [
                    'hari' => 'Hari',
                    'bulan' => 'Bulan',
                ]],
                ['kebijakan.minimal_durasi_bulan', 'Minimal durasi (bulan)', 'number', '', 'Batas minimal durasi dalam satuan bulan.'],
                ['kebijakan.maksimal_durasi_bulan', 'Maksimal durasi (bulan)', 'number', '', 'Batas maksimal durasi dalam satuan bulan.'],
            ],
        ],
        [
            'title' => 'Persyaratan Pengajuan',
            'description' => 'Atur kelayakan pegawai dan ketentuan waktu pengajuan cuti.',
            'icon' => 'fa-clipboard-check',
            'fields' => [
                ['minimal_masa_kerja_bulan', 'Minimal masa kerja (bulan)', 'number', 0, 'Masa kerja minimum untuk memperoleh hak cuti.'],
                ['minimal_hari_pengajuan', 'Minimal waktu pengajuan', 'number', 0, 'Jumlah hari sebelum tanggal mulai cuti.'],
                ['kebijakan.satuan_batas_pengajuan', 'Satuan batas pengajuan', 'select', 'hari_kerja', 'Dasar perhitungan batas waktu pengajuan.', [
                    'hari_kerja' => 'Hari kerja',
                    'hari_kalender' => 'Hari kalender',
                ]],
                ['kebijakan.khusus_pegawai_tetap', 'Khusus pegawai tetap', 'boolean', 1, 'Ketentuan status kepegawaian.'],
                ['boleh_hari_h', 'Pengajuan pada hari H', 'boolean', 0, 'Izinkan pengajuan pada tanggal mulai cuti.'],
                ['wajib_lampiran', 'Wajib lampiran', 'boolean', 0, 'Pengajuan harus dilengkapi dokumen pendukung.'],
                ['kebijakan.boleh_pengajuan_mundur', 'Pengajuan mundur', 'boolean', 0, 'Ketentuan pengajuan untuk tanggal sebelumnya.'],
                ['kebijakan.boleh_pengajuan_terlambat', 'Pengajuan terlambat', 'boolean', 0, 'Ketentuan pengajuan melewati batas waktu.'],
                ['kebijakan.boleh_mendesak', 'Pengajuan mendesak', 'boolean', 0, 'Ketentuan untuk kebutuhan mendesak.'],
                ['kebijakan.boleh_bertahap', 'Pengambilan bertahap', 'boolean', 1, 'Ketentuan pengambilan cuti secara bertahap.'],
            ],
        ],
        [
            'title' => 'Akumulasi Kuota',
            'description' => 'Atur penambahan dan siklus akumulasi hak cuti pegawai.',
            'icon' => 'fa-layer-group',
            'fields' => [
                ['bisa_akumulasi', 'Akumulasi kuota', 'boolean', 0, 'Izinkan akumulasi kuota sesuai kebijakan cuti.'],
                ['tambahan_akumulasi_hari', 'Tambahan akumulasi (hari)', 'number', 0, 'Jumlah tambahan hari dalam akumulasi.'],
                ['maksimal_tahun_akumulasi', 'Maksimal tahun akumulasi', 'number', 0, 'Batas jumlah tahun akumulasi.'],
                ['tahun_awal_siklus', 'Tahun awal siklus', 'number', '', 'Tahun awal perhitungan siklus akumulasi.'],
            ],
        ],
        [
            'title' => 'Frekuensi Pengambilan',
            'description' => 'Tentukan batas frekuensi, riwayat, dan siklus pengambilan cuti.',
            'icon' => 'fa-clock-rotate-left',
            'fields' => [
                ['kebijakan.boleh_cuti_sejenis_dalam_bulan', 'Cuti sejenis dalam bulan yang sama', 'boolean', 1, 'Izinkan pengajuan jenis cuti yang sama apabila sudah ada pengajuan atau riwayat cuti sejenis pada bulan tersebut.'],
                ['kebijakan.boleh_cuti_berbeda_dalam_bulan', 'Cuti berbeda dalam bulan yang sama', 'boolean', 1, 'Izinkan pengajuan jenis cuti ini apabila sudah ada pengajuan atau riwayat jenis cuti lain pada bulan tersebut.'],
                ['kebijakan.maksimal_frekuensi', 'Maksimal frekuensi', 'number', '', 'Batas jumlah pengambilan cuti.'],
                ['kebijakan.periode_frekuensi', 'Periode frekuensi', 'select', '', 'Periode penerapan batas frekuensi.', [
                    '' => 'Tidak dibatasi',
                    'seumur_kerja' => 'Seumur kerja',
                    'siklus_masa_kerja' => 'Siklus masa kerja',
                ]],
                ['kebijakan.minimal_riwayat_pengambilan', 'Minimal riwayat pengambilan', 'number', '', 'Jumlah minimal riwayat cuti sebelumnya.'],
                ['kebijakan.panjang_siklus_masa_kerja_bulan', 'Panjang siklus masa kerja (bulan)', 'number', '', 'Durasi satu siklus masa kerja.'],
                ['kebijakan.kelompok_frekuensi', 'Kelompok frekuensi', 'text', '', 'Identitas kelompok pengambilan cuti yang berkaitan.'],
            ],
        ],
        [
            'title' => 'Persetujuan dan Administrasi',
            'description' => 'Atur ketentuan persetujuan dan kewajiban administrasi cuti.',
            'icon' => 'fa-file-circle-check',
            'fields' => [
                ['kebijakan.wajib_persetujuan_direktur', 'Persetujuan direktur', 'boolean', 1, 'Ketentuan persetujuan dari direktur.'],
                ['kebijakan.wajib_serah_terima', 'Wajib serah terima', 'boolean', 1, 'Ketentuan serah terima pekerjaan.'],
                ['kebijakan.wajib_lapor_kembali', 'Wajib lapor kembali', 'boolean', 0, 'Ketentuan pelaporan setelah selesai cuti.'],
                ['kebijakan.tembusan_kepegawaian', 'Tembusan kepegawaian', 'boolean', 1, 'Ketentuan penyampaian tembusan kepegawaian.'],
                ['kebijakan.perlu_verifikasi_manual', 'Verifikasi manual', 'boolean', 0, 'Memerlukan pemeriksaan secara manual.'],
                ['kebijakan.perlu_verifikasi_hukum', 'Verifikasi hukum', 'boolean', 0, 'Memerlukan pemeriksaan ketentuan hukum.'],
            ],
        ],
    ];

    $getValue = function ($name, $default = null) use ($jenisCuti) {
        if (str_starts_with($name, 'kebijakan.')) {
            $key = substr($name, strlen('kebijakan.'));

            return old(
                $name,
                $jenisCuti?->kebijakan[$key] ?? $default
            );
        }

        return old(
            $name,
            $jenisCuti ? $jenisCuti->{$name} : $default
        );
    };

    $getInputName = function ($name) {
        if (str_starts_with($name, 'kebijakan.')) {
            return 'kebijakan[' . substr($name, strlen('kebijakan.')) . ']';
        }

        return $name;
    };

    $getInputId = function ($name) {
        return 'jcf_' . str_replace('.', '_', $name);
    };

    $statusAktif = (int) old(
        'is_active',
        $jenisCuti?->is_active ?? 0
    );
@endphp

@push('styles')
<style>
    .jenis-cuti-form {
        --jcf-primary: #0875a5;
        --jcf-dark: #075d85;
        --jcf-text: #202b36;
        --jcf-muted: #64748b;
        --jcf-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--jcf-text);
    }

    .jenis-cuti-form *,
    .jenis-cuti-form *::before,
    .jenis-cuti-form *::after {
        box-sizing: border-box;
    }

    .jenis-cuti-form [hidden] {
        display: none !important;
    }

    .jcf-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .jcf-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--jcf-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
    }

    .jcf-eyebrow-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #10b981;
    }

    .jcf-header h1 {
        margin: 7px 0 0;
        color: var(--jcf-text);
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
    }

    .jcf-header p {
        margin: 7px 0 0;
        color: var(--jcf-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .jcf-header-badge {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 13px 16px;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--jcf-primary);
        font-size: 13px;
        font-weight: 650;
        white-space: nowrap;
    }

    .jcf-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 235px;
        align-items: start;
        gap: 20px;
    }

    .jcf-main {
        min-width: 0;
    }

    .jcf-panel {
        min-width: 0;
        padding: 24px;
        margin-bottom: 20px;
        border: 1px solid var(--jcf-border);
        border-radius: 13px;
        background: #fff;
        scroll-margin-top: 24px;
    }

    .jcf-panel-heading {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        padding-bottom: 20px;
        margin-bottom: 21px;
        border-bottom: 1px solid #edf1f5;
    }

    .jcf-panel-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--jcf-primary);
        font-size: 17px;
    }

    .jcf-panel-label {
        margin-bottom: 5px;
        color: var(--jcf-primary);
        font-size: 10px;
        font-weight: 750;
        letter-spacing: .7px;
        text-transform: uppercase;
    }

    .jcf-panel-heading h2 {
        margin: 0;
        color: var(--jcf-text);
        font-size: 19px;
        font-weight: 750;
        line-height: 1.4;
    }

    .jcf-panel-heading p {
        margin: 5px 0 0;
        color: var(--jcf-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .jcf-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: start;
        gap: 21px 17px;
    }

    .jcf-field {
        min-width: 0;
    }

    .jcf-field-full {
        grid-column: 1 / -1;
    }

    .jcf-label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 13px;
        font-weight: 650;
        line-height: 1.5;
    }

    .jcf-required {
        margin-left: 3px;
        color: #dc2626;
    }

    .jcf-input,
    .jcf-select,
    .jcf-textarea {
        display: block;
        width: 100%;
        min-width: 0;
        height: 45px;
        padding: 0 13px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        outline: none;
        background: #fff;
        color: var(--jcf-text);
        font: inherit;
        font-size: 13px;
        transition: border-color .2s, box-shadow .2s;
    }

    .jcf-textarea {
        height: auto;
        min-height: 108px;
        padding: 12px 13px;
        line-height: 1.7;
        resize: vertical;
    }

    .jcf-input::placeholder,
    .jcf-textarea::placeholder {
        color: #94a3b8;
    }

    .jcf-input:focus,
    .jcf-select:focus,
    .jcf-textarea:focus {
        border-color: var(--jcf-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .09);
    }

    .jcf-input.is-invalid,
    .jcf-select.is-invalid,
    .jcf-textarea.is-invalid {
        border-color: #dc2626;
        background: #fffafa;
    }

    .jcf-input[readonly] {
        background: #f4f7f9;
        color: #64748b;
        cursor: default;
    }

    .jcf-help {
        display: block;
        margin-top: 7px;
        color: var(--jcf-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    .jcf-field-error {
        display: block;
        margin-top: 6px;
        color: #dc2626;
        font-size: 11px;
        line-height: 1.6;
    }

    .jcf-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .jcf-option {
        position: relative;
        display: block;
        min-width: 0;
        cursor: pointer;
    }

    .jcf-option input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
    }

    .jcf-option-content {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 45px;
        padding: 9px 12px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
        font-weight: 650;
        transition: all .2s;
    }

    .jcf-option input:checked + .jcf-option-content {
        border-color: #a8d7e9;
        background: #e8f5fa;
        color: var(--jcf-primary);
    }

    .jcf-option.is-positive input:checked + .jcf-option-content {
        border-color: #b4dfc8;
        background: #e7f8f0;
        color: #15803d;
    }

    .jcf-option input:focus-visible + .jcf-option-content {
        outline: 3px solid rgba(8, 117, 165, .2);
        outline-offset: 2px;
    }

    .jcf-notice {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 14px 15px;
        margin-top: 18px;
        border: 1px solid #d6eaf3;
        border-radius: 10px;
        background: #edf7fb;
        color: #35627a;
        font-size: 12px;
        line-height: 1.7;
    }

    .jcf-notice > i {
        flex-shrink: 0;
        margin-top: 3px;
        color: var(--jcf-primary);
    }

    .jcf-notice.is-warning {
        border-color: #f0e4c8;
        background: #fcf6e5;
        color: #94651a;
    }

    .jcf-notice.is-warning > i {
        color: #c28a17;
    }

    .jcf-sidebar {
        position: sticky;
        top: 20px;
        min-width: 0;
    }

    .jcf-navigation {
        padding: 17px;
        margin-bottom: 15px;
        border: 1px solid var(--jcf-border);
        border-radius: 13px;
        background: #fff;
    }

    .jcf-navigation-title {
        margin: 0 0 5px;
        color: var(--jcf-text);
        font-size: 14px;
        font-weight: 750;
    }

    .jcf-navigation-description {
        margin: 0 0 16px;
        color: var(--jcf-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    .jcf-navigation-link {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 41px;
        padding: 9px;
        margin-bottom: 4px;
        border: 1px solid transparent;
        border-radius: 8px;
        color: #64748b;
        font-size: 11px;
        font-weight: 650;
        line-height: 1.5;
        text-decoration: none;
        transition: background .2s, color .2s;
    }

    .jcf-navigation-link:last-child {
        margin-bottom: 0;
    }

    .jcf-navigation-link:hover,
    .jcf-navigation-link.is-current {
        border-color: #d6eaf3;
        background: #e8f5fa;
        color: var(--jcf-primary);
    }

    .jcf-navigation-number {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 24px;
        width: 24px;
        height: 24px;
        border-radius: 7px;
        background: #f0f4f7;
        color: #64748b;
        font-size: 10px;
        font-weight: 750;
    }

    .jcf-navigation-link.is-current .jcf-navigation-number {
        background: var(--jcf-primary);
        color: #fff;
    }

    .jcf-sidebar-note {
        padding: 17px;
        border: 1px solid #d6eaf3;
        border-radius: 12px;
        background: #e8f5fa;
    }

    .jcf-sidebar-note h3 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 8px;
        color: var(--jcf-primary);
        font-size: 12px;
        font-weight: 750;
    }

    .jcf-sidebar-note p {
        margin: 0;
        color: #35627a;
        font-size: 11px;
        line-height: 1.8;
    }

    .jcf-status-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .jcf-status-option {
        position: relative;
        display: block;
        min-width: 0;
        cursor: pointer;
    }

    .jcf-status-option input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
    }

    .jcf-status-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        height: 100%;
        min-height: 102px;
        padding: 15px;
        border: 1px solid #dce5eb;
        border-radius: 11px;
        background: #fff;
        transition: all .2s;
    }

    .jcf-status-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: #f0f4f7;
        color: #64748b;
        font-size: 15px;
    }

    .jcf-status-title {
        margin-bottom: 5px;
        color: var(--jcf-text);
        font-size: 13px;
        font-weight: 750;
    }

    .jcf-status-description {
        color: var(--jcf-muted);
        font-size: 11px;
        line-height: 1.7;
    }

    .jcf-status-indicator {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 16px;
        width: 16px;
        height: 16px;
        margin-left: auto;
        border: 1px solid #cbd5e1;
        border-radius: 50%;
        background: #fff;
    }

    .jcf-status-indicator::after {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: transparent;
    }

    .jcf-status-option input:checked + .jcf-status-card {
        border-color: #a8d7e9;
        background: #edf7fb;
    }

    .jcf-status-option input:checked + .jcf-status-card .jcf-status-indicator {
        border-color: var(--jcf-primary);
    }

    .jcf-status-option input:checked + .jcf-status-card .jcf-status-indicator::after {
        background: var(--jcf-primary);
    }

    .jcf-status-option.is-active input:checked + .jcf-status-card {
        border-color: #b4dfc8;
        background: #e7f8f0;
    }

    .jcf-status-option.is-active input:checked + .jcf-status-card .jcf-status-icon {
        background: #d3f0e0;
        color: #15803d;
    }

    .jcf-status-option.is-active input:checked + .jcf-status-card .jcf-status-indicator {
        border-color: #15803d;
    }

    .jcf-status-option.is-active input:checked + .jcf-status-card .jcf-status-indicator::after {
        background: #15803d;
    }

    .jcf-status-option input:focus-visible + .jcf-status-card {
        outline: 3px solid rgba(8, 117, 165, .2);
        outline-offset: 2px;
    }

    .jcf-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 18px 22px;
        border: 1px solid var(--jcf-border);
        border-radius: 13px;
        background: #fff;
    }

    .jcf-footer-description {
        color: var(--jcf-muted);
        font-size: 11px;
        line-height: 1.7;
    }

    .jcf-footer-actions {
        display: flex;
        align-items: center;
        gap: 9px;
        flex-shrink: 0;
    }

    .jcf-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 43px;
        padding: 11px 16px;
        border: 1px solid transparent;
        border-radius: 9px;
        font: inherit;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background .2s, color .2s;
    }

    .jcf-button-primary {
        background: var(--jcf-primary);
        color: #fff;
    }

    .jcf-button-primary:hover {
        background: var(--jcf-dark);
        color: #fff;
    }

    .jcf-button-secondary {
        border-color: #dce5eb;
        background: #fff;
        color: #475569;
    }

    .jcf-button-secondary:hover {
        background: #f4f7f9;
        color: var(--jcf-primary);
    }

    .jcf-button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    .jcf-alert {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 16px 18px;
        margin-bottom: 20px;
        border: 1px solid #f4d5d5;
        border-radius: 11px;
        background: #fff1f2;
        color: #b91c1c;
        font-size: 12px;
        line-height: 1.8;
    }

    .jcf-alert > i {
        flex-shrink: 0;
        margin-top: 4px;
    }

    .jcf-alert strong {
        display: block;
        margin-bottom: 5px;
        font-size: 13px;
    }

    .jcf-alert ul {
        margin: 0;
        padding-left: 17px;
    }

    .jcf-quota-summary {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 18px;
        margin-bottom: 22px;
        border: 1px solid #d6eaf3;
        border-radius: 12px;
        background: #e8f5fa;
    }

    .jcf-quota-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 48px;
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .8);
        color: var(--jcf-primary);
        font-size: 20px;
    }

    .jcf-quota-label {
        color: #35627a;
        font-size: 11px;
        font-weight: 650;
    }

    .jcf-quota-value {
        margin: 4px 0;
        color: var(--jcf-primary);
        font-size: 25px;
        font-weight: 750;
        line-height: 1.3;
    }

    .jcf-quota-caption {
        color: #64748b;
        font-size: 11px;
        line-height: 1.5;
    }

    .jcf-field.is-muted {
        opacity: .65;
    }

    @media (max-width: 1199.98px) {
        .jcf-layout {
            grid-template-columns: minmax(0, 1fr) 205px;
            gap: 15px;
        }

        .jcf-panel {
            padding: 20px;
        }

        .jcf-navigation {
            padding: 13px;
        }

        .jcf-footer {
            flex-wrap: wrap;
        }

        .jcf-footer-actions {
            margin-left: auto;
        }
    }

    @media (max-width: 991.98px) {
        .jenis-cuti-form {
            padding: 20px;
        }

        .jcf-layout {
            grid-template-columns: minmax(0, 1fr);
        }

        .jcf-sidebar {
            display: none;
        }
    }

    @media (max-width: 767.98px) {
        .jenis-cuti-form {
            padding: 16px 16px 28px;
        }

        .jcf-header {
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .jcf-header h1 {
            font-size: 24px;
        }

        .jcf-header p {
            font-size: 12px;
        }

        .jcf-header-badge {
            padding: 9px 12px;
            font-size: 11px;
        }

        .jcf-panel {
            padding: 16px;
            margin-bottom: 15px;
            border-radius: 12px;
        }

        .jcf-panel-heading {
            gap: 10px;
            padding-bottom: 15px;
            margin-bottom: 17px;
        }

        .jcf-panel-icon {
            flex-basis: 37px;
            width: 37px;
            height: 37px;
            border-radius: 9px;
            font-size: 15px;
        }

        .jcf-panel-heading h2 {
            font-size: 17px;
        }

        .jcf-panel-heading p {
            font-size: 11px;
        }

        .jcf-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 17px;
        }

        .jcf-label {
            font-size: 12px;
        }

        .jcf-input,
        .jcf-select,
        .jcf-textarea {
            font-size: 13px;
        }

        .jcf-status-options {
            grid-template-columns: minmax(0, 1fr);
        }

        .jcf-status-card {
            min-height: 85px;
        }

        .jcf-quota-summary {
            padding: 14px;
            margin-bottom: 18px;
        }

        .jcf-quota-value {
            font-size: 23px;
        }

        .jcf-footer {
            flex-direction: column;
            align-items: stretch;
            padding: 15px;
        }

        .jcf-footer-actions {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr);
            width: 100%;
            margin-left: 0;
        }

        .jcf-button {
            padding: 11px 10px;
        }
    }
</style>
@endpush

<div class="jenis-cuti-form" id="jenisCutiFormPage">
    <header class="jcf-header">
        <div>
            <div class="jcf-eyebrow">
                <span class="jcf-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>
                {{ $isEdit ? 'Ubah Jenis Cuti' : 'Tambah Jenis Cuti' }}
            </h1>

            <p>
                {{ $isEdit
                    ? 'Perbarui informasi dan ketentuan kebijakan jenis cuti.'
                    : 'Tambahkan jenis cuti beserta ketentuan dan kebijakan penggunaannya.' }}
            </p>
        </div>

        <div class="jcf-header-badge">
            <i class="fa-solid {{ $isEdit ? 'fa-pen-to-square' : 'fa-calendar-plus' }}"></i>

            <span>
                {{ $isEdit ? $jenisCuti->kode : 'Jenis Cuti Baru' }}
            </span>
        </div>
    </header>

    @if(session('error'))
        <div class="jcf-alert" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="jcf-alert" role="alert">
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

    <div class="jcf-layout">
        <div class="jcf-main">
            <section class="jcf-panel" id="jcf-section-1">
                <div class="jcf-panel-heading">
                    <div class="jcf-panel-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <div>
                        <div class="jcf-panel-label">
                            Bagian 01
                        </div>

                        <h2>Informasi Jenis Cuti</h2>

                        <p>
                            Lengkapi identitas, kategori, dan dasar peraturan jenis cuti.
                        </p>
                    </div>
                </div>

                <div class="jcf-grid">
                    <div class="jcf-field">
                        <label class="jcf-label" for="jcf_kode">
                            Kode jenis cuti
                            <span class="jcf-required">*</span>
                        </label>

                        <input
                            type="text"
                            name="kode"
                            id="jcf_kode"
                            class="jcf-input @error('kode') is-invalid @enderror"
                            value="{{ old('kode', $jenisCuti?->kode) }}"
                            placeholder="Contoh: CT-PDAM"
                            required
                        >

                        <span class="jcf-help">
                            Kode unik sebagai identitas jenis cuti.
                        </span>

                        @error('kode')
                            <span class="jcf-field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="jcf-field">
                        <label class="jcf-label" for="jcf_nama">
                            Nama jenis cuti
                            <span class="jcf-required">*</span>
                        </label>

                        <input
                            type="text"
                            name="nama"
                            id="jcf_nama"
                            class="jcf-input @error('nama') is-invalid @enderror"
                            value="{{ old('nama', $jenisCuti?->nama) }}"
                            placeholder="Contoh: Cuti Tahunan"
                            required
                        >

                        <span class="jcf-help">
                            Nama yang ditampilkan kepada pegawai.
                        </span>

                        @error('nama')
                            <span class="jcf-field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="jcf-field">
                        <label class="jcf-label" for="jcf_kategori_cuti_id">
                            Kategori cuti
                            <span class="jcf-required">*</span>
                        </label>

                        <select
                            name="kategori_cuti_id"
                            id="jcf_kategori_cuti_id"
                            class="jcf-select @error('kategori_cuti_id') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih kategori cuti</option>

                            @foreach($kategoris as $kategori)
                                <option
                                    value="{{ $kategori->id }}"
                                    @selected(old('kategori_cuti_id', $jenisCuti?->kategori_cuti_id) == $kategori->id)
                                >
                                    {{ $kategori->nama }}
                                </option>
                            @endforeach
                        </select>

                        <span class="jcf-help">
                            Kelompok kategori dari jenis cuti ini.
                        </span>

                        @error('kategori_cuti_id')
                            <span class="jcf-field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="jcf-field">
                        <label class="jcf-label" for="jcf_dasar_peraturan">
                            Dasar peraturan
                        </label>

                        <input
                            type="text"
                            name="dasar_peraturan"
                            id="jcf_dasar_peraturan"
                            class="jcf-input @error('dasar_peraturan') is-invalid @enderror"
                            value="{{ old('dasar_peraturan', $jenisCuti?->dasar_peraturan) }}"
                            maxlength="150"
                            placeholder="Contoh: Pasal 40"
                        >

                        <span class="jcf-help">
                            Referensi peraturan yang mendasari kebijakan cuti.
                        </span>

                        @error('dasar_peraturan')
                            <span class="jcf-field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="jcf-field jcf-field-full">
                        <label class="jcf-label" for="jcf_deskripsi">
                            Deskripsi jenis cuti
                        </label>

                        <textarea
                            name="deskripsi"
                            id="jcf_deskripsi"
                            class="jcf-textarea @error('deskripsi') is-invalid @enderror"
                            placeholder="Tuliskan penjelasan mengenai jenis cuti ini..."
                            rows="4"
                        >{{ old('deskripsi', $jenisCuti?->deskripsi) }}</textarea>

                        <span class="jcf-help">
                            Informasi tambahan mengenai tujuan dan penggunaan jenis cuti.
                        </span>

                        @error('deskripsi')
                            <span class="jcf-field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </section>

            @foreach($sections as $section)
                @php
                    $sectionNumber = $loop->iteration + 1;
                @endphp

                <section
                    class="jcf-panel"
                    id="jcf-section-{{ $sectionNumber }}"
                >
                    <div class="jcf-panel-heading">
                        <div class="jcf-panel-icon">
                            <i class="fa-solid {{ $section['icon'] }}"></i>
                        </div>

                        <div>
                            <div class="jcf-panel-label">
                                Bagian {{ str_pad($sectionNumber, 2, '0', STR_PAD_LEFT) }}
                            </div>

                            <h2>{{ $section['title'] }}</h2>

                            <p>{{ $section['description'] }}</p>
                        </div>
                    </div>

                    @if($sectionNumber === 2)
                        <div class="jcf-quota-summary">
                            <div class="jcf-quota-icon">
                                <i class="fa-solid fa-calendar-days" id="jcfQuotaIcon"></i>
                            </div>

                            <div>
                                <div class="jcf-quota-label">
                                    Kuota dasar jenis cuti
                                </div>

                                <div class="jcf-quota-value" id="jcfQuotaValue">
                                    —
                                </div>

                                <div class="jcf-quota-caption" id="jcfQuotaCaption">
                                    Sesuai ketentuan periode kuota.
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="jcf-grid">
                        @foreach($section['fields'] as $field)
                            @php
                                [$name, $label, $type, $default, $help] = $field;

                                $options = $field[5] ?? [];
                                $value = $getValue($name, $default);
                                $inputName = $getInputName($name);
                                $inputId = $getInputId($name);
                            @endphp

                            <div
                                class="jcf-field"
                                data-field="{{ $name }}"
                            >
                                <label
                                    class="jcf-label"
                                    @if($type !== 'boolean')
                                        for="{{ $inputId }}"
                                    @else
                                        id="{{ $inputId }}_label"
                                    @endif
                                >
                                    {{ $label }}
                                </label>

                                @if($type === 'select')
                                    <select
                                        name="{{ $inputName }}"
                                        id="{{ $inputId }}"
                                        class="jcf-select @error($name) is-invalid @enderror"
                                    >
                                        @foreach($options as $optionValue => $optionLabel)
                                            <option
                                                value="{{ $optionValue }}"
                                                @selected((string) $value === (string) $optionValue)
                                            >
                                                {{ $optionLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                @elseif($type === 'boolean')
                                    <div
                                        class="jcf-options"
                                        role="group"
                                        aria-labelledby="{{ $inputId }}_label"
                                    >
                                        <label class="jcf-option">
                                            <input
                                                type="radio"
                                                name="{{ $inputName }}"
                                                id="{{ $inputId }}_0"
                                                value="0"
                                                @checked((int) $value === 0)
                                            >

                                            <span class="jcf-option-content">
                                                <i class="fa-solid fa-xmark"></i>
                                                Tidak
                                            </span>
                                        </label>

                                        <label class="jcf-option is-positive">
                                            <input
                                                type="radio"
                                                name="{{ $inputName }}"
                                                id="{{ $inputId }}_1"
                                                value="1"
                                                @checked((int) $value === 1)
                                            >

                                            <span class="jcf-option-content">
                                                <i class="fa-solid fa-check"></i>
                                                Ya
                                            </span>
                                        </label>
                                    </div>
                                @else
                                    <input
                                        type="{{ $type }}"
                                        name="{{ $inputName }}"
                                        id="{{ $inputId }}"
                                        class="jcf-input @error($name) is-invalid @enderror"
                                        value="{{ $value }}"
                                        @if($type === 'number')
                                            min="0"
                                            step="1"
                                            placeholder="Masukkan jumlah"
                                        @else
                                            placeholder="Masukkan {{ strtolower($label) }}"
                                        @endif
                                    >
                                @endif

                                <span class="jcf-help">
                                    {{ $help }}
                                </span>

                                @error($name)
                                    <span class="jcf-field-error">
                                        {{ $message }}
                                    </span>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    @if($sectionNumber === 2)
                        <div class="jcf-notice" id="jcfUnlimitedNotice" hidden>
                            <i class="fa-solid fa-infinity"></i>

                            <div>
                                Periode tanpa batas tidak menggunakan jumlah kuota dasar tetap.
                                Ketentuan durasi dan persyaratan lainnya tetap mengikuti kebijakan jenis cuti.
                            </div>
                        </div>
                    @endif

                    @if($sectionNumber === 4)
                        <div class="jcf-notice" id="jcfAccumulationNotice">
                            <i class="fa-solid fa-circle-info"></i>

                            <div id="jcfAccumulationText">
                                Pengaturan akumulasi mengikuti kebijakan jenis cuti yang berlaku.
                            </div>
                        </div>
                    @endif

                    @if($sectionNumber === 5)
                        <div class="jcf-notice">
                            <i class="fa-solid fa-circle-info"></i>

                            <div>
                                Pengaturan frekuensi digunakan untuk menentukan batas pengambilan cuti berdasarkan periode dan riwayat pegawai.
                            </div>
                        </div>
                    @endif

                    @if($sectionNumber === 6)
                        <div class="jcf-notice is-warning">
                            <i class="fa-solid fa-shield-halved"></i>

                            <div>
                                Pastikan ketentuan persetujuan dan administrasi sesuai dengan peraturan perusahaan.
                            </div>
                        </div>
                    @endif
                </section>
            @endforeach

            <section class="jcf-panel" id="jcf-section-7">
                <div class="jcf-panel-heading">
                    <div class="jcf-panel-icon">
                        <i class="fa-solid fa-toggle-on"></i>
                    </div>

                    <div>
                        <div class="jcf-panel-label">
                            Bagian 07
                        </div>

                        <h2>Status Jenis Cuti</h2>

                        <p>
                            Tentukan ketersediaan jenis cuti untuk pengajuan pegawai.
                        </p>
                    </div>
                </div>

                <div class="jcf-status-options">
                    <label class="jcf-status-option">
                        <input
                            type="radio"
                            name="is_active"
                            value="0"
                            @checked($statusAktif === 0)
                        >

                        <span class="jcf-status-card">
                            <span class="jcf-status-icon">
                                <i class="fa-solid fa-circle-pause"></i>
                            </span>

                            <span>
                                <span class="jcf-status-title">
                                    Nonaktif
                                </span>

                                <span class="jcf-status-description">
                                    Jenis cuti tidak tersedia untuk pengajuan baru.
                                </span>
                            </span>

                            <span class="jcf-status-indicator"></span>
                        </span>
                    </label>

                    <label class="jcf-status-option is-active">
                        <input
                            type="radio"
                            name="is_active"
                            value="1"
                            @checked($statusAktif === 1)
                        >

                        <span class="jcf-status-card">
                            <span class="jcf-status-icon">
                                <i class="fa-solid fa-circle-check"></i>
                            </span>

                            <span>
                                <span class="jcf-status-title">
                                    Aktif
                                </span>

                                <span class="jcf-status-description">
                                    Tersedia bagi pegawai yang memenuhi persyaratan.
                                </span>
                            </span>

                            <span class="jcf-status-indicator"></span>
                        </span>
                    </label>
                </div>

                @error('is_active')
                    <span class="jcf-field-error">
                        {{ $message }}
                    </span>
                @enderror

                <div class="jcf-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        Periksa seluruh ketentuan kebijakan sebelum mengaktifkan jenis cuti.
                    </div>
                </div>
            </section>

            <div class="jcf-footer">
                <div class="jcf-footer-description">
                    <i class="fa-solid fa-circle-info"></i>

                    Pastikan seluruh informasi dan ketentuan sudah sesuai.
                </div>

                <div class="jcf-footer-actions">
                    <a
                        href="{{ route('master.jenis-cuti.index') }}"
                        class="jcf-button jcf-button-secondary"
                    >
                        <i class="fa-solid fa-arrow-left"></i>
                        Kembali
                    </a>

                    <button
                        type="submit"
                        class="jcf-button jcf-button-primary"
                        id="jcfSubmitButton"
                    >
                        <i class="fa-solid fa-floppy-disk"></i>

                        <span id="jcfSubmitLabel">
                            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jenis Cuti' }}
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <aside class="jcf-sidebar">
            <nav class="jcf-navigation" aria-label="Navigasi pengaturan">
                <h3 class="jcf-navigation-title">
                    Pengaturan Jenis Cuti
                </h3>

                <p class="jcf-navigation-description">
                    Pilih bagian pengaturan untuk berpindah dengan cepat.
                </p>

                <a
                    href="#jcf-section-1"
                    class="jcf-navigation-link is-current"
                >
                    <span class="jcf-navigation-number">01</span>
                    Informasi Jenis Cuti
                </a>

                @foreach($sections as $section)
                    <a
                        href="#jcf-section-{{ $loop->iteration + 1 }}"
                        class="jcf-navigation-link"
                    >
                        <span class="jcf-navigation-number">
                            {{ str_pad($loop->iteration + 1, 2, '0', STR_PAD_LEFT) }}
                        </span>

                        {{ $section['title'] }}
                    </a>
                @endforeach

                <a
                    href="#jcf-section-7"
                    class="jcf-navigation-link"
                >
                    <span class="jcf-navigation-number">07</span>
                    Status Jenis Cuti
                </a>
            </nav>

            <div class="jcf-sidebar-note">
                <h3>
                    <i class="fa-solid fa-shield-halved"></i>
                    Kebijakan Cuti
                </h3>

                <p>
                    Pengaturan jenis cuti harus mengacu pada peraturan perusahaan yang berlaku.
                    Periksa ketentuan kuota, masa kerja, dan persyaratan sebelum menyimpan perubahan.
                </p>
            </div>
        </aside>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('jenisCutiFormPage');

        if (!root) {
            return;
        }

        const form = root.closest('form');

        const period = document.getElementById('jcf_periode_kuota');
        const quota = document.getElementById('jcf_kuota_hari');
        const method = document.getElementById('jcf_metode_hitung_hari');

        const quotaValue = document.getElementById('jcfQuotaValue');
        const quotaCaption = document.getElementById('jcfQuotaCaption');
        const quotaIcon = document.getElementById('jcfQuotaIcon');
        const unlimitedNotice = document.getElementById('jcfUnlimitedNotice');

        const accumulationNotice = document.getElementById('jcfAccumulationNotice');
        const accumulationText = document.getElementById('jcfAccumulationText');

        const submitButton = document.getElementById('jcfSubmitButton');
        const submitLabel = document.getElementById('jcfSubmitLabel');

        const initialSubmitLabel = submitLabel.textContent.trim();

        const numberFormat = new Intl.NumberFormat('id-ID');

        const navigationLinks = Array.from(
            root.querySelectorAll('.jcf-navigation-link')
        );

        const panels = Array.from(
            root.querySelectorAll('.jcf-panel')
        );

        let previousQuota = quota.value;

        let wasUnlimited = period.value === 'tanpa_batas';

        let submitting = false;

        function updateQuotaSummary() {
            const unlimited = period.value === 'tanpa_batas';

            const methodLabel = method.value === 'hari_kalender'
                ? 'Hari kalender'
                : 'Hari kerja';

            const periodLabels = {
                tahunan: 'Kuota tahunan',
                per_kejadian: 'Kuota per kejadian',
                seumur_kerja: 'Kuota seumur kerja',
                tanpa_batas: 'Tidak dibatasi kuota dasar'
            };

            if (unlimited) {
                if (!wasUnlimited) {
                    previousQuota = quota.value;
                }

                quota.value = '';
                quota.readOnly = true;
                quota.placeholder = 'Tanpa batas';

                quotaValue.textContent = 'Tanpa batas';

                quotaIcon.className = 'fa-solid fa-infinity';

                unlimitedNotice.hidden = false;
            } else {
                quota.readOnly = false;
                quota.placeholder = 'Masukkan jumlah';

                if (wasUnlimited) {
                    quota.value = previousQuota;
                }

                const numericQuota = Number(quota.value);

                quotaValue.textContent =
                    quota.value !== ''
                    && Number.isFinite(numericQuota)
                        ? numberFormat.format(numericQuota) + ' hari'
                        : 'Belum ditentukan';

                quotaIcon.className = 'fa-solid fa-calendar-days';

                unlimitedNotice.hidden = true;
            }

            quotaCaption.textContent =
                (periodLabels[period.value] || 'Kuota cuti')
                + ' · '
                + methodLabel;

            wasUnlimited = unlimited;
        }

        function updateAccumulation() {
            const selected = root.querySelector(
                'input[name="bisa_akumulasi"]:checked'
            );

            const enabled = selected && selected.value === '1';

            const relatedFields = [
                'tambahan_akumulasi_hari',
                'maksimal_tahun_akumulasi',
                'tahun_awal_siklus'
            ];

            relatedFields.forEach(function (name) {
                const field = root.querySelector(
                    '[data-field="' + name + '"]'
                );

                if (field) {
                    field.classList.toggle('is-muted', !enabled);
                }
            });

            accumulationNotice.classList.toggle(
                'is-warning',
                enabled && period.value !== 'tahunan'
            );

            if (enabled && period.value !== 'tahunan') {
                accumulationText.textContent =
                    'Akumulasi diaktifkan pada periode selain tahunan. Periksa kembali kesesuaian kebijakan sebelum menyimpan.';
            } else if (enabled) {
                accumulationText.textContent =
                    'Akumulasi diaktifkan. Pastikan tambahan hari, maksimal tahun, dan tahun awal siklus sudah sesuai.';
            } else {
                accumulationText.textContent =
                    'Akumulasi tidak diaktifkan. Nilai pengaturan tetap ditampilkan agar dapat diperiksa dan disesuaikan.';
            }
        }

        period.addEventListener('change', function () {
            updateQuotaSummary();
            updateAccumulation();
        });

        quota.addEventListener('input', function () {
            previousQuota = quota.value;

            updateQuotaSummary();
        });

        method.addEventListener('change', updateQuotaSummary);

        root.querySelectorAll('input[name="bisa_akumulasi"]')
            .forEach(function (input) {
                input.addEventListener(
                    'change',
                    updateAccumulation
                );
            });

        function setCurrentNavigation(id) {
            navigationLinks.forEach(function (link) {
                const current = link.getAttribute('href') === '#' + id;

                link.classList.toggle('is-current', current);

                if (current) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        navigationLinks.forEach(function (link) {
            link.addEventListener('click', function (event) {
                const id = link.getAttribute('href').substring(1);

                const target = document.getElementById(id);

                if (!target) {
                    return;
                }

                event.preventDefault();

                setCurrentNavigation(id);

                target.scrollIntoView({
                    behavior: window.matchMedia(
                        '(prefers-reduced-motion: reduce)'
                    ).matches ? 'auto' : 'smooth',
                    block: 'start'
                });
            });
        });

        if ('IntersectionObserver' in window) {
            const visiblePanels = new Set();

            const observer = new IntersectionObserver(
                function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            visiblePanels.add(entry.target);
                        } else {
                            visiblePanels.delete(entry.target);
                        }
                    });

                    const visible = panels.find(function (panel) {
                        return visiblePanels.has(panel);
                    });

                    if (visible) {
                        setCurrentNavigation(visible.id);
                    }
                },
                {
                    root: null,
                    rootMargin: '-10% 0px -55% 0px',
                    threshold: 0
                }
            );

            panels.forEach(function (panel) {
                observer.observe(panel);
            });
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                if (submitting) {
                    event.preventDefault();

                    return;
                }

                submitting = true;

                submitButton.disabled = true;

                submitLabel.textContent = 'Menyimpan...';

                const icon = submitButton.querySelector('i');

                if (icon) {
                    icon.className = 'fa-solid fa-spinner fa-spin';
                }
            });
        }

        window.addEventListener('pageshow', function () {
            submitting = false;

            submitButton.disabled = false;

            submitLabel.textContent = initialSubmitLabel;

            const icon = submitButton.querySelector('i');

            if (icon) {
                icon.className = 'fa-solid fa-floppy-disk';
            }
        });

        updateQuotaSummary();
        updateAccumulation();
    });
</script>
@endpush
