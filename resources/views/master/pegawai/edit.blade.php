@extends('layouts.app')

@section('title', 'Edit Pegawai')

@section('content')
    <div class="master-pegawai-edit">

        @php
            $currentRole = old('role', $pegawai->user->role ?? 'pegawai');
            $currentStatus = old('status', $pegawai->status);
            $currentDivisi = old('divisi_filter', $pegawai->jabatan->divisi_id ?? '');
        @endphp


        <header class="master-edit-heading">
            <div>
                <nav class="master-edit-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.pegawai.index') }}">Kepegawaian</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.pegawai.index') }}">Data Pegawai</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Edit Pegawai</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-user-pen"></i>
                    Perbarui Profil Pegawai
                </h1>
                <p>Konfigurasi akun, struktur hierarki kerja, dan status pegawai.</p>
            </div>
        </header>


        <div class="master-edit-layout">
            <aside class="master-edit-aside">
                <section class="master-edit-profile-card">
                    <div class="master-edit-profile-top">
                        <span class="master-edit-avatar">{{ strtoupper(substr($pegawai->nama, 0, 2)) }}</span>
                        <div><strong>{{ $pegawai->nama }}</strong><small>{{ $pegawai->user->email ?? '-' }}</small></div>
                    </div>
                    <span class="master-edit-profile-status {{ $currentStatus === 'aktif' ? 'is-active' : 'is-inactive' }}">
                        <i class="fa-solid fa-circle"></i> {{ $currentStatus === 'aktif' ? 'Aktif Berdinas' : 'Nonaktif' }}
                    </span>
                    <div class="master-edit-profile-details">
                        <div><small>Jabatan</small><strong>{{ $pegawai->jabatan->nama_jabatan ?? '-' }}</strong></div>
                        <div><small>Divisi</small><strong>{{ $pegawai->jabatan->divisi->nama_divisi ?? '-' }}</strong></div>
                        <div><small>Atasan Langsung</small><strong>{{ $pegawai->atasan->nama ?? '-' }}</strong></div>
                        <div><small>Tanggal
                                Masuk</small><strong>{{ optional($pegawai->tanggal_masuk)->translatedFormat('d M Y') ?? '-' }}</strong>
                        </div>
                    </div>
                </section>
                <aside class="master-edit-aside-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Perubahan jabatan dan atasan mengikuti divisi yang dipilih. Pastikan rantai pelaporan sudah
                        sesuai.</span>
                </aside>
            </aside>

            <form action="{{ route('master.pegawai.update', $pegawai) }}" method="POST">
                @csrf @method('PUT')
                <section class="master-edit-card">
                    <div class="master-edit-title"><b>1</b>
                        <div>
                            <h2>Informasi Akun &amp; Akses</h2>
                            <p>Data identitas login sistem</p>
                        </div>
                    </div>
                    <div class="master-edit-field"><label for="nama">Nama Lengkap <em>*</em></label>
                        <div class="edit-input-icon"><input type="text" name="nama" id="nama"
                                value="{{ old('nama', $pegawai->nama) }}" class="@error('nama') invalid @enderror"><i
                                class="fa-solid fa-pen"></i></div>
                        @error('nama')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field"><label for="nip">NIP</label>
                        <div class="edit-input-icon"><input type="text" name="nip" id="nip"
                                value="{{ old('nip', $pegawai->nip) }}" placeholder="Masukkan NIP pegawai"
                                class="@error('nip') invalid @enderror"><i class="fa-solid fa-id-card"></i></div>
                        @error('nip')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field"><label for="email">Email Perusahaan / Akun <em>*</em></label>
                        <div class="edit-input-icon"><i class="fa-regular fa-envelope"></i><input type="email"
                                name="email" id="email" value="{{ old('email', $pegawai->user->email ?? '') }}"
                                class="@error('email') invalid @enderror"></div>
                        @error('email')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field"><label for="password">Reset Password
                            <span>Opsional</span></label>
                        <div class="edit-input-icon password-input"><input type="password" name="password" id="password"
                                placeholder="Isi untuk mengatur password baru"
                                class="@error('password') invalid @enderror"><button type="button" id="togglePassword"><i
                                    class="fa-regular fa-eye"></i></button></div><small class="edit-help">Isi password baru
                            untuk membantu pegawai yang lupa password. Jika dikosongkan, password lama tidak berubah.</small>
                        @error('password')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field"><label for="role">Peran Akun <em>*</em></label><select name="role"
                            id="role" class="@error('role') invalid @enderror">
                            <option value="pegawai" {{ $currentRole === 'pegawai' ? 'selected' : '' }}>Pegawai</option>
                            <option value="atasan" {{ $currentRole === 'atasan' ? 'selected' : '' }}>Atasan</option>
                            <option value="kepala_bagian" {{ $currentRole === 'kepala_bagian' ? 'selected' : '' }}>Kepala Bagian</option>
                            <option value="direktur" {{ $currentRole === 'direktur' ? 'selected' : '' }}>Direktur</option>
                        </select>
                        @error('role')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                        <small class="edit-help">Admin tidak dibuat dari formulir pegawai; akun Admin dikelola terpisah.</small>
                    </div>
                </section>
                <section class="master-edit-card">
                    <div class="master-edit-title"><b>2</b>
                        <div>
                            <h2>Penempatan &amp; Hierarki Kerja</h2>
                            <p>Unit divisi dan rantai komando pelaporan</p>
                        </div>
                    </div>
                    <div class="master-edit-field"><label for="divisi_filter">Divisi / Unit Kerja <em>*</em></label><select
                            id="divisi_filter">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach ($divisis as $divisi)
                                <option value="{{ $divisi->id }}" {{ $currentDivisi == $divisi->id ? 'selected' : '' }}>
                                    {{ $divisi->nama_divisi }}</option>
                            @endforeach
                        </select>
                        <div class="master-edit-note"><i class="fa-solid fa-circle-info"></i><span>Pilih divisi untuk
                                menyaring
                                pilihan <strong>Jabatan</strong> dan <strong>Atasan</strong> di bawah.</span></div>
                    </div>
                    <div class="master-edit-field"><label for="jabatan_id">Jabatan / Posisi <em>*</em></label><select
                            name="jabatan_id" id="jabatan_id" class="@error('jabatan_id') invalid @enderror">
                            <option value="">-- Pilih Jabatan --</option>
                            @foreach ($jabatans as $jabatan)
                                <option value="{{ $jabatan->id }}" data-divisi="{{ $jabatan->divisi_id }}"
                                    {{ old('jabatan_id', $pegawai->jabatan_id) == $jabatan->id ? 'selected' : '' }}>
                                    {{ $jabatan->nama_jabatan }} ({{ $jabatan->divisi->nama_divisi }})</option>
                            @endforeach
                        </select>
                        @error('jabatan_id')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field">
                        <label>Lokasi Kantor untuk Absensi <em>*</em></label>
                        @php
                            $lokasiAbsensiDipilih = old(
                                'lokasi_absensi_kantor',
                                $pegawai->lokasi_absensi_kantor ?: [$pegawai->lokasi_kantor]
                            );
                        @endphp
                        <div class="lokasi-absensi-options">
                            @foreach (\App\Models\Pegawai::LOKASI_KANTOR as $id => $namaKantor)
                                <label class="lokasi-absensi-option">
                                    <input type="checkbox"
                                        name="lokasi_absensi_kantor[]"
                                        value="{{ $id }}"
                                        {{ in_array($id, $lokasiAbsensiDipilih, true) ? 'checked' : '' }}>
                                    <span>{{ $namaKantor }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="edit-help">Pilih satu atau kedua lokasi yang diizinkan untuk absensi pegawai.</small>
                        @error('lokasi_absensi_kantor')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                        @error('lokasi_absensi_kantor.*')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field"><label for="jenis_pegawai">Jenis Pegawai <em>*</em></label><select
                            name="jenis_pegawai" id="jenis_pegawai" class="@error('jenis_pegawai') invalid @enderror" required>
                            <option value="">-- Pilih Jenis Pegawai --</option>
                            @foreach (\App\Models\Pegawai::JENIS_PEGAWAI as $nilai => $label)
                                <option value="{{ $nilai }}"
                                    {{ old('jenis_pegawai', $pegawai->jenis_pegawai ?? 'pegawai') === $nilai ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('jenis_pegawai')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                        <small class="edit-help">Operator memakai peran akun Pegawai dan menggunakan jadwal shift.</small>
                    </div>
                    <div class="master-edit-field" id="operatorShiftField"
                        @if (old('jenis_pegawai', $pegawai->jenis_pegawai ?? 'pegawai') !== 'operator') hidden @endif>
                        <label for="shift_operator">Shift Operator <em>*</em></label>
                        <select name="shift_operator" id="shift_operator" class="@error('shift_operator') invalid @enderror"
                            @required(old('jenis_pegawai', $pegawai->jenis_pegawai ?? 'pegawai') === 'operator')>
                            <option value="">-- Pilih Shift --</option>
                            @foreach (\App\Models\Pegawai::SHIFT_OPERATOR as $nomorShift => $labelShift)
                                <option value="{{ $nomorShift }}"
                                    @selected((string) old('shift_operator', $pegawai->shift_operator) === (string) $nomorShift)>
                                    {{ $labelShift }}
                                </option>
                            @endforeach
                        </select>
                        @error('shift_operator')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field" id="operatorIpaField"
                        @if (old('jenis_pegawai', $pegawai->jenis_pegawai ?? 'pegawai') !== 'operator') hidden @endif>
                        <label>Lokasi IPA Operator <em>*</em></label>
                        @php
                            $lokasiIpaDipilih = old(
                                'lokasi_ipa_diizinkan',
                                $pegawai->lokasiIpaDiperbolehkan()
                            );
                        @endphp
                        <div class="lokasi-absensi-options">
                            @foreach (\App\Models\Pegawai::LOKASI_IPA as $kodeIpa => $namaIpa)
                                <label class="lokasi-absensi-option">
                                    <input type="checkbox" name="lokasi_ipa_diizinkan[]" value="{{ $kodeIpa }}"
                                        @checked(in_array($kodeIpa, $lokasiIpaDipilih, true))>
                                    <span>{{ $namaIpa }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="edit-help">Pilih satu atau kedua IPA tempat operator dapat dijadwalkan.</small>
                        @error('lokasi_ipa_diizinkan')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                        @error('lokasi_ipa_diizinkan.*')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-field"><label for="atasan_id">Atasan Langsung <span>Wajib untuk Pegawai dan Atasan; opsional untuk Kepala Bagian</span></label><select name="atasan_id" id="atasan_id"
                            class="@error('atasan_id') invalid @enderror">
                            <option value="">-- Pilih atasan sesuai role dan divisi --</option>
                            @foreach ($atasans as $atasan)
                                <option value="{{ $atasan->id }}" data-divisi="{{ $atasan->jabatan->divisi_id ?? '' }}" data-role="{{ $atasan->user->role ?? '' }}"
                                    {{ old('atasan_id', $pegawai->atasan_id) == $atasan->id ? 'selected' : '' }}>
                                    {{ $atasan->nama }} @if ($atasan->jabatan)
                                        ({{ $atasan->jabatan->nama_jabatan }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <small class="edit-help">Pegawai memilih Atasan, Atasan memilih Kepala Bagian, dan Kepala Bagian dapat ditugaskan kepada Direktur. Direktur tidak memiliki atasan langsung.</small>
                        @error('atasan_id')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                </section>
                <section class="master-edit-card">
                    <div class="master-edit-title"><b>3</b>
                        <div>
                            <h2>Status &amp; Masa Kerja</h2>
                            <p>Pencatatan tanggal awal dinas dan keaktifan</p>
                        </div>
                    </div>
                    <div class="master-edit-field master-edit-field-full-width">
                        <label for="status_kepegawaian">Status Kepegawaian <em>*</em></label>
                        <select name="status_kepegawaian" id="status_kepegawaian" class="@error('status_kepegawaian') invalid @enderror" required>
                            <option value="">-- Pilih Status Kepegawaian --</option>
                            <option value="tetap" {{ old('status_kepegawaian', $pegawai->status_kepegawaian) === 'tetap' ? 'selected' : '' }}>Pegawai Tetap</option>
                            <option value="kontrak" {{ old('status_kepegawaian', $pegawai->status_kepegawaian) === 'kontrak' ? 'selected' : '' }}>Pegawai Kontrak</option>
                        </select>
                        @error('status_kepegawaian')
                            <small class="edit-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-edit-two">
                        <div class="master-edit-field"><label for="tanggal_masuk">Tanggal Masuk <em>*</em></label><input
                                type="date" name="tanggal_masuk" id="tanggal_masuk"
                                value="{{ old('tanggal_masuk', optional($pegawai->tanggal_masuk)->format('Y-m-d')) }}"
                                class="@error('tanggal_masuk') invalid @enderror">
                            @error('tanggal_masuk')
                                <small class="edit-error">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="master-edit-field"><label for="status">Status Akun <em>*</em></label><select
                                name="status" id="status" class="@error('status') invalid @enderror">
                                <option value="aktif" {{ $currentStatus === 'aktif' ? 'selected' : '' }}>● Aktif Berdinas
                                </option>
                                <option value="nonaktif" {{ $currentStatus === 'nonaktif' ? 'selected' : '' }}>● Nonaktif
                                </option>
                            </select>
                            @error('status')
                                <small class="edit-error">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                </section>
                <div class="master-edit-actions"><button type="submit"><i class="fa-regular fa-floppy-disk"></i> Update
                    </button><a href="{{ route('master.pegawai.index') }}">Batal</a></div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/pegawai/edit.css') }}?v={{ filemtime(public_path('css/master/pegawai/edit.css')) }}">
@endpush

@push('scripts')
    <script>
        (function() {
            const filter = document.getElementById('divisi_filter'),
                jabatan = document.getElementById('jabatan_id'),
                atasan = document.getElementById('atasan_id'),
                role = document.getElementById('role'),
                jenisPegawai = document.getElementById('jenis_pegawai'),
                shiftOperator = document.getElementById('shift_operator'),
                operatorShiftField = document.getElementById('operatorShiftField'),
                operatorIpaField = document.getElementById('operatorIpaField');

            function applyEmployeeType() {
                const isOperator = jenisPegawai.value === 'operator';
                operatorShiftField.hidden = !isOperator;
                operatorIpaField.hidden = !isOperator;
                shiftOperator.required = isOperator;
                Array.from(role.options).forEach(function(option) {
                    option.disabled = isOperator && option.value !== 'pegawai';
                });
                if (isOperator) role.value = 'pegawai';
                if (!isOperator) {
                    shiftOperator.value = '';
                    operatorIpaField.querySelectorAll('input[type="checkbox"]').forEach(function(input) {
                        input.checked = false;
                    });
                }
                applyFilter();
            }

            function applyFilter() {
                const id = filter.value;
                const supervisorRole = role.value === 'pegawai' ? 'atasan' : role.value === 'atasan' ? 'kepala_bagian' : role.value === 'kepala_bagian' ? 'direktur' : null;
                Array.from(jabatan.options).forEach(function(option) {
                    if (option.value) option.hidden = !!id && option.dataset.divisi !== id;
                });
                Array.from(atasan.options).forEach(function(option) {
                    const wrongDivision = supervisorRole !== 'direktur' && !!id && option.dataset.divisi !== id;
                    option.hidden = !!option.value && (!supervisorRole || wrongDivision || option.dataset.role !== supervisorRole);
                });
                [jabatan, atasan].forEach(function(select) {
                    if (select.selectedOptions[0] && select.selectedOptions[0].hidden) select.value = '';
                });
            }
            filter.addEventListener('change', applyFilter);
            role.addEventListener('change', applyFilter);
            jenisPegawai.addEventListener('change', applyEmployeeType);
            applyFilter();
            applyEmployeeType();
            const toggle = document.getElementById('togglePassword'),
                password = document.getElementById('password');
            toggle.addEventListener('click', function() {
                password.type = password.type === 'password' ? 'text' : 'password';
                toggle.innerHTML = password.type === 'password' ? '<i class="fa-regular fa-eye"></i>' :
                    '<i class="fa-regular fa-eye-slash"></i>';
            });
        })();
    </script>
@endpush
