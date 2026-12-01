
@extends('layouts.app')

@section('title', 'Profil Saya')

@push('styles')
    <link href="{{ asset('css/profile/index.css') }}?v={{ file_exists(public_path('css/profile/index.css')) ? filemtime(public_path('css/profile/index.css')) : '1' }}" rel="stylesheet">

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
    </style>
@endpush

@section('content')
    @php
        $roleLabel = match ($user->role) {
            'master' => 'Admin',
            'atasan' => 'Atasan',
            'kepala_bagian' => 'Kepala Bagian',
            'direktur' => 'Direktur',
            default => 'Pengguna',
        };

        $nama = $user->name ?: 'Pengguna';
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

        $masaKerja = $tanggalMasuk
            ? \Illuminate\Support\Carbon::parse($tanggalMasuk)
                ->locale('id')
                ->diffForHumans(
                    \Illuminate\Support\Carbon::now(),
                    \Carbon\CarbonInterface::DIFF_ABSOLUTE,
                    false,
                    3
                )
            : '-';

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

                <div class="account-profile-photo">
                    @if ($foto)
                        <img src="{{ $foto }}" alt="Foto profil {{ $nama }}">
                    @else
                        <span>{{ $inisial }}</span>
                    @endif
                </div>

                @if ($bolehUbahFoto)
                    <button
                        type="button"
                        class="account-profile-camera"
                        id="profilePhotoButton"
                        aria-label="Ubah foto profil"
                        title="Ubah foto profil"
                    >
                        <i class="fa-solid fa-camera"></i>
                    </button>
                @endif

            </div>

            <div class="account-profile-name-row">
                <h1>{{ $nama }}</h1>
                <span class="account-profile-role">{{ $roleLabel }}</span>
            </div>

            <h2>{{ $jabatan }}</h2>

            <p>{{ $divisi }} &bull; PDAM Tirta Pinang</p>

            <div class="account-profile-badges">

                <span class="account-profile-status">
                    <i class="fa-solid fa-circle"></i>
                    {{ ucfirst($status) }}
                </span>

                <span class="account-profile-meta">
                    NIP: {{ $nip ?: '-' }}
                </span>

                <span class="account-profile-meta">
                    Masa Kerja: {{ $masaKerja }}
                </span>

            </div>

        </section>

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

                    <span>Status Pegawai</span>

                    <strong class="{{ strtolower($status) === 'aktif' ? 'account-profile-active' : '' }}">
                        <i class="fa-solid fa-circle"></i>
                        {{ ucfirst($status) }}
                    </strong>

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
                        <p>Kelola identitas akun dan kata sandi Anda</p>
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

                <div class="account-profile-form-group">

                    <label for="profilePassword">
                        Password Baru
                    </label>

                    <div class="account-profile-input-wrap">

                        <input
                            type="password"
                            name="password"
                            id="profilePassword"
                            placeholder="Kosongkan jika tidak ingin mengubah"
                            autocomplete="new-password"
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
                        Konfirmasi Password Baru
                    </label>

                    <div class="account-profile-input-wrap">

                        <input
                            type="password"
                            name="password_confirmation"
                            id="profilePasswordConfirmation"
                            placeholder="Ketik ulang password baru..."
                            autocomplete="new-password"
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
                    Simpan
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
                        enctype="multipart/form-data"
                        class="account-profile-form account-signature-form"
                    >
                        @csrf

                        <div class="account-profile-form-group">

                            <label for="accountSignatureInput">
                                {{ $tandaTanganAktif ? 'Ganti Tanda Tangan' : 'Unggah Tanda Tangan' }}
                            </label>

                            <input
                                type="file"
                                name="gambar"
                                id="accountSignatureInput"
                                class="form-control"
                                accept="image/png,image/jpeg"
                                required
                            >

                            <small class="account-signature-help">
                                PNG atau JPEG, maksimal 5 MB.
                            </small>

                            @error('gambar')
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

        @if ($bolehUbahFoto)

            <form
                method="POST"
                action="{{ route('profile.photo.update') }}"
                enctype="multipart/form-data"
                id="profilePhotoForm"
                hidden
            >
                @csrf

                <input
                    type="file"
                    name="foto"
                    id="profilePhotoInput"
                    accept="image/jpeg,image/png,image/webp"
                >

            </form>

        @endif

        @error('foto')
            <div class="alert alert-danger mt-3">
                {{ $message }}
            </div>
        @enderror

    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const photoButton = document.getElementById('profilePhotoButton');
            const photoInput = document.getElementById('profilePhotoInput');
            const photoForm = document.getElementById('profilePhotoForm');

            photoButton?.addEventListener('click', function () {
                photoInput?.click();
            });

            photoInput?.addEventListener('change', function () {

                const file = this.files[0];

                if (!file) {
                    return;
                }

                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    alert('Foto harus JPG, PNG, atau WebP.');
                    this.value = '';
                    return;
                }

                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran foto maksimal 2 MB.');
                    this.value = '';
                    return;
                }

                photoForm?.requestSubmit();

            });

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

            const signatureInput = document.getElementById('accountSignatureInput');
            const signatureImage = document.getElementById('accountSignatureImage');
            const signatureEmpty = document.getElementById('accountSignatureEmpty');

            if (signatureInput && signatureImage && signatureEmpty) {

                const originalSignature = signatureImage.getAttribute('src');

                let signaturePreviewUrl = null;

                function resetSignaturePreview() {

                    if (signaturePreviewUrl) {
                        URL.revokeObjectURL(signaturePreviewUrl);
                        signaturePreviewUrl = null;
                    }

                    if (originalSignature) {
                        signatureImage.src = originalSignature;
                        signatureImage.hidden = false;
                        signatureEmpty.hidden = true;
                    } else {
                        signatureImage.removeAttribute('src');
                        signatureImage.hidden = true;
                        signatureEmpty.hidden = false;
                    }

                }

                signatureInput.addEventListener('change', function () {

                    resetSignaturePreview();

                    const file = this.files[0];

                    if (!file) {
                        return;
                    }

                    if (!['image/png', 'image/jpeg'].includes(file.type)) {
                        alert('Gunakan gambar PNG atau JPEG.');
                        this.value = '';
                        return;
                    }

                    if (file.size > 5 * 1024 * 1024) {
                        alert('Ukuran gambar maksimal 5 MB.');
                        this.value = '';
                        return;
                    }

                    signaturePreviewUrl = URL.createObjectURL(file);

                    signatureImage.src = signaturePreviewUrl;
                    signatureImage.hidden = false;
                    signatureEmpty.hidden = true;

                });

            }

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
