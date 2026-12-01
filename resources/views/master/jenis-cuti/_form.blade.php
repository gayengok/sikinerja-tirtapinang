@php
    $fields = [
        'kode' => ['Kode cuti', 'text', ''],
        'nama' => ['Nama jenis cuti', 'text', ''],
        'kuota_hari' => ['Kuota hari', 'number', 12],
        'minimal_hari_pengajuan' => ['Minimal hari pengajuan', 'number', 0],
        'maksimal_hari_pengajuan' => ['Maksimal durasi cuti', 'number', ''],
        'minimal_masa_kerja_bulan' => ['Minimal masa kerja (bulan)', 'number', 0],
        'tambahan_akumulasi_hari' => ['Tambahan akumulasi hari', 'number', 0],
        'maksimal_tahun_akumulasi' => ['Maksimal tahun akumulasi', 'number', 0],
        'tahun_awal_siklus' => ['Tahun awal siklus', 'number', ''],
    ];
    $choices = [
        'periode_kuota' => ['Periode kuota', ['tahunan' => 'Tahunan', 'per_kejadian' => 'Per kejadian', 'seumur_kerja' => 'Seumur kerja', 'tanpa_batas' => 'Tanpa batas'], 'tahunan'],
        'metode_hitung_hari' => ['Metode hitung hari', ['hari_kerja' => 'Hari kerja', 'hari_kalender' => 'Hari kalender'], 'hari_kerja'],
        'boleh_hari_h' => ['Boleh pengajuan hari H', [0 => 'Tidak', 1 => 'Ya'], 0],
        'bisa_akumulasi' => ['Bisa akumulasi', [0 => 'Tidak', 1 => 'Ya'], 0],
        'wajib_lampiran' => ['Wajib lampiran', [0 => 'Tidak', 1 => 'Ya'], 0],
        'is_active' => ['Status', [0 => 'Nonaktif', 1 => 'Aktif'], 0],
    ];
@endphp
@if($errors->any())
    <ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
<div class="master-potongan-create-field"><label for="kategori_cuti_id">Kategori</label><select required name="kategori_cuti_id" id="kategori_cuti_id"><option value="">Pilih kategori</option>@foreach($kategoris as $kategori)<option value="{{ $kategori->id }}" @selected(old('kategori_cuti_id', $jenisCuti?->kategori_cuti_id) == $kategori->id)>{{ $kategori->nama }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label for="dasar_peraturan">Dasar peraturan</label><input name="dasar_peraturan" id="dasar_peraturan" maxlength="150" value="{{ old('dasar_peraturan', $jenisCuti?->dasar_peraturan) }}"></div>
@foreach($choices as $name => [$label, $options, $default])
    <div class="master-potongan-create-field">
        <label for="{{ $name }}">{{ $label }}</label>
        <select name="{{ $name }}" id="{{ $name }}" required>
            @foreach($options as $value => $caption)
                <option value="{{ $value }}" @selected((string)(int) old($name, $jenisCuti?->{$name} ?? $default) === (string)$value && is_int($value) || (string) old($name, $jenisCuti?->{$name} ?? $default) === (string)$value)>{{ $caption }}</option>
            @endforeach
        </select>
    </div>
@endforeach
@foreach($fields as $name => [$label, $type, $default])
    <div class="master-potongan-create-field">
        <label for="{{ $name }}">{{ $label }}</label>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $jenisCuti ? $jenisCuti->{$name} : $default) }}" @if($type === 'number') min="0" step="1" @endif>
    </div>
@endforeach
<div class="master-potongan-create-field">
    <label for="deskripsi">Deskripsi</label>
    <textarea name="deskripsi" id="deskripsi">{{ old('deskripsi', $jenisCuti?->deskripsi) }}</textarea>
