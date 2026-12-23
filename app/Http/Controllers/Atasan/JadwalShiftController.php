<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\JadwalOperator;
use App\Models\JadwalOperatorDetail;
use App\Models\Pegawai;
use App\Models\PergantianOperator;
use App\Services\JadwalShiftService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class JadwalShiftController extends Controller
{
    private const LOKASI = Pegawai::LOKASI_IPA;

    private const KODE_SHIFT = ['I', 'II', 'III', 'L'];

    private const HARI_PENDEK = [
        0 => 'Min',
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
    ];

    public function __construct(
        private readonly JadwalShiftService $jadwalShiftService
    ) {}

    public function index(Request $request)
    {
        $atasan = $this->authorizedAtasan($request);
        $data = $this->pageData($request, $atasan);

        return view('atasan.jadwal_shif.index', $data);
    }

    public function store(Request $request)
    {
        $atasan = $this->authorizedAtasan($request);
        $data = $request->validate([
            'pegawai_id' => [
                'required',
                'integer',
                Rule::exists('pegawais', 'id')->where(fn ($query) => $query
                    ->where('atasan_id', $atasan->id)
                    ->where('status', 'aktif')
                    ->where('jenis_pegawai', 'operator')),
            ],
            'lokasi_ipa' => ['required', Rule::in(array_keys(self::LOKASI))],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ], [
            'pegawai_id.exists' => 'Pilih operator aktif yang menjadi bawahan langsung Anda.',
            'lokasi_ipa.in' => 'Lokasi IPA yang dipilih tidak valid.',
        ]);

        $operator = $this->activeOperators($atasan)->whereKey($data['pegawai_id'])->first();

        if (! $operator) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Operator harus berada pada divisi dan tim langsung Anda.',
            ]);
        }

        if (! in_array($data['lokasi_ipa'], $operator->lokasiIpaDiperbolehkan(), true)) {
            throw ValidationException::withMessages([
                'lokasi_ipa' => 'Operator tersebut tidak diizinkan bertugas pada lokasi IPA yang dipilih.',
            ]);
        }

        $alreadyScheduled = JadwalOperator::query()
            ->where('atasan_id', $atasan->id)
            ->where('pegawai_id', $data['pegawai_id'])
            ->where('lokasi_ipa', $data['lokasi_ipa'])
            ->where('bulan', $data['bulan'])
            ->where('tahun', $data['tahun'])
            ->exists();

        if ($alreadyScheduled) {
            throw ValidationException::withMessages([
                'pegawai_id' => 'Operator tersebut sudah memiliki jadwal di lokasi dan periode ini.',
            ]);
        }

        DB::transaction(function () use ($data, $atasan) {
            $schedule = JadwalOperator::create([
                'atasan_id' => $atasan->id,
                'pegawai_id' => $data['pegawai_id'],
                'lokasi_ipa' => $data['lokasi_ipa'],
                'bulan' => $data['bulan'],
                'tahun' => $data['tahun'],
                'status' => 'draft',
                'jam_lembur' => 0,
            ]);

            $jumlahHari = Carbon::create($data['tahun'], $data['bulan'], 1)->daysInMonth;

            for ($hari = 1; $hari <= $jumlahHari; $hari++) {
                $schedule->details()->create([
                    'tanggal' => Carbon::create($data['tahun'], $data['bulan'], $hari)->toDateString(),
                    'kode_shift' => 'L',
                ]);
            }

            $this->jadwalShiftService->recordHistory(
                $schedule,
                $atasan,
                'created',
                null,
                $this->scheduleSnapshot($schedule)
            );
        });

        return $this->redirectToPeriod($data)
            ->with('success', 'Jadwal operator ditambahkan sebagai draft.');
    }

    public function saveDraft(Request $request, JadwalOperator $jadwalOperator)
    {
        $atasan = $this->authorizedAtasan($request);
        $schedule = $this->accessibleSchedule($atasan, $jadwalOperator->id);
        $data = $request->validate([
            'jam_lembur' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000'],
        ]);

        DB::transaction(function () use ($schedule, $atasan, $data) {
            $before = $this->scheduleSnapshot($schedule);
            $status = in_array($schedule->status, ['published', 'revised'], true)
                ? 'revised'
                : 'draft';

            $schedule->update([
                'jam_lembur' => $data['jam_lembur'],
                'status' => $status,
            ]);

            $this->jadwalShiftService->recordHistory(
                $schedule,
                $atasan,
                'draft_saved',
                $before,
                $this->scheduleSnapshot($schedule->fresh())
            );
        });

        return $this->redirectToPeriod($schedule)
            ->with('success', 'Draft dan jumlah lembur berhasil disimpan.');
    }

    public function destroy(Request $request, JadwalOperator $jadwalOperator)
    {
        $atasan = $this->authorizedAtasan($request);
        $schedule = $this->accessibleSchedule($atasan, $jadwalOperator->id);
        $period = [
            'lokasi_ipa' => $schedule->lokasi_ipa,
            'bulan' => $schedule->bulan,
            'tahun' => $schedule->tahun,
        ];

        DB::transaction(function () use ($schedule) {
            $schedule->delete();
        });

        return $this->redirectToPeriod($period)
            ->with('success', 'Jadwal operator berhasil dihapus.');
    }

    public function updateCell(Request $request, JadwalOperator $jadwalOperator)
    {
        $atasan = $this->authorizedAtasan($request);
        $schedule = $this->accessibleSchedule($atasan, $jadwalOperator->id);
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'kode_shift' => ['required', Rule::in(self::KODE_SHIFT)],
            'kode_shift_2' => ['nullable', Rule::in(['I', 'II', 'III'])],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);
        $tanggal = Carbon::createFromFormat('Y-m-d', $data['tanggal']);

        if ($tanggal->year !== $schedule->tahun || $tanggal->month !== $schedule->bulan) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal harus berada di dalam bulan jadwal.',
            ]);
        }

        $isClosingDay = $tanggal->isSameDay($tanggal->copy()->endOfMonth());
        $secondShift = $data['kode_shift_2'] ?? null;

        if (! $isClosingDay && $secondShift) {
            throw ValidationException::withMessages([
                'kode_shift_2' => 'Shift kedua hanya diperbolehkan pada hari terakhir bulan.',
            ]);
        }

        if ($isClosingDay && $secondShift && $secondShift === $data['kode_shift']) {
            throw ValidationException::withMessages([
                'kode_shift_2' => 'Shift kedua harus berbeda dari shift pertama.',
            ]);
        }

        if ($isClosingDay && $data['kode_shift'] === 'L' && $secondShift) {
            throw ValidationException::withMessages([
                'kode_shift' => 'Shift pertama harus berupa shift kerja sebelum menambah shift kedua.',
            ]);
        }

        $detailsSaatIni = $schedule->details()->whereDate('tanggal', $tanggal)->orderBy('shift_ke')->get();
        $detailSaatIni = $detailsSaatIni->first();
        $adaPergantian = $schedule->pergantians()
            ->whereDate('tanggal', $tanggal)
            ->exists();

        if ($adaPergantian) {
            $codesSaatIni = $detailsSaatIni->pluck('kode_shift')->all();
            $codesBaru = $secondShift
                ? [$data['kode_shift'], $secondShift]
                : [$data['kode_shift']];

            if ($codesSaatIni !== $codesBaru) {
            throw ValidationException::withMessages([
                'kode_shift' => 'Shift tidak dapat diubah karena sudah ada operator pengganti pada tanggal tersebut.',
            ]);
            }
        }

        if (
            $data['kode_shift'] !== 'L'
            && ! $this->jadwalShiftService->hasMasterShift(
                $schedule->pegawai,
                $tanggal,
                $data['kode_shift']
            )
        ) {
            throw ValidationException::withMessages([
                'kode_shift' => 'Master Jam Kerja untuk shift operator dan hari ini belum tersedia.',
            ]);
        }

        if (
            $secondShift
            && ! $this->jadwalShiftService->hasMasterShift(
                $schedule->pegawai,
                $tanggal,
                $secondShift
            )
        ) {
            throw ValidationException::withMessages([
                'kode_shift_2' => 'Master Jam Kerja untuk shift kedua pada hari ini belum tersedia.',
            ]);
        }

        DB::transaction(function () use ($schedule, $atasan, $data, $tanggal, $secondShift, $detailsSaatIni) {
            $before = [
                'tanggal' => $tanggal->toDateString(),
                'kode_shift' => $detailsSaatIni->pluck('kode_shift')->all(),
                'keterangan' => $detailsSaatIni->pluck('keterangan')->all(),
                'status' => $schedule->status,
            ];

            $schedule->details()->whereDate('tanggal', $tanggal)->delete();
            $schedule->details()->create([
                'tanggal' => $tanggal->toDateString(),
                'kode_shift' => $data['kode_shift'],
                'shift_ke' => 1,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            if ($secondShift) {
                $schedule->details()->create([
                    'tanggal' => $tanggal->toDateString(),
                    'kode_shift' => $secondShift,
                    'shift_ke' => 2,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);
            }

            $schedule->update([
                'status' => in_array($schedule->status, ['published', 'revised'], true)
                    ? 'revised'
                    : 'draft',
            ]);

            $this->jadwalShiftService->recordHistory(
                $schedule,
                $atasan,
                'cell_updated',
                $before,
                [
                    'tanggal' => $tanggal->toDateString(),
                    'kode_shift' => $secondShift
                        ? [$data['kode_shift'], $secondShift]
                        : [$data['kode_shift']],
                    'keterangan' => $data['keterangan'] ?? null,
                    'status' => $schedule->fresh()->status,
                ]
            );
        });

        return $this->redirectToPeriod($schedule)
            ->with('success', 'Jadwal tanggal tersebut berhasil diperbarui.');
    }

    public function publish(Request $request, JadwalOperator $jadwalOperator)
    {
        $atasan = $this->authorizedAtasan($request);
        $schedule = $this->accessibleSchedule($atasan, $jadwalOperator->id);
        $schedule->load(['pegawai', 'details']);
        $summary = $this->jadwalShiftService->summaries(collect([$schedule]))[$schedule->id];

        if ($summary['konfigurasi_kurang'] !== []) {
            throw ValidationException::withMessages([
                'publish' => 'Master Jam Kerja belum tersedia untuk tanggal: '
                    .implode(', ', $summary['konfigurasi_kurang']).'.',
            ]);
        }

        DB::transaction(function () use ($schedule, $atasan) {
            $before = $this->scheduleSnapshot($schedule);
            $schedule->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            $this->jadwalShiftService->recordHistory(
                $schedule,
                $atasan,
                'published',
                $before,
                $this->scheduleSnapshot($schedule->fresh())
            );
        });

        return $this->redirectToPeriod($schedule)
            ->with('success', 'Jadwal berhasil diterbitkan.');
    }

    public function copyPrevious(Request $request)
    {
        $atasan = $this->authorizedAtasan($request);
        $data = $request->validate([
            'lokasi_ipa' => ['required', Rule::in(array_keys(self::LOKASI))],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $periode = Carbon::create($data['tahun'], $data['bulan'], 1);
        $periodeSebelumnya = $periode->copy()->subMonth();
        $operatorIds = $this->activeOperators($atasan)
            ->get()
            ->filter(fn (Pegawai $operator) => in_array(
                $data['lokasi_ipa'],
                $operator->lokasiIpaDiperbolehkan(),
                true
            ))
            ->pluck('id');
        $sourceSchedules = JadwalOperator::query()
            ->where('atasan_id', $atasan->id)
            ->where('lokasi_ipa', $data['lokasi_ipa'])
            ->where('bulan', $periodeSebelumnya->month)
            ->where('tahun', $periodeSebelumnya->year)
            ->whereIn('pegawai_id', $operatorIds)
            ->with('details')
            ->get();

        if ($sourceSchedules->isEmpty()) {
            return $this->redirectToPeriod($data)
                ->with('error', 'Tidak ada pola jadwal operator pada bulan sebelumnya untuk disalin.');
        }

        $copied = 0;
        DB::transaction(function () use ($sourceSchedules, $data, $atasan, $periode, &$copied) {
            foreach ($sourceSchedules as $source) {
                $exists = JadwalOperator::query()
                    ->where('atasan_id', $atasan->id)
                    ->where('pegawai_id', $source->pegawai_id)
                    ->where('lokasi_ipa', $data['lokasi_ipa'])
                    ->where('bulan', $data['bulan'])
                    ->where('tahun', $data['tahun'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $schedule = JadwalOperator::create([
                    'atasan_id' => $atasan->id,
                    'pegawai_id' => $source->pegawai_id,
                    'lokasi_ipa' => $data['lokasi_ipa'],
                    'bulan' => $data['bulan'],
                    'tahun' => $data['tahun'],
                    'status' => 'draft',
                    'jam_lembur' => 0,
                ]);
                $sourceByDay = $source->details->keyBy(fn ($detail) => $detail->tanggal->day);

                for ($day = 1; $day <= $periode->daysInMonth; $day++) {
                    $sourceDetail = $sourceByDay->get($day);
                    $schedule->details()->create([
                        'tanggal' => $periode->copy()->day($day)->toDateString(),
                        'kode_shift' => $sourceDetail?->kode_shift ?? 'L',
                        'shift_ke' => 1,
                        'keterangan' => $sourceDetail?->keterangan,
                    ]);

                    $sourceSecondDetail = $source->details
                        ->where(fn ($detail) => $detail->tanggal->day === $day)
                        ->sortBy('shift_ke')
                        ->values()
                        ->get(1);
                    if ($sourceSecondDetail) {
                        $schedule->details()->create([
                            'tanggal' => $periode->copy()->day($day)->toDateString(),
                            'kode_shift' => $sourceSecondDetail->kode_shift,
                            'shift_ke' => 2,
                            'keterangan' => $sourceSecondDetail->keterangan,
                        ]);
                    }
                }

                $this->jadwalShiftService->recordHistory(
                    $schedule,
                    $atasan,
                    'copied_previous_month',
                    null,
                    array_merge($this->scheduleSnapshot($schedule), [
                        'source_schedule_id' => $source->id,
                    ])
                );
                $copied++;
            }
        });

        $message = $copied > 0
            ? "{$copied} pola jadwal berhasil disalin sebagai draft. Jam lembur diatur ulang ke 0."
            : 'Semua operator dari bulan sebelumnya sudah memiliki jadwal pada periode ini.';

        return $this->redirectToPeriod($data)->with($copied > 0 ? 'success' : 'error', $message);
    }

    public function storeReplacement(Request $request, JadwalOperator $jadwalOperator)
    {
        $atasan = $this->authorizedAtasan($request);
        $schedule = $this->accessibleSchedule($atasan, $jadwalOperator->id);
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'shift_digantikan' => ['required', Rule::in(['I', 'II', 'III'])],
            'operator_pengganti_id' => [
                'required',
                'integer',
                Rule::exists('pegawais', 'id')->where(fn ($query) => $query
                    ->where('atasan_id', $atasan->id)
                    ->where('status', 'aktif')
                    ->where('jenis_pegawai', 'operator')),
            ],
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'operator_pengganti_id.exists' => 'Pilih operator pengganti aktif dari bawahan langsung Anda.',
        ]);
        $tanggal = Carbon::createFromFormat('Y-m-d', $data['tanggal']);

        $operatorPengganti = $this->activeOperators($atasan)
            ->whereKey($data['operator_pengganti_id'])
            ->first();

        if (! $operatorPengganti) {
            throw ValidationException::withMessages([
                'operator_pengganti_id' => 'Operator pengganti harus berada pada divisi dan tim langsung Anda.',
            ]);
        }

        if (! in_array($schedule->lokasi_ipa, $operatorPengganti->lokasiIpaDiperbolehkan(), true)) {
            throw ValidationException::withMessages([
                'operator_pengganti_id' => 'Operator pengganti tidak diizinkan bertugas pada lokasi IPA jadwal ini.',
            ]);
        }

        if ((int) $data['operator_pengganti_id'] === $schedule->pegawai_id) {
            throw ValidationException::withMessages([
                'operator_pengganti_id' => 'Operator pengganti harus berbeda dari operator yang digantikan.',
            ]);
        }

        if ($tanggal->year !== $schedule->tahun || $tanggal->month !== $schedule->bulan) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal pergantian harus berada di dalam bulan jadwal.',
            ]);
        }

        $detailCodes = $schedule->details()
            ->whereDate('tanggal', $tanggal)
            ->pluck('kode_shift')
            ->all();

        if (! in_array($data['shift_digantikan'], $detailCodes, true)) {
            throw ValidationException::withMessages([
                'shift_digantikan' => 'Shift yang digantikan harus sesuai dengan jadwal asli operator pada tanggal tersebut.',
            ]);
        }

        $alreadyScheduled = JadwalOperatorDetail::query()
            ->whereDate('tanggal', $tanggal)
            ->where('kode_shift', '!=', 'L')
            ->whereHas('jadwalOperator', fn (Builder $query) => $query
                ->where('atasan_id', $atasan->id)
                ->where('pegawai_id', $data['operator_pengganti_id']));

        if ($alreadyScheduled->exists()) {
            throw ValidationException::withMessages([
                'operator_pengganti_id' => 'Operator pengganti sudah memiliki shift pada tanggal tersebut.',
            ]);
        }

        $updated = false;
        DB::transaction(function () use ($schedule, $atasan, $data, $tanggal, &$updated) {
            $replacement = $schedule->pergantians()
                ->where('operator_asli_id', $schedule->pegawai_id)
                ->whereDate('tanggal', $tanggal)
                ->where('shift_digantikan', $data['shift_digantikan'])
                ->lockForUpdate()
                ->first();
            $before = [
                'status' => $schedule->status,
                'pergantian' => $replacement ? [
                    'id' => $replacement->id,
                    'operator_pengganti_id' => $replacement->operator_pengganti_id,
                    'alasan' => $replacement->alasan,
                ] : null,
            ];

            if ($replacement) {
                $replacement->update([
                    'operator_pengganti_id' => $data['operator_pengganti_id'],
                    'alasan' => $data['alasan'],
                ]);
                $updated = true;
            } else {
                $replacement = PergantianOperator::create([
                    'jadwal_operator_id' => $schedule->id,
                    'operator_asli_id' => $schedule->pegawai_id,
                    'operator_pengganti_id' => $data['operator_pengganti_id'],
                    'dicatat_oleh' => $atasan->id,
                    'tanggal' => $tanggal->toDateString(),
                    'shift_digantikan' => $data['shift_digantikan'],
                    'alasan' => $data['alasan'],
                ]);
            }

            $schedule->update([
                'status' => in_array($schedule->status, ['published', 'revised'], true)
                    ? 'revised'
                    : 'draft',
            ]);

            $this->jadwalShiftService->recordHistory(
                $schedule,
                $atasan,
                $updated ? 'replacement_updated' : 'replacement_added',
                $before,
                [
                    'pergantian_operator_id' => $replacement->id,
                    'operator_asli_id' => $schedule->pegawai_id,
                    'operator_pengganti_id' => $replacement->operator_pengganti_id,
                    'tanggal' => $replacement->tanggal->toDateString(),
                    'shift_digantikan' => $replacement->shift_digantikan,
                    'alasan' => $replacement->alasan,
                    'status' => $schedule->fresh()->status,
                ]
            );
        });

        return $this->redirectToPeriod($schedule)->with(
            'success',
            $updated
                ? 'Pergantian operator berhasil diperbarui tanpa mengubah jadwal asli.'
                : 'Pergantian operator tercatat tanpa mengubah jadwal asli.'
        );
    }

    public function downloadPdf(Request $request)
    {
        $atasan = $this->authorizedAtasan($request);
        $data = $this->pageData($request, $atasan);
        $data['logo'] = is_file(public_path('img/logo-pdf.jpg'))
            ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('img/logo-pdf.jpg')))
            : null;

        return Pdf::loadView('atasan.jadwal_shif.pdf', $data)
            ->setPaper('a3', 'landscape')
            ->download(sprintf(
                'jadwal-shift-%s-%04d-%02d.pdf',
                $data['lokasi_ipa'],
                $data['tahun'],
                $data['bulan']
            ));
    }

    public function downloadExcel(Request $request)
    {
        $atasan = $this->authorizedAtasan($request);
        $data = $this->pageData($request, $atasan);

        return response()->streamDownload(function () use ($data) {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Jadwal Shift');
            $lastColumn = Coordinate::stringFromColumnIndex(count($data['days']) + 3);
            $sheet->mergeCells("A1:{$lastColumn}1");
            $sheet->mergeCells("A2:{$lastColumn}2");
            $sheet->setCellValue('A1', 'JADWAL SHIFT PETUGAS OPERATOR '.strtoupper(self::LOKASI[$data['lokasi_ipa']]));
            $sheet->setCellValue('A2', strtoupper($data['nama_bulan']).' '.$data['tahun']);
            $sheet->getStyle("A1:{$lastColumn}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A2')->getFont()->setBold(true);

            $sheet->mergeCells('A4:A5');
            $sheet->setCellValue('A4', 'NAMA OPERATOR');

            foreach ($data['days'] as $index => $day) {
                $column = Coordinate::stringFromColumnIndex($index + 2);
                $sheet->setCellValue("{$column}4", $day['hari']);
                $sheet->setCellValue("{$column}5", $day['tanggal']);
                $sheet->getColumnDimension($column)->setWidth(5);
            }

            $totalHoursColumn = Coordinate::stringFromColumnIndex(count($data['days']) + 2);
            $overtimeColumn = Coordinate::stringFromColumnIndex(count($data['days']) + 3);
            $sheet->mergeCells("{$totalHoursColumn}4:{$totalHoursColumn}5");
            $sheet->mergeCells("{$overtimeColumn}4:{$overtimeColumn}5");
            $sheet->setCellValue("{$totalHoursColumn}4", 'JAM KERJA');
            $sheet->setCellValue("{$overtimeColumn}4", 'JAM LEMBUR');
            $sheet->getColumnDimension('A')->setWidth(28);
            $sheet->getColumnDimension($totalHoursColumn)->setWidth(12);
            $sheet->getColumnDimension($overtimeColumn)->setWidth(12);

            $lastHeaderRow = 5;
            $sheet->getStyle("A4:{$lastColumn}{$lastHeaderRow}")->getFont()->setBold(true);
            $sheet->getStyle("A4:{$lastColumn}{$lastHeaderRow}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $sheet->getStyle("A4:{$lastColumn}{$lastHeaderRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('DCEAF3');

            $row = 6;
            foreach ($data['schedules'] as $schedule) {
                $sheet->setCellValueExplicit("A{$row}", (string) $schedule->pegawai->nama, DataType::TYPE_STRING);
                foreach ($data['days'] as $index => $day) {
                    $column = Coordinate::stringFromColumnIndex($index + 2);
                    $codes = $schedule->detailsByShiftDate
                        ->get($day['date'])
                        ?->sortBy('shift_ke')
                        ->pluck('kode_shift')
                        ->all() ?? [];
                    $code = $codes === [] ? 'L' : implode('/', $codes);
                    $sheet->setCellValue("{$column}{$row}", $code);
                    $primaryCode = $codes[0] ?? 'L';
                    $color = match ($primaryCode) {
                        'I' => 'DDF3E4',
                        'II' => 'DCEBFA',
                        'III' => 'FCE2D7',
                        default => 'E8EAED',
                    };
                    $sheet->getStyle("{$column}{$row}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB($color);
                }

                $sheet->setCellValue(
                    "{$totalHoursColumn}{$row}",
                    $data['summaries'][$schedule->id]['jam_kerja'] ?? 0
                );
                $sheet->setCellValue("{$overtimeColumn}{$row}", (float) $schedule->jam_lembur);
                $row++;
            }

            $sheet->getStyle("A4:{$lastColumn}".max(5, $row - 1))->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setRGB('94A3B8');
            $sheet->getStyle("A6:{$lastColumn}".max(6, $row - 1))->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->freezePane('B6');
            $sheet->getPageSetup()->setOrientation('landscape');
            $sheet->getPageSetup()->setFitToPage(true);
            $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
            $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A3);

            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, sprintf(
            'jadwal-shift-%s-%04d-%02d.xlsx',
            $data['lokasi_ipa'],
            $data['tahun'],
            $data['bulan']
        ), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function pageData(Request $request, Pegawai $atasan): array
    {
        $yearOptions = range(now()->year + 5, now()->year - 4);
        $operators = $this->activeOperators($atasan)
            ->with('jabatan')
            ->orderBy('nama')
            ->get();
        $operatorIds = $operators->modelKeys();
        $scheduledLocations = JadwalOperator::query()
            ->where('atasan_id', $atasan->id)
            ->whereIn('pegawai_id', $operatorIds)
            ->distinct()
            ->pluck('lokasi_ipa')
            ->all();
        $allowedLocations = $operators
            ->flatMap(fn (Pegawai $operator) => $operator->lokasiIpaDiperbolehkan())
            ->unique()
            ->all();
        $locationKeys = array_values(array_unique(array_merge($allowedLocations, $scheduledLocations)));
        $locationOptions = array_intersect_key(self::LOKASI, array_flip($locationKeys));
        $filters = $request->validate([
            'lokasi_ipa' => ['nullable', Rule::in(array_keys($locationOptions))],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', Rule::in($yearOptions)],
        ]);
        $today = Carbon::today();
        $location = $filters['lokasi_ipa'] ?? array_key_first($locationOptions) ?? 'bacang';
        $month = (int) ($filters['bulan'] ?? $today->month);
        $year = (int) ($filters['tahun'] ?? $today->year);
        $firstDate = Carbon::create($year, $month, 1);
        $operatorsAtLocation = $operators
            ->filter(fn (Pegawai $operator) => in_array(
                $location,
                $operator->lokasiIpaDiperbolehkan(),
                true
            ))
            ->values();

        $schedules = JadwalOperator::query()
            ->where('atasan_id', $atasan->id)
            ->where('lokasi_ipa', $location)
            ->where('bulan', $month)
            ->where('tahun', $year)
            ->whereIn('pegawai_id', $operatorIds)
            ->with([
                'pegawai.jabatan',
                'details',
                'pergantians.operatorAsli',
                'pergantians.operatorPengganti',
            ])
            ->orderBy('pegawai_id')
            ->get();

        foreach ($schedules as $schedule) {
            $schedule->setRelation('detailsByDate', $schedule->details->keyBy(
                fn ($detail) => $detail->tanggal->toDateString()
            ));
            $schedule->setRelation('detailsByShiftDate', $schedule->details
                ->sortBy('shift_ke')
                ->groupBy(fn ($detail) => $detail->tanggal->toDateString()));
        }

        $existingOperatorIds = $schedules->pluck('pegawai_id')->all();
        $availableOperators = $operatorsAtLocation
            ->reject(fn (Pegawai $operator) => in_array($operator->id, $existingOperatorIds, true))
            ->values();
        $days = [];

        for ($day = 1; $day <= $firstDate->daysInMonth; $day++) {
            $date = $firstDate->copy()->day($day);
            $days[] = [
                'tanggal' => $day,
                'hari' => self::HARI_PENDEK[$date->dayOfWeek],
                'date' => $date->toDateString(),
            ];
        }

        $allReplacements = $schedules->flatMap(fn ($schedule) => $schedule->pergantians)
            ->sortBy(fn ($replacement) => $replacement->tanggal->toDateString().'-'.$replacement->id)
            ->values();

        return [
            'atasan' => $atasan,
            'lokasi_ipa' => $location,
            'lokasi_label' => self::LOKASI[$location],
            'lokasi_options' => $locationOptions,
            'bulan' => $month,
            'tahun' => $year,
            'tahun_options' => $yearOptions,
            'nama_bulan' => $firstDate->locale('id')->translatedFormat('F'),
            'days' => $days,
            'schedules' => $schedules,
            'available_operators' => $availableOperators,
            'operator_options' => $operatorsAtLocation,
            'summaries' => $this->jadwalShiftService->summaries($schedules),
            'replacements' => $allReplacements,
            'status_labels' => [
                'draft' => 'Draft',
                'published' => 'Published',
                'revised' => 'Revised',
            ],
            'shift_labels' => [
                'I' => 'Shift 1',
                'II' => 'Shift 2',
                'III' => 'Shift 3',
                'L' => 'Libur',
            ],
        ];
    }

    private function authorizedAtasan(Request $request): Pegawai
    {
        $atasan = $request->user()?->pegawai;

        abort_if(! $atasan || $atasan->status !== 'aktif', 403, 'Data Atasan aktif tidak ditemukan.');
        abort_unless(
            $this->activeOperators($atasan)->exists(),
            403,
            'Akses Jadwal Shift hanya tersedia bagi Atasan dengan operator aktif sebagai bawahan langsung.'
        );

        return $atasan;
    }

    private function activeOperators(Pegawai $atasan): HasMany
    {
        $divisionId = $atasan->jabatan?->divisi_id;
        $query = $atasan->bawahans()
            ->where('status', 'aktif')
            ->where('jenis_pegawai', 'operator')
            ->whereHas('user', fn (Builder $userQuery) => $userQuery->where('role', 'pegawai'));

        if (! $divisionId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('jabatan', fn (Builder $jabatanQuery) => $jabatanQuery
            ->where('divisi_id', $divisionId));
    }

    private function accessibleSchedule(Pegawai $atasan, int $scheduleId): JadwalOperator
    {
        return JadwalOperator::query()
            ->where('atasan_id', $atasan->id)
            ->whereIn('pegawai_id', $this->activeOperators($atasan)->getQuery()->select('pegawais.id'))
            ->with(['pegawai', 'details'])
            ->findOrFail($scheduleId);
    }

    private function scheduleSnapshot(JadwalOperator $schedule): array
    {
        return [
            'pegawai_id' => $schedule->pegawai_id,
            'lokasi_ipa' => $schedule->lokasi_ipa,
            'bulan' => $schedule->bulan,
            'tahun' => $schedule->tahun,
            'status' => $schedule->status,
            'jam_lembur' => (string) $schedule->jam_lembur,
            'published_at' => $schedule->published_at?->toDateTimeString(),
            'rincian' => $schedule->details()
                ->orderBy('tanggal')
                ->get(['tanggal', 'kode_shift', 'keterangan'])
                ->map(fn ($detail) => [
                    'tanggal' => $detail->tanggal->toDateString(),
                    'kode_shift' => $detail->kode_shift,
                    'keterangan' => $detail->keterangan,
                ])
                ->all(),
        ];
    }

    private function redirectToPeriod(array|JadwalOperator $period)
    {
        $data = $period instanceof JadwalOperator
            ? [
                'lokasi_ipa' => $period->lokasi_ipa,
                'bulan' => $period->bulan,
                'tahun' => $period->tahun,
            ]
            : $period;

        return redirect()->route('atasan.jadwal-shift.index', [
            'lokasi_ipa' => $data['lokasi_ipa'],
            'bulan' => $data['bulan'],
            'tahun' => $data['tahun'],
        ]);
    }
}
