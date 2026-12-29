
@extends('layouts.app')

@section('title', 'Profil Saya')

@push('styles')
    <link href="{{ asset('css/profile/index.css') }}?v={{ file_exists(public_path('css/profile/index.css')) ? md5_file(public_path('css/profile/index.css')) : '1' }}" rel="stylesheet">

    <style>
        .account-signature-content {
            width: 100%;
            max-width: none;
        }

        .account-signature-preview {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 120px;
            padding: 12px;
            margin: 16px 0;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #f8fafc;
        }

        .account-signature-preview img {
            width: 100%;
            max-width: 240px;
            height: 100px;
            object-fit: contain;
        }

        .account-signature-preview [hidden] {
            display: none;
        }

        .account-signature-empty {
            color: #94a3b8;
            font-size: 13px;
            text-align: center;
        }

        .account-signature-status {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
        }

        .account-signature-status.active {
            color: #15803d;
        }

        .account-signature-content input[type="file"] {
            width: 100%;
            font-size: 12px;
        }

        .account-signature-help {
            display: block;
            font-size: 11px;
            color: #64748b;
            margin: 6px 0 12px;
        }

        .account-signature-form {
            margin-top: 16px;
        }

        .account-signature-form .account-profile-form-group {
            margin-bottom: 12px;
        }

        .account-signature-history {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
        }

        .account-signature-history summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            list-style: none;
        }

        .account-signature-history summary::-webkit-details-marker {
            display: none;
        }

        .account-signature-history[open] summary .fa-chevron-down {
            transform: rotate(180deg);
        }

        .account-signature-item {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 14px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .account-signature-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .account-signature-item img {
            width: 72px;
            height: 54px;
            padding: 4px;
            object-fit: contain;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .account-signature-detail {
            flex: 1;
            min-width: 100px;
        }

        .account-signature-detail strong {
            display: block;
            font-size: 13px;
        }

        .account-signature-detail small {
            display: block;
            font-size: 11px;
            color: #64748b;
        }

        .account-signature-action {
            padding: 7px 10px;
            border: 1px solid #bfdbfe;
            border-radius: 7px;
            background: #eff6ff;
            color: #0875ad;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .account-signature-action.deactivate {
            background: #fff;
            border-color: #fecaca;
            color: #dc2626;
        }

        @media (max-width: 576px) {
            .account-signature-item form {
                width: 100%;
            }

            .account-signature-action {
                width: 100%;
            }
        }
        .signature-pad-box {
            position: relative;
            width: 100%;
            max-width: 600px;
            margin: 12px auto;
        }

        .signature-pad-box canvas {
            display: block;
            width: 100%;
            height: auto;
            aspect-ratio: 5 / 2;
            box-sizing: border-box;
            touch-action: none;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
        }

        .signature-pad-box button[data-signature-clear] {
            position: absolute;
            top: 10px;
            right: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            min-height: 0;
            margin: 0;
            padding: 0;
            border: 1px solid #fecaca;
            border-radius: 8px;
            background: #fef2f2;
            color: #dc2626;
            font-size: 15px;
            box-shadow: none;
            cursor: pointer;
        }

        .signature-pad-box button[data-signature-clear]:hover {
            background: #fee2e2;
            color: #b91c1c;
        }

    </style>
@endpush

@section('content')
    @php
        $roleLabel = match ($user->role) {
            'master' => 'Admin',
            'atasan' => 'Kepala Seksi',
            'kepala_bagian' => 'Kepala Bagian',
            'direktur' => 'Direktur',
            default => 'Pengguna',
        };

        $nama = $pegawai?->nama ?: $user->name ?: 'Pengguna';
        $inisial = mb_strtoupper(mb_substr($nama, 0, 1));

        $jabatan = data_get($pegawai, 'jabatan.nama_jabatan')
            ?? data_get($pegawai, 'nama_jabatan')
            ?? $roleLabel;

        $divisi = data_get($pegawai, 'jabatan.divisi.nama_divisi')
            ?? data_get($pegawai, 'divisi.nama_divisi')
            ?? data_get($pegawai, 'nama_divisi')
            ?? 'Belum tersedia';

        $nip = data_get($pegawai, 'nip');

        $tanggalMasuk = data_get($pegawai, 'tanggal_masuk');

        $tanggalMasukFormat = $tanggalMasuk
            ? \Illuminate\Support\Carbon::parse($tanggalMasuk)
                ->locale('id')
                ->translatedFormat('d F Y')
            : '-';

        $masaKerja = $pegawai?->masaKerjaLabel() ?? '-';

        $status = data_get($pegawai, 'status') ?? 'Aktif';

        $atasan = data_get($pegawai, 'atasan.nama')
            ?? data_get($pegawai, 'atasan.name')
            ?? 'Belum tersedia';

        $bolehUbahFoto = $pegawai
            || \Illuminate\Support\Facades\Schema::hasColumn(
                $user->getTable(),
                'foto'
            );
    @endphp

    <div class="account-profile">

        <section class="account-profile-hero">

            <div class="account-profile-photo-wrap">

                <x-person-avatar :pegawai="$pegawai" :user="$user" :initial="$inisial" avatar-class="account-profile-photo" :account="true" />

                @if ($bolehUbahFoto)
                    <button
                        type="button"
                        class="account-profile-camera"
                        data-photo-open
                        aria-label="Ubah foto profil"
                        title="Ubah foto profil"
                    >
                        <i class="fa-solid fa-camera"></i>
                    </button>
                @endif

            </div>

            <div class="account-profile-name-row"><h1>{{ $nama }}</h1></div>
            <h2 class="profile-position">
                {{ $jabatan }}
                @if(in_array($pegawai?->status_kepegawaian, ['tetap', 'kontrak'], true))
                    <small class="profile-employment-badge">{{ $pegawai->status_kepegawaian === 'tetap' ? 'Pegawai' : 'Kontrak' }}</small>
                @endif
            </h2>
            <p>{{ $divisi }} &bull; PDAM Tirta Pinang</p>
            <p class="profile-nip">NIP: {{ $nip ?: '-' }}</p>

            <div class="account-profile-badges">

                <span class="account-profile-status {{ strtolower($status) === 'aktif' ? '' : 'is-inactive' }}">
                    <i class="fa-solid fa-circle"></i>
                    {{ ucfirst($status) }}
                </span>

                <span class="account-profile-meta">
                    Masa Kerja: {{ $masaKerja }}
                </span>

            </div>

        </section>
        @if($bolehUbahFoto)
            <x-profile-photo-editor :url="route('profile.photo.update', [], false)" field="foto" />
        @endif

        <section class="account-profile-card">

            <div class="account-profile-card-heading">

                <div class="account-profile-card-heading-left">

                    <span class="account-profile-heading-icon">
                        <i class="fa-solid fa-building"></i>
                    </span>

                    <div>
                        <h3>Informasi Kepegawaian</h3>
                    </div>

                </div>

                <span class="account-profile-verified">
                    <i class="fa-solid fa-circle-check"></i>
                    Data Kepegawaian
                </span>

            </div>

            <div class="account-profile-details">

                <div class="account-profile-detail">
                    <span>Jabatan</span>
                    <strong>{{ $jabatan }}</strong>
                </div>

                <div class="account-profile-detail">
                    <span>Divisi / Unit</span>
                    <strong>{{ $divisi }}</strong>
                </div>

                <div class="account-profile-detail">
                    <span>Tanggal Masuk</span>
                    <strong>{{ $tanggalMasukFormat }}</strong>
                </div>

                <div class="account-profile-detail">

                    <span>Status Akun</span>

                    <strong class="{{ strtolower($status) === 'aktif' ? 'account-profile-active' : '' }}">
                        <i class="fa-solid fa-circle"></i>
                        {{ ucfirst($status) }}
                    </strong>

                </div>

                <div class="account-profile-detail">
                    <span>Tipe Kerja</span>
                    <strong>{{ $pegawai?->workTypeLabel() ?? '-' }}</strong>
                </div>
                <div class="account-profile-detail">
                    <span>Jenis Pegawai</span>
                    <strong>{{ $pegawai?->employmentLabel() ?? '-' }}</strong>
                </div>
                <div class="account-profile-detail">
                    <span>Atasan Langsung</span>
                    <strong>{{ $atasan }}</strong>
                </div>

            </div>

            <div class="account-profile-notice">
                <i class="fa-solid fa-circle-info"></i>

                <span>
                    Informasi kepegawaian di atas hanya dapat diubah oleh Master.
                </span>
            </div>

        </section>

        <section class="account-profile-card">

            <div class="account-profile-card-heading">

                <div class="account-profile-card-heading-left">

                    <span class="account-profile-heading-icon">
                        <i class="fa-solid fa-user"></i>
                    </span>

                    <div>
                        <h3>Informasi Akun</h3>
                        <p>Kelola identitas dan biodata diri Anda</p>
                    </div>

                </div>

            </div>

            <form
                method="POST"
                action="{{ route('profile.update') }}"
                class="account-profile-form"
            >
                @csrf
                @method('PUT')

                @if ($pegawai)

                    <div class="account-profile-form-group">

                        <label for="profileNip">
                            Nomor Induk Pegawai (NIP)
                        </label>

                        <div class="account-profile-input-wrap">

                            <input
                                type="text"
                                name="nip"
                                id="profileNip"
                                value="{{ old('nip', $nip) }}"
                                placeholder="Masukkan NIP"
                                maxlength="50"
                                autocomplete="off"
                            >

                            <i class="fa-solid fa-pencil"></i>

                        </div>

                        @error('nip')
                            <small class="account-profile-error">
                                {{ $message }}
                            </small>
                        @enderror

                    </div>

                @endif

                <div class="account-profile-form-group">

                    <label for="profileName">
                        Nama Lengkap
                    </label>

                    <div class="account-profile-input-wrap">

                        <input
                            type="text"
                            name="name"
                            id="profileName"
                            value="{{ old('name', $user->name) }}"
                            maxlength="255"
                            autocomplete="name"
                            required
                        >

                        <i class="fa-solid fa-pencil"></i>

                    </div>

                    @error('name')
                        <small class="account-profile-error">
                            {{ $message }}
                        </small>
                    @enderror

                </div>

                @if ($pegawai)
                    <div class="account-profile-form-group">
                        <label for="profileBirthday">Tanggal Lahir</label>
                        <div class="account-profile-input-wrap">
                            <input type="date" class="profile-birthday-input" name="tanggal_lahir" id="profileBirthday"
                                value="{{ old('tanggal_lahir', $pegawai->tanggal_lahir?->format('Y-m-d')) }}"
                                max="{{ now()->toDateString() }}" autocomplete="bday">
                        </div>
                        @error('tanggal_lahir')
                            <small class="account-profile-error">{{ $message }}</small>
                        @enderror
                    </div>
                @endif

                <div class="account-profile-form-group">

                    <label for="profileEmail">
                        Alamat Email
                    </label>

                    <div class="account-profile-input-wrap">

                        <input
                            type="email"
                            name="email"
                            id="profileEmail"
                            value="{{ old('email', $user->email) }}"
                            maxlength="255"
                            autocomplete="email"
                            required
                        >

                        <i class="fa-solid fa-circle-check account-profile-valid-icon"></i>

                    </div>

                    @error('email')
                        <small class="account-profile-error">
                            {{ $message }}
                        </small>
                    @enderror

                </div>

                <button type="submit" class="account-profile-save">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Biodata
                </button>
            </form>
        </section>

        <section class="account-profile-card">
            <div class="account-profile-card-heading">
                <div class="account-profile-card-heading-left">
                    <span class="account-profile-heading-icon"><i class="fa-solid fa-lock"></i></span>
                    <div>
                        <h3>Keamanan Akun</h3>
                        <p>Ubah kata sandi untuk melindungi akun Anda</p>
                    </div>
                </div>
            </div>
            <form method="POST" action="{{ route('profile.update') }}" class="account-profile-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="profile_section" value="password">

                <div class="account-profile-form-group">

                    <label for="profilePassword">
                        Kata Sandi Baru
                    </label>

                    <div class="account-profile-input-wrap">

                        <input
                            type="password"
                            name="password"
                            id="profilePassword"
                            placeholder="Masukkan kata sandi baru"
                            autocomplete="new-password" required
                        >

                        <button
                            type="button"
                            class="account-profile-password-toggle"
                            data-password-target="profilePassword"
                            aria-label="Tampilkan password"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>

                    </div>

                    @error('password')
                        <small class="account-profile-error">
                            {{ $message }}
                        </small>
                    @enderror

                </div>

                <div class="account-profile-form-group">

                    <label for="profilePasswordConfirmation">
                        Konfirmasi Kata Sandi Baru
                    </label>

                    <div class="account-profile-input-wrap">

                        <input
                            type="password"
                            name="password_confirmation"
                            id="profilePasswordConfirmation"
                            placeholder="Ketik ulang kata sandi baru"
                            autocomplete="new-password" required
                        >

                        <button
                            type="button"
                            class="account-profile-password-toggle"
                            data-password-target="profilePasswordConfirmation"
                            aria-label="Tampilkan konfirmasi password"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>

                    </div>

                </div>

                <button type="submit" class="account-profile-save">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Kata Sandi
                </button>

            </form>

        </section>

        @if ($bolehKelolaTandaTangan)

            <section class="account-profile-card" id="tanda-tangan">

                <div class="account-profile-card-heading">

                    <div class="account-profile-card-heading-left">

                        <span class="account-profile-heading-icon">
                            <i class="fa-solid fa-signature"></i>
                        </span>

                        <div>
                            <h3>Tanda Tangan</h3>
                            <p>Digunakan untuk dokumen cuti</p>
                        </div>

                    </div>

                </div>

                <div class="account-signature-content">

                    <div class="account-signature-preview">

                        <img
                            id="accountSignatureImage"
                            @if ($tandaTanganAktif)
                                src="{{ route('tanda-tangan.gambar', $tandaTanganAktif->id) }}"
                            @else
                                hidden
                            @endif
                            alt="Tanda tangan saya"
                        >

                        <span
                            id="accountSignatureEmpty"
                            class="account-signature-empty"
                            @if ($tandaTanganAktif) hidden @endif
                        >
                            Belum ada tanda tangan aktif
                        </span>

                    </div>

                    <div class="account-signature-status {{ $tandaTanganAktif ? 'active' : '' }} mb-3">

                        <i class="fa-solid fa-circle"></i>

                        {{ $tandaTanganAktif ? 'Tanda tangan aktif' : 'Belum aktif' }}

                    </div>

                    <form
                        method="POST"
                        action="{{ route('tanda-tangan.store') }}"
                        class="account-profile-form account-signature-form"
                    >
                        @csrf

                        <div class="account-profile-form-group">

                            <label for="signatureCanvas">
                                {{ $tandaTanganAktif ? 'Ganti Tanda Tangan' : 'Buat Tanda Tangan' }}
                            </label>

                            <div class="signature-pad-box">

                                <canvas id="signatureCanvas" data-signature-pad width="900" height="360" aria-label="Area menggambar tanda tangan"></canvas>

                                <button type="button" data-signature-clear title="Reset tanda tangan" aria-label="Reset tanda tangan">

                                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>

                                </button>

                            </div>

                            <input type="hidden" name="tanda_tangan">

                            <small class="account-signature-help">
                                Gambar tanda tangan menggunakan mouse, touchpad, atau layar sentuh.
                            </small>

                            @error('tanda_tangan')
                                <small class="account-profile-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        <button type="submit" class="account-profile-save">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Simpan Tanda Tangan
                        </button>

                    </form>

                    <details class="account-signature-history">

                        <summary>

                            <span>
                                <i class="fa-solid fa-clock-rotate-left me-1"></i>
                                Riwayat Tanda Tangan
                            </span>

                            <i class="fa-solid fa-chevron-down"></i>

                        </summary>

                        @forelse ($riwayat as $ttd)

                            <div class="account-signature-item">

                                <img
                                    src="{{ route('tanda-tangan.gambar', $ttd->id) }}"
                                    alt="Tanda tangan versi {{ $ttd->versi }}"
                                    loading="lazy"
                                >

                                <div class="account-signature-detail">

                                    <strong>
                                        Versi {{ $ttd->versi }}
                                    </strong>

                                    <small>
                                        {{ $ttd->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </small>

                                    <span class="account-signature-status {{ $ttd->is_active ? 'active' : '' }}">
                                        {{ $ttd->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>

                                </div>

                                <form
                                    method="POST"
                                    action="{{ route('tanda-tangan.status', $ttd->id) }}"
                                    data-signature-confirm="{{ $ttd->is_active ? 'Nonaktifkan tanda tangan ini?' : 'Aktifkan tanda tangan ini?' }}"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <input
                                        type="hidden"
                                        name="aktif"
                                        value="{{ $ttd->is_active ? 0 : 1 }}"
                                    >

                                    <button
                                        type="submit"
                                        class="account-signature-action {{ $ttd->is_active ? 'deactivate' : '' }}"
                                    >
                                        {{ $ttd->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>

                                </form>

                            </div>

                        @empty

                            <p class="account-signature-help mt-3 mb-0">
                                Belum ada riwayat tanda tangan.
                            </p>

                        @endforelse

                    </details>

                </div>

            </section>

        @endif

        @include('components.web-push-settings')

    </div>
@endsection

@push('scripts')
<script src="{{ asset('js/signature-pad.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            document.querySelectorAll('.account-profile-password-toggle').forEach(function (button) {

                button.addEventListener('click', function () {

                    const input = document.getElementById(this.dataset.passwordTarget);

                    if (!input) {
                        return;
                    }

                    const visible = input.type === 'password';

                    input.type = visible ? 'text' : 'password';

                    const icon = this.querySelector('i');

                    icon?.classList.toggle('fa-eye', !visible);
                    icon?.classList.toggle('fa-eye-slash', visible);

                    this.setAttribute(
                        'aria-label',
                        visible ? 'Sembunyikan password' : 'Tampilkan password'
                    );

                });

            });


            document.querySelectorAll('[data-signature-confirm]').forEach(function (form) {

                form.addEventListener('submit', function (event) {

                    if (!window.confirm(form.dataset.signatureConfirm)) {
                        event.preventDefault();
                    }

                });

            });

        });
    </script>
@endpush
