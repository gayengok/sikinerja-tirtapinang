@extends('layouts.app')

@section('title', 'Jadwal Shift Operator')

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/atasan/jadwal-shift.css') }}?v={{ file_exists(public_path('css/atasan/jadwal-shift.css')) ? md5_file(public_path('css/atasan/jadwal-shift.css')) : '1' }}">
@endpush

@section('content')
    <div class="jadwal-shift-page">
        <header class="jadwal-shift-heading">
            <div>
                <span class="jadwal-shift-kicker"><i class="fa-solid fa-circle" aria-hidden="true"></i> OPERASIONAL OPERATOR</span>
                <h1>Jadwal Shift Operator</h1>
                <p>Kelola jadwal kerja bulanan operator dalam tim Anda.</p>
            </div>
            <div class="jadwal-shift-heading-period">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                <div>
                    <strong>{{ $nama_bulan }} {{ $tahun }}</strong>
                    <span>{{ $lokasi_label }}</span>
                </div>
            </div>
        </header>

        @if ($errors->any())
            <div class="jadwal-shift-alert is-error" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    <strong>Periksa kembali data jadwal.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <section class="jadwal-shift-panel" aria-labelledby="shift-schedule-title">
            <div class="jadwal-shift-section-heading">
                <div>
                    <span class="jadwal-shift-kicker"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> JADWAL BULANAN</span>
                    <h2 id="shift-schedule-title">Daftar Jadwal Operator</h2>
                    <p>Pilih periode dan lokasi IPA untuk mengatur jadwal kerja tim Anda.</p>
                </div>
            </div>
            <form method="GET" action="{{ route('atasan.jadwal-shift.index') }}" class="jadwal-shift-filters">
                <label>
                    <span>Lokasi IPA</span>
                    <select name="lokasi_ipa">
                        @foreach ($lokasi_options as $value => $label)
                            <option value="{{ $value }}" @selected($lokasi_ipa === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Bulan</span>
                    <select name="bulan">
                        @foreach (range(1, 12) as $month)
                            <option value="{{ $month }}" @selected($bulan === $month)>
                                {{ \Carbon\Carbon::create(2026, $month, 1)->locale('id')->translatedFormat('F') }}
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

                <button class="jadwal-shift-button is-primary" type="submit">
                    <i class="fa-solid fa-filter"></i> Tampilkan
                </button>
            </form>

            <div class="jadwal-shift-toolbar">
                <div class="jadwal-shift-legend" aria-label="Keterangan kode shift">
                    <span><b class="is-shift-one">I</b> Shift 1</span>
                    <span><b class="is-shift-two">II</b> Shift 2</span>
                    <span><b class="is-shift-three">III</b> Shift 3</span>
                    <span><b class="is-day-off">L</b> Libur</span>
                </div>
                <div class="jadwal-shift-actions">
                    <button class="jadwal-shift-button is-primary" type="button" data-open-add>
                        <i class="fa-solid fa-plus"></i> Tambah Jadwal
                    </button>
                    <form method="POST" action="{{ route('atasan.jadwal-shift.copy-previous') }}">
                        @csrf
                        <input type="hidden" name="lokasi_ipa" value="{{ $lokasi_ipa }}">
                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button class="jadwal-shift-button is-secondary" type="submit">
                            <i class="fa-solid fa-copy"></i> Salin Bulan Lalu
                        </button>
                    </form>
                    <a class="jadwal-shift-button is-secondary"
                        href="{{ route('atasan.jadwal-shift.pdf', request()->query()) }}">
                        <i class="fa-solid fa-print"></i> Cetak PDF
                    </a>
                    <a class="jadwal-shift-button is-secondary"
                        href="{{ route('atasan.jadwal-shift.excel', request()->query()) }}">
                        <i class="fa-solid fa-file-excel"></i> Ekspor Excel
                    </a>
                </div>
            </div>

            <div class="jadwal-shift-note">
                <i class="fa-solid fa-circle-info"></i>
                Jam kerja dihitung dari Master Jam Kerja Operator. Jumlah lembur dimasukkan manual per operator per bulan.
            </div>

            <div class="jadwal-shift-table-scroll" tabindex="0" role="region" aria-label="Tabel jadwal shift operator">
                <table class="jadwal-shift-table">
                    <thead>
                        <tr>
                            <th class="operator-column" rowspan="2">Nama Operator</th>
                            @foreach ($days as $day)
                                <th class="weekday-heading">{{ $day['hari'] }}</th>
                            @endforeach
                            <th class="hours-column" rowspan="2">Jumlah<br>(Jam)</th>
                            <th class="hours-column" rowspan="2">Lembur<br>(Jam)</th>
                            <th rowspan="2">Status</th>
                            <th class="action-column" rowspan="2">Aksi</th>
                        </tr>
                        <tr>
                            @foreach ($days as $day)
                                <th class="date-heading">{{ $day['tanggal'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($schedules as $schedule)
                            @php
                                $summary = $summaries[$schedule->id] ?? ['jam_kerja' => 0, 'konfigurasi_kurang' => []];
                            @endphp
                            <tr>
                                <th class="operator-column operator-name">
                                    <strong>{{ $schedule->pegawai->nama }}</strong>
                                    <small>{{ $schedule->pegawai->jabatan?->nama_jabatan ?? 'Operator' }}</small>
                                </th>
                                @foreach ($days as $day)
                                    @php
                                        $details = $schedule->detailsByShiftDate->get($day['date']);
                                        $firstDetail = $details?->first();
                                        $secondDetail = $details?->sortBy('shift_ke')->values()->get(1);
                                        $code = $firstDetail?->kode_shift ?? 'L';
                                        $secondCode = $secondDetail?->kode_shift;
                                        $shiftClass = match ($code) {
                                            'I' => 'is-shift-one',
                                            'II' => 'is-shift-two',
                                            'III' => 'is-shift-three',
                                            default => 'is-day-off',
                                        };
                                    @endphp
                                    <td class="shift-cell-container">
                                        <button type="button" class="shift-cell {{ $shiftClass }}" data-edit-cell
                                            data-action="{{ route('atasan.jadwal-shift.cell', $schedule) }}"
                                            data-operator="{{ $schedule->pegawai->nama }}" data-date="{{ $day['date'] }}"
                                            data-date-label="{{ \Carbon\Carbon::parse($day['date'])->locale('id')->translatedFormat('d M Y') }}"
                                            data-code="{{ $code }}" data-code-two="{{ $secondCode ?? '' }}"
                                            data-note="{{ $firstDetail?->keterangan }}"
                                            aria-label="Ubah {{ $schedule->pegawai->nama }} tanggal {{ $day['tanggal'] }}: {{ $secondCode ? $code.' dan '.$secondCode : ($shift_labels[$code] ?? $code) }}">
                                            @if ($secondCode)
                                                <span>{{ $code }}</span><small>+</small><span>{{ $secondCode }}</span>
                                            @else
                                                {{ $code }}
                                            @endif
                                        </button>
                                    </td>
                                @endforeach
                                <td class="hours-value">
                                    {{ number_format($summary['jam_kerja'], 2, ',', '.') }}
                                    @if ($summary['konfigurasi_kurang'] !== [])
                                        <small title="Master Jam Kerja belum tersedia">Konfigurasi shift kurang</small>
                                    @endif
                                </td>
                                <td>
                                    <form class="overtime-form" method="POST"
                                        action="{{ route('atasan.jadwal-shift.save-draft', $schedule) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="jam_lembur" min="0" max="1000" step="0.01"
                                            value="{{ number_format((float) $schedule->jam_lembur, 2, '.', '') }}"
                                            aria-label="Jam lembur {{ $schedule->pegawai->nama }}">
                                        <button class="jadwal-shift-button is-small is-secondary" type="submit">Simpan
                                            Draft</button>
                                    </form>
                                </td>
                                <td>
                                    <span class="schedule-status is-{{ $schedule->status }}">
                                        {{ $status_labels[$schedule->status] ?? $schedule->status }}
                                    </span>
                                </td>
                                <td class="row-actions">
                                    <div class="row-actions-inner">
                                        <button class="jadwal-shift-button is-small is-secondary" type="button"
                                            data-open-replacement
                                            data-action="{{ route('atasan.jadwal-shift.replacement.store', $schedule) }}"
                                            data-operator="{{ $schedule->pegawai->nama }}"
                                            data-operator-id="{{ $schedule->pegawai_id }}"
                                            data-shift-map="{{ $schedule->detailsByShiftDate->map(fn ($details) => $details->sortBy('shift_ke')->pluck('kode_shift')->all())->toJson() }}"
                                            data-replacement-map="{{ $schedule->pergantians->keyBy(fn ($replacement) => $replacement->tanggal->toDateString() . '|' . $replacement->shift_digantikan)->map(fn ($replacement) => ['operator_id' => $replacement->operator_pengganti_id, 'alasan' => $replacement->alasan])->toJson() }}">
                                            <i class="fa-solid fa-right-left"></i> Ganti
                                        </button>
                                        <form method="POST" action="{{ route('atasan.jadwal-shift.publish', $schedule) }}">
                                            @csrf
                                            <button class="jadwal-shift-button is-small is-publish" type="submit">
                                                <i class="fa-solid fa-paper-plane"></i> Terbitkan
                                            </button>
                                        </form>
                                        <form method="POST"
                                            action="{{ route('atasan.jadwal-shift.destroy', $schedule) }}"
                                            onsubmit="return confirm('Hapus jadwal {{ $schedule->pegawai->nama }} untuk periode {{ $nama_bulan }} {{ $tahun }} beserta semua detail dan riwayatnya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="jadwal-shift-button is-small is-danger" type="submit">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="empty-schedule" colspan="{{ count($days) + 5 }}">
                                    <i class="fa-regular fa-calendar-xmark"></i>
                                    <strong>Belum ada jadwal untuk {{ $lokasi_label }} bulan ini.</strong>
                                    <span>Tambahkan operator untuk mulai mengatur jadwal.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="jadwal-shift-scroll-hint"><i class="fa-solid fa-arrows-left-right"></i> Geser tabel ke samping untuk
                melihat seluruh tanggal dan ringkasan.</p>
        </section>

        <section class="jadwal-shift-panel replacement-panel" aria-labelledby="shift-history-title">
            <div class="jadwal-shift-section-heading">
                <div>
                    <span class="jadwal-shift-kicker"><i class="fa-solid fa-right-left"></i> CATATAN OPERASIONAL</span>
                    <h2 id="shift-history-title">Riwayat Pergantian Operator</h2>
                </div>
                <span class="jadwal-shift-count"><i class="fa-solid fa-right-left" aria-hidden="true"></i> {{ $replacements->count() }} pergantian</span>
            </div>
            @if ($replacements->isEmpty())
                <p class="replacement-empty">Belum ada pergantian operator pada periode ini.</p>
            @else
                <div class="replacement-table-scroll" tabindex="0" role="region" aria-label="Tabel riwayat pergantian operator">
                    <table class="replacement-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Operator Tidak Masuk</th>
                                <th>Pengganti</th>
                                <th>Shift</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($replacements as $replacement)
                                <tr>
                                    <td>{{ $replacement->tanggal->locale('id')->translatedFormat('d M Y') }}</td>
                                    <td>{{ $replacement->operatorAsli->nama }}</td>
                                    <td>{{ $replacement->operatorPengganti->nama }}</td>
                                    <td>{{ $shift_labels[$replacement->shift_digantikan] ?? $replacement->shift_digantikan }}
                                    </td>
                                    <td>{{ $replacement->alasan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <dialog class="jadwal-shift-dialog" id="addScheduleDialog">
        <form method="POST" action="{{ route('atasan.jadwal-shift.store') }}">
            @csrf
            <input type="hidden" name="lokasi_ipa" value="{{ $lokasi_ipa }}">
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <div class="jadwal-shift-dialog-heading">
                <div><span class="jadwal-shift-kicker">JADWAL BULANAN</span>
                    <h2>Tambah Jadwal Operator</h2>
                </div>
                <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">&times;</button>
            </div>
            <p>{{ $lokasi_label }} · {{ $nama_bulan }} {{ $tahun }}</p>
            <label class="dialog-field">
                <span>Operator</span>
                <select name="pegawai_id" required>
                    <option value="">Pilih operator aktif</option>
                    @foreach ($available_operators as $operator)
                        <option value="{{ $operator->id }}">{{ $operator->nama }} —
                            {{ $operator->jabatan?->nama_jabatan ?? 'Operator' }}</option>
                    @endforeach
                </select>
            </label>
            @if ($available_operators->isEmpty())
                <p class="dialog-help">Semua operator aktif dalam tim Anda sudah memiliki jadwal di lokasi dan periode ini.</p>
            @endif
            <div class="dialog-actions">
                <button type="button" class="jadwal-shift-button is-secondary" data-close-dialog>Batal</button>
                <button type="submit" class="jadwal-shift-button is-primary" @disabled($available_operators->isEmpty())>Buat
                    Draft</button>
            </div>
        </form>
    </dialog>

    <dialog class="jadwal-shift-dialog" id="cellDialog">
        <form method="POST" id="cellForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="tanggal" id="cellDate">
            <div class="jadwal-shift-dialog-heading">
                <div><span class="jadwal-shift-kicker">UBAH PENUGASAN</span>
                    <h2 id="cellOperator">Jadwal Operator</h2>
                </div>
                <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">&times;</button>
            </div>
            <p><span id="cellDateLabel"></span> · {{ $lokasi_label }}</p>
            <label class="dialog-field">
                <span>Shift</span>
                <select name="kode_shift" id="cellCode" required>
                    <option value="I">Shift 1 (I)</option>
                    <option value="II">Shift 2 (II)</option>
                    <option value="III">Shift 3 (III)</option>
                    <option value="L">Libur (L)</option>
                </select>
            </label>
            <label class="dialog-field" id="secondShiftField">
                <span>Shift kedua (hari tutup buku)</span>
                <select name="kode_shift_2" id="cellCodeTwo">
                    <option value="">Tidak ada shift kedua</option>
                    <option value="I">Shift 1 (I)</option>
                    <option value="II">Shift 2 (II)</option>
                    <option value="III">Shift 3 (III)</option>
                </select>
                <small>Hanya tersedia pada hari terakhir bulan dan kedua shift boleh bertumpang tindih.</small>
            </label>
            <label class="dialog-field">
                <span>Keterangan</span>
                <textarea name="keterangan" id="cellNote" rows="3" maxlength="1000"></textarea>
            </label>
            <div class="dialog-actions">
                <button type="button" class="jadwal-shift-button is-secondary" data-close-dialog>Batal</button>
                <button type="submit" class="jadwal-shift-button is-primary">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    <dialog class="jadwal-shift-dialog" id="replacementDialog">
        <form method="POST" id="replacementForm">
            @csrf
            <div class="jadwal-shift-dialog-heading">
                <div><span class="jadwal-shift-kicker">PERGANTIAN OPERATOR</span>
                    <h2 id="replacementDialogTitle">Catat Operator Pengganti</h2>
                </div>
                <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">&times;</button>
            </div>
            <p>Jadwal asli tidak akan dihapus atau diubah.</p>
            <div class="replacement-original">Operator tidak masuk: <strong id="replacementOriginal"></strong></div>
            <label class="dialog-field">
                <span>Operator Pengganti</span>
                <select name="operator_pengganti_id" required>
                    <option value="">Pilih operator aktif</option>
                    @foreach ($operator_options as $operator)
                        <option value="{{ $operator->id }}">{{ $operator->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="dialog-field">
                <span>Tanggal</span>
                <input type="date" name="tanggal" min="{{ sprintf('%04d-%02d-01', $tahun, $bulan) }}"
                    max="{{ \Carbon\Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString() }}" required>
            </label>
            <label class="dialog-field">
                <span>Shift yang Digantikan</span>
                <select name="shift_digantikan" required disabled>
                    <option value="">Pilih shift</option>
                    <option value="I">Shift 1</option>
                    <option value="II">Shift 2</option>
                    <option value="III">Shift 3</option>
                </select>
                <small id="replacementShiftHint" role="status">Pilih tanggal untuk melihat shift asli operator.</small>
            </label>
            <label class="dialog-field">
                <span>Alasan Pergantian</span>
                <textarea name="alasan" id="replacementReason" rows="3" maxlength="1000" required></textarea>
            </label>
            <div class="dialog-actions">
                <button type="button" class="jadwal-shift-button is-secondary" data-close-dialog>Batal</button>
                <button type="submit" id="replacementSubmit" class="jadwal-shift-button is-primary" disabled>Simpan Pergantian</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/atasan/jadwal-shift.js') }}?v={{ file_exists(public_path('js/atasan/jadwal-shift.js')) ? filemtime(public_path('js/atasan/jadwal-shift.js')) : '1' }}">
    </script>
@endpush
