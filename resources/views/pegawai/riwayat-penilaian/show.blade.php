@extends('layouts.app')
@section('title', 'Detail Penilaian')
@section('content')
    @php
        $predicateClass = match ($hasil->predikat) {
            'Istimewa', 'Sangat Baik' => 'assessment-excellent',
            'Baik' => 'assessment-good',
            'Cukup' => 'assessment-fair',
            'Kurang' => 'assessment-poor',
            default => 'assessment-neutral',
        };
        $status = $hasil->periode?->status === 'final' ? 'Final' : 'Sementara';
        $score = (float) ($hasil->nilai_akhir ?? 0);
        $hasAllowanceBreakdown = $hasil->tunjangan_kpi !== null && $hasil->tunjangan_disiplin !== null;
        $scoreMaxDisplay = $hasAllowanceBreakdown ? 110 : 100;
        $nilaiPotongan = (float) ($hasil->potongan_disiplin_nominal ?? 0);
    @endphp
    <div class="pegawai-page history-detail-page">
        <div class="history-detail-heading">
            <div class="assessment-breadcrumb">Dashboard <span>/</span> <a
                    href="{{ route(($routePrefix ?? 'pegawai') . '.riwayat-penilaian.index') }}">Riwayat Penilaian</a> <span>/</span>
                <strong>Detail</strong></div>
            <h1>Detail Penilaian</h1>
            <p>Rincian hasil evaluasi kinerja dan tunjangan Anda.</p>
        </div>
        <section class="history-profile-card">
            <div class="history-profile-main"><span
                    class="history-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                <div>
                    <h2>{{ auth()->user()->name }}</h2>
                    <p>NIP: {{ auth()->user()->pegawai->nip ?? '-' }}</p>
                </div><b>{{ $status }}</b>
            </div>
            <div class="history-profile-lines">
                <div><i
                        class="fa-regular fa-briefcase"></i><span>{{ auth()->user()->pegawai->jabatan->nama_jabatan ?? '-' }}</span>
                </div>
                <div><i
                        class="fa-regular fa-building"></i><span>{{ auth()->user()->pegawai->jabatan->divisi->nama_divisi ?? '-' }}</span>
                </div>
            </div>
            <div class="history-period"><i class="fa-regular fa-calendar"></i><span>Periode
                    Evaluasi</span><strong>{{ $hasil->periode->nama_periode ?? '-' }}</strong></div>
        </section>
        <div class="history-summary">
            <div><span><i
                        class="fa-solid fa-chart-column"></i></span><strong>{{ $hasil->nilai_akhir ?? '-' }}</strong><small>NILAI
                    AKHIR</small></div>
            <div><span><i class="fa-solid fa-sparkles"></i></span><strong
                    class="{{ $predicateClass }}">{{ $hasil->predikat ?? '-' }}</strong><small>PREDIKAT</small></div>
            <div><span><i class="fa-solid fa-wallet"></i></span><strong>Rp
                    {{ number_format($hasil->tukin_neto ?? 0, 0, ',', '.') }}</strong><small>TUKIN DITERIMA</small></div>
        </div>
        <section class="history-evaluation">
            <div class="history-section-head">
                <h2>Evaluasi Capaian Kerja</h2><span class="{{ $predicateClass }}"><i class="fa-solid fa-circle"></i>
                    Predikat {{ $hasil->predikat ?? '-' }}</span>
            </div>
            <div class="history-score-line"><strong>{{ number_format($score, 2, ',', '.') }}</strong><span>/
                    {{ $scoreMaxDisplay }}</span><small>{{ $hasAllowanceBreakdown ? 'Predikat Baik mulai 100' : 'Hasil lama, tidak dihitung ulang' }}</small></div>
            <div class="history-progress-label"><span>Skor KPI</span><b>{{ number_format($score, 2, ',', '.') }} poin</b>
            </div><i class="history-progress"><em style="width:{{ min(100, max(0, $score / $scoreMaxDisplay * 100)) }}%"></em></i>
            @if ($hasAllowanceBreakdown)
                <div class="history-scale"><span>0</span><span>Kurang: 70</span><span>Cukup: 85</span><span>Baik: 100</span><span>Istimewa: 110</span></div>
            @endif
            @if ($score < 70)
                <div class="history-alert"><i class="fa-solid fa-triangle-exclamation"></i> Nilai akhir masih di bawah
                    predikat Kurang.</div>
            @endif
        </section>
        <section class="history-card">
            <div class="history-card-title"><span><i class="fa-solid fa-circle-dollar-to-slot"></i></span>
                <div>
                    <h2>Rincian Tunjangan Kinerja</h2><small>Skor KPI dan potongan disiplin</small>
                </div><b><i class="fa-solid fa-circle-check"></i> {{ $status }}</b>
            </div>
            <div class="history-money-row"><span>Base Tukin Jabatan (Tukin Penuh)</span><strong>
                    {{ $hasil->base_tukin_digunakan !== null ? 'Rp ' . number_format($hasil->base_tukin_digunakan, 0, ',', '.') : 'Belum tersedia' }}</strong></div>
            <div class="history-money-row"><span>Tunjangan KPI</span><strong>
                    {{ $hasAllowanceBreakdown ? 'Rp ' . number_format($hasil->tunjangan_kpi, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong></div>
            <div class="history-money-row"><span>Tunjangan Disiplin setelah potongan</span><strong>
                    {{ $hasAllowanceBreakdown ? 'Rp ' . number_format($hasil->tunjangan_disiplin, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong></div>
            <div class="history-money-row"><span>Tukin Bruto sebelum potongan disiplin</span><strong>Rp
                    {{ number_format($hasil->tukin_bruto ?? 0, 0, ',', '.') }}</strong></div>
            <div class="history-money-row"><span>Total Potongan Disiplin</span><strong class="deduction">
                    {{ number_format((float) ($hasil->total_potongan_presensi ?? 0), 2) }}% ·
                    {{ $hasil->potongan_disiplin_nominal !== null ? 'Rp ' . number_format($nilaiPotongan, 0, ',', '.') : 'Rincian nominal lama tidak tersedia' }}</strong></div>
            @forelse ($presensiPotongans as $potongan)
                <div class="history-money-row">
                    <span>{{ $potongan->jenisPotongan?->nama_potongan ?? 'Potongan Presensi' }}
                        ({{ $potongan->jumlah_kejadian }} kejadian)</span>
                    <strong class="deduction">Total {{ number_format((float) $potongan->persen_potongan, 2) }}%</strong>
                </div>
            @empty
                <div class="history-money-row"><span>Rincian potongan</span><strong>Tidak ada</strong></div>
            @endforelse
            <div class="history-money-row total">
                <div>
                    <span>Tukin diterima</span>
                    <small>
                        @if (($hasil->jumlah_laporan_disetujui ?? 0) > 0)
                            {{ $hasil->jumlah_laporan_disetujui }} hari laporan disetujui
                        @else
                            Jumlah tunjangan setelah skor KPI dan potongan absensi
                        @endif
                    </small>
                </div><strong>Rp
                    {{ number_format($hasil->tukin_neto ?? 0, 0, ',', '.') }}</strong>
            </div>
        </section>
        <section class="history-status"><span><i class="fa-solid fa-circle-info"></i></span>
            <div><strong>Status Hasil Penilaian <b>{{ $status }}</b></strong>
                <p>Data penilaian ini berstatus {{ strtolower($status) }} dan dapat berubah sampai periode difinalkan.
                </p>
            </div>
        </section>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pegawai/riwayat-penilaian/show.css') }}">
@endpush
