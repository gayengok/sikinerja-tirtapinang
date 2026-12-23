@extends('layouts.app')
@section('title', 'Edit Kompetensi')
@section('content')
    <div class="master-kompetensi-edit">

        <header class="master-kompetensi-edit-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-pen-to-square"></i>
                    Edit Kompetensi
                </h1>
                <p>Perbarui parameter standar perilaku dan ketentuan evaluasi pegawai.</p>
            </div>
        </header>

        <section class="master-kompetensi-edit-card">
            <div class="master-kompetensi-edit-title"><span><i class="fa-solid fa-pen-to-square"></i></span>
                <h2>Data Parameter</h2>

            </div>
            <form action="{{ route('master.master-kompetensi.update', $masterKompetensi) }}" method="POST">@csrf
                @method('PUT')
                <div class="master-kompetensi-edit-field"><label for="jabatan_id">Jabatan
                        <span>Opsional</span><small>Pilihan Target</small></label><select name="jabatan_id" id="jabatan_id"
                        class="@error('jabatan_id') invalid @enderror">
                        <option value="">Semua Jabatan</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id }}"
                                {{ old('jabatan_id', $masterKompetensi->jabatan_id) == $jabatan->id ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }}</option>
                        @endforeach
                    </select>
                    <p>Berlaku umum untuk seluruh jenjang jabatan pegawai.</p>
                    @error('jabatan_id')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-edit-field"><label for="nama_kompetensi">Nama Kompetensi <em>*</em><small><i
                                class="fa-solid fa-check"></i> Terisi</small></label>
                    <div class="edit-kompetensi-input"><input type="text" name="nama_kompetensi" id="nama_kompetensi"
                            value="{{ old('nama_kompetensi', $masterKompetensi->nama_kompetensi) }}"
                            class="@error('nama_kompetensi') invalid @enderror"><i class="fa-solid fa-check"></i></div>
                    @error('nama_kompetensi')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-edit-field"><label for="definisi_perilaku">Definisi Perilaku
                        <em>*</em><small><span
                                id="definitionCount">{{ strlen(old('definisi_perilaku', $masterKompetensi->definisi_perilaku)) }}</span>
                            / 250 karakter</small></label>
                    <textarea name="definisi_perilaku" id="definisi_perilaku" rows="4"
                        class="@error('definisi_perilaku') invalid @enderror">{{ old('definisi_perilaku', $masterKompetensi->definisi_perilaku) }}</textarea>
                    @error('definisi_perilaku')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-edit-field"><label for="urutan">Urutan Prioritas <em>*</em><small>Tampilan
                            Evaluasi</small></label><input type="number" name="urutan" id="urutan"
                        value="{{ old('urutan', $masterKompetensi->urutan) }}" class="@error('urutan') invalid @enderror">
                    <p>Menentukan urutan tampilan pada lembar form evaluasi bulanan.</p>
                    @error('urutan')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-sync"><i class="fa-solid fa-circle-info"></i> Perubahan pada definisi atau
                    nama kompetensi akan langsung tersinkronisasi pada formulir evaluasi berkala atasan di periode aktif.
                </div>
                <div class="master-kompetensi-edit-actions"><button type="submit"><i class="fa-regular fa-floppy-disk"></i>
                        Update Kompetensi</button><a href="{{ route('master.master-kompetensi.index') }}">Batal</a></div>
            </form>

        </section>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kompetensi/edit.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi/edit.css')) ? filemtime(public_path('css/master/master-kompetensi/edit.css')) : now()->timestamp }}">
@endpush
@push('scripts')
    <script>
        (function() {
            const textarea = document.getElementById('definisi_perilaku'),
                count = document.getElementById('definitionCount');
            if (textarea && count) textarea.addEventListener('input', function() {
                count.textContent = this.value.length;
            });
        })();
    </script>
@endpush

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/master/master-kompetensi.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi.css')) ? filemtime(public_path('css/master/master-kompetensi.css')) : now()->timestamp }}">
@endpush
