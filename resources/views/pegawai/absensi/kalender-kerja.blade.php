@extends(in_array($attendanceRoute, ['atasan.absensi-saya', 'kepala_bagian.absensi-saya'], true) ? 'layouts.app' : 'layouts.apps')

@section('title', 'Kalender Kerja Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pegawai/absensi/kalender-kerja.css') }}?v={{ filemtime(public_path('css/pegawai/absensi/kalender-kerja.css')) }}">
@endpush

@section('content')
    @php
        $route = $attendanceRoute . '.kalender-kerja';
        $previous = $month->copy()->subMonthNoOverflow();
        $next = $month->copy()->addMonthNoOverflow();
        $offset = $month->dayOfWeekIso - 1;
    @endphp
    <div class="work-calendar {{ $operator ? 'work-calendar--operator' : '' }}">
        <header class="work-calendar-heading">
            <a class="work-calendar-back" href="{{ route($attendanceRoute . '.index') }}" aria-label="Kembali ke presensi">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            </a>
            <div>
                <h1>Kalender Kerja Saya</h1>
                <p>{{ $operator ? 'Jadwal shift dan riwayat presensi Anda.' : 'Jadwal kerja dan riwayat presensi Anda.' }}</p>
            </div>
        </header>

        <section class="work-calendar-card" aria-label="Kalender presensi">
            <div class="work-calendar-toolbar">
                @if ($previous->year >= 2026)
                    <a href="{{ route($route, ['bulan' => $previous->month, 'tahun' => $previous->year]) }}" aria-label="Bulan sebelumnya"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                @else
                    <span class="work-calendar-nav-disabled" aria-hidden="true"><i class="fa-solid fa-chevron-left"></i></span>
                @endif
                <h2>{{ $month->copy()->locale('id')->translatedFormat('F Y') }}</h2>
                @if ($next->year <= 2100)
                    <a href="{{ route($route, ['bulan' => $next->month, 'tahun' => $next->year]) }}" aria-label="Bulan berikutnya"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                @else
                    <span class="work-calendar-nav-disabled" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                @endif
            </div>
            <div class="work-calendar-weekdays" aria-hidden="true">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                    <span>{{ $weekday }}</span>
                @endforeach
            </div>
            <div class="work-calendar-grid">
                @for ($i = 0; $i < $offset; $i++)
                    <span class="work-calendar-empty" aria-hidden="true"></span>
                @endfor
                @foreach ($days as $key => $day)
                    <button type="button"
                        class="work-calendar-day work-calendar-day--{{ $day['marker'] }} {{ $day['holiday'] ? 'is-holiday' : '' }} {{ $key === $today ? 'is-today' : '' }}"
                        data-calendar-date="{{ $key }}"
                        aria-label="{{ $day['title'] }}: {{ $day['holiday'] ? ($day['reason'] ?? $day['label']) : $day['label'] }}{{ $day['shift'] ? ', Shift ' . $day['shift'] : '' }}. Lihat detail."
                        @if ($key === $today) aria-current="date" @endif>
                        @if ($day['has_record'] && ! $day['holiday'])
                            <i class="fa-solid fa-clock-rotate-left work-calendar-history" aria-hidden="true"></i>
                        @endif
                        <span class="work-calendar-number">{{ $day['number'] }}</span>
                        @if ($operator && $day['shift'])
                            <span class="work-calendar-shift">{{ $day['shift'] }}</span>
                        @endif
                        @if (! $day['holiday'])
                            <span class="work-calendar-dot" aria-hidden="true"></span>
                        @endif
                    </button>
                @endforeach
                @for ($i = ($offset + count($days)) % 7; $i > 0 && $i < 7; $i++)
                    <span class="work-calendar-empty" aria-hidden="true"></span>
                @endfor
            </div>
        </section>

        <section class="work-calendar-legend-card" aria-labelledby="workCalendarLegendTitle">
            <h2 class="work-calendar-legend-title" id="workCalendarLegendTitle">Keterangan</h2>
            <div class="work-calendar-legend">
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--pending"></i></span>
                    <span class="work-calendar-legend-label">Belum absen</span>
                </span>
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--awaiting"></i></span>
                    <span class="work-calendar-legend-label">Menunggu absen</span>
                </span>
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--complete"></i></span>
                    <span class="work-calendar-legend-label">Absen lengkap</span>
                </span>
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--warning"></i></span>
                    <span class="work-calendar-legend-label">Terlambat</span>
                </span>
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--missing"></i></span>
                    <span class="work-calendar-legend-label">Tidak absen</span>
                </span>
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--incomplete"></i></span>
                    <span class="work-calendar-legend-label">Absen tidak lengkap</span>
                </span>
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--excused"></i></span>
                    <span class="work-calendar-legend-label">Cuti / izin / sakit</span>
                </span>
                <span class="work-calendar-legend-item">
                    <span class="work-calendar-legend-icon" aria-hidden="true"><i class="work-calendar-key work-calendar-key--holiday"></i></span>
                    <span class="work-calendar-legend-label">Hari libur</span>
                </span>
            </div>
            @if ($operator)
                <div class="work-calendar-legend-footer">
                    <p class="work-calendar-shift-guide">I, II, III = shift kerja &nbsp;·&nbsp; L = libur shift</p>
                </div>
            @endif
        </section>

        <dialog class="work-calendar-dialog" id="workCalendarDetail" aria-labelledby="workCalendarDetailTitle">
            <div class="work-calendar-dialog-head">
                <span class="work-calendar-dialog-icon" id="workCalendarDetailIcon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                <button type="button" class="work-calendar-close" data-calendar-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                <h2 id="workCalendarDetailTitle">Riwayat Presensi</h2>
                <p id="workCalendarDetailDate"></p>
            </div>
            <div class="work-calendar-dialog-body">
                <div id="workCalendarDetailStatus" class="work-calendar-status"></div>
                <div class="work-calendar-detail-schedule" id="workCalendarScheduleSection">
                    <span class="work-calendar-schedule-icon" aria-hidden="true"><i class="fa-regular fa-clock"></i></span>
                    <div class="work-calendar-schedule-copy">
                        <span>Jadwal kerja</span>
                        <p id="workCalendarDetailSchedule"></p>
                    </div>
                </div>
                <div class="work-calendar-punches" id="workCalendarPunchSection">
                    <div><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i><span>Absen masuk</span><strong id="workCalendarDetailEntry"></strong></div>
                    <div><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span>Absen pulang</span><strong id="workCalendarDetailExit"></strong></div>
                </div>
                <p id="workCalendarDetailNote" class="work-calendar-note" hidden></p>
            </div>
        </dialog>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const days = @json($days);
            const dialog = document.getElementById('workCalendarDetail');
            if (!dialog) return;
            let trigger = null;
            function setText(id, value) {
                const element = document.getElementById(id);
                element.textContent = value || '';
                element.hidden = !value;
            }
            document.querySelectorAll('[data-calendar-date]').forEach(button => {
                button.addEventListener('click', () => {
                    const day = days[button.dataset.calendarDate];
                    if (!day) return;
                    trigger = button;
                    setText('workCalendarDetailDate', day.title);
                    const isHoliday = day.holiday;
                    dialog.classList.toggle('is-holiday-detail', isHoliday);
                    setText('workCalendarDetailTitle', isHoliday ? 'Hari Libur' : 'Riwayat Presensi');
                    const icon = document.querySelector('#workCalendarDetailIcon i');
                    icon.className = isHoliday ? 'fa-solid fa-calendar-xmark' : 'fa-solid fa-clock-rotate-left';
                    document.getElementById('workCalendarScheduleSection').hidden = isHoliday;
                    document.getElementById('workCalendarPunchSection').hidden = isHoliday;
                    setText('workCalendarDetailStatus', isHoliday ? (day.reason || day.label) : day.label);
                    const statusStyle = ['incomplete', 'awaiting'].includes(day.marker) ? day.marker : (day.state === 'neutral' ? day.marker : day.state);
                    document.getElementById('workCalendarDetailStatus').className = 'work-calendar-status work-calendar-status--' + statusStyle;
                    setText('workCalendarDetailSchedule', day.schedule);
                    setText('workCalendarDetailEntry', day.entry || 'Belum tercatat');
                    setText('workCalendarDetailExit', day.exit || 'Belum tercatat');
                    setText('workCalendarDetailNote', isHoliday ? '' : day.note);
                    if (typeof dialog.showModal === 'function') dialog.showModal();
                    else dialog.setAttribute('open', '');
                });
            });
            function close() {
                if (typeof dialog.close === 'function') dialog.close();
                else {
                    dialog.removeAttribute('open');
                    trigger?.focus();
                }
            }
            dialog.querySelectorAll('[data-calendar-close]').forEach(button => button.addEventListener('click', close));
            dialog.addEventListener('click', event => { if (event.target === dialog) close(); });
            dialog.addEventListener('close', () => trigger?.focus());
        })();
    </script>
@endpush
