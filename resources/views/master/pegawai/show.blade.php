@extends('layouts.app')

@section('title', 'Detail Pegawai')

@section('content')
    @php
        $role = $pegawai->user->role ?? 'pegawai';
        $isManager = in_array($role, ['atasan', 'kepala_bagian', 'direktur'], true);
        $roleLabel = match ($role) { 'direktur' => 'Direktur', 'kepala_bagian' => 'Kepala Bagian', 'atasan' => 'Atasan', default => 'Pegawai' };
        $initials = collect(explode(' ', trim($pegawai->nama)))
            ->filter()
            ->map(fn($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('');
        $tanggalMasuk = $pegawai->tanggal_masuk ? \Carbon\Carbon::parse($pegawai->tanggal_masuk) : null;
    @endphp
    <div class="master-pegawai-show">


        <header class="master-show-heading">
            <div>
                <nav class="master-show-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('master.dashboard') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="{{ route('master.pegawai.index') }}">Data Pegawai</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Detail Pegawai</span>
                </nav>
                <h1>
                    <i class="fa-solid fa-user"></i>
                    Detail Pegawai
                </h1>
                <p>Informasi lengkap akun, posisi, dan struktur kerja pegawai.</p>
            </div>
        </header>

        <section class="master-profile-card">
            <div class="master-profile-accent"></div>
            <div class="master-profile-main">
                <div class="master-profile-avatar">{{ $initials ?: 'PG' }}<span
                        class="{{ $pegawai->status === 'aktif' ? 'online' : 'offline' }}"></span></div>
                <div class="master-profile-heading">
                    <h2>{{ $pegawai->nama }}</h2>
                    <p>{{ $pegawai->jabatan->nama_jabatan ?? 'Jabatan belum diatur' }}</p>
                    <div class="master-profile-badges"><span class="role {{ $isManager ? 'atasan' : 'pegawai' }}"><i
                                class="fa-solid fa-circle"></i> Role: {{ $roleLabel }}</span><span
                            class="status {{ $pegawai->status === 'aktif' ? 'aktif' : 'nonaktif' }}"><i
                                class="fa-solid fa-circle"></i> {{ ucfirst($pegawai->status ?? 'nonaktif') }}</span></div>
                </div>
            </div>
            <div class="master-profile-contact">
                <div><span class="contact-icon email"><i class="fa-regular fa-envelope"></i></span>
                    <div><small>Email Akun</small><strong>{{ $pegawai->user->email ?? '-' }}</strong></div><button
                        type="button" class="copy-email" data-email="{{ $pegawai->user->email ?? '' }}">Salin</button>
                </div>
                <div><span class="contact-icon calendar"><i class="fa-regular fa-calendar"></i></span>
                    <div><small>Tanggal
                            Bergabung</small><strong>{{ $tanggalMasuk ? $tanggalMasuk->translatedFormat('d F Y') : '-' }}</strong>
                    </div>
                    @if ($tanggalMasuk)
                        <em>{{ $tanggalMasuk->diffForHumans(null, true) }}</em>
                    @endif
                </div>
            </div>
        </section>

        <div class="master-show-panels">
            <section class="master-show-card">
                <div class="master-section-title"><span class="section-icon blue"><i
                            class="fa-solid fa-building"></i></span>
                    <h2>Informasi Kepegawaian</h2><span class="section-tag">Struktur Organisasi</span>
                </div>
                <div class="master-detail-rows">
                    <div><span>Nama Lengkap</span><strong>{{ $pegawai->nama }}</strong></div>
                    <div><span>Divisi / Unit</span><strong
                            class="highlight">{{ $pegawai->jabatan->divisi->nama_divisi ?? '-' }}</strong></div>
                    <div><span>Jabatan</span><strong>{{ $pegawai->jabatan->nama_jabatan ?? '-' }}</strong></div>
                    <div><span>Jenis Pegawai</span><strong>{{ \App\Models\Pegawai::JENIS_PEGAWAI[$pegawai->jenis_pegawai ?? 'pegawai'] ?? 'Pegawai' }}</strong></div>
                    @if (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator')
                        <div><span>Shift Operator</span><strong>{{ \App\Models\Pegawai::SHIFT_OPERATOR[$pegawai->shift_operator] ?? 'Belum ditetapkan' }}</strong></div>
                        <div><span>Lokasi IPA Diizinkan</span><strong>{{ collect($pegawai->lokasiIpaDiperbolehkan())->map(fn ($id) => \App\Models\Pegawai::LOKASI_IPA[$id] ?? $id)->implode(', ') ?: '-' }}</strong></div>
                    @endif
                    <div><span>Lokasi Kantor Utama</span><strong>{{ \App\Models\Pegawai::LOKASI_KANTOR[$pegawai->lokasi_kantor] ?? '-' }}</strong></div>
                    <div><span>Lokasi Absensi Diizinkan</span><strong>{{ collect($pegawai->lokasiAbsensiDiperbolehkan())->map(fn ($id) => \App\Models\Pegawai::LOKASI_KANTOR[$id] ?? $id)->implode(', ') ?: '-' }}</strong></div>
                    <div><span>Atasan Langsung</span><strong class="muted"><i class="fa-solid fa-circle"></i>
                            {{ $pegawai->atasan->nama ?? '- (Direksi / Pimpinan Utama)' }}</strong></div>
                </div>
            </section>

            <section class="master-show-card master-subordinates">
                <div class="master-section-title"><span class="section-icon green"><i class="fa-solid fa-users"></i></span>
                    <h2>Bawahan Langsung</h2><span class="section-count">{{ $pegawai->bawahans->count() }} Orang</span>
                </div>
                <p class="master-section-description">Daftar pegawai dan atasan yang melapor langsung kepada pegawai ini.</p>
                <div class="master-subordinate-list">
                    @forelse($pegawai->bawahans as $bawahan)
                        <div class="master-subordinate-item"><span
                                class="subordinate-avatar">{{ collect(explode(' ', trim($bawahan->nama)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}</span>
                            <div>
                                <strong>{{ $bawahan->nama }}</strong><span>{{ $bawahan->jabatan->nama_jabatan ?? 'Pelaksana' }}</span><small
                                    class="{{ $bawahan->status === 'aktif' ? 'active' : '' }}">{{ ucfirst($bawahan->status ?? 'nonaktif') }}</small>
                            </div><i class="fa-solid fa-chevron-right"></i>
                    </div>@empty<div class="master-no-subordinate"><i class="fa-regular fa-folder-open"></i><span>Tidak
                                memiliki bawahan langsung.</span></div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="master-show-bottom-action">
            <a href="{{ route('master.pegawai.index') }}">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/pegawai/show.css') }}?v={{ filemtime(public_path('css/master/pegawai/show.css')) }}">
@endpush
