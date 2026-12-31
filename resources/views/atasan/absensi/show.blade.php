
@extends('layouts.app')

@section('title', 'Detail Absensi Pegawai')

@section('content')
    @php
        $pegawai = $absensi->pegawai;

        $statusMap = [
            'hadir' => ['Hadir', 'is-present'],
            'izin' => ['Izin', 'is-permission'],
            'sakit' => ['Sakit', 'is-sick'],
            'alpa' => ['Tidak Hadir', 'is-absent'],
            'tidak_hadir' => ['Tidak Hadir', 'is-absent'],
            'cuti' => ['Cuti', 'is-leave'],
            'dinas_luar' => ['Dinas Luar', 'is-duty'],
            'shift_1' => ['Shift 1 (Operator)', 'is-present'],
            'shift_2' => ['Shift 2 (Operator)', 'is-present'],
            'shift_3' => ['Shift 3 (Operator)', 'is-present'],
        ];

        [$labelStatus, $statusClass] = $statusMap[$absensi->status]
            ?? [ucfirst($absensi->status), 'is-empty'];

        $hasLocation = $absensi->latitude !== null
            && $absensi->longitude !== null;

        $lastUpdated = $absensi->updated_at
            ? $absensi->updated_at->translatedFormat('d M Y, H:i')
            : null;

        $statusVerifikasi = $absensi->status_verifikasi;

        $namaHari = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
        ];

        $jadwalHariIni = $pegawai->jabatan?->jamKerjas?->firstWhere(
            'hari',
            $namaHari[$absensi->tanggal->dayOfWeek]
        ) ?? $pegawai->jabatan?->jamKerjas?->firstWhere('hari', 'Kerja');

        $inisial = mb_strtoupper(mb_substr(trim($pegawai->nama), 0, 2));

        $lokasiLabel = ! $hasLocation
            ? 'Lokasi tidak tersedia'
            : ($absensi->di_luar_kantor
                ? 'Di luar area kantor'
                : 'Di dalam area kantor');

        $lokasiClass = ! $hasLocation
            ? 'is-empty'
            : ($absensi->di_luar_kantor ? 'is-outside' : 'is-inside');
    @endphp

    <div class="atasan-attendance-detail-page">
        <header class="attendance-detail-heading">
            <div>
                <span class="attendance-detail-eyebrow">
                    <i class="fa-solid fa-circle"></i>
                    PEMERIKSAAN PRESENSI
                </span>

                <h1>Detail Absensi Pegawai</h1>

                <p>
                    Periksa waktu, lokasi, bukti foto,
                    dan keputusan verifikasi presensi.
                </p>
            </div>

            <div class="attendance-detail-actions">
                <span class="atasan-attendance-status {{ $statusClass }}">
                    <i class="fa-solid fa-circle"></i>
                    {{ $labelStatus }}
                </span>

                <button
                    type="button"
                    class="attendance-print-button"
                    id="attendancePrint">
                    <i class="fa-solid fa-print"></i>
                    Cetak
                </button>
            </div>
        </header>

        @if (session('success'))
            <div class="attendance-detail-alert" role="status">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <section class="attendance-detail-employee">
            <x-person-avatar :pegawai="$pegawai" avatar-class="atasan-attendance-avatar" />

            <div class="attendance-detail-employee-copy">
                <h2>{{ $pegawai->nama }}</h2>

                <p>
                    {{ $pegawai->jabatan?->nama_jabatan ?? 'Jabatan belum tersedia' }}
                </p>

                <div class="attendance-detail-employee-meta">
                    <span>
                        <i class="fa-regular fa-id-card"></i>
                        NIP: {{ $pegawai->nip ?: 'Belum tersedia' }}
                    </span>

                    <span>
                        <i class="fa-solid fa-building"></i>
                        {{ $pegawai->jabatan?->divisi?->nama_divisi ?? 'Divisi belum tersedia' }}
                    </span>
                </div>
            </div>

            <div class="attendance-detail-date">
                <span>
                    <i class="fa-regular fa-calendar"></i>
                </span>

                <div>
                    <small>TANGGAL PRESENSI</small>
                    <strong>
                        {{ $absensi->tanggal->translatedFormat('l, d F Y') }}
                    </strong>

                    @if ($jadwalHariIni)
                        <small class="attendance-detail-shift">
                            Jadwal:
                            {{ \Carbon\Carbon::parse($jadwalHariIni->jam_masuk)->format('H:i') }}
                            –
                            {{ \Carbon\Carbon::parse($jadwalHariIni->jam_pulang)->format('H:i') }}
                        </small>
                    @endif
                </div>
            </div>
        </section>

        <div class="attendance-review-stack">
            @php $bukti = $absensi->buktiPresensi(); @endphp
            @foreach (['masuk' => 'Presensi Masuk', 'pulang' => 'Presensi Pulang'] as $jenis => $judul)
                @php
                    $record = $bukti[$jenis] ?? [];
                    $jam = $absensi->{'jam_'.$jenis};
                    $gps = isset($record['latitude'], $record['longitude']);
                    $foto = filled($record['foto_path'] ?? null) && \Illuminate\Support\Facades\Storage::disk('public')->exists($record['foto_path']);
                    $modeClass = match ($record['status'] ?? null) {
                        'lembur' => 'overtime', 'dinas_luar' => 'duty',
                        'hadir', 'shift_1', 'shift_2', 'shift_3' => 'present',
                        'cuti', 'izin' => 'leave', 'sakit' => 'sick', default => 'neutral',
                    };
                    $mode = match ($record['status'] ?? null) {
                        'hadir' => 'Bekerja Normal', 'dinas_luar' => 'Bekerja Di Luar', 'lembur' => 'Lembur',
                        'shift_1' => 'Shift I', 'shift_2' => 'Shift II', 'shift_3' => 'Shift III',
                        'cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit', default => 'Tidak tersedia',
                    };
                @endphp
                <section class="attendance-detail-card attendance-detail-time">
                    <div class="attendance-detail-card-heading">
                        <h3><span><i class="fa-solid fa-{{ $jenis === 'masuk' ? 'right-to-bracket' : 'right-from-bracket' }}"></i></span>{{ $judul }}</h3>
                        <strong>{{ $jam ? \Carbon\Carbon::parse($jam)->format('H:i:s').' WIB' : '' }}</strong>
                    </div>
                    @if ($jam)
                    <div class="attendance-review-evidence">
                        <div>
                            <dl>
                                <div><dt>Jenis presensi</dt><dd><span class="attendance-review-tag tag-{{ $modeClass }}">{{ $mode }}</span></dd></div>
                                <div><dt>Status kehadiran</dt><dd><span class="attendance-review-tag {{ $statusClass }}">{{ $labelStatus }}</span></dd></div>
                                @if ($jenis === 'pulang' && $absensi->durasiLembur() !== null)
                                    <div><dt>Durasi lembur</dt><dd><span class="attendance-review-tag tag-overtime">+ {{ $absensi->durasiLembur() }}</span></dd></div>
                                    <div><dt>Tanggal pulang</dt><dd>{{ $absensi->lemburSelesai()->format('d/m/Y') }}</dd></div>
                                @elseif ($jenis === 'pulang' && $absensi->lemburAktifPada(\Carbon\Carbon::now('Asia/Jakarta')))
                                    <div><dt>Lembur</dt><dd><span class="attendance-review-tag tag-overtime">Sedang lembur</span></dd></div>
                                @endif
                                <div><dt>Status area</dt><dd style="color:{{ !$gps ? '#64748b' : (($record['di_luar_kantor'] ?? false) ? '#a16a12' : '#16835c') }}">{{ !$gps ? 'Tidak tersedia' : (($record['di_luar_kantor'] ?? false) ? 'Di luar area kantor' : 'Di dalam area kantor') }}</dd></div>
                                <div><dt>Akurasi GPS</dt><dd>{{ isset($record['akurasi_gps']) ? number_format($record['akurasi_gps'], 1, ',', '.').' m' : 'Tidak tersedia' }}</dd></div>
                                <div><dt>Koordinat</dt><dd>{{ $gps ? $record['latitude'].', '.$record['longitude'] : 'Tidak tersedia' }}</dd></div>
                            </dl>
                            @if ($gps)
                                <div class="attendance-map-preview"><iframe src="https://maps.google.com/maps?q={{ $record['latitude'] }},{{ $record['longitude'] }}&amp;z=16&amp;output=embed" title="Lokasi {{ $jenis }}" loading="lazy" referrerpolicy="no-referrer"></iframe></div>
                                <a class="attendance-map-link" href="https://www.google.com/maps?q={{ $record['latitude'] }},{{ $record['longitude'] }}" target="_blank" rel="noopener noreferrer">Lihat lokasi di Google Maps</a>
                            @endif
                        </div>
                        <div class="attendance-review-photo">
                            <div class="attendance-review-photo-heading"><i class="fa-regular fa-image" aria-hidden="true"></i><h4>Bukti Foto {{ ucfirst($jenis) }}</h4></div>
                            @if ($foto)
                                <a href="{{ route($routePrefix.'.absensi.foto', ['absensi'=>$absensi,'jenis'=>$jenis]) }}" target="_blank" rel="noopener noreferrer"><img src="{{ route($routePrefix.'.absensi.foto', ['absensi'=>$absensi,'jenis'=>$jenis]) }}" alt="Foto presensi {{ $jenis }}" loading="lazy"></a>
                            @else
                                <p>Foto tidak tersedia.</p>
                            @endif
                        </div>
                    </div>
                    @else
                        <div class="attendance-punch-empty" style="padding:20px;text-align:center;color:{{ $absensi->status === 'cuti' ? '#15803d' : '#64748b' }};">
    @if ($absensi->status === 'cuti')
        <i class="fa-solid fa-calendar-check"></i>
        <div style="margin-top:8px;font-weight:600;">Cuti</div>
    @else
        <i class="fa-regular fa-clock"></i>
        <div style="margin-top:8px;font-weight:500;">Belum tercatat</div>
    @endif
