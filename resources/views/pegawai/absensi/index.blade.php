@extends(in_array($attendanceRoute, ['atasan.absensi-saya', 'kepala_bagian.absensi-saya'], true) ? 'layouts.app' : 'layouts.apps')

@section('title', 'Presensi ' . $attendanceLabel)

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/pegawai/absensi/index.css') }}?v={{ file_exists(public_path('css/pegawai/absensi/index.css')) ? filemtime(public_path('css/pegawai/absensi/index.css')) : '1' }}">
@endpush

@section('content')
    <div class="manual-page attendance-dashboard-page">
        @php
            $attendanceLocked = $cutiHariIni || $hariLiburHariIni !== null;
        @endphp
        @php
            $jenisPresensiAwal = old('jenis_presensi', ($absensiMasukHariIni && !$absensiPulangHariIni) || (!$absensiMasukHariIni && $bisaAbsenPulang && !$bisaAbsenMasuk) ? 'pulang' : 'masuk');
        @endphp
        @if ($lemburAktif)
            @php
                $jenisPresensiAwal = 'pulang';
            @endphp
        @endif

        <header class="manual-header">
            <button class="manual-back" type="button" onclick="history.back()" aria-label="Kembali">
                <i class="fa-solid fa-arrow-left"></i>
            </button>
            <div>
                <h1>Presensi {{ $attendanceLabel }}</h1>
                <p>Rekam kehadiran dengan verifikasi GPS dan Foto</p>
            </div>
            <div class="attendance-header-clock" id="attendanceClock"
                data-server-timestamp="{{ $waktuSekarang->timestamp }}">
                <span class="attendance-header-clock-icon"><i class="fa-regular fa-clock"></i></span>
                <div class="attendance-header-clock-text">
                    <small id="attendanceClockDate">{{ $waktuSekarang->translatedFormat('l, d F Y') }}</small>
                    <strong><span id="attendanceClockTime">{{ $waktuSekarang->format('H:i:s') }}</span> <em>WIB</em></strong>
                </div>
                <div class="attendance-clock-schedule{{ $jadwalKerjaHariIni ? '' : ' is-unavailable' }}" id="attendanceScheduleBanner">
                    <div class="attendance-schedule-heading">
                        <span id="attendanceScheduleMessage">{{ $jadwalKerjaHariIni ? 'Jadwal presensi hari ini' : 'Jadwal presensi belum tersedia' }}</span>
                        @if ($tanggalPresensi->toDateString() !== $waktuSekarang->toDateString())
                            <span>Tanggal kerja: {{ $tanggalPresensi->copy()->locale('id')->translatedFormat('d F Y') }}</span>
                        @endif
                    </div>
                       <div class="attendance-range-grid">
    <span class="attendance-range-badge">
        <b>Masuk</b>
        <span id="attendanceEntryRange">{{ $rentangAbsenMasuk ? $rentangAbsenMasuk[0]->format('H:i') . ' - ' . $rentangAbsenMasuk[1]->format('H:i') . ' WIB' : 'Belum diatur' }}</span>
    </span>

    <span class="attendance-range-badge">
        <b>Pulang</b>
        <span id="attendanceExitRange">{{ $rentangAbsenPulang ? $rentangAbsenPulang[0]->format('H:i') . ' - ' . $rentangAbsenPulang[1]->format('H:i') . ' WIB' : 'Belum diatur' }}</span>
    </span>
