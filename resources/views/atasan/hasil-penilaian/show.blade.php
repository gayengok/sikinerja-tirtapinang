@extends('layouts.app')
@section('title', 'Detail Hasil Penilaian')

@section('content')
    @php
        $score = (float) ($hasil->nilai_akhir ?? 0);
        $maxKpiScore = max(0, (float) $maxKpiScore);
        $hasAllowanceBreakdown = $hasil && $hasil->tunjangan_kpi !== null && $hasil->tunjangan_disiplin !== null;
        $scoreMaxDisplay = $hasAllowanceBreakdown ? $maxKpiScore : 100;
        $scoreProgress = $scoreMaxDisplay > 0 ? min(100, max(0, ($score / $scoreMaxDisplay) * 100)) : 0;
        $statusLabel = $hasil?->status === 'dikirim' ? 'Dikirim' : 'Draft / Meninjau Ulang';
        $badge = match ($hasil?->predikat) {
            'Istimewa', 'Sangat Baik' => 'excellent',
            'Baik' => 'good',
            'Cukup' => 'fair',
            default => 'poor',
        };
        $totalPotongan = (float) ($hasil->total_potongan_presensi ?? 0);
        $baseTukin = (float) ($hasil?->base_tukin_digunakan ?? $pegawai->jabatan->base_tukin ?? 0);
        $nilaiPotongan = (float) ($hasil->potongan_disiplin_nominal ?? 0);
        $porsiDisiplin = (float) $pengaturanKinerja->persentase_tunjangan_disiplin;
    @endphp

    <div class="hasil-detail-page">
        <header class="hasil-detail-header">
            <div class="hasil-detail-heading-copy">
                <div class="hasil-detail-eyebrow"><i class="fa-solid fa-clipboard-check"></i> HASIL PENILAIAN</div>
                <h1>Evaluasi Detail</h1>
                <p>Penilaian akuntabilitas kinerja &amp; kalkulasi tunjangan kinerja pegawai.</p>
            </div>
            <div class="hasil-detail-heading-meta">
                <span class="hasil-detail-period"><i class="fa-regular fa-calendar"></i> {{ $periode?->nama_periode ?? 'Periode belum tersedia' }}</span>
                <span class="hasil-detail-review-status {{ $statusLabel === 'Dikirim' ? 'is-sent' : 'is-draft' }}">
                    <i class="fa-solid fa-circle"></i>
                    {{ $statusLabel === 'Dikirim' ? 'Menunggu Verifikasi Final' : $statusLabel }}
                </span>
            </div>
        </header>

        <div class="hasil-print-letterhead" aria-hidden="true">
            <div class="hasil-print-letterhead-brand">SIKINERJA <small>TIRTA PINANG</small></div>
            <div class="hasil-print-letterhead-copy">
                <strong>LAPORAN HASIL PENILAIAN KINERJA PEGAWAI</strong>
                <span>{{ $periode?->nama_periode ?? 'Periode belum tersedia' }}</span>
            </div>
        </div>

        <section class="hasil-detail-person">
            <span class="hasil-avatar">{{ strtoupper(substr($pegawai->nama, 0, 2)) }}</span>
            <div class="hasil-detail-person-main">
                <span class="hasil-detail-person-caption">IDENTITAS PEGAWAI</span>
                <h2>{{ $pegawai->nama }}</h2>
                <p>{{ $pegawai->jabatan->nama_jabatan ?? '-' }}</p>
                <small><i class="fa-regular fa-building"></i> {{ $pegawai->jabatan->divisi->nama_divisi ?? 'Divisi belum tersedia' }}</small>
            </div>
            <div class="hasil-detail-person-period">
                <small>Periode Penilaian</small>
                <strong>{{ $periode?->nama_periode ?? 'Belum tersedia' }}</strong>
            </div>
        </section>

        @if (!$hasil)
            <div class="hasil-warning">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <strong>Hasil belum dihitung</strong>
                    <p>Pastikan laporan KPI terkait sudah disetujui, target dan realisasi semua KPI lengkap, bobot total 100%, serta aturan potongan dan jadwal kerja tersedia.</p>
                    @if ($calculationIssues !== [])
                        <ul>
                            @foreach ($calculationIssues as $issue)
                                <li>{{ $issue }}</li>
                            @endforeach
                        </ul>
                    @elseif ($periode?->status === 'final')
                        <p>Periode final tidak dihitung ulang otomatis.</p>
                    @endif
                </div>
            </div>
        @else
            <section class="hasil-final">
                <div class="hasil-final-heading">
                    <small>CAPAIAN KINERJA AKHIR</small>
                    <span class="{{ $badge }}"><i class="fa-solid fa-circle"></i> {{ $hasil->predikat ?? 'Belum tersedia' }}</span>
                </div>
                <div class="hasil-final-score-row">
                    <div>
                        <strong class="hasil-final-score">{{ number_format($score, 2, ',', '.') }} <i>/ {{ number_format($scoreMaxDisplay, 2, ',', '.') }}</i></strong>
                                <p>{{ $hasAllowanceBreakdown ? 'Skor KPI berbobot; kedisiplinan dihitung otomatis dari absensi dan tidak menggunakan kompetensi manual.' : 'Hasil periode lama ditampilkan apa adanya dan tidak dihitung ulang otomatis.' }}</p>
                    </div>
                    <div class="hasil-final-score-icon"><i class="fa-solid fa-chart-line"></i></div>
                </div>
                <div class="hasil-score-progress" role="progressbar" aria-label="Capaian KPI" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $scoreProgress }}">
                    <span style="width: {{ $scoreProgress }}%"></span>
                </div>
                <div class="hasil-score-scale">
                    <span>0</span>
                    @if ($hasAllowanceBreakdown)
                        <span>Predikat Baik: 100</span>
                        <span>{{ number_format($scoreMaxDisplay, 2, ',', '.') }}</span>
                    @else
                        <span>Skor periode lama</span>
                    @endif
                </div>
                <div class="hasil-final-status">
                    <div><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i><strong>Status: {{ $statusLabel }}</strong></div>
                    <span>Potongan disiplin: <b>{{ number_format($totalPotongan, 2, ',', '.') }}%</b></span>
                </div>
            </section>

            <div class="hasil-score-grid">
                <article class="hasil-score-card">
                    <div class="hasil-score-card-heading"><small>TUNJANGAN KPI ({{ number_format((float) $pengaturanKinerja->persentase_tunjangan_kpi, 2, ',', '.') }}%)</small><i class="fa-solid fa-chart-line"></i></div>
                    <strong>{{ $hasAllowanceBreakdown ? 'Rp ' . number_format((float) $hasil->tunjangan_kpi, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong>
                    <p>Skor KPI: <b>{{ number_format((float) $hasil->rata_skor_kpi, 2, ',', '.') }}</b></p>
                </article>
                <article class="hasil-score-card">
                    <div class="hasil-score-card-heading"><small>TUNJANGAN DISIPLIN ({{ number_format($porsiDisiplin, 2, ',', '.') }}%)</small><i class="fa-solid fa-scale-balanced"></i></div>
                    <strong>{{ $hasAllowanceBreakdown ? 'Rp ' . number_format((float) $hasil->tunjangan_disiplin, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong>
                    <p>Potongan: <b>{{ $hasil->potongan_disiplin_nominal !== null ? 'Rp ' . number_format($nilaiPotongan, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</b></p>
                </article>
            </div>

            <section class="hasil-tukin">
                <div class="hasil-section-title">
                    <span class="hasil-tukin-icon"><i class="fa-solid fa-wallet"></i></span>
                    <div><h2>Rincian Tunjangan Kinerja</h2><p>Kalkulasi skor KPI dan potongan disiplin</p></div>
                </div>
                <div class="hasil-money-row">
                    <span>Base Tukin Jabatan</span>
                    <strong>Rp {{ number_format($baseTukin, 0, ',', '.') }}</strong>
                </div>
                @if (($hasil->hari_kerja_payroll ?? 0) > 0)
                    <div class="hasil-money-row">
                        <span>Porsi laporan yang disetujui</span>
                        <strong>
                            {{ number_format((float) $hasil->persentase_prorata_tukin, 2, ',', '.') }}%
                            ({{ $hasil->jumlah_laporan_disetujui }}/{{ $hasil->hari_kerja_payroll }} hari kerja)
                        </strong>
                    </div>
                @endif
                <div class="hasil-money-row">
                    <span>Tukin KPI ({{ number_format((float) $pengaturanKinerja->persentase_tunjangan_kpi, 2, ',', '.') }}% × MIN(Skor / 100, 1))</span>
                    <strong>{{ $hasAllowanceBreakdown ? 'Rp ' . number_format((float) $hasil->tunjangan_kpi, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong>
                </div>
                <div class="hasil-money-row">
                    <span>Tunjangan Disiplin setelah potongan</span>
                    <strong>{{ $hasAllowanceBreakdown ? 'Rp ' . number_format((float) $hasil->tunjangan_disiplin, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong>
                </div>
                <div class="hasil-deduction">
                    <div class="hasil-deduction-heading">
                        <strong><i class="fa-solid fa-circle-minus"></i> Potongan dari porsi disiplin ({{ number_format($totalPotongan, 2, ',', '.') }}%; maksimal 100%)</strong>
                        <strong>{{ $hasil->potongan_disiplin_nominal !== null ? '-Rp ' . number_format($nilaiPotongan, 0, ',', '.') : 'Rincian lama tidak tersedia' }}</strong>
                    </div>
                    @forelse ($presensiPotongans as $potongan)
                        <div class="hasil-deduction-row">
                            <span>{{ $potongan->jenisPotongan?->nama_potongan ?? 'Potongan Presensi' }} ({{ $potongan->jumlah_kejadian }} kejadian)
                                <small>Total {{ number_format((float) $potongan->persen_potongan, 2, ',', '.') }}% dari porsi disiplin</small>
                            </span>
                            <strong>{{ number_format((float) $potongan->persen_potongan, 2, ',', '.') }}%</strong>
                        </div>
                    @empty
                        <div class="hasil-deduction-row"><span>Tidak ada potongan presensi</span><strong>Rp 0</strong></div>
                    @endforelse
                </div>
                <div class="hasil-net-total">
                    <small>TOTAL TUNJANGAN DITERIMA</small>
                    <strong>Rp {{ number_format($hasil->tukin_neto ?? 0, 0, ',', '.') }}</strong>
                </div>
                <h3 class="mt-4">Rincian Capaian KPI</h3>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Indikator</th><th>Target</th><th>Realisasi</th><th>Capaian</th><th>Bobot</th><th>Kontribusi skor</th></tr></thead>
                        <tbody>
                            @foreach ($masterKpis as $masterKpi)
                                @php
                                    $penilaian = $penilaianKpis->get($masterKpi->id);
                                    $capaian = (float) ($penilaian?->persen_capaian ?? 0);
                                    $bobotDipakai = (float) ($penilaian?->bobot_digunakan ?? $masterKpi->bobot);
                                @endphp
                                <tr>
                                    <td>{{ $masterKpi->indikator }}</td>
                                    <td>{{ number_format((float) $penilaian?->target, 2, ',', '.') }}</td>
                                    <td>{{ number_format((float) $penilaian?->realisasi_final, 2, ',', '.') }}</td>
                                    <td>{{ number_format($capaian, 2, ',', '.') }}%</td>
                                    <td>{{ number_format($bobotDipakai, 2, ',', '.') }}%</td>
                                    <td>{{ number_format($capaian * $bobotDipakai / 100, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            <div class="hasil-date">
                <i class="fa-regular fa-clock"></i>
                <span>Dihitung otomatis oleh sistem pada <strong>{{ $hasil->updated_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</strong></span>
            </div>
        @endif

        <div class="hasil-print-footer" aria-hidden="true">
            <span>Dokumen hasil penilaian kinerja pegawai — SIKINERJA Tirta Pinang</span>
            <span>Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</span>
        </div>

        <div class="hasil-detail-actions">
            @if ($hasil)
                <button class="hasil-print-button" id="hasilPrintButton" type="button"><i class="fa-solid fa-print"></i> Cetak / Simpan PDF</button>
            @endif
            <a class="hasil-back-button" href="{{ route('atasan.hasil-penilaian.index', ['periode_id' => $periode?->id]) }}">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali
            </a>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/atasan/hasil-penilaian/show.css') }}">
@endpush
@push('scripts')
    <script>
        document.getElementById('hasilPrintButton')?.addEventListener('click', () => window.print());
    </script>
@endpush