</div>
                    @endif
                </section>
            @endforeach
                <section class="attendance-detail-card attendance-verification-card">
                    <div class="attendance-detail-card-heading">
                        <h3>
                            <span><i class="fa-solid fa-clipboard-check"></i></span>
                            Keputusan Verifikasi
                        </h3>

                        @if ($statusVerifikasi === 'terverifikasi')
                            <span class="attendance-verification-badge is-verified">
                                <i class="fa-solid fa-circle-check"></i>
                                Terverifikasi
                            </span>
                        @elseif ($statusVerifikasi === 'perlu_klarifikasi')
                            <span class="attendance-verification-badge is-clarification">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                Perlu Klarifikasi
                            </span>
                        @else
                            <span class="attendance-verification-badge is-pending">
                                Belum Diverifikasi
                            </span>
                        @endif
                    </div>

                    @if ($absensi->status === 'izin')
                        <div class="attendance-verification-history">
                            <strong>Alasan Izin</strong>
                            <p style="white-space:pre-wrap;overflow-wrap:anywhere;">{{ $absensi->keterangan ?? '-' }}</p>
                            @if (data_get($absensi->detail_presensi, 'masuk.izin_potong_cuti') || data_get($absensi->detail_presensi, 'pulang.izin_potong_cuti'))
                                <small>Verifikasi izin memotong 1 hari kuota cuti tahunan. Pembatalan verifikasi mengembalikan kuota.</small>
                            @endif
                            @error('keputusan') <p role="alert" style="color:#b91c1c;">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    @if ($statusVerifikasi)
                        <div class="attendance-verification-history">
                            <span>
                                Diperiksa oleh
                                <strong>
                                    {{ $absensi->diverifikasiOleh?->nama ?? 'Tidak tersedia' }}
                                </strong>
                            </span>

                            <span>
                                {{ $absensi->diverifikasi_pada
                                    ? $absensi->diverifikasi_pada->translatedFormat('d F Y, H:i') . ' WIB'
                                    : 'Waktu verifikasi tidak tersedia' }}
                            </span>

                            @if ($absensi->catatan_verifikasi)
                                <p>{{ $absensi->catatan_verifikasi }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($absensi->status === 'cuti')
    <div class="attendance-verification-history" style="color:#15803d;">
        <span>
            <i class="fa-solid fa-circle-check"></i>
            Presensi berdasarkan cuti yang telah disetujui.
        </span>
    </div>
@elseif ($statusVerifikasi === 'terverifikasi')
                        <div class="attendance-verification-actions attendance-cancel-actions"><button type="button" class="attendance-cancel-verify" onclick="document.getElementById('cancelVerificationDialog').showModal()"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Batalkan Verifikasi</button></div>
                        <dialog id="cancelVerificationDialog" class="attendance-cancel-dialog" aria-labelledby="cancelVerificationTitle">
                            <div class="attendance-cancel-icon"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></div>
                            <h3 id="cancelVerificationTitle">Batalkan verifikasi?</h3>
                            <p>Status akan kembali menjadi belum diverifikasi. Data presensi tetap tersimpan.</p>
                            <form method="POST" action="{{ route($routePrefix.'.absensi.verifikasi', $absensi) }}">
                                @csrf
                                <button type="button" class="attendance-dialog-back" autofocus onclick="this.closest('dialog').close()">Kembali</button>
                                <button type="submit" name="keputusan" value="batalkan" class="attendance-cancel-verify">Batalkan Verifikasi</button>
                            </form>
                        </dialog>
                    @else
                    <form
                        id="attendanceVerificationForm"
                        class="attendance-verification-form"
                        method="POST"
                        action="{{ route($routePrefix . '.absensi.verifikasi', $absensi) }}">
                        @csrf
                        @foreach (request()->only(['search','status','page']) as $filterKey => $filterValue)
                            @if(is_scalar($filterValue)) <input type="hidden" name="{{ $filterKey }}" value="{{ $filterValue }}"> @endif
                        @endforeach

                        <label for="catatan_verifikasi">
                            Catatan pemeriksaan
                            <span>(wajib jika perlu klarifikasi)</span>
                        </label>

                        <textarea
                            id="catatan_verifikasi"
                            name="catatan_verifikasi"
                            rows="3"
                            maxlength="1000"
                            placeholder="Tuliskan catatan atau alasan klarifikasi...">{{ old('catatan_verifikasi', $statusVerifikasi === 'perlu_klarifikasi' ? $absensi->catatan_verifikasi : '') }}</textarea>

                        @error('catatan_verifikasi')
                            <small class="attendance-verification-error">
                                {{ $message }}
                            </small>
                        @enderror

                        @error('keputusan')
                            <small class="attendance-verification-error">
                                {{ $message }}
                            </small>
                        @enderror

                        <div class="attendance-verification-actions">
                            <button
                                type="submit"
                                name="keputusan"
                                value="perlu_klarifikasi"
                                class="attendance-clarify-button">
                                <i class="fa-solid fa-rotate"></i>
                                Perlu Klarifikasi
                            </button>

                            <button
                                type="submit"
                                name="keputusan"
                                value="terverifikasi"
                                class="attendance-verify-button">
                                <i class="fa-solid fa-check"></i>
                                Simpan Verifikasi
                            </button>
                        </div>
                    </form>
                    @endif
                </section>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/atasan/absensi/show.css') }}?v={{ filemtime(public_path('css/atasan/absensi/show.css')) }}">
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const printButton = document.getElementById('attendancePrint');
            const verificationForm = document.getElementById('attendanceVerificationForm');

            if (printButton) {
                printButton.addEventListener('click', function () {
                    window.print();
                });
            }

            if (!verificationForm) {
                return;
            }

            verificationForm.addEventListener('submit', function (event) {
                const note = verificationForm.querySelector(
                    '[name="catatan_verifikasi"]'
                );

                const decision = event.submitter?.value;

                note.required = decision === 'perlu_klarifikasi';

                if (note.required && !note.value.trim()) {
                    event.preventDefault();

                    note.setCustomValidity(
                        'Catatan wajib diisi jika absensi perlu diklarifikasi.'
                    );

                    note.reportValidity();
                    note.focus();
                    return;
                }

                note.setCustomValidity('');
            });

            const note = verificationForm.querySelector(
                '[name="catatan_verifikasi"]'
            );

            note.addEventListener('input', function () {
                note.setCustomValidity('');
            });
        });
    </script>
@endpush
