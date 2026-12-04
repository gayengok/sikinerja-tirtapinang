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

                if (! $absensi->jam_pulang) {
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

        return [
            'pegawais' => $pegawais,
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
            'jumlahPegawaiTerlambat' => $jumlahPegawaiDenganKategori('jumlah_terlambat'),
            'jumlahPegawaiTidakAbsenPagi' => $jumlahPegawaiDenganKategori('jumlah_tidak_absen_pagi'),
            'jumlahPegawaiTidakAbsenPulang' => $jumlahPegawaiDenganKategori('jumlah_tidak_absen_pulang'),
            'jumlahPegawaiIzin' => $jumlahPegawaiDenganKategori('jumlah_izin'),
            'jumlahPegawaiSakit' => $jumlahPegawaiDenganKategori('jumlah_sakit'),
            'jumlahPegawaiCuti' => $jumlahPegawaiDenganKategori('jumlah_cuti'),
            'jumlahPegawaiDinasLuar' => $jumlahPegawaiDenganKategori('jumlah_dinas_luar'),
            'jumlahPegawaiTanpaKeterangan' => $jumlahPegawaiDenganKategori('jumlah_tanpa_keterangan'),
            'tanggalCetak' => now(),
        ];
    }
}
