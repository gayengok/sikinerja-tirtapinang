<label>Jenis pemicu</label>
<select name="jenis_cuti_pemicu_id" required><option value="">Pilih</option>@foreach($jenis as $option)<option value="{{ $option->id }}" @selected(($item?->jenis_cuti_pemicu_id ?? null) == $option->id)>{{ $option->nama }}</option>@endforeach</select>
<label>Jenis target</label>
<select name="jenis_cuti_target_id" required><option value="">Pilih</option>@foreach($jenis as $option)<option value="{{ $option->id }}" @selected(($item?->jenis_cuti_target_id ?? null) == $option->id)>{{ $option->nama }}</option>@endforeach</select>
<label>Aktif</label>
<select name="is_active"><option value="0" @selected(!$item?->is_active)>Nonaktif</option><option value="1" @selected($item?->is_active)>Aktif</option></select>
<button type="submit">Simpan</button>
