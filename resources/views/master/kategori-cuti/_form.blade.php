<div class="master-potongan-create-field"><label>Kode <input name="kode" required maxlength="30" value="{{ $kategori?->kode }}"></label></div>
<div class="master-potongan-create-field"><label>Nama <input name="nama" required maxlength="150" value="{{ $kategori?->nama }}"></label></div>
<div class="master-potongan-create-field"><label>Deskripsi <textarea name="deskripsi">{{ $kategori?->deskripsi }}</textarea></label></div>
<div class="master-potongan-create-field"><label>Status <select name="is_active"><option value="1" @selected($kategori?->is_active ?? true)>Aktif</option><option value="0" @selected($kategori && !$kategori->is_active)>Nonaktif</option></select></label></div>
<button type="submit">Simpan</button>
