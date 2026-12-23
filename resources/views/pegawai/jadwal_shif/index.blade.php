@extends('layouts.apps')

@section('title', 'Jadwal Shift Saya')

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/pegawai/jadwal-shift-saya.css') }}?v={{ file_exists(public_path('css/pegawai/jadwal-shift-saya.css')) ? filemtime(public_path('css/pegawai/jadwal-shift-saya.css')) : '1' }}">
@endpush

@section('content')
    <section class="operator-schedule-page">
        <header class="operator-schedule-heading">
            <div>
                <span class="operator-schedule-kicker"><i class="fa-solid fa-calendar-days"></i> JADWAL OPERATOR</span>
                <h1>Jadwal Shift Saya</h1>
                <p>Lihat jadwal bulanan yang telah diterbitkan untuk Anda.</p>
            </div>
            <div class="operator-schedule-period">
                <a href="{{ route('pegawai.jadwal-shift-saya.index', ['bulan' => $periode_sebelumnya->month, 'tahun' => $periode_sebelumnya->year]) }}"
                    aria-label="Bulan sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <strong>{{ $periode->locale('id')->translatedFormat('F Y') }}</strong>
                <a href="{{ route('pegawai.jadwal-shift-saya.index', ['bulan' => $periode_berikutnya->month, 'tahun' => $periode_berikutnya->year]) }}"
                    aria-label="Bulan berikutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
            </div>
        </header>

        <section class="operator-schedule-panel">
            <form method="GET" action="{{ route('pegawai.jadwal-shift-saya.index') }}" class="operator-schedule-filter">
                <label>
                    <span>Bulan</span>
                    <select name="bulan">
                        @foreach (range(1, 12) as $nomor_bulan)
                            <option value="{{ $nomor_bulan }}" @selected($bulan === $nomor_bulan)>
                                {{ \Carbon\Carbon::create(2026, $nomor_bulan, 1)->locale('id')->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Tahun</span>
                    <select name="tahun">
                        @foreach ($tahun_options as $tahun_option)
                            <option value="{{ $tahun_option }}" @selected($tahun === $tahun_option)>
                                {{ $tahun_option }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit"><i class="fa-solid fa-filter"></i> Tampilkan</button>
            </form>

            <div class="operator-schedule-profile">
                <div>
                    <span>Nama Operator</span>
                    <strong>{{ $pegawai->nama }}</strong>
                </div>
                <div>
                    <span>NIP</span>
                    <strong>{{ $pegawai->nip ?: '-' }}</strong>
                </div>
                <div>
                    <span>Jabatan</span>
                    <strong>{{ $pegawai->jabatan?->nama_jabatan ?? '-' }}</strong>
                </div>
                <div>
                    <span>Lokasi Penugasan</span>
                    <strong>{{ $lokasi_penugasan }}</strong>
                </div>
                <div>
                    <span>Status Jadwal</span>
                    <strong class="{{ $status_jadwal === 'Belum diterbitkan' ? 'is-unpublished' : 'is-published' }}">
                        {{ $status_jadwal }}
                    </strong>
                </div>
            </div>

            @if ($status_jadwal === 'Belum diterbitkan')
                <div class="operator-schedule-notice" role="status">
                    <i class="fa-solid fa-circle-info"></i>
                    Jadwal untuk {{ $periode->locale('id')->translatedFormat('F Y') }} belum diterbitkan.
                </div>
            @endif
        </section>


        <section class="operator-schedule-panel">
            <div class="operator-schedule-table-heading">
                <div>
                    <h2>Rincian jadwal bulanan</h2>
                    <p>{{ $periode->locale('id')->translatedFormat('F Y') }}</p>
                </div>
                <div class="operator-schedule-legend" aria-label="Keterangan warna shift">
                    <span><b class="shift-i">I</b> Shift I</span>
                    <span><b class="shift-ii">II</b> Shift II</span>
                    <span><b class="shift-iii">III</b> Shift III</span>
                    <span><b class="shift-l">L</b> Libur</span>
                </div>
            </div>

            <div class="operator-schedule-table-scroll">
                <table class="operator-schedule-table">
                    <thead>
                        <tr>
                            <th>Tanggal / Hari</th>
                            <th>Kode Shift</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Lokasi</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hari as $item)
                            @php
                                $kelasShift = $item['kode_shift']
                                    ? 'shift-' . strtolower($item['kode_shift'])
                                    : 'is-empty';
                            @endphp
                            <tr>
                                <td data-label="Tanggal">
                                    <strong>{{ $item['tanggal']->format('d') }}</strong>
                                    <span>{{ $item['tanggal']->locale('id')->translatedFormat('l') }}</span>
                                </td>
                                <td data-label="Kode Shift">
                                    @if ($item['kode_shift'])
                                        <span class="operator-shift-code {{ $kelasShift }}">{{ $item['kode_shift'] }}</span>
                                        @if ($item['kode_shift_2'])
                                            <span>+</span>
                                            <span class="operator-shift-code {{ 'shift-' . strtolower($item['kode_shift_2']) }}">
                                                {{ $item['kode_shift_2'] }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="operator-shift-code is-empty">-</span>
                                    @endif
                                </td>
                                <td data-label="Jam Masuk">
                                    {{ $item['jam_masuk'] ?? '-' }}
                                    @if ($item['jam_masuk_2'])<br><small>Shift 2: {{ $item['jam_masuk_2'] }}</small>@endif
                                </td>
                                <td data-label="Jam Pulang">
                                    @if ($item['jam_pulang'])
                                        {{ $item['jam_pulang'] }}@if ($item['melewati_tengah_malam'])
                                            <small>(+1 hari)</small>
                                        @endif
                                    @else
                                        -
                                    @endif
                                    @if ($item['jam_pulang_2'])
                                        <br><small>Shift 2: {{ $item['jam_pulang_2'] }}@if ($item['melewati_tengah_malam_2']) (+1 hari) @endif</small>
                                    @endif
                                </td>
                                <td data-label="Lokasi">{{ $item['lokasi'] ?? '-' }}</td>
                                <td data-label="Keterangan" class="operator-schedule-note">
                                    <div>
                                        @if ($item['is_pengganti'])
                                            <strong><i class="fa-solid fa-right-left"></i> Tugas pengganti</strong>
                                            <span>Untuk {{ $item['operator_asli'] ?? 'operator lain' }}</span>
                                            @if ($item['alasan_pengganti'])
                                                <span>{{ $item['alasan_pengganti'] }}</span>
                                            @endif
                                        @endif
                                        @if ($item['keterangan'])
                                            <span>{{ $item['keterangan'] }}</span>
                                        @endif
                                        @if (!$item['is_pengganti'] && !$item['keterangan'])
                                            -
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection
