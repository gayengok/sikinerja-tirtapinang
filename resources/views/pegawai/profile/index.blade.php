@extends('layouts.apps')

@section('title', 'Profil Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pegawai/profile/index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pegawai/profile/avatar-autosave.css') }}">

    <style>
        .profile-signature-preview {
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

        .profile-signature-preview img {
            width: 100%;
            max-width: 240px;
            height: 100px;
            object-fit: contain;
        }

        .profile-signature-empty {
            color: #94a3b8;
            font-size: 13px;
            text-align: center;
        }

        .profile-signature-status {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
        }

        .profile-signature-status.active {
            color: #15803d;
        }

        .profile-signature-help {
            display: block;
            font-size: 11px;
            color: #64748b;
            margin: 6px 0 12px;
        }

        .profile-signature-history {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
        }

        .profile-signature-history summary {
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

        .profile-signature-history summary::-webkit-details-marker {
            display: none;
        }

        .profile-signature-history[open] summary .fa-chevron-down {
            transform: rotate(180deg);
        }

        .profile-signature-item {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 14px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .profile-signature-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .profile-signature-item img {
            width: 72px;
            height: 54px;
            padding: 4px;
            object-fit: contain;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .profile-signature-detail {
            flex: 1;
            min-width: 100px;
        }

        .profile-signature-detail strong {
            display: block;
            font-size: 13px;
        }

        .profile-signature-detail small {
            display: block;
            font-size: 11px;
            color: #64748b;
        }

        .profile-signature-action {
            padding: 7px 10px;
            border: 1px solid #bfdbfe;
            border-radius: 7px;
            background: #eff6ff;
            color: #0875ad;
            font-size: 11px;
            font-weight: 600;
        }

        .profile-signature-action.deactivate {
            background: #fff;
            border-color: #fecaca;
            color: #dc2626;
        }

        .profile-signature-form input[type="file"] {
            width: 100%;
            font-size: 12px;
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
        $namaPegawai = $pegawai->user->name ?? $pegawai->nama ?? 'Pegawai';
        $inisial = mb_strtoupper(mb_substr($namaPegawai, 0, 1));

        $masaKerja = '-';

        if ($pegawai->tanggal_masuk) {
            $masuk = \Carbon\Carbon::parse($pegawai->tanggal_masuk)->startOfDay();
            $sekarang = now()->startOfDay();

            if ($masuk->lessThanOrEqualTo($sekarang)) {
                $selisih = $masuk->diff($sekarang);

                $masaKerja = $selisih->y . ' tahun '
                    . $selisih->m . ' bulan '
                    . $selisih->d . ' hari';
            } else {
                $masaKerja = 'Belum mulai bekerja';
            }
        }

        $fotoProfil = $pegawai->foto_profil
            ? '/storage/' . ltrim($pegawai->foto_profil, '/')
            : null;
    @endphp

    <div class="pegawai-page profile-page">

        <section class="profile-hero">

            <div class="profile-avatar-wrapper">

                <div class="profile-avatar-circle">

                    <img
                        id="profile-photo-preview"
                        @if ($fotoProfil) src="{{ $fotoProfil }}" @endif
                        alt=""
                        class="profile-avatar-image"
                        @if (!$fotoProfil) hidden @endif
                    >

                    <span
                        id="profile-avatar-initial"
                        class="profile-avatar-initial"
                        @if ($fotoProfil) hidden @endif
                    >
                        {{ $inisial }}
                    </span>

                </div>

                <label
                    for="foto_profil"
                    class="profile-avatar-camera"
                    title="Ganti foto profil"
                >
                    <i class="fa-solid fa-camera"></i>
                </label>

                <input
                    type="file"
                    id="foto_profil"
                    name="foto_profil"
                    accept="image/jpeg,image/png,image/webp"
                    class="profile-photo-input"
                    aria-label="Pilih foto profil"
                >

            </div>

            <div
                id="profile-photo-status"
                class="profile-photo-status"
                role="status"
                aria-live="polite"
                hidden
            ></div>

            <h1>
                {{ $namaPegawai }}
                <small>Pegawai</small>
            </h1>

            <p>{{ $pegawai->jabatan->nama_jabatan ?? '-' }}</p>

            <span>
                {{ $pegawai->jabatan->divisi->nama_divisi ?? '-' }}
                • PDAM Tirta Pinang
            </span>

            <div class="profile-hero-meta">
                <b>
                    <i class="fa-solid fa-circle"></i>
                    {{ ucfirst($pegawai->status ?? 'aktif') }}
                </b>

                <b>
                    NIP: {{ $pegawai->nip ?: '-' }}
                </b>

                <b>
                    Masa Kerja: {{ $masaKerja }}
                </b>
            </div>

        </section>

        <section class="profile-card">

            <div class="profile-card-heading">
                <i class="fa-solid fa-building"></i>

                <strong>Informasi Kepegawaian</strong>

                <span>
                    <i class="fa-solid fa-circle-check"></i>
                    Data Terverifikasi
                </span>
            </div>

            <div class="profile-data-list">

                <div>
                    <label>Jabatan</label>
                    <strong>
                        {{ $pegawai->jabatan->nama_jabatan ?? '-' }}
                    </strong>
                </div>

                <div>
                    <label>Divisi / Unit</label>
                    <strong>
                        {{ $pegawai->jabatan->divisi->nama_divisi ?? '-' }}
                    </strong>
                </div>

                <div>
                    <label>Tanggal Masuk</label>
                    <strong>
                        {{ $pegawai->tanggal_masuk
                            ? \Carbon\Carbon::parse($pegawai->tanggal_masuk)->locale('id')->translatedFormat('d F Y')
                            : '-' }}
                    </strong>
                </div>

                <div>
                    <label>Status Pegawai</label>
                    <strong class="profile-active">
                        ● {{ ucfirst($pegawai->status ?? 'aktif') }}
                    </strong>
                </div>

                <div>
                    <label>Atasan Langsung</label>
                    <strong>
                        {{ $pegawai->atasan->nama ?? '-' }}
                    </strong>
                </div>

            </div>

            <div class="profile-info-note">
                <i class="fa-solid fa-circle-info"></i>
                Informasi kepegawaian di atas hanya dapat diubah oleh Master.
            </div>

        </section>

        <section class="profile-card">

            <div class="profile-card-heading">
                <i class="fa-solid fa-user"></i>

                <div>
                    <strong>Informasi Akun</strong>
                    <small>Kelola NIP, identitas akun, dan kata sandi Anda</small>
                </div>
            </div>

            <form
                action="{{ route('pegawai.profile.update') }}"
                method="POST"
                class="profile-form"
            >
                @csrf
                @method('PUT')

                <label for="nip">Nomor Induk Pegawai (NIP)</label>

                <div class="profile-input-wrap">
                    <input
                        type="text"
                        name="nip"
                        id="nip"
                        value="{{ old('nip', $pegawai->nip ?? '') }}"
                        placeholder="Masukkan NIP Anda"
                        maxlength="50"
                    >
                    <i class="fa-regular fa-id-card"></i>
                </div>

                @error('nip')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror

                <label for="name">Nama Lengkap</label>

                <div class="profile-input-wrap">
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $pegawai->user->name ?? '') }}"
                        required
                    >
                    <i class="fa-solid fa-pen"></i>
                </div>

                @error('name')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror

                <label for="email">Alamat Email</label>

                <div class="profile-input-wrap">
                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="{{ old('email', $pegawai->user->email ?? '') }}"
                        required
                    >
                    <i class="fa-solid fa-circle-check valid"></i>
                </div>

                @error('email')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror

                <label for="password">Password Baru</label>

                <div class="profile-input-wrap">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Kosongkan jika tidak ingin mengubah"
                    >
                    <i class="fa-regular fa-eye"></i>
                </div>

                @error('password')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror

                <label for="password_confirmation">
                    Konfirmasi Password Baru
                </label>

                <div class="profile-input-wrap">
                    <input
                        type="password"
                        name="password_confirmation"
                        id="password_confirmation"
                        placeholder="Ketik ulang password baru..."
                    >
                    <i class="fa-regular fa-eye-slash"></i>
                </div>

                <button type="submit">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan
                </button>

            </form>

        </section>

        <section class="profile-card" id="tanda-tangan">

            <div class="profile-card-heading">
                <i class="fa-solid fa-signature"></i>

                <div>
                    <strong>Tanda Tangan</strong>
                    <small>Digunakan untuk dokumen cuti</small>
                </div>
            </div>

            <div class="profile-signature-preview">
                <img
                    id="profile-signature-image"
                    src="{{ $tandaTanganAktif ? route('tanda-tangan.gambar', $tandaTanganAktif->id) : '' }}"
                    alt="Tanda tangan saya"
                    @if (!$tandaTanganAktif) hidden @endif
                >

                <span
                    class="profile-signature-empty"
                    id="profile-signature-empty"
                    @if ($tandaTanganAktif) hidden @endif
                >
                    Belum ada tanda tangan aktif
                </span>
            </div>

            <div class="profile-signature-status {{ $tandaTanganAktif ? 'active' : '' }} mb-3">
                <i class="fa-solid fa-circle"></i>
                {{ $tandaTanganAktif ? 'Tanda tangan aktif' : 'Belum aktif' }}
            </div>

            <form
                action="{{ route('tanda-tangan.store') }}"
                method="POST"
                class="profile-form profile-signature-form"
            >
                @csrf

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

                <small class="profile-signature-help">
                    Gambar tanda tangan menggunakan mouse, touchpad, atau layar sentuh.
                </small>

                @error('tanda_tangan')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror

                <button type="submit">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Tanda Tangan
                </button>
            </form>

            <details class="profile-signature-history">

                <summary>
                    <span>
                        <i class="fa-solid fa-clock-rotate-left me-1"></i>
                        Riwayat Tanda Tangan
                    </span>

                    <i class="fa-solid fa-chevron-down"></i>
                </summary>

                @forelse ($riwayat as $ttd)
                    <div class="profile-signature-item">

                        <img
                            src="{{ route('tanda-tangan.gambar', $ttd->id) }}"
                            alt="Tanda tangan versi {{ $ttd->versi }}"
                            loading="lazy"
                        >

                        <div class="profile-signature-detail">
                            <strong>Versi {{ $ttd->versi }}</strong>

                            <small>
                                {{ $ttd->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                            </small>

                            <span class="profile-signature-status {{ $ttd->is_active ? 'active' : '' }}">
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
                                class="profile-signature-action {{ $ttd->is_active ? 'deactivate' : '' }}"
                            >
                                {{ $ttd->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>

                    </div>
                @empty
                    <p class="profile-signature-help mt-3 mb-0">
                        Belum ada riwayat tanda tangan.
                    </p>
                @endforelse

            </details>

        </section>

        @include('components.web-push-settings')

    </div>
@endsection

@push('scripts')
<script src="{{ asset('js/signature-pad.js') }}" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('foto_profil');
    const preview = document.getElementById('profile-photo-preview');
    const initial = document.getElementById('profile-avatar-initial');
    const status = document.getElementById('profile-photo-status');
    const camera = document.querySelector('.profile-avatar-camera');

    if (!input || !preview || !status) return;

    let pendingPhotoUrl = null;

    function showStatus(message, type = 'success') {
        status.textContent = message;
        status.hidden = false;

        status.classList.remove(
            'is-success',
            'is-error',
            'is-loading'
        );

        status.classList.add('is-' + type);
    }

    function setLoading(loading) {
        input.disabled = loading;

        if (camera) {
            camera.classList.toggle('is-loading', loading);
        }
    }

    input.addEventListener('change', async function () {

        const file = input.files && input.files[0];

        if (!file) return;

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {
            showStatus(
                'Foto harus JPG, PNG, atau WebP.',
                'error'
            );

            input.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            showStatus(
                'Ukuran foto maksimal 2 MB.',
                'error'
            );

            input.value = '';
            return;
        }

        const formData = new FormData();
        formData.append('foto_profil', file);
        formData.append('_method', 'PUT');

        setLoading(true);
        showStatus('Sedang mengunggah foto...', 'loading');

        try {
            const response = await fetch(
                @json(route('pegawai.profile.foto')),
                {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'Accept': 'application/json',
                    },
                    body: formData,
                    credentials: 'same-origin',
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Upload foto gagal.'
                );
            }

            const separator = result.foto_url.includes('?')
                ? '&'
                : '?';

            const photoUrl = result.foto_url
                + separator
                + 'v='
                + Date.now();

            pendingPhotoUrl = photoUrl;
            showStatus('Foto tersimpan. Memuat gambar...', 'loading');
            preview.src = photoUrl;
            document.querySelectorAll('[data-account-avatar-image]').forEach(function (avatar) {
                avatar.src = photoUrl;
            });

        } catch (error) {
            showStatus(
                error.message || 'Terjadi kesalahan saat upload.',
                'error'
            );
        } finally {
            setLoading(false);
            input.value = '';
        }

    });

    function photoLoaded() {
        if (!preview.getAttribute('src') || !preview.naturalWidth) return;
        preview.hidden = false;
        if (initial) initial.hidden = true;

        if (pendingPhotoUrl && preview.getAttribute('src') === pendingPhotoUrl) {
            pendingPhotoUrl = null;
            showStatus('Foto profil berhasil disimpan.', 'success');
        }
    }

    function photoFailed() {
        if (!preview.getAttribute('src')) return;
        preview.hidden = true;
        if (initial) initial.hidden = false;
        pendingPhotoUrl = null;

        showStatus(
            'Foto profil tidak dapat dimuat. Coba muat ulang halaman atau hubungi admin.',
            'error'
        );
    }

    preview.addEventListener('load', photoLoaded);
    preview.addEventListener('error', photoFailed);

    if (preview.getAttribute('src') && preview.complete) {
        if (preview.naturalWidth) photoLoaded();
        else photoFailed();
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