</div>
<fieldset><legend>Kebijakan lanjutan</legend>
<div class="master-potongan-create-field"><label>Khusus pegawai tetap</label><select name="kebijakan[khusus_pegawai_tetap]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.khusus_pegawai_tetap', $jenisCuti?->kebijakan['khusus_pegawai_tetap'] ?? 1) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Boleh pengajuan mundur</label><select name="kebijakan[boleh_pengajuan_mundur]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.boleh_pengajuan_mundur', $jenisCuti?->kebijakan['boleh_pengajuan_mundur'] ?? 0) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Boleh pengajuan terlambat</label><select name="kebijakan[boleh_pengajuan_terlambat]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.boleh_pengajuan_terlambat', $jenisCuti?->kebijakan['boleh_pengajuan_terlambat'] ?? 0) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Boleh mendesak</label><select name="kebijakan[boleh_mendesak]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.boleh_mendesak', $jenisCuti?->kebijakan['boleh_mendesak'] ?? 0) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Boleh bertahap</label><select name="kebijakan[boleh_bertahap]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.boleh_bertahap', $jenisCuti?->kebijakan['boleh_bertahap'] ?? 1) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Wajib serah terima</label><select name="kebijakan[wajib_serah_terima]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.wajib_serah_terima', $jenisCuti?->kebijakan['wajib_serah_terima'] ?? 1) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Wajib lapor kembali</label><select name="kebijakan[wajib_lapor_kembali]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.wajib_lapor_kembali', $jenisCuti?->kebijakan['wajib_lapor_kembali'] ?? 0) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Wajib persetujuan direktur</label><select name="kebijakan[wajib_persetujuan_direktur]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.wajib_persetujuan_direktur', $jenisCuti?->kebijakan['wajib_persetujuan_direktur'] ?? 1) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Tembusan kepegawaian</label><select name="kebijakan[tembusan_kepegawaian]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.tembusan_kepegawaian', $jenisCuti?->kebijakan['tembusan_kepegawaian'] ?? 1) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Perlu verifikasi manual</label><select name="kebijakan[perlu_verifikasi_manual]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.perlu_verifikasi_manual', $jenisCuti?->kebijakan['perlu_verifikasi_manual'] ?? 0) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Perlu verifikasi hukum</label><select name="kebijakan[perlu_verifikasi_hukum]">@foreach([0 => 'Tidak', 1 => 'Ya'] as $v => $label)<option value="{{ $v }}" @selected((int) old('kebijakan.perlu_verifikasi_hukum', $jenisCuti?->kebijakan['perlu_verifikasi_hukum'] ?? 0) === $v)>{{ $label }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Minimal durasi hari</label><input name="kebijakan[minimal_durasi_hari]" type="number" value="{{ old('kebijakan.minimal_durasi_hari', $jenisCuti?->kebijakan['minimal_durasi_hari'] ?? '') }}"></div>
<div class="master-potongan-create-field"><label>Maksimal frekuensi</label><input name="kebijakan[maksimal_frekuensi]" type="number" value="{{ old('kebijakan.maksimal_frekuensi', $jenisCuti?->kebijakan['maksimal_frekuensi'] ?? '') }}"></div>
<div class="master-potongan-create-field"><label>Minimal riwayat pengambilan</label><input name="kebijakan[minimal_riwayat_pengambilan]" type="number" value="{{ old('kebijakan.minimal_riwayat_pengambilan', $jenisCuti?->kebijakan['minimal_riwayat_pengambilan'] ?? '') }}"></div>
<div class="master-potongan-create-field"><label>Panjang siklus masa kerja bulan</label><input name="kebijakan[panjang_siklus_masa_kerja_bulan]" type="number" value="{{ old('kebijakan.panjang_siklus_masa_kerja_bulan', $jenisCuti?->kebijakan['panjang_siklus_masa_kerja_bulan'] ?? '') }}"></div>
<div class="master-potongan-create-field"><label>Minimal durasi bulan</label><input name="kebijakan[minimal_durasi_bulan]" type="number" value="{{ old('kebijakan.minimal_durasi_bulan', $jenisCuti?->kebijakan['minimal_durasi_bulan'] ?? '') }}"></div>
<div class="master-potongan-create-field"><label>Maksimal durasi bulan</label><input name="kebijakan[maksimal_durasi_bulan]" type="number" value="{{ old('kebijakan.maksimal_durasi_bulan', $jenisCuti?->kebijakan['maksimal_durasi_bulan'] ?? '') }}"></div>
<div class="master-potongan-create-field"><label>Kelompok frekuensi</label><input name="kebijakan[kelompok_frekuensi]" type="text" value="{{ old('kebijakan.kelompok_frekuensi', $jenisCuti?->kebijakan['kelompok_frekuensi'] ?? '') }}"></div>
<div class="master-potongan-create-field"><label>Satuan batas pengajuan</label><select name="kebijakan[satuan_batas_pengajuan]">@foreach(['hari_kerja', 'hari_kalender'] as $v)<option value="{{ $v }}" @selected(old('kebijakan.satuan_batas_pengajuan', $jenisCuti?->kebijakan['satuan_batas_pengajuan'] ?? 'hari_kerja') == $v)>{{ $v ?: 'Tidak dibatasi' }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Satuan durasi</label><select name="kebijakan[satuan_durasi]">@foreach(['hari', 'bulan'] as $v)<option value="{{ $v }}" @selected(old('kebijakan.satuan_durasi', $jenisCuti?->kebijakan['satuan_durasi'] ?? 'hari') == $v)>{{ $v ?: 'Tidak dibatasi' }}</option>@endforeach</select></div>
<div class="master-potongan-create-field"><label>Periode frekuensi</label><select name="kebijakan[periode_frekuensi]">@foreach(['', 'seumur_kerja', 'siklus_masa_kerja'] as $v)<option value="{{ $v }}" @selected(old('kebijakan.periode_frekuensi', $jenisCuti?->kebijakan['periode_frekuensi'] ?? '') == $v)>{{ $v ?: 'Tidak dibatasi' }}</option>@endforeach</select></div>
</fieldset>
<div style="display:flex;gap:16px;padding:16px">
    <a href="{{ route('master.jenis-cuti.index') }}">Kembali</a>
    <button type="submit">Simpan</button>
</div>
