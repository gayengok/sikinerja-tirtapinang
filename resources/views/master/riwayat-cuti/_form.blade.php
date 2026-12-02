<div class="rc-form-grid">
    <div class="rc-field rc-form-full">
        <label for="rcPegawai">
            Pegawai <span class="rc-required">*</span>
        </label>

        <select
            name="pegawai_id"
            id="rcPegawai"
            class="rc-select"
            required
        >
            <option value="">Pilih pegawai</option>

            @foreach($pegawai as $option)
                <option
                    value="{{ $option->id }}"
                    @selected(old('pegawai_id', $item?->pegawai_id) == $option->id)
                >
                    {{ $option->nama }}{{ $option->nip ? ' — ' . $option->nip : '' }}
                </option>
            @endforeach
        </select>

        <span class="rc-field-help">
            Pilih pegawai yang memiliki riwayat cuti terdahulu.
        </span>
    </div>

    <div class="rc-field rc-form-full">
        <label for="rcJenisCuti">
            Jenis Cuti <span class="rc-required">*</span>
        </label>

        <select
            name="jenis_cuti_id"
            id="rcJenisCuti"
            class="rc-select"
            required
        >
            <option value="">Pilih jenis cuti</option>

            @foreach($jenis as $option)
                <option
                    value="{{ $option->id }}"
                    @selected(old('jenis_cuti_id', $item?->jenis_cuti_id) == $option->id)
                >
                    {{ $option->nama }}
                </option>
            @endforeach
        </select>

        <span class="rc-field-help">
            Sesuaikan jenis cuti dengan dokumen riwayat pegawai.
        </span>
    </div>

    <div class="rc-field">
        <label for="rcTanggalMulai">
            Tanggal Mulai <span class="rc-required">*</span>
        </label>

        <input
            type="date"
            name="tanggal_mulai"
            id="rcTanggalMulai"
            class="rc-input"
            value="{{ old('tanggal_mulai', $item?->tanggal_mulai?->format('Y-m-d')) }}"
            max="{{ now()->format('Y-m-d') }}"
            required
        >
    </div>

    <div class="rc-field">
        <label for="rcTanggalSelesai">
            Tanggal Selesai <span class="rc-required">*</span>
        </label>

        <input
            type="date"
            name="tanggal_selesai"
            id="rcTanggalSelesai"
            class="rc-input"
            value="{{ old('tanggal_selesai', $item?->tanggal_selesai?->format('Y-m-d')) }}"
            max="{{ now()->format('Y-m-d') }}"
            required
        >
    </div>

    <div class="rc-form-full">
        <div class="rc-duration-preview">
            <div>
                <i class="fa-regular fa-calendar-days"></i>
                Durasi Cuti
            </div>

            <strong id="rcDurationValue">—</strong>
        </div>

        <span class="rc-field-help">
            Durasi dihitung berdasarkan hari kalender, termasuk tanggal mulai dan tanggal selesai.
        </span>
    </div>

    <div class="rc-field rc-form-full">
        <label for="rcNomorDokumen">
            Nomor Dokumen
        </label>

        <input
            type="text"
            name="nomor_dokumen"
            id="rcNomorDokumen"
            class="rc-input"
            value="{{ old('nomor_dokumen', $item?->nomor_dokumen) }}"
            placeholder="Masukkan nomor surat atau SK cuti"
            maxlength="150"
            autocomplete="off"
        >

        <span class="rc-field-help">
            Opsional, dapat dikosongkan apabila nomor dokumen tidak tersedia.
        </span>
    </div>

    <div class="rc-field rc-form-full">
        <label for="rcKeterangan">
            Keterangan <span class="rc-required">*</span>
        </label>

        <textarea
            name="keterangan"
            id="rcKeterangan"
            class="rc-textarea"
            rows="4"
            maxlength="10000"
            placeholder="Masukkan keterangan riwayat cuti pegawai..."
            required
        >{{ old('keterangan', $item?->keterangan) }}</textarea>

        <span class="rc-field-help">
            Jelaskan informasi riwayat cuti berdasarkan dokumen atau catatan kepegawaian.
        </span>
    </div>

    <div class="rc-form-full">
        <div class="rc-notice">
            <i class="fa-solid fa-circle-info"></i>

            <div>
                <strong>Perhatian</strong>

                Pastikan riwayat cuti sesuai dengan dokumen kepegawaian.
                Data ini dapat digunakan sebagai dasar pemeriksaan riwayat
                pengambilan dan pembatasan hak cuti pegawai.
            </div>
        </div>
    </div>
</div>
