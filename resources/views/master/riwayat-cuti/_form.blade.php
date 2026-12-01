<label>Pegawai</label>
<select name="pegawai_id" required><option value="">Pilih</option>@foreach($pegawai as $option)<option value="{{ $option->id }}" @selected(($item?->pegawai_id ?? null) == $option->id)>{{ $option->nama }}</option>@endforeach</select>
<label>Jenis cuti</label>
<select name="jenis_cuti_id" required><option value="">Pilih</option>@foreach($jenis as $option)<option value="{{ $option->id }}" @selected(($item?->jenis_cuti_id ?? null) == $option->id)>{{ $option->nama }}</option>@endforeach</select>
<label>Tanggal mulai</label>
<input type="date" name="tanggal_mulai" value="{{ $item?->tanggal_mulai?->format('Y-m-d') }}" required>
<label>Tanggal selesai</label>
<input type="date" name="tanggal_selesai" value="{{ $item?->tanggal_selesai?->format('Y-m-d') }}" required>
<label>Nomor dokumen</label>
<input type="text" name="nomor_dokumen" value="{{ $item?->nomor_dokumen }}" >
<label>Keterangan</label>
<input type="text" name="keterangan" value="{{ $item?->keterangan }}" required>
<button type="submit">Simpan</button>
