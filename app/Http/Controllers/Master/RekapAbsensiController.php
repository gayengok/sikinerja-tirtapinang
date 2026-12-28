<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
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
        $data['logo'] = 'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('img/logo-pdf.jpg')));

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

            $logo = new Drawing;
            $logo->setName('Logo Tirta Pinang');
            $logo->setPath(public_path('img/logo-pdf.jpg'));
            $logo->setHeight(52);
            $logo->setCoordinates('A1');
            $logo->setWorksheet($sheet);

            foreach ([1, 2, 3] as $row) {
                $sheet->mergeCells("B{$row}:M{$row}");
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sheet->setCellValue('B1', 'PERUMDA AIR MINUM');
            $sheet->setCellValue('B2', 'TIRTA PINANG KOTA PANGKAL PINANG');
            $sheet->setCellValue('B3', 'LAPORAN ABSENSI KARYAWAN');
            $sheet->getStyle('B1')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('008B55');
            $sheet->getStyle('B2')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('B3')->getFont()->setSize(8)->getColor()->setRGB('176B44');
            $sheet->getStyle('B3:M3')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('EDF5EE');
            $sheet->getStyle('B3:M3')->getBorders()->getOutline()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setRGB('D5E5D7');

            $sheet->getStyle('A4:M4')->getBorders()->getBottom()
                ->setBorderStyle(Border::BORDER_MEDIUM)
                ->getColor()->setRGB('008B55');
            $sheet->mergeCells('A5:M5');
            $sheet->setCellValue('A5', 'REKAP ABSENSI KARYAWAN');
            $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(10);
            $sheet->mergeCells('A6:M6');
            $sheet->setCellValue(
                'A6',
                sprintf(
                    'Rekapitulasi keterlambatan dan ketidakhadiran pegawai. Periode: %s %d',
                    strtoupper($data['namaBulan']),
                    $data['tahun']
                )
            );
            $sheet->getStyle('A6')->getFont()->setSize(8)->getColor()->setRGB('475569');

            $headerRow = 8;
            $subHeaderRow = $headerRow + 1;
            $sheet->mergeCells("A{$headerRow}:A{$subHeaderRow}");
            $sheet->mergeCells("B{$headerRow}:B{$subHeaderRow}");
            $sheet->mergeCells("C{$headerRow}:E{$headerRow}");
            $sheet->mergeCells("F{$headerRow}:G{$headerRow}");
            $sheet->mergeCells("H{$headerRow}:M{$headerRow}");
            $sheet->setCellValue("A{$headerRow}", 'NO');
            $sheet->setCellValue("B{$headerRow}", 'NAMA');
            $sheet->setCellValue("C{$headerRow}", 'KETERLAMBATAN ABSEN PAGI');
            $sheet->setCellValue("F{$headerRow}", 'YANG TIDAK ABSEN PULANG');
            $sheet->setCellValue("H{$headerRow}", 'YANG TIDAK MASUK (IZIN/CUTI)');
            $headers = [
                'C' => 'TERLAMBAT',
                'D' => 'TIDAK ABSEN PAGI',
                'E' => 'JUMLAH',
                'F' => 'TANPA ABSEN PULANG',
                'G' => 'JUMLAH',
                'H' => 'IZIN',
                'I' => 'SAKIT',
                'J' => 'CUTI',
                'K' => 'DINAS LUAR',
                'L' => 'TANPA KET',
                'M' => 'JUMLAH',
            ];
            foreach ($headers as $column => $header) {
                $sheet->setCellValue("{$column}{$subHeaderRow}", $header);
            }
            $sheet->getStyle("A{$headerRow}:M{$subHeaderRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:M{$subHeaderRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E2E8F0');
            $sheet->getStyle("A{$headerRow}:M{$subHeaderRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

            $row = $headerRow + 2;
            foreach ($data['pegawais'] as $index => $pegawai) {
                $sheet->setCellValue("A{$row}", $index + 1);
                $sheet->setCellValueExplicit("B{$row}", (string) $pegawai->nama, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$row}", $pegawai->jumlah_terlambat);
                $sheet->setCellValue("D{$row}", $pegawai->jumlah_tidak_absen_pagi);
                $sheet->setCellValue("E{$row}", $pegawai->jumlah_keterlambatan);
                $sheet->setCellValue("F{$row}", $pegawai->jumlah_tidak_absen_pulang);
                $sheet->setCellValue("G{$row}", $pegawai->jumlah_tidak_absen_pulang);
                $sheet->setCellValue("H{$row}", $pegawai->jumlah_izin);
                $sheet->setCellValue("I{$row}", $pegawai->jumlah_sakit);
                $sheet->setCellValue("J{$row}", $pegawai->jumlah_cuti);
                $sheet->setCellValue("K{$row}", $pegawai->jumlah_dinas_luar);
                $sheet->setCellValue("L{$row}", $pegawai->jumlah_tanpa_keterangan);
                $sheet->setCellValue("M{$row}", $pegawai->jumlah_tidak_masuk);
                $row++;
            }

            if ($data['pegawais']->isEmpty()) {
                $sheet->mergeCells("A{$row}:M{$row}");
                $sheet->setCellValue("A{$row}", 'Belum ada data pegawai atau absensi untuk periode ini.');
                $row++;
            }

            $sheet->mergeCells("A{$row}:B{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL');
            $totals = [
                'C' => 'totalTerlambat',
                'D' => 'totalTidakAbsenPagi',
                'E' => 'totalKeterlambatan',
                'F' => 'totalTidakAbsenPulang',
                'G' => 'totalTidakAbsenPulang',
                'H' => 'totalIzin',
                'I' => 'totalSakit',
                'J' => 'totalCuti',
                'K' => 'totalDinasLuar',
                'L' => 'totalTanpaKeterangan',
                'M' => 'totalTidakMasuk',
            ];
            foreach ($totals as $column => $key) {
                $sheet->setCellValue("{$column}{$row}", $data[$key]);
            }
            $sheet->getStyle("A{$row}:M{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:M{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('F2F4F7');

            $summaryStartRow = $row + 1;
            foreach ($data['summaryItems'] as $index => [$label, $jumlah]) {
                $summaryRow = $summaryStartRow + $index;
                $sheet->mergeCells("A{$summaryRow}:E{$summaryRow}");
                $sheet->setCellValue("A{$summaryRow}", $label);
                $sheet->setCellValue("F{$summaryRow}", $jumlah);
                $sheet->getStyle("A{$summaryRow}:F{$summaryRow}")
                    ->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle("F{$summaryRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            $approvalRow = $summaryStartRow + count($data['summaryItems']) + 2;
            $approvalColumns = [
                'A' => 'D',
                'E' => 'H',
                'I' => 'M',
            ];
            for ($line = 0; $line <= 6; $line++) {
                foreach ($approvalColumns as $startColumn => $endColumn) {
                    $sheet->mergeCells(
                        "{$startColumn}".($approvalRow + $line).":{$endColumn}".($approvalRow + $line)
                    );
                }
            }
            $approvalDate = $data['tanggalCetak']->copy()->locale('id')->translatedFormat('d F Y');
            $sheet->setCellValue("A{$approvalRow}", 'Diketahui Oleh;');
            $sheet->setCellValue("E{$approvalRow}", 'Diperiksa Oleh;');
            $sheet->setCellValue("I{$approvalRow}", "Pangkal Pinang, {$approvalDate}");
            $sheet->setCellValue('A'.($approvalRow + 1), 'Kabag.Umum & Keuangan');
            $sheet->setCellValue('E'.($approvalRow + 1), 'Plt. Kasi Umum, Hukum & Personalia');
            $sheet->setCellValue('I'.($approvalRow + 1), 'Dibuat Oleh;');
            $sheet->setCellValue('I'.($approvalRow + 2), 'Pelaksana Adm Umum');
            foreach ($approvalColumns as $startColumn => $endColumn) {
                $sheet->getStyle("{$startColumn}".($approvalRow + 4).":{$endColumn}".($approvalRow + 4))
                    ->getBorders()->getBottom()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()->setRGB('172033');
            }
            $sheet->setCellValue('A'.($approvalRow + 5), 'Amid Nurchaman, S.Kom');
            $sheet->setCellValue('E'.($approvalRow + 5), 'Muzaki, S.E');
            $sheet->setCellValue('I'.($approvalRow + 5), 'Rizky Arianto, S.H.');
            $sheet->setCellValue('A'.($approvalRow + 6), 'NIK.690440068');
            $sheet->setCellValue('E'.($approvalRow + 6), 'NIK.690440080');
            $sheet->setCellValue('I'.($approvalRow + 6), 'NIK.690440100');
            $sheet->getStyle("A{$approvalRow}:M".($approvalRow + 6))
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("A{$approvalRow}:M".($approvalRow + 6))
                ->getFont()->setSize(8);
            $sheet->getStyle("A{$approvalRow}:M".($approvalRow + 1))
                ->getFont()->setBold(true);

            $directorRow = $approvalRow + 9;
            foreach (range($directorRow, $directorRow + 5) as $line) {
                $sheet->mergeCells("A{$line}:M{$line}");
            }
            $sheet->setCellValue("A{$directorRow}", 'Mengetahui / Menyetujui,');
            $sheet->setCellValue('A'.($directorRow + 1), 'PERUMDA AIR MINUM TIRTA PINANG KOTA PANGKAL PINANG');
            $sheet->setCellValue('A'.($directorRow + 2), 'Plt. Direktur');
            $sheet->getStyle('A'.($directorRow + 4).':M'.($directorRow + 4))
                ->getBorders()->getBottom()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setRGB('172033');
            $sheet->setCellValue('A'.($directorRow + 5), 'Ir. M. Agus Salim, S.T., M.T.');
            $sheet->getStyle("A{$directorRow}:M".($directorRow + 5))
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getStyle("A{$directorRow}:M".($directorRow + 5))
                ->getFont()->setSize(8);
            $sheet->getStyle("A{$directorRow}:M".($directorRow + 2))
                ->getFont()->setBold(true);

            foreach (range('A', 'M') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            $sheet->getStyle('C'.($headerRow + 2).":M{$row}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(18);
            $sheet->getRowDimension(2)->setRowHeight(26);
            $sheet->getRowDimension(3)->setRowHeight(20);
            $sheet->getRowDimension(4)->setRowHeight(5);
            $sheet->getRowDimension(5)->setRowHeight(22);
            $sheet->getRowDimension(6)->setRowHeight(20);
            $sheet->getRowDimension($headerRow)->setRowHeight(30);
            $sheet->getRowDimension($subHeaderRow)->setRowHeight(42);
            $sheet->getRowDimension($approvalRow + 2)->setRowHeight(22);
            $sheet->getRowDimension($approvalRow + 3)->setRowHeight(22);
            $sheet->getRowDimension($approvalRow + 4)->setRowHeight(22);
            $sheet->getRowDimension($directorRow + 3)->setRowHeight(18);
            $sheet->getRowDimension($directorRow + 4)->setRowHeight(18);
            $sheet->freezePane('A10');
            if ($data['pegawais']->isNotEmpty()) {
                $sheet->setAutoFilter("A{$headerRow}:M".($row - 1));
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
        $tahunSekarang = now()->year;
        $tahunOptions = range($tahunSekarang, $tahunSekarang - 4);
        $validated = $request->validate([
            'bulan' => ['sometimes', 'integer', 'between:1,12'],
            'tahun' => ['sometimes', 'integer', Rule::in($tahunOptions)],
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
            $jumlah = [
                'terlambat' => 0,
                'tidak_absen_pagi' => 0,
                'tidak_absen_pulang' => 0,
                'izin' => 0,
                'sakit' => 0,
                'cuti' => 0,
                'dinas_luar' => 0,
                'tanpa_keterangan' => 0,
            ];

            foreach ($pegawai->absensis as $absensi) {
                if (in_array($absensi->status, ['alpa', 'tidak_hadir'], true)) {
                    $jumlah['tanpa_keterangan']++;

                    continue;
                }

                if (in_array($absensi->status, ['izin', 'sakit', 'cuti', 'dinas_luar'], true)) {
                    $jumlah[$absensi->status]++;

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

                if (! $absensi->jam_masuk) {
                    $jumlah['tidak_absen_pagi']++;
                } elseif ($jadwal) {
                    $batasMasuk = Carbon::parse($tanggal->toDateString().' '.$jadwal->jam_masuk)
                        ->addMinutes((int) $jadwal->toleransi_menit);
                    $waktuMasuk = Carbon::parse($tanggal->toDateString().' '.$absensi->jam_masuk);

                    if ($waktuMasuk->gt($batasMasuk)) {
                        $jumlah['terlambat']++;
                    }
                }

                if (! $absensi->jam_pulang && ! $absensi->lemburAktifPada(Carbon::now('Asia/Jakarta'))) {
                    $jumlah['tidak_absen_pulang']++;
                }
            }

            foreach ($jumlah as $kategori => $nilai) {
                $pegawai->setAttribute('jumlah_'.$kategori, $nilai);
            }
            $pegawai->setAttribute('jumlah_keterlambatan', $jumlah['terlambat'] + $jumlah['tidak_absen_pagi']);
            $pegawai->setAttribute(
                'jumlah_tidak_masuk',
                $jumlah['izin'] + $jumlah['sakit'] + $jumlah['cuti'] + $jumlah['dinas_luar'] + $jumlah['tanpa_keterangan']
            );
        });

        $jumlahPegawaiDenganKategori = fn (string $attribute): int => $pegawais
            ->filter(fn (Pegawai $pegawai) => $pegawai->{$attribute} > 0)
            ->count();
        $jumlahPegawaiTerlambat = $jumlahPegawaiDenganKategori('jumlah_terlambat');
        $jumlahPegawaiTidakAbsenPagi = $jumlahPegawaiDenganKategori('jumlah_tidak_absen_pagi');
        $jumlahPegawaiTidakAbsenPulang = $jumlahPegawaiDenganKategori('jumlah_tidak_absen_pulang');
        $jumlahPegawaiTanpaKeterangan = $jumlahPegawaiDenganKategori('jumlah_tanpa_keterangan');
        $jumlahPegawaiSakit = $jumlahPegawaiDenganKategori('jumlah_sakit');
        $jumlahPegawaiIzin = $jumlahPegawaiDenganKategori('jumlah_izin');
        $jumlahPegawaiCuti = $jumlahPegawaiDenganKategori('jumlah_cuti');
        $jumlahPegawaiDinasLuar = $jumlahPegawaiDenganKategori('jumlah_dinas_luar');
        $summaryItems = [
            ['Jumlah Pegawai Terlambat', $jumlahPegawaiTerlambat],
            ['Jumlah Pegawai Tidak Absen Pagi', $jumlahPegawaiTidakAbsenPagi],
            ['Jumlah Pegawai Tidak Absen Pulang', $jumlahPegawaiTidakAbsenPulang],
            ['Jumlah Pegawai Tanpa Keterangan', $jumlahPegawaiTanpaKeterangan],
            ['Jumlah Pegawai Sakit', $jumlahPegawaiSakit],
            ['Jumlah Pegawai Izin', $jumlahPegawaiIzin],
            ['Jumlah Pegawai Cuti', $jumlahPegawaiCuti],
            ['Jumlah Pegawai Dinas Luar', $jumlahPegawaiDinasLuar],
            ['Jumlah Pegawai BIMTEK', 0],
        ];

        return [
            'pegawais' => $pegawais,
            'summaryItems' => $summaryItems,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tahunOptions' => $tahunOptions,
            'namaBulan' => $namaBulan[$bulan],
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'totalTerlambat' => $pegawais->sum('jumlah_terlambat'),
            'totalTidakAbsenPagi' => $pegawais->sum('jumlah_tidak_absen_pagi'),
            'totalKeterlambatan' => $pegawais->sum('jumlah_keterlambatan'),
            'totalTidakAbsenPulang' => $pegawais->sum('jumlah_tidak_absen_pulang'),
            'totalIzin' => $pegawais->sum('jumlah_izin'),
            'totalSakit' => $pegawais->sum('jumlah_sakit'),
            'totalCuti' => $pegawais->sum('jumlah_cuti'),
            'totalDinasLuar' => $pegawais->sum('jumlah_dinas_luar'),
            'totalTanpaKeterangan' => $pegawais->sum('jumlah_tanpa_keterangan'),
            'totalTidakMasuk' => $pegawais->sum('jumlah_tidak_masuk'),
            'jumlahPegawaiTerlambat' => $jumlahPegawaiTerlambat,
            'jumlahPegawaiTidakAbsenPagi' => $jumlahPegawaiTidakAbsenPagi,
            'jumlahPegawaiTidakAbsenPulang' => $jumlahPegawaiTidakAbsenPulang,
            'jumlahPegawaiIzin' => $jumlahPegawaiIzin,
            'jumlahPegawaiSakit' => $jumlahPegawaiSakit,
            'jumlahPegawaiCuti' => $jumlahPegawaiCuti,
            'jumlahPegawaiDinasLuar' => $jumlahPegawaiDinasLuar,
            'jumlahPegawaiTanpaKeterangan' => $jumlahPegawaiTanpaKeterangan,
            'tanggalCetak' => now(),
        ];
    }
}
