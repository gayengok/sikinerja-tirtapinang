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
        $summaryLabels = ['complete' => 'Tepat waktu', 'incomplete' => 'Setengah', 'warning' => 'Terlambat', 'excused' => 'Izin / Cuti / Sakit', 'overtime' => 'Lembur', 'missing' => 'Tidak absen'];
        $workdays = collect($days)->where('workday', true)->count();
        $summary = [];
        foreach ($summaryLabels as $category => $label) {
            $summary[$category] = collect($days)->filter(fn ($day) => $category === 'overtime'
                ? $day['overtime'] !== null
                : $day['workday'] && str_replace('-verified', '', $day['marker']) === $category)->values()->all();
        }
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

        <section class="work-calendar-summary" aria-label="Rekap absensi bulanan">
            <div class="work-calendar-summary-grid">
                @foreach ($summaryLabels as $category => $label)
                    <button type="button" class="work-calendar-summary-button summary-{{ $category }}" data-summary="{{ $category }}">
                        <strong>{{ count($summary[$category]) }}<small>/{{ $workdays }}</small></strong><span>{{ $label }}</span>
                    </button>
                @endforeach
            </div>
        </section>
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
                            <span class="work-calendar-dot" aria-hidden="true">@if (str_ends_with($day['marker'], '-verified'))<i class="fa-solid fa-check"></i>@elseif ($day['marker'] === 'missing')<i class="fa-solid fa-xmark"></i>@endif</span>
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
                @foreach (['complete'=>'Tepat waktu', 'complete-verified'=>'Tepat waktu terverifikasi', 'warning'=>'Terlambat', 'warning-verified'=>'Terlambat terverifikasi', 'incomplete'=>'Absen setengah', 'incomplete-verified'=>'Setengah terverifikasi', 'pending'=>'Belum absen', 'awaiting'=>'Menunggu absen', 'excused'=>'Izin / Cuti / Sakit', 'missing'=>'Tidak absen', 'holiday'=>'Hari libur'] as $kind => $label)
                    <span class="work-calendar-legend-item">
                        <span class="work-calendar-legend-icon" aria-hidden="true"><i class="{{ str_ends_with($kind, '-verified') ? 'fa-solid fa-check' : ($kind === 'missing' ? 'fa-solid fa-xmark' : 'work-calendar-key') }} work-calendar-key--{{ $kind }}"></i></span>
                        <span class="work-calendar-legend-label">{{ $label }}</span>
                    </span>
                @endforeach
            </div>
            @if ($operator)
                <div class="work-calendar-legend-footer">
                    <p class="work-calendar-shift-guide">I, II, III = shift kerja &nbsp;·&nbsp; L = libur shift</p>
                </div>
            @endif
        </section>

        <dialog class="work-calendar-dialog" id="workCalendarSummary" aria-labelledby="workCalendarSummaryTitle">
            <div class="work-calendar-dialog-head"><button type="button" class="work-calendar-close" data-summary-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button><p id="workCalendarSummaryTitle">{{ $month->copy()->locale('id')->translatedFormat('F Y') }}</p></div>
            <div class="work-calendar-dialog-body" id="workCalendarSummaryList"></div>
        </dialog>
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
                <div class="work-calendar-detail-schedule" id="workCalendarReasonSection" hidden>
                    <span class="work-calendar-schedule-icon" aria-hidden="true"><i class="fa-solid fa-message"></i></span>
                    <div class="work-calendar-schedule-copy">
                        <span>Alasan Izin</span>
                        <p id="workCalendarDetailReason" style="white-space: pre-wrap; overflow-wrap: anywhere; font-weight: 500;"></p>
                    </div>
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
            const summary = @json($summary);
            const summaryDialog = document.getElementById('workCalendarSummary');
            const list = document.getElementById('workCalendarSummaryList');
            let summaryTrigger;
            const line = (parent, tag, value) => { const el = document.createElement(tag); el.textContent = value; parent.append(el); return el; };
            document.querySelectorAll('[data-summary]').forEach(button => button.addEventListener('click', () => {
                const category = button.dataset.summary;
                summaryTrigger = button;
                list.replaceChildren();
                if (!summary[category].length) line(list, 'p', 'Tidak ada data pada bulan ini.');
                summary[category].forEach(day => {
                    const item = document.createElement('article'); item.className = 'work-calendar-summary-item'; list.append(item);
                    line(item, 'strong', day.title);
                    if (category === 'missing') return;
                    if (category === 'excused') {
                        const isIzin = day.label === 'Izin';
                        line(item, 'p', isIzin ? 'Izin' : (day.leave_name || day.label)).className = 'summary-leave-name';
                        if (isIzin) line(item, 'p', day.description?.trim() || 'Alasan izin tidak tercatat.');
                        return;
                    }
                    const punches = document.createElement('div'); punches.className = 'work-calendar-punches'; item.append(punches);
                    [['Absen masuk', day.entry, day.late_duration], ['Absen pulang', day.exit, day.early_duration]].forEach(([label, value, delay], index) => {
                        const cell = document.createElement('div'); punches.append(cell); line(cell, 'span', label);
                        line(cell, 'strong', value || '—').className = value && value !== '—' ? '' : 'summary-empty-punch';
                        if (value && delay) line(cell, 'small', (index === 0 ? 'Telat ' : 'Pulang awal ') + delay).className = 'summary-delay';
                        if (index === 1 && value && day.overtime) line(cell, 'small', '+' + day.overtime).className = 'summary-extra';
                    });
                    if (day.verified) {
                        const badge = line(item, 'p', '✓ Sudah terverifikasi'); badge.className = 'summary-verified';
                    }
                });
                summaryDialog.showModal();
            }));
            summaryDialog.querySelector('[data-summary-close]').addEventListener('click', () => summaryDialog.close());
            summaryDialog.addEventListener('click', event => { if (event.target === summaryDialog) summaryDialog.close(); });
            summaryDialog.addEventListener('close', () => summaryTrigger?.focus());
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
                    const isExcused = !isHoliday && day.state === 'excused';
                    const isIzin = isExcused && day.label === 'Izin';
                    const hidePunches = isHoliday || isExcused;
                    dialog.classList.toggle('is-holiday-detail', isHoliday);
                    setText('workCalendarDetailTitle', isHoliday ? 'Hari Libur' : 'Riwayat Presensi');
                    const icon = document.querySelector('#workCalendarDetailIcon i');
                    icon.className = isHoliday ? 'fa-solid fa-calendar-xmark' : 'fa-solid fa-clock-rotate-left';
                    document.getElementById('workCalendarScheduleSection').hidden = hidePunches;
                    document.getElementById('workCalendarPunchSection').hidden = hidePunches;
                    document.getElementById('workCalendarReasonSection').hidden = !isIzin;
                    setText('workCalendarDetailReason', isIzin ? (day.description?.trim() || 'Alasan izin tidak tercatat.') : '');
                    setText('workCalendarDetailStatus', isHoliday ? (day.reason || day.label) : (isExcused && !isIzin ? (day.leave_name || day.label) : day.label));
                    const statusStyle = ['incomplete', 'awaiting'].includes(day.marker) ? day.marker : (day.state === 'neutral' ? day.marker : day.state);
                    document.getElementById('workCalendarDetailStatus').className = 'work-calendar-status work-calendar-status--' + statusStyle;
                    setText('workCalendarDetailSchedule', hidePunches ? '' : day.schedule);
                    setText('workCalendarDetailEntry', hidePunches ? '' : (day.entry || 'Belum tercatat'));
                    setText('workCalendarDetailExit', hidePunches ? '' : (day.exit || 'Belum tercatat'));
                    setText('workCalendarDetailNote', hidePunches ? '' : day.note);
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
