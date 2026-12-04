<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RekapAbsensiController extends Controller
{
    private const STATUS_HADIR = ['hadir', 'shift_1', 'shift_2', 'shift_3'];

    public function index(Request $request)
    {
        return view('master.report.rk_absensi', $this->rekapData($request));
    }

    public function downloadPdf(Request $request)
    {
        $data = $this->rekapData($request);

        return Pdf::loadView('master.report.rk_absensi_pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download(sprintf('rekap-absensi-%04d-%02d.pdf', $data['tahun'], $data['bulan']));
    }

    public function downloadExcel(Request $request)
    {
        $data = $this->rekapData($request);
        $filename = sprintf('rekap-absensi-%04d-%02d.xlsx', $data['tahun'], $data['bulan']);

        return response()->streamDownload(function () use ($data) {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Rekap Absensi');

            $sheet->mergeCells('A1:I1');
            $sheet->setCellValue('A1', 'REKAPITULASI ABSENSI PEGAWAI');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->mergeCells('A2:I2');
            $sheet->setCellValue('A2', sprintf(
                'Periode %s %d (%s s/d %s)',
                $data['namaBulan'],
                $data['tahun'],
                $data['tanggalMulai']->format('d-m-Y'),
                $data['tanggalSelesai']->format('d-m-Y')
            ));
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $ringkasan = [
                ['A4:B4', 'A5:B5', 'Hadir', $data['totalHadir']],
                ['C4:D4', 'C5:D5', 'Terlambat', $data['totalTerlambat']],
                ['E4:F4', 'E5:F5', 'Izin', $data['totalIzin']],
                ['G4:I4', 'G5:I5', 'Tidak Hadir', $data['totalTidakHadir']],
            ];
            foreach ($ringkasan as [$labelRange, $jumlahRange, $label, $jumlah]) {
                $sheet->mergeCells($labelRange);
                $sheet->mergeCells($jumlahRange);
                $sheet->setCellValue(explode(':', $labelRange)[0], $label);
                $sheet->setCellValue(explode(':', $jumlahRange)[0], $jumlah);
                $sheet->getStyle($labelRange)->getFont()->setBold(true);
                $sheet->getStyle($labelRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($jumlahRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            $headerRow = 7;
            $headers = ['No.', 'Nama Pegawai', 'NIP', 'Jabatan', 'Divisi / Bagian', 'Hadir', 'Terlambat', 'Izin', 'Tidak Hadir'];
            foreach ($headers as $index => $header) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->setCellValue("{$column}{$headerRow}", $header);
            }
            $sheet->getStyle("A{$headerRow}:I{$headerRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:I{$headerRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E2E8F0');
            $sheet->getStyle("A{$headerRow}:I{$headerRow}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $row = $headerRow + 1;
            foreach ($data['pegawais'] as $index => $pegawai) {
                $sheet->setCellValue("A{$row}", $index + 1);
                $sheet->setCellValueExplicit("B{$row}", (string) $pegawai->nama, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$row}", (string) ($pegawai->nip ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D{$row}", (string) ($pegawai->jabatan?->nama_jabatan ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$row}", (string) ($pegawai->jabatan?->divisi?->nama_divisi ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("F{$row}", $pegawai->jumlah_hadir);
                $sheet->setCellValue("G{$row}", $pegawai->jumlah_terlambat);
                $sheet->setCellValue("H{$row}", $pegawai->jumlah_izin);
                $sheet->setCellValue("I{$row}", $pegawai->jumlah_tidak_hadir);
                $row++;
            }

            if ($data['pegawais']->isEmpty()) {
                $sheet->mergeCells("A{$row}:I{$row}");
                $sheet->setCellValue("A{$row}", 'Belum ada data pegawai atau absensi untuk periode ini.');
                $row++;
            }

            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL');
            $sheet->setCellValue("F{$row}", $data['totalHadir']);
            $sheet->setCellValue("G{$row}", $data['totalTerlambat']);
            $sheet->setCellValue("H{$row}", $data['totalIzin']);
            $sheet->setCellValue("I{$row}", $data['totalTidakHadir']);
            $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:I{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('F2F4F7');

            foreach (range('A', 'I') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            $sheet->getStyle('F'.($headerRow + 1).":I{$row}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->freezePane('A8');
            if ($data['pegawais']->isNotEmpty()) {
                $sheet->setAutoFilter("A{$headerRow}:I".($row - 1));
            }
            $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
            $sheet->getPageSetup()->setFitToPage(true);
            $sheet->getPageSetup()->setFitToWidth(1);
            $sheet->getPageSetup()->setFitToHeight(0);

            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function rekapData(Request $request): array
    {
        $validated = $request->validate([
            'bulan' => ['sometimes', 'integer', 'between:1,12'],
            'tahun' => ['sometimes', 'integer', 'between:2000,'.(now()->year + 1)],
        ]);
        $bulan = (int) ($validated['bulan'] ?? now()->month);
        $tahun = (int) ($validated['tahun'] ?? now()->year);
        $tanggalMulai = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $tanggalSelesai = $tanggalMulai->copy()->endOfMonth();
        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $pegawais = Pegawai::query()
            ->whereHas('user', fn (Builder $query) => $query->whereIn('role', ['atasan', 'pegawai']))
            ->with([
                'jabatan.divisi',
                'absensis' => fn ($query) => $query->whereBetween('tanggal', [
                    $tanggalMulai->toDateString(),
                    $tanggalSelesai->toDateString(),
                ]),
            ])
            ->orderBy('nama')
            ->get();
        $jadwals = MasterJamKerja::query()->get();
        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $pegawais->each(function (Pegawai $pegawai) use ($jadwals, $namaHari) {
            $jumlahHadir = 0;
            $jumlahTerlambat = 0;
            $jumlahIzin = 0;
            $jumlahTidakHadir = 0;

            foreach ($pegawai->absensis as $absensi) {
                if (in_array($absensi->status, ['alpa', 'tidak_hadir'], true)) {
                    $jumlahTidakHadir++;

                    continue;
                }

                if ($absensi->status === 'izin') {
                    $jumlahIzin++;

                    continue;
                }

                if (! in_array($absensi->status, self::STATUS_HADIR, true)) {
                    continue;
                }

                $tanggal = Carbon::parse($absensi->tanggal);
                $jadwal = MasterJamKerja::pilihUntukPegawai(
                    $jadwals,
                    $pegawai,
                    $namaHari[$tanggal->dayOfWeek],
                    $absensi->status
                );
                $batasMasuk = $jadwal && $absensi->jam_masuk
                    ? Carbon::parse($tanggal->toDateString().' '.$jadwal->jam_masuk)
                        ->addMinutes((int) $jadwal->toleransi_menit)
                    : null;
                $waktuMasuk = $absensi->jam_masuk
                    ? Carbon::parse($tanggal->toDateString().' '.$absensi->jam_masuk)
                    : null;

                if ($batasMasuk && $waktuMasuk?->gt($batasMasuk)) {
                    $jumlahTerlambat++;
                } else {
                    $jumlahHadir++;
                }
            }

            $pegawai->setAttribute('jumlah_hadir', $jumlahHadir);
            $pegawai->setAttribute('jumlah_terlambat', $jumlahTerlambat);
            $pegawai->setAttribute('jumlah_izin', $jumlahIzin);
            $pegawai->setAttribute('jumlah_tidak_hadir', $jumlahTidakHadir);
        });

        return [
            'pegawais' => $pegawais,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'namaBulan' => $namaBulan[$bulan],
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'totalHadir' => $pegawais->sum('jumlah_hadir'),
            'totalTerlambat' => $pegawais->sum('jumlah_terlambat'),
            'totalIzin' => $pegawais->sum('jumlah_izin'),
            'totalTidakHadir' => $pegawais->sum('jumlah_tidak_hadir'),
            'tanggalCetak' => now(),
        ];
    }
}
