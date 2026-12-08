@extends('layouts.app')

@section('title', 'Tambah Pegawai')

@section('content')
    <div class="master-pegawai-create">

        <header class="master-create-heading">
            <div>
                <nav class="master-create-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Kepegawaian</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.pegawai.index') }}">Data Pegawai</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Tambah Pegawai</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-user-plus"></i>
                    Tambah Profil Pegawai
                </h1>
                <p>Lengkapi akun, penempatan, dan status kerja pegawai baru.</p>
            </div>
        </header>

        <div class="master-create-layout">
            <aside class="master-create-aside">
                <section class="master-create-profile-card">
                    <div class="master-create-profile-top">
                        <span class="master-create-avatar">PG</span>
                        <div><strong>Pegawai Baru</strong><small>Profil akan dibuat setelah disimpan</small></div>
                    </div>
                    <span class="master-create-profile-status"><i class="fa-solid fa-circle"></i> Belum dibuat</span>
                    <div class="master-create-profile-details">
                        <div><small>Nama</small><strong>{{ old('nama') ?: 'Belum diisi' }}</strong></div>
                        <div><small>Email Akun</small><strong>{{ old('email') ?: 'Belum diisi' }}</strong></div>
                        <div><small>Role
                                Awal</small><strong>{{ match (old('role', 'pegawai')) {'direktur' => 'Direktur','atasan' => 'Atasan','kepala_bagian' => 'Kepala Bagian',default => 'Pegawai'} }}</strong>
                        </div>
                    </div>
                </section>
                <section class="master-create-progress-card">
                    <div class="master-create-progress-heading"><strong>Langkah Pengisian</strong><span>3 langkah</span>
                    </div>
                    <ol>
                        <li><span>1</span>
                            <div><strong>Akun &amp; Akses</strong><small>Identitas dan kredensial</small></div>
                        </li>
                        <li><span>2</span>
                            <div><strong>Penempatan &amp; Hierarki</strong><small>Divisi, jabatan, dan atasan</small></div>
                        </li>
                        <li><span>3</span>
                            <div><strong>Status &amp; Periode Kerja</strong><small>Tanggal masuk dan status</small></div>
                        </li>
                    </ol>
                </section>
                <aside class="master-create-aside-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Pilih divisi terlebih dahulu agar pilihan jabatan dan atasan sesuai dengan struktur kerja.</span>
                </aside>
            </aside>

            <form action="{{ route('master.pegawai.store') }}" method="POST">
                @csrf
                <section class="master-form-card">
                    <div class="master-form-title"><b>1</b>
                        <div>
                            <h2>Informasi Akun Pegawai</h2>
                            <p>Identitas dan kredensial login portal</p>
                        </div>
                    </div>
                    <div class="master-field"><label for="nama">Nama Lengkap <em>*</em></label><input type="text"
                            name="nama" id="nama" value="{{ old('nama') }}"
                            placeholder="Contoh: Budi Santoso, S.T." class="@error('nama') invalid @enderror">
                        @error('nama')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="master-field"><label for="nip">NIP</label>
                        <div class="input-icon nip-input"><i class="fa-solid fa-id-card"></i><input type="text"
                                name="nip" id="nip" value="{{ old('nip') }}" placeholder="Masukkan NIP pegawai"
                                class="@error('nip') invalid @enderror"></div>
                        @error('nip')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="master-field"><label for="email">Email Perusahaan / Akun <em>*</em></label>
                        <div class="input-icon"><i class="fa-regular fa-envelope"></i><input type="email" name="email"
                                id="email" value="{{ old('email') }}" placeholder="nama@perusahaan.co.id"
                                class="@error('email') invalid @enderror"></div><small class="field-help">Digunakan untuk
                            akses
                            login dan notifikasi kinerja resmi.</small>
                        @error('email')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-field"><label for="password">Password Awal <em>*</em></label>
                        <div class="input-icon password-input"><i class="fa-solid fa-lock"></i><input type="password"
                                name="password" id="password" placeholder="Minimal 6 karakter"
                                class="@error('password') invalid @enderror"><button type="button" id="togglePassword"><i
                                    class="fa-regular fa-eye"></i></button></div><small class="field-help">Minimal 6
                            karakter (pegawai dapat mengubahnya setelah masuk; admin dapat mengatur ulang melalui Edit
                            Pegawai).</small>
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-field"><label for="role">Peran Akun <em>*</em></label><select name="role"
                            id="role" class="@error('role') invalid @enderror">
                            <option value="pegawai" {{ old('role', 'pegawai') === 'pegawai' ? 'selected' : '' }}>Pegawai
                            </option>
                            <option value="atasan" {{ old('role') === 'atasan' ? 'selected' : '' }}>Atasan</option>
                            <option value="kepala_bagian" {{ old('role') === 'kepala_bagian' ? 'selected' : '' }}>Kepala
                                Bagian</option>
                            <option value="direktur" {{ old('role') === 'direktur' ? 'selected' : '' }}>Direktur</option>
                        </select>
                        @error('role')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                        <small class="field-help">Admin tidak dibuat dari formulir pegawai; akun Admin dikelola
                            terpisah.</small>
                    </div>
                </section>
                <section class="master-form-card">
                    <div class="master-form-title"><b>2</b>
                        <div>
                            <h2>Penempatan &amp; Hierarki Kerja</h2>
                            <p>Departemen dan garis pelaporan pimpinan</p>
                        </div>
                    </div>
                    <div class="master-field"><label for="divisi_filter">Divisi / Unit Kerja <em>*</em></label><select
                            id="divisi_filter">
                            <option value="">-- Pilih Divisi --</option>
                            @foreach ($divisis as $divisi)
                                <option value="{{ $divisi->id }}">{{ $divisi->nama_divisi }}</option>
                            @endforeach
                        </select>
                        <div class="master-info-note"><i class="fa-regular fa-circle-question"></i><span>Pilih divisi
                                terlebih
                                dahulu untuk menyaring daftar Jabatan dan Atasan di bawah.</span></div>
                    </div>
                    <div class="master-field"><label for="jabatan_id">Jabatan / Posisi <em>*</em></label><select
                            name="jabatan_id" id="jabatan_id" class="@error('jabatan_id') invalid @enderror">
                            <option value="">-- Pilih Jabatan --</option>
                            @foreach ($jabatans as $jabatan)
                                <option value="{{ $jabatan->id }}" data-divisi="{{ $jabatan->divisi_id }}"
                                    {{ old('jabatan_id') == $jabatan->id ? 'selected' : '' }}>{{ $jabatan->nama_jabatan }}
                                    ({{ $jabatan->divisi->nama_divisi }})
                                </option>
                            @endforeach
                        </select>
                        @error('jabatan_id')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-field">
                        <label>Lokasi Kantor untuk Absensi <em>*</em></label>
                        @php
                            $lokasiAbsensiDipilih = old(
                                'lokasi_absensi_kantor',
                                [\App\Models\Pegawai::LOKASI_KANTOR_KOLOM_UTAMA]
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
                        <small class="field-help">Pilih satu atau kedua lokasi yang diizinkan untuk absensi pegawai.</small>
                        @error('lokasi_absensi_kantor')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                        @error('lokasi_absensi_kantor.*')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-field"><label for="jenis_pegawai">Jenis Pegawai <em>*</em></label><select
                            name="jenis_pegawai" id="jenis_pegawai" class="@error('jenis_pegawai') invalid @enderror"
                            required>
                            <option value="">-- Pilih Jenis Pegawai --</option>
                            @foreach (\App\Models\Pegawai::JENIS_PEGAWAI as $nilai => $label)
                                <option value="{{ $nilai }}"
                                    {{ old('jenis_pegawai', 'pegawai') === $nilai ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('jenis_pegawai')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                        <small class="field-help">Operator memakai peran akun Pegawai dan menggunakan jadwal shift.</small>
                    </div>
                    <div class="master-field" id="operatorShiftField" @if (old('jenis_pegawai', 'pegawai') !== 'operator') hidden @endif>
                        <label for="shift_operator">Shift Operator <em>*</em></label>
                        <select name="shift_operator" id="shift_operator"
                            class="@error('shift_operator') invalid @enderror" @required(old('jenis_pegawai', 'pegawai') === 'operator')>
                            <option value="">-- Pilih Shift --</option>
                            @foreach (\App\Models\Pegawai::SHIFT_OPERATOR as $nomorShift => $labelShift)
                                <option value="{{ $nomorShift }}" @selected((string) old('shift_operator') === (string) $nomorShift)>
                                    {{ $labelShift }}
                                </option>
                            @endforeach
                        </select>
                        @error('shift_operator')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-field" id="operatorIpaField"
                        @if (old('jenis_pegawai', 'pegawai') !== 'operator') hidden @endif>
                        <label>Lokasi IPA Operator <em>*</em></label>
                        @php
                            $lokasiIpaDipilih = old('lokasi_ipa_diizinkan', []);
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
                        <small class="field-help">Pilih satu atau kedua IPA tempat operator dapat dijadwalkan.</small>
                        @error('lokasi_ipa_diizinkan')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                        @error('lokasi_ipa_diizinkan.*')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-field"><label for="atasan_id">Atasan Langsung <span>Wajib untuk Pegawai dan Atasan;
                                opsional untuk Kepala Bagian</span></label><select name="atasan_id" id="atasan_id"
                            class="@error('atasan_id') invalid @enderror">
                            <option value="">-- Pilih atasan sesuai role dan divisi --</option>
                            @foreach ($atasans as $atasan)
                                <option value="{{ $atasan->id }}"
                                    data-divisi="{{ $atasan->jabatan->divisi_id ?? '' }}"
                                    data-role="{{ $atasan->user->role ?? '' }}"
                                    {{ old('atasan_id') == $atasan->id ? 'selected' : '' }}>{{ $atasan->nama }}
                                    @if ($atasan->jabatan)
                                        ({{ $atasan->jabatan->nama_jabatan }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <small class="field-help italic">Pegawai memilih Atasan, Atasan memilih Kepala Bagian, dan Kepala
                            Bagian dapat ditugaskan kepada Direktur. Direktur tidak memiliki atasan langsung.</small>
                        @error('atasan_id')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                </section>
                <section class="master-form-card">
                    <div class="master-form-title"><b>3</b>
                        <div>
                            <h2>Status &amp; Periode Kerja</h2>
                            <p>TMT masuk dan keaktifan akun</p>
                        </div>
                    </div>
                    <div class="master-field master-field-full-width">
                        <label for="status_kepegawaian">Status Kepegawaian <em>*</em></label>
                        <select name="status_kepegawaian" id="status_kepegawaian"
                            class="@error('status_kepegawaian') invalid @enderror" required>
                            <option value="">-- Pilih Status Kepegawaian --</option>
                            <option value="tetap" {{ old('status_kepegawaian') === 'tetap' ? 'selected' : '' }}>Pegawai
                                Tetap</option>
                            <option value="kontrak" {{ old('status_kepegawaian') === 'kontrak' ? 'selected' : '' }}>
                                Pegawai Kontrak</option>
                        </select>
                        @error('status_kepegawaian')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="master-form-two">
                        <div class="master-field"><label for="tanggal_masuk">Tanggal Masuk <em>*</em></label><input
                                type="date" name="tanggal_masuk" id="tanggal_masuk"
                                value="{{ old('tanggal_masuk') }}" class="@error('tanggal_masuk') invalid @enderror">
                            @error('tanggal_masuk')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="master-field"><label for="status">Status Akun <em>*</em></label><select
                                name="status" id="status" class="@error('status') invalid @enderror">
                                <option value="aktif" {{ old('status', 'aktif') === 'aktif' ? 'selected' : '' }}>● Aktif
                                </option>
                                <option value="nonaktif" {{ old('status') === 'nonaktif' ? 'selected' : '' }}>● Nonaktif
                                </option>
                            </select>
                            @error('status')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                </section>
                <div class="master-form-actions"><button type="submit"><i class="fa-regular fa-floppy-disk"></i> Simpan
                    </button><a href="{{ route('master.pegawai.index') }}">Batal</a></div>
            </form>
        </div>
    </div>
@endsection



@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/pegawai/create.css') }}?v={{ filemtime(public_path('css/master/pegawai/create.css')) }}">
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
                const supervisorRole = role.value === 'pegawai' ? 'atasan' : role.value === 'atasan' ? 'kepala_bagian' :
                    role.value === 'kepala_bagian' ? 'direktur' : null;
                Array.from(jabatan.options).forEach(function(option) {
                    if (option.value) option.hidden = !!id && option.dataset.divisi !== id;
                });
                Array.from(atasan.options).forEach(function(option) {
                    const wrongDivision = supervisorRole !== 'direktur' && !!id && option.dataset.divisi !== id;
                    option.hidden = !!option.value && (!supervisorRole || wrongDivision || option.dataset
                        .role !== supervisorRole);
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