</div>
                    <small id="attendanceScheduleHelp" @if ($jadwalKerjaHariIni) hidden @endif>Hubungi admin untuk mengatur jadwal status ini.</small>
                </div>
            </div>
        </header>

        @if ($attendanceLocked)
            @php
                $judulLibur = $cutiHariIni ? 'Anda Sedang Cuti' : (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator' ? 'Libur Jadwal Shift' : (($hariLiburHariIni['source'] ?? '') === 'Jadwal libur akhir pekan' ? 'Libur Akhir Pekan' : 'Hari Libur'));
            @endphp
            <dialog class="manual-holiday-dialog attendance-locked-dialog" id="holidayDialog" aria-labelledby="holidayDialogTitle" aria-describedby="holidayDialogMessage">
                <div class="manual-holiday-dialog-content">
                    <span class="manual-holiday-dialog-icon" aria-hidden="true">
                        <i class="fa-solid {{ $cutiHariIni ? 'fa-umbrella-beach' : 'fa-calendar-check' }}"></i>
                    </span>
                    <h2 id="holidayDialogTitle">{{ $judulLibur }}</h2>
                    <p id="holidayDialogMessage">
                        @if ($cutiHariIni)
                            Hari ini Anda cuti.
                        @elseif (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator')
                            Hari ini tidak ada jadwal shift.
                        @elseif (($hariLiburHariIni['source'] ?? '') === 'Jadwal libur akhir pekan')
                            Hari ini libur akhir pekan.
                        @else
                            Hari ini libur {{ preg_replace('/^libur\s+/iu', '', trim($hariLiburHariIni['keterangan'] ?? $hariLiburHariIni['label'] ?? 'hari ini')) }}.
                        @endif
                    </p>
                    <div class="attendance-locked-note"><i class="fa-solid fa-lock" aria-hidden="true"></i> Presensi tidak diperlukan</div>
                </div>
            </dialog>
        @endif

        <dialog class="manual-holiday-dialog" id="attendanceWarningDialog"
            data-show-on-load="{{ session('attendance_warning') ? 'true' : 'false' }}"
            data-warning-type="{{ session('attendance_warning_type') }}"
            aria-labelledby="attendanceWarningDialogTitle">
            <div class="manual-holiday-dialog-content">
                <span class="manual-holiday-dialog-icon">
                    <i class="fa-solid fa-circle-exclamation"></i>
                </span>
                <h2 id="attendanceWarningDialogTitle">Presensi Sudah Tercatat</h2>
                <p id="attendanceWarningMessage">{{ session('attendance_warning', 'Setiap jenis presensi hanya dapat dilakukan satu kali sehari.') }}</p>
                <dl class="attendance-record-detail" id="attendanceRecordDetail" hidden>
                    <div>
                        <dt>Tanggal</dt>
                        <dd id="attendanceRecordDate"></dd>
                    </div>
                    <div>
                        <dt>Jam</dt>
                        <dd id="attendanceRecordTime"></dd>
                    </div>
                    <div id="attendanceRecordOvertimeStatusRow" hidden>
                        <dt>Status</dt>
                        <dd><span class="attendance-record-overtime-tag">Lembur</span></dd>
                    </div>
                    <div id="attendanceRecordOvertimeDurationRow" hidden>
                        <dt>Durasi lembur</dt>
                        <dd id="attendanceRecordOvertimeDuration"></dd>
                    </div>
                    <div id="attendanceRecordLateRow" hidden>
                        <dt>Keterlambatan</dt>
                        <dd id="attendanceRecordLateDuration"></dd>
                    </div>
                </dl>
                <button type="button" class="close-attendance-warning">Mengerti</button>
            </div>
        </dialog>

        @if (session('success'))
            <dialog class="manual-holiday-dialog attendance-record-dialog"
                id="attendanceSuccessDialog"
                aria-labelledby="attendanceSuccessDialogTitle"
                aria-describedby="attendanceSuccessDialogMessage">
                <div class="manual-holiday-dialog-content">
                    <span class="manual-holiday-dialog-icon" aria-hidden="true">
                        <i class="fa-solid fa-circle-check"></i>
                    </span>
                    <h2 id="attendanceSuccessDialogTitle">Presensi Berhasil!</h2>
                    <p id="attendanceSuccessDialogMessage">{{ session('success') }}</p>
                    <button type="button" id="closeAttendanceSuccessDialog" autofocus>Mengerti</button>
                </div>
            </dialog>
        @endif

        <div class="manual-body">
            <div class="manual-card manual-banner manual-banner-info manual-system-notice">
                <i class="fa-solid fa-circle-info"></i>
                <div>
                    <strong>Perhatian Sistem</strong>
                    @if ($lemburAktif)
                        <p class="attendance-notice-copy">Absen pulang lembur dapat dilakukan di dalam atau di luar kantor. Lokasi GPS, akurasi, dan foto Anda tetap dicatat.</p>
                    @else
                    <p class="attendance-notice-copy">Presensi normal hanya diterima di <b>area kantor</b> dengan izin lokasi dan kamera aktif serta akurasi GPS maksimal <b>25 meter</b>. Untuk tugas di luar kantor, pilih <b>Bekerja Di Luar</b>; presensi tetap dapat dicatat meskipun akurasi GPS laptop terbatas.</p>
                    @endif
                </div>
            </div>

            @if ($lemburAktif)
                <div class="manual-card manual-banner manual-banner-info attendance-overtime-banner" role="status">
                    <i class="fa-solid fa-business-time"></i>
                    <div>
                        <strong>Lembur diaktifkan Atasan</strong>
                        <p>Hitungan lembur dimulai {{ $lemburMulai->locale('id')->translatedFormat('d M, H:i') }} WIB. Absen pulang paling lambat {{ $lemburBatas->locale('id')->translatedFormat('d M, H:i') }} WIB.</p>
                        <span class="attendance-overtime-duration" id="attendanceOvertimeDuration">Durasi lembur berjalan</span>
                    </div>
                </div>
            @endif

            @if ($cutiHariIni)
                <div class="manual-card manual-banner manual-banner-warning">
                    <i class="fa-solid fa-umbrella-beach"></i>
                    <div>
                        <strong>Anda sedang cuti hari ini</strong>
                        Presensi dinonaktifkan karena status Anda tercatat sebagai cuti.
                    </div>
                </div>
            @endif

            @if ($hariLiburHariIni)
                <div class="manual-card manual-banner manual-banner-warning">
                    <i class="fa-solid fa-calendar-xmark"></i>
                    <div>
                        <strong>Hari Libur</strong>
                        {{ ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator' ? '' : 'Hari ini adalah ' }}{{ $hariLiburHariIni['keterangan'] ?? $hariLiburHariIni['label'] }}.
                    </div>
                </div>
            @endif

            <fieldset class="{{ $attendanceLocked ? 'manual-disabled' : '' }}" @disabled($attendanceLocked)>
                <form id="attendanceForm"
                    action="{{ route($attendanceRoute . '.store') }}"
                    method="POST"
                    enctype="multipart/form-data">
                    @csrf

                    <input type="hidden" id="jenisPresensi" name="jenis_presensi" value="{{ $jenisPresensiAwal }}">
                    <input type="hidden" id="latitude" name="latitude">
                    <input type="hidden" id="longitude" name="longitude">
                    <input type="hidden" id="accuracy" name="accuracy">

                    @if ($errors->any())
                        <div class="manual-card manual-banner manual-banner-warning" role="alert">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <div>{{ $errors->first() }}</div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="manual-card manual-banner manual-banner-info" role="status">
                            <i class="fa-solid fa-circle-info"></i>
                            <div>{{ session('error') }}</div>
                        </div>
                    @endif

                    <div class="manual-attendance-layout attendance-flow-layout">
                        <div class="attendance-primary-grid">
                            <div class="attendance-gps-column">
                                <section class="manual-card manual-gps-card">
                                <div class="manual-section-title">
                                    <span>
                                        <i class="fa-solid fa-location-crosshairs"></i>
                                        Validasi Geolokasi GPS
                                    </span>
                                    <span class="manual-chip">GPS Real-time</span>
                                </div>

                                <p class="manual-gps-status">
                                    GPS diperbarui otomatis selama halaman aktif.
                                    Presensi hanya diterima di dalam area kantor.
                                </p>

                                <div class="manual-map">
                                    <div class="manual-map-canvas" id="attendanceMap"></div>

                                    <div class="manual-map-overlay">
                                        <strong id="gpsLocationTitle">
                                            MENUNGGU LOKASI GPS
                                        </strong>
                                        <span id="gpsCoordinates">
                                            Mengaktifkan pembacaan lokasi perangkat...
                                        </span>
                                    </div>
                                </div>

                                <div class="manual-gps">
                                    <div>
                                        <strong>{{ $lemburAktif ? 'Lokasi GPS wajib tercatat' : 'Wajib berada di dalam area kantor' }}</strong>
                                        <small class="manual-gps-status" id="gpsStatus">
                                            Memulai GPS otomatis...
                                        </small>
                                    </div>

                                    <button type="button" class="manual-refresh" id="refreshGpsButton">
                                        <i class="fa-solid fa-rotate"></i>
                                        Cari Ulang
                                    </button>
                                </div>
                            </section>
                            </div>
                            <div class="attendance-camera-column">
                                <section class="manual-card manual-photo-card">
                                <div class="manual-section-title">
                                    <span>
                                        <svg class="manual-photo-icon" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M4 7h3l1.5-2h5L15 7h3a2 2 0 0 1 2 2v9a2 2 0 0 1 2-2Z" />
                                            <circle cx="12" cy="13" r="3.5" />
                                        </svg>
                                        Foto Absensi
                                    </span>
                                    <span class="manual-chip manual-photo-status" id="manualPhotoStatus">
                                        Belum diambil
                                    </span>
                                </div>

                                <div class="manual-photo" id="manualPhotoPreview">
                                    <video class="manual-camera-video" id="manualCameraVideo" autoplay playsinline muted hidden></video>
                                    <img class="manual-photo-preview"
                                        id="manualPhotoImage"
                                        alt="Pratinjau foto absensi">

                                    <div class="manual-photo-guide" aria-hidden="true">
                                        <span class="manual-photo-corner manual-photo-corner-tl"></span>
                                        <span class="manual-photo-corner manual-photo-corner-tr"></span>
                                        <span class="manual-photo-corner manual-photo-corner-bl"></span>
                                        <span class="manual-photo-corner manual-photo-corner-br"></span>
                                        <span class="manual-photo-frame"></span>
                                        <span class="manual-photo-scan"></span>
                                    </div>

                                    <div class="manual-photo-body">
                                        <span class="manual-photo-body-icon">
                                            <i class="fa-solid fa-camera"></i>
                                        </span>
                                        <strong>Siap mengambil foto</strong>
                                        <span class="manual-photo-hint">
                                            Pastikan wajah terlihat jelas dan pencahayaan cukup
                                        </span>
                                    </div>

                                    <span class="manual-photo-label">
                                        <i class="fa-solid fa-shield-halved"></i>
                                        Foto digunakan untuk verifikasi absensi
                                    </span>

                                    <span class="manual-photo-badge" aria-hidden="true">
                                        <i class="fa-solid fa-check"></i>
                                    </span>

                                    <button type="button"
                                        class="manual-photo-floating-retake"
                                        id="manualFloatingRetake"
                                        aria-label="Ambil ulang foto">
                                        <i class="fa-solid fa-rotate"></i>
                                    </button>
                                </div>

                                <input class="manual-photo-input"
                                    id="manualPhotoInput"
                                    name="foto"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    capture="user">

                                <div class="manual-actions">
                                    <button type="button"
                                        class="manual-action manual-action-primary"
                                        id="manualPhotoButton">
                                        <i class="fa-solid fa-camera"></i>
                                        Buka Kamera
                                    </button>

                                    <button type="button"
                                        class="manual-action"
                                        id="manualRetakeButton"
                                        disabled>
                                        <i class="fa-solid fa-rotate"></i>
                                        Ambil Ulang
                                    </button>
                                </div>
                            </section>
                            </div>
                        </div>
                        <div class="attendance-secondary-grid">
                            <div class="attendance-presence-column">
                                <section class="manual-card manual-presence-card">
                                <div class="manual-section-title">
                                    <span>Jenis Presensi</span>
                                    <span class="manual-sync">
                                        <i class="fa-solid fa-circle"></i>
                                        Sinkron Server
                                    </span>
                                </div>

                                <div class="manual-types" role="group" aria-label="Jenis presensi">
                                    <button type="button"
                                        class="{{ $jenisPresensiAwal === 'masuk' ? 'selected' : '' }}"
                                        data-presensi="masuk"
                                        @if ($izinSudahTercatat) data-izin-recorded="true" @endif
                                        data-entry-state="{{ $entryButton['state'] }}"
                                        data-entry-duration="{{ $entryButton['duration'] ?? '' }}"
                                        data-missing-after="{{ $entryButton['missing_after'] ?? '' }}"
                                        data-record-date="{{ $detailPresensiHariIni['masuk']['tanggal'] ?? '' }}"
                                        data-record-time="{{ $detailPresensiHariIni['masuk']['jam'] ?? '' }}"
                                        aria-label="{{ $izinSudahTercatat ? 'Izin. Lihat detail izin' : ($entryButton['label'].($entryButton['duration'] ? ': '.$entryButton['duration'] : '').($absensiMasukHariIni ? '. Lihat detail presensi' : '')) }}"
                                        data-completed="{{ $absensiMasukHariIni ? 'true' : 'false' }}"
                                        data-available="{{ !$izinSudahTercatat && $rentangAbsenMasukAktif ? 'true' : 'false' }}">
                                        <i class="fa-solid {{ $izinSudahTercatat ? 'fa-check' : match($entryButton['state']) { 'late' => 'fa-clock', 'present', 'excused' => 'fa-check', 'missed' => 'fa-circle-xmark', default => $bisaAbsenMasuk ? 'fa-arrow-right-to-bracket' : 'fa-lock' } }}" aria-hidden="true"></i>
                                        <span data-entry-label>{{ $izinSudahTercatat ? 'Izin' : $entryButton['label'] }}</span>
                                        @if (!$izinSudahTercatat && $entryButton['state'] === 'waiting' && !$bisaAbsenMasuk)
                                            <small>Di luar rentang</small>
                                        @endif
                                    </button>

                                    <button type="button"
                                        class="{{ $jenisPresensiAwal === 'pulang' ? 'selected' : '' }}"
                                        data-presensi="pulang"
                                        @if ($izinSudahTercatat) data-izin-recorded="true" @endif
                                        data-overtime-duration="{{ $lemburSelesai ?? '' }}"
                                        data-record-date="{{ $detailPresensiHariIni['pulang']['tanggal'] ?? '' }}"
                                        data-record-time="{{ $detailPresensiHariIni['pulang']['jam'] ?? '' }}"
                                        aria-label="{{ $izinSudahTercatat ? 'Izin. Lihat detail izin' : ($absensiPulangHariIni ? 'Pulang: Sudah tercatat. Lihat detail presensi' : 'Pulang') }}"
                                        data-completed="{{ $absensiPulangHariIni ? 'true' : 'false' }}"
                                        data-available="{{ !$izinSudahTercatat && $rentangAbsenPulangAktif ? 'true' : 'false' }}">
                                        <i class="fa-solid {{ $izinSudahTercatat || $absensiPulangHariIni ? 'fa-check' : 'fa-arrow-right-from-bracket' }}" aria-hidden="true"></i>
                                        <span data-exit-label>{{ $izinSudahTercatat ? 'Izin' : ($lemburAktif ? 'Pulang Lembur' : 'Pulang') }}</span>
                                        @if (!$izinSudahTercatat && $lemburSelesai)
                                            <small>+ {{ $lemburSelesai }}</small>
                                        @elseif (!$izinSudahTercatat && !$absensiPulangHariIni && !$rentangAbsenPulangAktif)
                                            <small>Di luar rentang</small>
                                        @elseif (!$izinSudahTercatat && !$absensiPulangHariIni && !$absensiMasukHariIni)
                                            <small>Absen masuk tidak tercatat</small>
                                        @endif
                                    </button>
                                </div>

                                <label class="manual-label" for="status">Status Absensi</label>

                                <div class="manual-select-wrap">
                                    <select class="manual-select manual-field" id="status" name="status" required
                                        data-attendance-schedule-options='@json($attendanceScheduleOptions)'
                                        @disabled($statusPresensiDikunci)>
                                        @if ($lemburAktif)
                                            <option value="lembur" selected>Lembur</option>
                                        @else
                                        @if (($pegawai->jenis_pegawai ?? 'pegawai') === 'pegawai')
                                            <option value="hadir" @selected($statusAbsensiAwal === 'hadir')>
                                                Hadir (Bekerja Normal)
                                            </option>
                                        @endif
                                        @if (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator' && $operatorShiftStatus && $operatorShiftStatus !== 'L')
                                            <option value="{{ $operatorShiftStatus }}" @selected($statusAbsensiAwal === $operatorShiftStatus)>
                                                {{ str_replace('_', ' ', ucfirst($operatorShiftStatus)) }}
                                            </option>
                                        @elseif (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator')
                                            <option value="" selected disabled>Jadwal shift belum tersedia</option>
                                        @endif
                                        @if (($pegawai->jenis_pegawai ?? 'pegawai') !== 'operator')
                                            <option value="dinas_luar" @selected($statusAbsensiAwal === 'dinas_luar')>
                                                Hadir (Bekerja Di Luar)
                                            </option>
                                        @endif
                                        @if ($bolehAjukanIzin || $izinSudahTercatat)
                                            <option value="izin" @selected($statusAbsensiAwal === 'izin')>
                                                Izin
                                            </option>
                                        @endif
                                        @endif
                                    </select>
                                </div>
                                @if (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator' && ! $operatorShiftStatus)
                                    <small class="field-error">Jadwal shift tanggal ini belum diterbitkan oleh Atasan.</small>
                                @endif
                                @if ($statusPresensiDikunci)
                                    <input type="hidden" name="status" value="{{ $statusAbsensiAwal }}">
                                @endif

                                <div id="izinReasonField" @if ($statusAbsensiAwal !== 'izin' || $izinSudahTercatat) hidden @endif>
                                    <label class="manual-label" for="izinReason">Alasan Izin</label>
                                    <textarea id="izinReason" name="keterangan" class="manual-field" rows="3" maxlength="1000"
                                        style="width:100%;max-width:100%;box-sizing:border-box;resize:vertical;padding:12px;border:1px solid #d9e2e8;border-radius:12px;background:#f7fafb;color:#203544;"
                                        placeholder="Jelaskan alasan Anda mengajukan izin..." @disabled($statusAbsensiAwal !== 'izin' || $izinSudahTercatat) @required($statusAbsensiAwal === 'izin' && ! $izinSudahTercatat)>{{ old('keterangan') }}</textarea>
                                    <small style="display:block;margin:6px 0 14px;color:#64748b;">1 hari cuti tahunan akan dipotong setelah izin diverifikasi. Izin cukup dikirim satu kali.</small>
                                </div>
                                @if ($izinSudahTercatat)
                                    <div class="manual-note manual-izin-recorded" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>Izin sudah tercatat. Tidak perlu melakukan absen lagi pada tanggal ini.</span></div>
                                @endif
                                <button type="submit" form="attendanceForm"
                                    class="manual-submit" id="submitAttendanceButton"
                                    @disabled($izinSudahTercatat || ($jenisPresensiAwal === 'masuk' ? !$bisaAbsenMasuk : !$bisaAbsenPulang))>
                                    <i class="fa-solid {{ $izinSudahTercatat ? 'fa-check' : 'fa-user-check' }}"></i>
                                    {{ $izinSudahTercatat ? 'Izin Sudah Tercatat' : ($lemburAktif ? 'Kirim Presensi Lembur' : 'Kirim Presensi') }}
                                </button>

                                @unless ($izinSudahTercatat)
                                <div class="manual-note">
                                    <i class="fa-solid fa-shield-halved"></i>
                                    <span>
                                        @if ($lemburAktif)
                                            Presensi pulang lembur boleh dari luar kantor. Koordinat GPS, akurasi dan foto tetap wajib dicatat.
                                        @elseif (($pegawai->jenis_pegawai ?? 'pegawai') === 'operator')
                                            Presensi operator menggunakan shift pada jadwal harian yang diterbitkan Atasan.
                                        @else
                                            Pilih Hadir (Bekerja Di Luar) untuk presensi di luar area kantor.
                                            Koordinat GPS dan foto tetap dicatat untuk verifikasi.
                                        @endif
                                    </span>
                                </div>
                                @endunless
                            </section>
                            </div>
                        </div>
                    </div>
                </form>
            </fieldset>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        (() => {
            const statusInput = document.getElementById('status');
            const typeInput = document.getElementById('jenisPresensi');
            const typeButtons = document.querySelectorAll('[data-presensi]');
            const submitButton = document.getElementById('submitAttendanceButton');

            if (!statusInput || !typeInput || !submitButton) return;

            const schedules = JSON.parse(statusInput.dataset.attendanceScheduleOptions || '{}');
            const izinRecorded = @json($izinSudahTercatat);
            const izinField = document.getElementById('izinReasonField');
            const izinReason = document.getElementById('izinReason');
            const entryRange = document.getElementById('attendanceEntryRange');
            const exitRange = document.getElementById('attendanceExitRange');
            const scheduleMessage = document.getElementById('attendanceScheduleMessage');
            const scheduleHelp = document.getElementById('attendanceScheduleHelp');
            const scheduleBanner = document.getElementById('attendanceScheduleBanner');

            const clock = document.getElementById('attendanceClock');
            const serverStart = Number(clock?.dataset.serverTimestamp) * 1000;
            const openedAt = performance.now();

            function updateSchedule() {
                const izinSelected = statusInput.value === 'izin' && !izinRecorded;
                izinField.hidden = !izinSelected;
                izinReason.disabled = !izinSelected;
                izinReason.required = izinSelected;
                const schedule = schedules[statusInput.value];
                const hasSchedule = schedule?.tersedia === true;

                entryRange.textContent = schedule?.rentang_masuk
                    ? schedule.rentang_masuk.join(' - ') + ' WIB'
                    : 'Belum diatur';
                exitRange.textContent = schedule?.lembur
                    ? 'Lembur · sampai ' + schedule.rentang_pulang[1] + ' WIB'
                    : schedule?.rentang_pulang
                        ? schedule.rentang_pulang.join(' - ') + ' WIB'
                        : 'Belum diatur';

                if (schedule?.lembur) {
                    const timer = document.getElementById('attendanceOvertimeDuration');
                    const current = Math.floor((serverStart + performance.now() - openedAt) / 1000);
                    const [start, deadline] = schedule.rentang_pulang_timestamp;
                    if (timer) {
                        if (current < start) timer.textContent = 'Lembur belum dimulai';
                        else if (current > deadline) timer.textContent = 'Batas waktu absen lembur terlewati';
                        else {
                            const seconds = Math.max(0, current - start);
                            timer.textContent = 'Durasi lembur: ' + Math.floor(seconds / 3600) + ' jam '
                                + Math.floor((seconds % 3600) / 60) + ' menit ' + seconds % 60 + ' detik';
                        }
                    }
                }

                if (scheduleMessage && scheduleHelp) {
                    scheduleMessage.textContent = hasSchedule
                        ? (schedule.lembur ? 'Presensi lembur aktif' : 'Jadwal presensi hari ini')
                        : 'Jadwal presensi belum tersedia';
                    scheduleHelp.hidden = hasSchedule;
                }

                scheduleBanner?.classList.toggle('is-unavailable', !hasSchedule);

                typeButtons.forEach((button) => {
                    if (izinRecorded) {
                        button.dataset.available = 'false';
                        button.classList.remove('selected');
                        button.querySelector('i').className = 'fa-solid fa-check';
                        button.querySelector('small')?.remove();
                        return;
                    }
                    const type = button.dataset.presensi;
                    const rawBounds = schedule?.['rentang_' + type + '_timestamp'];
                    const bounds = rawBounds ? [...rawBounds] : null;
                    const current = (serverStart + performance.now() - openedAt) / 1000;
                    if (bounds && bounds[1] < bounds[0]) {
                        if (current <= bounds[1]) bounds[0] -= 86400;
                        else bounds[1] += 86400;
                    }
                    const available = !izinRecorded && hasSchedule && button.dataset.completed !== 'true' && (bounds && Number.isFinite(current)
                        ? current >= bounds[0] && current <= bounds[1]
                        : schedule['bisa_' + type]);
                    button.dataset.available = available ? 'true' : 'false';
                    button.dataset.range = schedule?.['rentang_' + type]?.join(' - ') || '';
                    button.dataset.windowState = !bounds ? 'missing' : current < bounds[0] ? 'early' : 'closed';
                    const locked = !available && button.dataset.completed !== 'true';
                    let icon = button.dataset.completed === 'true' ? 'fa-check' : locked ? 'fa-lock' : type === 'masuk' ? 'fa-arrow-right-to-bracket' : 'fa-arrow-right-from-bracket';
                    let missed = false;
                    let duration = '';
                    if (type === 'masuk') {
                        const label = button.querySelector('[data-entry-label]');
                        if (button.dataset.completed === 'true') {
                            if (button.dataset.entryState === 'late') {
                                icon = 'fa-clock';
                            }
                        } else {
                            missed = locked && hasSchedule && !!button.dataset.missingAfter
                                && Number.isFinite(current) && current > Number(button.dataset.missingAfter);
                            button.dataset.entryState = missed ? 'missed' : 'waiting';
                            label.textContent = missed ? 'Tidak absen' : 'Masuk';
                            button.setAttribute('aria-label', label.textContent);
                            if (missed) icon = 'fa-circle-xmark';
                        }
                    }
                    if (type === 'pulang' && button.dataset.completed === 'true' && button.dataset.overtimeDuration) {
                        duration = '+ ' + button.dataset.overtimeDuration;
                    }
                    button.querySelector('i').className = 'fa-solid ' + icon;
                    button.querySelector('small')?.remove();
                    if (duration) {
                        const note = document.createElement('small');
                        note.textContent = duration;
                        button.append(note);
                    } else if (locked && !missed) {
                        const note = document.createElement('small');
                        note.textContent = button.dataset.windowState === 'early' ? 'Belum dibuka' : button.dataset.windowState === 'missing' ? 'Jadwal belum tersedia' : 'Di luar rentang';
                        button.append(note);
                    }
                });

                const selectedButton = document.querySelector(
                    `[data-presensi="${typeInput.value}"]`
                );
                submitButton.disabled = izinRecorded || selectedButton?.dataset.available !== 'true'
                    || selectedButton?.dataset.completed === 'true';
            }

            statusInput.addEventListener('change', updateSchedule);
            updateSchedule();
            window.setInterval(updateSchedule, 1000);
        })();

        (() => {
            const clock = document.getElementById('attendanceClock');
            const dateElement = document.getElementById('attendanceClockDate');
            const timeElement = document.getElementById('attendanceClockTime');

            if (!clock || !dateElement || !timeElement) return;

            const serverTimestamp = Number(clock.dataset.serverTimestamp);
            if (!Number.isFinite(serverTimestamp)) return;

            const serverTime = serverTimestamp * 1000;
            const pageOpenedAt = performance.now();

            const dateFormatter = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                weekday: 'long',
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            });

            const timeFormatter = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23'
            });

            const updateClock = () => {
                const currentTime = new Date(
                    serverTime + performance.now() - pageOpenedAt
                );

                dateElement.textContent = dateFormatter.format(currentTime);
                timeElement.textContent = timeFormatter.format(currentTime);
            };

            updateClock();
            window.setInterval(updateClock, 250);
        })();

        (() => {
            const openDialog = (dialog) => {
                if (!dialog) return;

                if (typeof dialog.showModal === 'function') {
                    if (!dialog.open) dialog.showModal();
                } else {
                    dialog.setAttribute('open', '');
                }
            };

            const closeDialog = (dialog) => {
                if (typeof dialog?.close === 'function') {
                    dialog.close();
                } else {
                    dialog?.removeAttribute('open');
                }
            };

            const holidayDialog = document.getElementById('holidayDialog');
            const warningDialog = document.getElementById('attendanceWarningDialog');
            const successDialog = document.getElementById('attendanceSuccessDialog');

            if (holidayDialog) {
    const main = document.getElementById('mainContent')
        || holidayDialog.closest('.attendance-dashboard-page');

    const overlay = document.createElement('div');
    overlay.className = 'attendance-locked-overlay';

    if (main) {
        main.classList.add('attendance-content-locked');
        main.appendChild(overlay);
        overlay.appendChild(holidayDialog);

        Array.from(main.children).forEach((element) => {
            if (element !== overlay) {
                element.inert = true;
            }
        });
    }

    holidayDialog.setAttribute('open', '');
    holidayDialog.setAttribute('aria-modal', 'false');

    holidayDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
    });

    holidayDialog.addEventListener('close', () => {
        holidayDialog.setAttribute('open', '');
    });

    return;
}
            openDialog(successDialog);

            document.getElementById('closeAttendanceSuccessDialog')
                ?.addEventListener('click', () => closeDialog(successDialog));

            const showAttendanceRecord = (button) => {
                if (!warningDialog || !button || button.dataset.completed !== 'true') return;

                const jenis = button.dataset.presensi === 'masuk' ? 'Masuk' : 'Pulang';
                const title = document.getElementById('attendanceWarningDialogTitle');
                const message = document.getElementById('attendanceWarningMessage');
                const record = document.getElementById('attendanceRecordDetail');

                const izin = button.dataset.izinRecorded === 'true';
                const late = !izin && jenis === 'Masuk' && button.dataset.entryState === 'late';
                const overtime = jenis === 'Pulang' && Boolean(button.dataset.overtimeDuration);
                document.getElementById('attendanceRecordOvertimeStatusRow').hidden = !overtime;
                document.getElementById('attendanceRecordOvertimeDurationRow').hidden = !overtime;
                document.getElementById('attendanceRecordOvertimeDuration').textContent = overtime ? '+ ' + button.dataset.overtimeDuration : '';
                title.textContent = izin ? 'Izin Sudah Tercatat' : late ? 'Hadir telat' : overtime ? 'Sudah Absen Pulang Lembur' : 'Sudah Absen ' + jenis;
                document.getElementById('attendanceRecordLateRow').hidden = !late;
                document.getElementById('attendanceRecordLateDuration').textContent = late ? button.dataset.entryDuration : '';
                warningDialog.classList.toggle('attendance-late-dialog', late);
                message.textContent = izin ? 'Izin Anda sudah tercatat untuk tanggal ini.' : overtime ? 'Presensi pulang lembur Anda sudah tercatat.' : 'Presensi ' + jenis.toLowerCase() + ' Anda sudah tercatat.';
                document.getElementById('attendanceRecordDate').textContent = button.dataset.recordDate;
                document.getElementById('attendanceRecordTime').textContent = button.dataset.recordTime;
                record.hidden = !button.dataset.recordDate || !button.dataset.recordTime;
                warningDialog.classList.add('attendance-record-dialog');
                warningDialog.querySelector('.manual-holiday-dialog-icon i').className = late ? 'fa-solid fa-clock' : 'fa-solid fa-circle-check';
                openDialog(warningDialog);
            };

            document.querySelectorAll('[data-presensi]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (button.dataset.izinRecorded === 'true') {
                        const recorded = document.querySelector('[data-izin-recorded="true"][data-completed="true"]');
                        if (recorded) showAttendanceRecord(recorded);
                        return;
                    }
                    if (button.dataset.completed === 'true') {
                        showAttendanceRecord(button);
                        return;
                    }
                    if (button.dataset.available === 'true' || !warningDialog) return;
                    const jenis = button.dataset.presensi === 'masuk' ? 'Masuk' : 'Pulang';
                    const state = button.dataset.windowState;
                    document.getElementById('attendanceWarningDialogTitle').textContent = state === 'early' ? 'Belum Waktu Absen ' + jenis : state === 'missing' ? 'Jadwal Belum Tersedia' : 'Rentang Absen ' + jenis + ' Ditutup';
                    document.getElementById('attendanceWarningMessage').textContent = button.dataset.range ? 'Rentang presensi ' + jenis.toLowerCase() + ': ' + button.dataset.range + ' WIB.' : 'Hubungi admin untuk mengatur jadwal presensi.';
                    document.getElementById('attendanceRecordDetail').hidden = true;
                    warningDialog.classList.remove('attendance-record-dialog', 'attendance-late-dialog');
                    warningDialog.querySelector('.manual-holiday-dialog-icon i').className = 'fa-solid fa-lock';
                    openDialog(warningDialog);
                });
            });

            if (warningDialog?.dataset.showOnLoad === 'true') {
                const button = Array.from(document.querySelectorAll('[data-presensi]')).find(
                    (item) => item.dataset.presensi === warningDialog.dataset.warningType
                        && item.dataset.completed === 'true'
                );
                if (button) {
                    showAttendanceRecord(button);
                } else {
                    openDialog(warningDialog);
                }
            }

            document.querySelectorAll('.close-attendance-warning')
                .forEach((button) => {
                    button.addEventListener('click', () => closeDialog(warningDialog));
                });
        })();

        (() => {
            const typeInput = document.getElementById('jenisPresensi');
            const typeButtons = document.querySelectorAll('[data-presensi]');
            const submitButton = document.getElementById('submitAttendanceButton');

            function updateSubmitAvailability() {
                const selectedButton = document.querySelector(`[data-presensi="${typeInput.value}"]`);
                submitButton.disabled = selectedButton?.dataset.izinRecorded === 'true'
                    || selectedButton?.dataset.available !== 'true'
                    || selectedButton?.dataset.completed === 'true';
            }

            typeButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    if (button.dataset.completed === 'true' || button.dataset.available !== 'true') return;

                    typeButtons.forEach((item) => item.classList.remove('selected'));
                    button.classList.add('selected');
                    typeInput.value = button.dataset.presensi;
                    updateSubmitAvailability();
                });
            });

            updateSubmitAvailability();
        })();

        (() => {
            const input = document.getElementById('manualPhotoInput');
            const preview = document.getElementById('manualPhotoPreview');
            const image = document.getElementById('manualPhotoImage');
            const video = document.getElementById('manualCameraVideo');
            const takeButton = document.getElementById('manualPhotoButton');
            const retakeButton = document.getElementById('manualRetakeButton');
            const floatingButton = document.getElementById('manualFloatingRetake');
            const photoStatus = document.getElementById('manualPhotoStatus');
            if (!input || !preview || !image || !video || !takeButton || !retakeButton) return;

            let stream = null;
            let previewUrl = null;
            let opening = false;
            const stopCamera = () => {
                if (stream) stream.getTracks().forEach(track => track.stop());
                stream = null;
                video.srcObject = null;
                video.hidden = true;
                preview.classList.remove('is-camera-live');
            };

            const openCamera = async () => {
                if (opening) return;
                if (!navigator.mediaDevices?.getUserMedia) {
                    alert('Kamera langsung membutuhkan HTTPS atau localhost dan browser yang mendukung akses kamera.');
                    return;
                }
                opening = true;
                takeButton.disabled = true;
                try {
                    stopCamera();
                    stream = await navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }
                    });
                    video.srcObject = stream;
                    await video.play();
                    preview.classList.remove('has-preview');
                    preview.classList.add('is-camera-live');
                    video.hidden = false;
                    takeButton.innerHTML = '<i class="fa-solid fa-camera"></i> Jepret Foto';
                    photoStatus.textContent = 'Kamera aktif';
                    photoStatus.classList.remove('is-ready');
                } catch (error) {
                    stopCamera();
                    const message = error.name === 'NotAllowedError'
                        ? 'Izin kamera ditolak. Aktifkan izin kamera di pengaturan browser.'
                        : error.name === 'NotFoundError'
                            ? 'Kamera tidak ditemukan pada perangkat ini.'
                            : 'Kamera tidak dapat dibuka: ' + error.message;
                    alert(message);
                } finally {
                    opening = false;
                    takeButton.disabled = false;
                }
            };

            const capturePhoto = async () => {
                if (!stream || video.readyState < 2) return;
                const width = Math.min(video.videoWidth || 1280, 1280);
                const height = Math.round(width * (video.videoHeight || 960) / (video.videoWidth || 1280));
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                canvas.getContext('2d').drawImage(video, 0, 0, width, height);
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', .85));
                if (!blob) {
                    alert('Gagal mengambil foto. Silakan coba kembali.');
                    return;
                }
                if (blob.size > 5 * 1024 * 1024) {
                    alert('Foto melebihi batas 5 MB.');
                    return;
                }
                const file = new File([blob], 'absensi-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                const transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = URL.createObjectURL(file);
                image.src = previewUrl;
                stopCamera();
                preview.classList.add('has-preview');
                photoStatus.textContent = 'Sudah diambil';
                photoStatus.classList.add('is-ready');
                takeButton.innerHTML = '<i class="fa-solid fa-camera"></i> Ambil Ulang Foto';
                retakeButton.disabled = false;
            };

            takeButton.addEventListener('click', () => stream ? capturePhoto() : openCamera());
            retakeButton.addEventListener('click', openCamera);
            floatingButton?.addEventListener('click', openCamera);
            window.addEventListener('pagehide', () => {
                stopCamera();
                if (previewUrl) URL.revokeObjectURL(previewUrl);
            });
            document.addEventListener('visibilitychange', () => {
                if (document.hidden && stream) {
                    stopCamera();
                    takeButton.innerHTML = '<i class="fa-solid fa-camera"></i> Buka Kamera';
                }
            });
        })();

        (() => {
            const form = document.getElementById('attendanceForm');
            const typeInput = document.getElementById('jenisPresensi');
            const statusInput = document.getElementById('status');
            const refreshButton = document.getElementById('refreshGpsButton');
            const latitudeInput = document.getElementById('latitude');
            const longitudeInput = document.getElementById('longitude');
            const accuracyInput = document.getElementById('accuracy');
            const locationTitle = document.getElementById('gpsLocationTitle');
            const coordinates = document.getElementById('gpsCoordinates');
            const status = document.getElementById('gpsStatus');
            const mapElement = document.getElementById('attendanceMap');
            const submitButton = document.getElementById('submitAttendanceButton');
            const photoInput = document.getElementById('manualPhotoInput');

            if (
                !form || !typeInput || !refreshButton ||
                !statusInput ||
                !latitudeInput || !longitudeInput || !accuracyInput ||
                !locationTitle || !coordinates || !status || !mapElement
            ) {
                return;
            }

            const geofenceData = @json($geofence);

            const MAX_ACCURACY = 25;
            const TARGET_ACCURACY = 10;
            const MAX_LOCATION_AGE = 15000;
            const GPS_TIMEOUT = 30000;

            let lastPosition = null;
            let latestPosition = null;
            let watchId = null;
            let userMarker = null;
            let accuracyCircle = null;
            let submitting = false;
            let gpsStartedAt = 0;

            const map = window.L ? L.map(mapElement) : null;

            if (map) {
                L.tileLayer(
                    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                    {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    }
                ).addTo(map);

                const geofenceLayer = L.geoJSON(geofenceData, {
                    style: {
                        color: '#0875ad',
                        weight: 3,
                        fillColor: '#0875ad',
                        fillOpacity: 0.16
                    }
                }).addTo(map);

                const officeMarkerIcon = L.icon({
                    iconUrl: @json(asset('img/kantor-marker.png')),
                    iconSize: [44, 44],
                    iconAnchor: [22, 44],
                    popupAnchor: [0, -42]
                });

                geofenceData.features.forEach((feature) => {
                    const { name, center_lat: latitude, center_lng: longitude } =
                        feature.properties || {};

                    if (
                        !name ||
                        !Number.isFinite(Number(latitude)) ||
                        !Number.isFinite(Number(longitude))
                    ) {
                        return;
                    }

                    L.marker([Number(latitude), Number(longitude)], {
                        icon: officeMarkerIcon,
                        title: name,
                        alt: name
                    })
                        .bindPopup(name)
                        .addTo(map);
                });

                map.fitBounds(geofenceLayer.getBounds(), {
                    padding: [20, 20]
                });
            }

            const pointInRing = (longitude, latitude, ring) => {
                let inside = false;

                for (
                    let i = 0, j = ring.length - 1;
                    i < ring.length;
                    j = i++
                ) {
                    const [xi, yi] = ring[i];
                    const [xj, yj] = ring[j];

                    const cross =
                        (longitude - xi) * (yj - yi) -
                        (latitude - yi) * (xj - xi);

                    if (
                        Math.abs(cross) < 1e-12 &&
                        longitude >= Math.min(xi, xj) &&
                        longitude <= Math.max(xi, xj) &&
                        latitude >= Math.min(yi, yj) &&
                        latitude <= Math.max(yi, yj)
                    ) {
                        return true;
                    }

                    if ((yi > latitude) !== (yj > latitude)) {
                        const intersectionX =
                            xi + (latitude - yi) *
                            (xj - xi) / (yj - yi);

                        if (longitude < intersectionX) {
                            inside = !inside;
                        }
                    }
                }

                return inside;
            };

            const detectOffice = (latitude, longitude) => {
                for (const feature of geofenceData.features) {
                    const rings = feature.geometry.coordinates;

                    if (!pointInRing(longitude, latitude, rings[0])) {
                        continue;
                    }

                    let insideHole = false;
                    for (let i = 1; i < rings.length; i++) {
                        if (pointInRing(longitude, latitude, rings[i])) {
                            insideHole = true;
                            break;
                        }
                    }

                    if (!insideHole) return feature.properties;
                }

                return null;
            };

            const setGpsStatus = (message, valid = false) => {
                status.textContent = message;
                status.style.color = valid
                    ? 'var(--pr-success, #198754)'
                    : '';
            };

            const clearLocation = () => {
                lastPosition = null;
                latitudeInput.value = '';
                longitudeInput.value = '';
                accuracyInput.value = '';
            };

            const isFresh = (position) => {
                return position &&
                    Number.isFinite(position.timestamp) &&
                    Date.now() >= position.timestamp &&
                    Date.now() - position.timestamp <= MAX_LOCATION_AGE;
            };

            const isValidPosition = (position) => {
                if (!isFresh(position)) return false;

                const { latitude, longitude, accuracy } = position.coords;
                const office = detectOffice(latitude, longitude);
                const outsideAllowed = ['dinas_luar', 'lembur', 'izin'].includes(statusInput.value);
                const accuracyValid = statusInput.value === 'izin' || (outsideAllowed
                    ? !office || accuracy <= MAX_ACCURACY
                    : accuracy <= MAX_ACCURACY);

                return (
                    Number.isFinite(latitude) &&
                    Number.isFinite(longitude) &&
                    Number.isFinite(accuracy) &&
                    accuracy >= 0 &&
                    accuracyValid &&
                    (office || outsideAllowed)
                );
            };

            const updateMap = (position) => {
                if (!map) return;

                const { latitude, longitude, accuracy } = position.coords;
                const point = [latitude, longitude];

                if (!userMarker) {
                    userMarker = L.circleMarker(point, {
                        radius: 8,
                        color: '#ffffff',
                        weight: 2,
                        fillColor: '#2563eb',
                        fillOpacity: 1
                    }).addTo(map);
                    map.setView(point, 18);
                } else {
                    userMarker.setLatLng(point);
                }

                if (!accuracyCircle) {
                    accuracyCircle = L.circle(point, {
                        radius: accuracy,
                        color: '#f59e0b',
                        fillColor: '#f59e0b',
                        fillOpacity: 0.08,
                        weight: 1
                    }).addTo(map);
                } else {
                    accuracyCircle.setLatLng(point);
                    accuracyCircle.setRadius(accuracy);
                }

                if (!map.getBounds().contains(point)) {
                    map.panTo(point);
                }
            };

            const displayPosition = (position) => {
                const { latitude, longitude, accuracy } = position.coords;

                const office = detectOffice(latitude, longitude);
                const inside = office !== null;
                const accurate = accuracy <= MAX_ACCURACY;
                const fresh = isFresh(position);
                const outsideAllowed = ['dinas_luar', 'lembur', 'izin'].includes(statusInput.value);
                const accuracyValid = statusInput.value === 'izin' || (outsideAllowed
                    ? !inside || accurate
                    : accurate);
                const valid = (inside || outsideAllowed) && accuracyValid && fresh;

                coordinates.textContent =
                    `${latitude.toFixed(7)}, ${longitude.toFixed(7)}`;

                updateMap(position);

                if (!fresh) {
                    locationTitle.textContent = 'GPS BELUM DIPERBARUI';
                } else if (!inside) {
                    locationTitle.textContent = outsideAllowed
                        ? (statusInput.value === 'lembur' ? 'LOKASI LUAR VALID UNTUK LEMBUR' : (statusInput.value === 'izin' ? 'LOKASI LUAR VALID UNTUK IZIN' : 'LOKASI LUAR VALID UNTUK DINAS LUAR'))
                        : 'LOKASI DI LUAR AREA KANTOR';
                } else if (!accuracyValid) {
                    locationTitle.textContent = 'AKURASI GPS BELUM CUKUP';
                } else {
                    locationTitle.textContent =
                        `LOKASI VALID: ${office.name.toUpperCase()}`;
                }

                const accuracyText = `Akurasi lokasi ±${Math.round(accuracy)} meter.`;

                if (valid) {
                    lastPosition = position;
                    latitudeInput.value = latitude.toFixed(8);
                    longitudeInput.value = longitude.toFixed(8);
                    accuracyInput.value = accuracy.toFixed(2);

                    setGpsStatus(
                        `${accuracyText} ${inside
                            ? `${office.name} terdeteksi dan lokasi diperbarui otomatis.`
                            : (statusInput.value === 'lembur' ? 'Lokasi luar diizinkan untuk lembur dan dicatat untuk verifikasi.' : (statusInput.value === 'izin' ? 'Lokasi luar diizinkan untuk izin dan dicatat untuk verifikasi.' : 'Lokasi luar diizinkan untuk status Bekerja Di Luar dan dicatat untuk verifikasi, meskipun akurasi laptop terbatas.'))}`,
                        true
                    );
                } else {
                    clearLocation();

                    const locationIssue = !inside && !outsideAllowed
                        ? 'Titik di luar area kantor. Periksa Layanan lokasi Windows dan Wi-Fi di laptop, lalu klik Cari Ulang.'
                        : !accurate
                            ? 'Akurasi lebih dari 25 meter. Periksa izin lokasi Windows/browser dan Wi-Fi.'
                            : 'Menunggu koordinat terbaru.';

                    setGpsStatus(`${accuracyText} ${locationIssue}`);
                }
            };

            const stopGps = () => {
                if (watchId !== null && navigator.geolocation) {
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
            };

            const startGps = () => {
                if (!window.isSecureContext) {
                    clearLocation();
                    locationTitle.textContent = 'HTTPS DIPERLUKAN';
                    setGpsStatus('GPS memerlukan HTTPS atau localhost.');
                    return;
                }

                if (!navigator.geolocation) {
                    clearLocation();
                    locationTitle.textContent = 'GPS TIDAK TERSEDIA';
                    setGpsStatus('Browser tidak mendukung geolokasi.');
                    return;
                }

                stopGps();
                clearLocation();
                latestPosition = null;

                gpsStartedAt = Date.now();
                locationTitle.textContent = 'MEMBACA GPS SECARA REAL-TIME';
                coordinates.textContent = 'Menunggu koordinat perangkat...';

                setGpsStatus('GPS aktif. Mencari lokasi dengan akurasi tinggi...');

                watchId = navigator.geolocation.watchPosition(
                    (position) => {
                        if (submitting) return;

                        if (
                            !Number.isFinite(position.coords.latitude) ||
                            !Number.isFinite(position.coords.longitude) ||
                            !Number.isFinite(position.coords.accuracy) ||
                            !isFresh(position)
                        ) {
                            return;
                        }

                        latestPosition = position;
                        displayPosition(position);
                    },
                    (error) => {
                        if (submitting) return;

                        clearLocation();

                        const messages = {
                            1: 'Izin lokasi ditolak. Aktifkan izin lokasi akurat untuk browser.',
                            2: 'Lokasi tidak tersedia. Pastikan layanan lokasi perangkat dan Wi-Fi aktif.',
                            3: 'GPS belum mendapat posisi. Sistem tetap mencoba membaca lokasi.'
                        };

                        locationTitle.textContent = 'MENUNGGU GPS';

                        setGpsStatus(
                            messages[error.code] ||
                            'Terjadi kesalahan saat membaca GPS.'
                        );

                        if (error.code === 1) {
                            stopGps();
                        }
                    },
                    {
                        enableHighAccuracy: true,
                        maximumAge: 0,
                        timeout: GPS_TIMEOUT
                    }
                );
            };

            refreshButton.addEventListener('click', startGps);
            statusInput.addEventListener('change', () => {
                if (latestPosition) {
                    displayPosition(latestPosition);
                }
            });

            window.setInterval(() => {
                if (submitting) return;

                if (lastPosition && !isFresh(lastPosition)) {
                    clearLocation();
                    locationTitle.textContent = 'MENUNGGU GPS TERBARU';
                    setGpsStatus('Koordinat kedaluwarsa. Menunggu pembaruan otomatis.');
                }

                if (
                    watchId !== null &&
                    Date.now() - gpsStartedAt > GPS_TIMEOUT &&
                    !lastPosition &&
                    !document.hidden
                ) {
                    setGpsStatus(
                        'GPS masih mencari lokasi yang memenuhi syarat. ' +
                        'Di laptop, aktifkan Layanan lokasi Windows dan Wi-Fi. ' +
                        'Laptop tanpa GPS fisik mungkin tetap kurang akurat.'
                    );
                }
            }, 1000);

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    stopGps();
                    clearLocation();
                    locationTitle.textContent = 'GPS DIJEDA';
                    setGpsStatus('GPS dijeda saat halaman tidak aktif.');
                } else if (!submitting) {
                    startGps();
                }
            });

            form.addEventListener('submit', (event) => {
                const selectedButton = document.querySelector(
                    `[data-presensi="${typeInput.value}"]`
                );

                if (selectedButton?.dataset.izinRecorded === 'true' || selectedButton?.dataset.completed === 'true') {
                    event.preventDefault();
                    selectedButton.click();
                    return;
                }

                if (!lastPosition || !isValidPosition(lastPosition)) {
                    event.preventDefault();
                    clearLocation();
                    locationTitle.textContent = 'GPS BELUM VALID';

                    setGpsStatus(
                        'Presensi belum dapat dikirim. ' +
                        (['dinas_luar', 'lembur', 'izin'].includes(statusInput.value)
                            ? 'Tunggu GPS akurat dan diperbarui.'
                            : 'Tunggu GPS akurat dan berada di dalam area kantor.')
                    );
                    return;
                }

                if (!photoInput?.files?.length) {
                    event.preventDefault();
                    alert('Ambil foto terlebih dahulu.');
                    return;
                }

                const { latitude, longitude, accuracy } = lastPosition.coords;

                latitudeInput.value = latitude.toFixed(8);
                longitudeInput.value = longitude.toFixed(8);
                accuracyInput.value = accuracy.toFixed(2);

                submitting = true;
                stopGps();

                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.textContent = 'Mengirim Presensi...';
                }
            });

            window.addEventListener('pagehide', stopGps);

            if (!form.closest('fieldset')?.disabled) {
                startGps();
            } else {
                locationTitle.textContent = 'PRESENSI DINONAKTIFKAN';
                setGpsStatus('GPS tidak dijalankan karena presensi sedang dinonaktifkan.');
            }
        })();
    </script>
@endpush
