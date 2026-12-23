@extends('layouts.app')
@section('title', 'Tambah Kompetensi')
@section('content')
    <div class="master-kompetensi-create">

        <header class="master-kompetensi-create-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-user-plus"></i>
                    Tambah Kompetensi
                </h1>
                <p>Tambahkan parameter standar perilaku dan ketentuan evaluasi pegawai baru.</p>
            </div>
        </header>

        <section class="master-kompetensi-create-card">
            <div class="master-kompetensi-create-title"><span><i class="fa-regular fa-file-lines"></i></span>
                <h2>Formulir Parameter Baru</h2>
            </div>
            <form action="{{ route('master.master-kompetensi.store') }}" method="POST">@csrf
                <div class="master-kompetensi-create-field"><label for="jabatan_id">Jabatan
                        <span>Opsional</span><small>Pilihan Target</small></label><select name="jabatan_id" id="jabatan_id"
                        class="@error('jabatan_id') invalid @enderror">
                        <option value="">Semua Jabatan</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id }}" {{ old('jabatan_id') == $jabatan->id ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }}</option>
                        @endforeach
                    </select>
                    <p>Kosongkan jika kompetensi berlaku untuk semua jabatan.</p>
                    @error('jabatan_id')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-create-field"><label for="nama_kompetensi">Nama Kompetensi
                        <em>*</em><small>Wajib diisi</small></label><input type="text" name="nama_kompetensi"
                        id="nama_kompetensi" value="{{ old('nama_kompetensi') }}"
                        placeholder="Contoh: Integritas, Kerja Sama, Inisiatif..."
                        class="@error('nama_kompetensi') invalid @enderror">
                    @error('nama_kompetensi')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-create-field"><label for="definisi_perilaku">Definisi Perilaku
                        <em>*</em><small><span id="definitionCount">0</span> / 250 karakter</small></label>
                    <textarea name="definisi_perilaku" id="definisi_perilaku" rows="4" maxlength="250"
                        placeholder="Uraikan deskripsi tindakan dan standar perilaku kerja yang diharapkan secara spesifik dan terukur..."
                        class="@error('definisi_perilaku') invalid @enderror">{{ old('definisi_perilaku') }}</textarea>
                    @error('definisi_perilaku')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-create-field master-kompetensi-order"><label for="urutan">Urutan Tampilan
                        <em>*</em><small>Urutan Prioritas Form</small></label>
                    <div><input type="number" name="urutan" id="urutan" value="{{ old('urutan', 0) }}"
                            class="@error('urutan') invalid @enderror">
                        <p>Menentukan nomor urut pada lembar formulir evaluasi bulanan pegawai.</p>
                    </div>
                    @error('urutan')
                        <b>{{ $message }}</b>
                    @enderror
                </div>
                <div class="master-kompetensi-create-actions"><button type="submit"><i
                            class="fa-regular fa-floppy-disk"></i> Simpan Kompetensi</button><a
                        href="{{ route('master.master-kompetensi.index') }}">Batal</a></div>
            </form>
        </section>
        <aside class="master-kompetensi-create-note"><i class="fa-solid fa-circle-info"></i>
            <div><strong>Ketentuan Master Data</strong>
                <p>Standar kompetensi yang ditambahkan akan otomatis terhubung ke instrumen penilaian perilaku kerja bulanan
                    untuk jabatan yang relevan.</p>
            </div>
        </aside>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/master-kompetensi/create.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi/create.css')) ? filemtime(public_path('css/master/master-kompetensi/create.css')) : now()->timestamp }}">
@endpush
@push('scripts')
    <script>
        (function() {
            const textarea = document.getElementById('definisi_perilaku'),
                count = document.getElementById('definitionCount');
            if (textarea && count) {
                textarea.addEventListener('input', function() {
                    count.textContent = this.value.length;
                });
                count.textContent = textarea.value.length;
            }
        })();
    </script>
@endpush

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/master/master-kompetensi.css') }}?v={{ file_exists(public_path('css/master/master-kompetensi.css')) ? filemtime(public_path('css/master/master-kompetensi.css')) : now()->timestamp }}">
@endpush
