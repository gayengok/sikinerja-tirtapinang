@extends(in_array($routePrefix, ['atasan', 'kepala_bagian'], true) ? 'layouts.app' : 'layouts.apps')

@section('title', 'Buat Laporan Harian')

@section('content')
    <div class="pegawai-page daily-report-form-page" @class(['is-report-readonly' => !$bolehEdit])>

        <div class="daily-report-banner">
            <span><i class="fa-solid fa-circle" aria-hidden="true"></i> INPUT HARIAN <b aria-hidden="true">·</b>
                {{ auth()->user()->pegawai->jabatan->divisi->nama_divisi ?? (auth()->user()->role === 'kepala_bagian' ? 'Laporan Kepala Bagian' : (auth()->user()->role === 'atasan' ? 'Laporan Atasan' : 'Laporan Pegawai')) }}</span>
            <h1>Buat Laporan Harian</h1>
            <p>Isi catatan kegiatan tugas dan realisasi laporan harian secara akurat.</p>
            <i class="fa-regular fa-file-lines daily-report-banner-icon"></i>
        </div>

        <nav class="daily-report-steps" aria-label="Tahapan pengisian laporan">
            <a href="#laporan-informasi" class="is-current">
                <span>01</span>
                <strong>Informasi laporan</strong>
            </a>
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            <a href="#laporan-realisasi" @class(['is-current' => (bool) $laporanHariIni])>
                <span>02</span>
                <strong>Realisasi aktivitas</strong>
            </a>
        </nav>

        @if ($laporanHariIni && in_array($laporanHariIni->status, ['disetujui', 'diverifikasi'], true))
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 d-flex align-items-center mb-3 daily-report-approval-toast"
                role="status">
                <i class="fa-solid fa-circle-check me-2 fs-5 text-success"></i>
                <div>
                    Laporan sudah diverifikasi oleh {{ $reviewerLabel }}. Laporan ini sudah disetujui dan hanya dapat dilihat.
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"
                    aria-label="Tutup pemberitahuan"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger daily-report-alert">{{ session('error') }}</div>
        @endif
        @if ($laporanHariIni && !in_array($laporanHariIni->status, ['disetujui', 'diverifikasi'], true))
            <div class="daily-report-status-notice" role="status">
                <i class="fa-solid {{ $laporanHariIni->status === 'diajukan' ? 'fa-clock' : ($laporanHariIni->status === 'disetujui' ? 'fa-circle-check' : 'fa-circle-exclamation') }}"
                    aria-hidden="true"></i>
                <span>
                    @if ($laporanHariIni->status === 'diajukan')
                        Laporan sudah dikirim dan menunggu verifikasi {{ $reviewerLabel }}. Data masih dapat diperbarui sebelum
                        disetujui.
                    @elseif (in_array($laporanHariIni->status, ['disetujui', 'diverifikasi']))
                        Laporan sudah diverifikasi oleh {{ $reviewerLabel }}.
                    @elseif ($laporanHariIni->status === 'ditolak')
                        Laporan perlu diperbaiki sebelum dikirim kembali.
                    @else
                        Laporan masih berstatus draft. Perbarui laporan untuk mengirimkannya kepada atasan.
                    @endif
                </span>
            </div>
        @endif
        @if (session('success'))
            <div class="alert alert-success daily-report-alert">{{ session('success') }}</div>
        @endif
        @if (!$isHariIni && !$laporanHariIni)
            <div class="daily-report-status-notice">Belum ada laporan pada tanggal ini. Hanya laporan hari ini yang dapat
                dibuat.</div>
        @endif
        <form
            action="{{ $laporanHariIni ? route($routePrefix . '.laporan-harian.update', $laporanHariIni) : route($routePrefix . '.laporan-harian.store') }}"
            method="POST" enctype="multipart/form-data">
            @csrf
            @if ($laporanHariIni)
                @method('PUT')
            @endif
            <section class="daily-report-form-card" id="laporan-informasi">
                <div class="daily-report-card-title"><i class="fa-regular fa-file-lines"></i><strong>Informasi
                        Pelaporan</strong><span>Langkah 1 dari 2</span></div>
                <div class="daily-report-field daily-report-date-field">
                    <label for="tanggal">Tanggal Pelaporan <b>*</b></label>
                    <input type="hidden" name="tanggal" id="tanggal" value="{{ old('tanggal', $tanggalTerpilih) }}">
                    <div class="report-calendar" data-calendar data-readonly="false"
                        data-reports='@json($laporanTanggal)'>
                        <div class="report-calendar-toolbar">
                            <button type="button" data-calendar-prev aria-label="Bulan sebelumnya"><i
                                    class="fa-solid fa-chevron-left"></i></button>
                            <strong data-calendar-label></strong>
                            <button type="button" data-calendar-next aria-label="Bulan berikutnya"><i
                                    class="fa-solid fa-chevron-right"></i></button>
                        </div>
                        <div class="report-calendar-weekdays" aria-hidden="true">
                            <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                        </div>
                        <div class="report-calendar-grid" data-calendar-grid></div>
                    </div>
                    <div class="report-calendar-legend" aria-label="Keterangan tanda kalender">
                        <span class="report-calendar-legend-item is-approved">
                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                            <span>Laporan disetujui</span>
                        </span>
                        <span class="report-calendar-legend-item is-not-approved">
                            <i class="fa-solid fa-circle" aria-hidden="true"></i>
                            <span>Laporan belum disetujui</span>
                        </span>
                        <span class="report-calendar-legend-item is-missing">
                            <i class="fa-solid fa-circle" aria-hidden="true"></i>
                            <span>Tidak ada laporan</span>
                        </span>
                    </div>
                    <small><i class="fa-regular fa-calendar"></i> Sesuai tanggal jadwal kehadiran shift kerja aktif.</small>
                    @error('tanggal')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>




                <div class="daily-report-field daily-report-note-field">
                    <label for="catatan">Catatan & Uraian Aktivitas</label>
                    <textarea name="catatan" id="catatan" rows="4" maxlength="1000"
                        placeholder="Jelaskan ringkas kegiatan lapangan, kendala jaringan, atau progres tugas hari ini..."
                        @readonly(!$bolehEdit)>{{ old('catatan', $laporanHariIni?->catatan) }}</textarea>
                    <small>Contoh: Pemeriksaan debit air sambungan blok B. <em>0/1000 karakter</em></small>
                    @error('catatan')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>



                <div class="daily-report-field daily-report-evidence-field">
                    <label for="bukti_gambar">Bukti Kegiatan <span>(Opsional)</span></label>
                    <input type="file" name="bukti_gambar" id="bukti_gambar" accept="image/jpeg,image/png,image/webp"
                        class="@error('bukti_gambar') is-invalid @enderror" @disabled(!$bolehEdit)>
                    @if ($laporanHariIni?->bukti_gambar)
                        <small>Bukti kegiatan tersimpan:</small>
                        <a href="{{ route($routePrefix . '.laporan-harian.image', $laporanHariIni) }}" target="_blank"
                            rel="noopener">
                            <img src="{{ route($routePrefix . '.laporan-harian.image', $laporanHariIni) }}"
                                alt="Bukti kegiatan"
                                style="display:block;max-width:100%;max-height:180px;border-radius:10px;object-fit:contain;margin-top:8px;">
                        </a>
                    @else
                        <small><i class="fa-regular fa-image"></i> Upload JPG, PNG, atau WEBP maksimal 5 MB.</small>
                    @endif
                    @error('bukti_gambar')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            </section>

            <div class="daily-report-holiday-notice" data-holiday-notice @if (!$hariLiburTerpilih) hidden @endif>
                <div class="daily-report-holiday-icon"><i class="fa-regular fa-calendar-xmark"></i></div>
                <div>
                    <strong data-holiday-label>{{ $hariLiburTerpilih['label'] ?? 'Hari libur' }}</strong>
                    <span data-holiday-source>{{ $hariLiburTerpilih['source'] ?? 'Jadwal libur posisi' }}</span>
                    <p>Pengisian kehadiran dan laporan harian tidak perlu dilakukan pada tanggal ini.</p>
                </div>
                <span class="daily-report-holiday-badge">Hari Libur</span>
            </div>

            <div data-report-fields @if ($hariLiburTerpilih || (!$isHariIni && !$laporanHariIni)) hidden @endif>
                <section class="daily-report-form-card" id="laporan-realisasi">
                    <div class="daily-report-card-title"><i class="fa-solid fa-chart-simple"></i><strong>Realisasi Laporan
                            Harian</strong><span>{{ $templateLaporans->count() }} indikator</span></div>
                    <p class="daily-report-hint">
                        {{ $bolehEdit ? 'Isi atau perbarui realisasi pekerjaan sebelum laporan disetujui.' : 'Realisasi pekerjaan tersimpan (hanya baca).' }}
                    </p>
                    @if ($templateLaporans->isEmpty())
                        <div class="alert alert-warning">Belum ada template laporan untuk divisi Anda. Hubungi Master untuk
                            mengaturnya.</div>
                    @else
                        <div class="daily-report-indicators">
                            @foreach ($templateLaporans as $index => $template)
                                <div class="daily-report-indicator">
                                    <div class="daily-report-indicator-label">
                                        <strong>{{ $template->nama_field }}</strong><span>{{ $template->satuan ?: 'Realisasi' }}</span>
                                    </div>
                                    @if ($template->tipe_field === 'dropdown')
                                        <select name="detail[{{ $index }}][nilai]"
                                            class="@error('detail.' . $index . '.nilai') is-invalid @enderror"
                                            @disabled(!$bolehEdit)>
                                            <option value="">-- Pilih --</option>
                                            @foreach ($template->options as $option)
                                                <option value="{{ $option->label }}"
                                                    {{ old('detail.' . $index . '.nilai', $nilaiTersimpan->get($template->id)?->nilai) === $option->label ? 'selected' : '' }}>
                                                    {{ $option->label }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="{{ $template->tipe_field === 'angka' ? 'number' : 'text' }}"
                                            {{ $template->tipe_field === 'angka' ? 'step=0.01' : '' }}
                                            name="detail[{{ $index }}][nilai]"
                                            value="{{ old('detail.' . $index . '.nilai', $nilaiTersimpan->get($template->id)?->nilai) }}"
                                            placeholder="Masukkan nilai" @readonly(!$bolehEdit)
                                            class="@error('detail.' . $index . '.nilai') is-invalid @enderror">
                                    @endif
                                    <input type="hidden" name="detail[{{ $index }}][master_template_laporan_id]"
                                        value="{{ $template->id }}">
                                    @error('detail.' . $index . '.nilai')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
                @if ($bolehEdit && $templateLaporans->isNotEmpty() && !$hariLiburTerpilih)
                    <div class="daily-report-submit-bar">
                        <button type="submit"><i class="fa-solid fa-floppy-disk"></i>
                            {{ $laporanHariIni ? 'Perbarui Laporan Harian' : 'Kirim Laporan Harian' }}
                        </button>
                    </div>
                @endif
            </div>
        </form>
    </div>
@endsection




@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pegawai/laporan-harian/create.css') }}">
@endpush

@push('scripts')
    <script>
        (() => {
            const calendar = document.querySelector('[data-calendar]');
            if (!calendar) return;

            const input = document.getElementById('tanggal');
            const grid = calendar.querySelector('[data-calendar-grid]');
            const label = calendar.querySelector('[data-calendar-label]');
            const reports = JSON.parse(calendar.dataset.reports || '{}');
            const createUrl = @json(route($routePrefix . '.laporan-harian.create'));
            const monthNames = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            const selectedValue = input.value || new Date().toISOString().slice(0, 10);
            const selectedDate = new Date(`${selectedValue}T00:00:00`);
            let visibleYear = selectedDate.getFullYear();
            let visibleMonth = selectedDate.getMonth();

            const pad = (value) => String(value).padStart(2, '0');
            const formatDate = (year, month, day) => `${year}-${pad(month + 1)}-${pad(day)}`;
            const weekdayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            const officialHolidays = @json($kalenderLibur);
            const operator = @json($pegawaiOperator);

            function holidayFor(value, dayOfWeek) {
                if (officialHolidays[value]) return officialHolidays[value];
                if (!operator && (dayOfWeek === 0 || dayOfWeek === 6)) {
                    return {
                        label: `hari libur akhir pekan (${weekdayNames[dayOfWeek]})`,
                        source: 'Jadwal libur akhir pekan'
                    };
                }
                return null;
            }

            function render() {
                label.textContent = `${monthNames[visibleMonth]} ${visibleYear}`;
                grid.innerHTML = '';

                const firstDay = new Date(visibleYear, visibleMonth, 1);
                const daysInMonth = new Date(visibleYear, visibleMonth + 1, 0).getDate();
                const mondayIndex = (firstDay.getDay() + 6) % 7;
                const today = new Date();
                const todayValue = formatDate(today.getFullYear(), today.getMonth(), today.getDate());

                for (let index = 0; index < mondayIndex; index += 1) {
                    const empty = document.createElement('span');
                    empty.className = 'report-calendar-day is-empty';
                    grid.appendChild(empty);
                }

                for (let day = 1; day <= daysInMonth; day += 1) {
                    const value = formatDate(visibleYear, visibleMonth, day);
                    const dayOfWeek = new Date(visibleYear, visibleMonth, day).getDay();
                    const button = document.createElement('button');
                    const marker = reports[value];
                    const isToday = value === todayValue;
                    const holiday = holidayFor(value, dayOfWeek);
                    const isHoliday = Boolean(holiday);
                    const isSelectable = (value <= todayValue) && (isToday || Boolean(marker));
                    button.type = 'button';
                    button.className = 'report-calendar-day';
                    button.innerHTML = `<span class="report-calendar-number">${day}</span>`;

                    if (isHoliday) button.classList.add('is-holiday');
                    if (!isSelectable) {
                        button.disabled = true;
                        button.classList.add('is-disabled');
                        button.setAttribute('aria-disabled', 'true');
                        button.setAttribute('title', 'Tanggal tidak dapat dipilih');

                        if (!isHoliday) {
                            const lock = document.createElement('span');
                            lock.className = 'report-calendar-lock';
                            lock.innerHTML = '<i class="fa-solid fa-lock" aria-hidden="true"></i>';
                            lock.setAttribute('aria-label', 'Tanggal terkunci');
                            button.appendChild(lock);
                        }
                    }
                    if (officialHolidays[value]) {
                        button.classList.add('is-national-holiday');
                        button.title = holiday.label;
                        button.setAttribute('aria-label',
                            `${day} ${monthNames[visibleMonth]} ${visibleYear}, ${holiday.label}`);
                    }
                    if (value === input.value) button.classList.add('is-selected');
                    if (isToday) button.classList.add('is-today');

                    if (marker) {
                        const dot = document.createElement('span');
                        const isApproved = ['disetujui', 'diverifikasi'].includes(
                            String(marker).toLowerCase()
                        );
                        const markerClass = isApproved ? 'approved' : 'draft';
                        dot.className = `report-calendar-mark is-${markerClass}`;
                        dot.setAttribute(
                            'aria-label',
                            isApproved ? 'Laporan disetujui' : 'Laporan belum disetujui'
                        );
                        dot.title = isApproved ? 'Laporan disetujui' : 'Laporan belum disetujui';
                        if (isApproved) {
                            dot.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i>';
                        }
                        button.appendChild(dot);
                    } else if (!isHoliday && value <= todayValue) {
                        const dot = document.createElement('span');
                        dot.className = 'report-calendar-mark is-missing';
                        dot.setAttribute('aria-label', 'Belum ada laporan');
                        dot.title = 'Belum ada laporan';
                        button.appendChild(dot);
                    }

                    button.addEventListener('click', () => {
                        if (!isSelectable) return;
                        if (input.value === value) return;
                        window.location.href = `${createUrl}?tanggal=${encodeURIComponent(value)}`;
                    });
                    grid.appendChild(button);
                }
            }

            calendar.querySelector('[data-calendar-prev]').addEventListener('click', () => {
                visibleMonth -= 1;
                if (visibleMonth < 0) {
                    visibleMonth = 11;
                    visibleYear -= 1;
                }
                render();
            });

            calendar.querySelector('[data-calendar-next]').addEventListener('click', () => {
                visibleMonth += 1;
                if (visibleMonth > 11) {
                    visibleMonth = 0;
                    visibleYear += 1;
                }
                render();
            });

            render();
        })();
    </script>
@endpush
