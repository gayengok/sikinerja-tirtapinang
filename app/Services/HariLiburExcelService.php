<?php

namespace App\Services;

use App\Models\MasterHariLibur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

class HariLiburExcelService
{
    private const HEADERS = ['tanggal', 'jenis', 'keterangan', 'sumber', 'tautan_sumber', 'aktif'];

    public function template(): void
    {
        $book = $this->templateWorkbook();
        try {
            (new XlsxWriter($book))->save('php://output');
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function templateWorkbook(): Spreadsheet
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Hari Libur');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $this->formatDataSheet($sheet);
        $sheet->getStyle('A2:A1001')->getNumberFormat()->setFormatCode('yyyy-mm-dd');

        // Keep the import worksheet empty so example dates are never imported by default.
        $example = $book->createSheet();
        $example->setTitle('Contoh Pengisian');
        $example->fromArray([
            self::HEADERS,
            ['2027-01-01', 'nasional', 'Contoh: Tahun Baru', 'CONTOH - isi nomor SKB resmi', null, 1],
            ['2027-04-20', 'daerah', 'Contoh: Libur daerah', 'CONTOH - isi surat edaran daerah', 'https://example.test/dokumen', 1],
            ['2027-12-24', 'cuti_bersama', 'Contoh: Cuti bersama', 'CONTOH - isi dasar penetapan resmi', null, '0'],
        ], null, 'A1', true);
        $this->formatDataSheet($example);
        $example->getStyle('A2:F4')->getAlignment()->setWrapText(true);
        $example->getStyle('A2:F4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F7FA');
        $example->getRowDimension(2)->setRowHeight(38);
        $example->getRowDimension(3)->setRowHeight(38);
        $example->getRowDimension(4)->setRowHeight(38);
        $example->setCellValue('A6', 'Hanya contoh format, bukan daftar libur resmi. Isi data nyata di lembar Hari Libur.');
        $example->mergeCells('A6:F6');
        $example->getStyle('A6:F6')->getFont()->setBold(true)->getColor()->setRGB('8B551D');
        $example->getStyle('A6:F6')->getAlignment()->setWrapText(true);
        $example->getRowDimension(6)->setRowHeight(30);

        $guide = $book->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['Kolom', 'Petunjuk'],
            ['tanggal', 'Tanggal Excel atau YYYY-MM-DD (1900–2100). Contoh: 2027-01-01.'],
            ['jenis', 'nasional / daerah / cuti_bersama'],
            ['keterangan', 'Nama atau keterangan hari libur yang benar.'],
            ['sumber', 'Wajib diisi: dasar penetapan resmi, misalnya nomor SKB/surat edaran.'],
            ['tautan_sumber', 'Opsional, URL http/https. Boleh dikosongkan.'],
            ['aktif', '1 = aktif; 0 = nonaktif; kosong = aktif.'],
            ['Cara mengisi', 'Lihat Contoh Pengisian, lalu isi tanggal nyata pada lembar Hari Libur.'],
            ['Catatan', 'Jangan ubah header/urutan lembar. Maksimal 1000 baris. Jangan pakai formula.'],
        ]);
        $guide->getColumnDimension('A')->setWidth(24);
        $guide->getColumnDimension('B')->setWidth(85);
        $this->formatHeader($guide, 'A1:B1');
        $guide->getStyle('A2:B9')->getAlignment()->setWrapText(true);
        foreach (range(2, 9) as $row) {
            $guide->getRowDimension($row)->setRowHeight(30);
        }
        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function formatDataSheet(Worksheet $sheet): void
    {
        $this->formatHeader($sheet, 'A1:F1');
        $sheet->freezePane('A2');
        foreach (['A'=>17,'B'=>21,'C'=>33,'D'=>44,'E'=>38,'F'=>12] as $column=>$width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    private function formatHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('087CA8');
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getRowDimension(1)->setRowHeight(26);
    }

    public function import(string $path): array
    {
        $book = null;
        try {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                $this->invalid('File bukan Excel yang valid.');
            }
            try {
                $size = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $size += (int) ($zip->statIndex($i)['size'] ?? 0);
                }
                if ($zip->numFiles > 200 || $size > 20 * 1024 * 1024) {
                    $this->invalid('Isi file Excel terlalu besar.');
                }
            } finally {
                $zip->close();
            }
            $reader = new Xlsx();
            $reader->setReadDataOnly(true);
            $info = $reader->listWorksheetInfo($path);
            $sheetInfo = $info[0] ?? null;
            if (!$sheetInfo || $sheetInfo['totalRows'] > 1001 || $sheetInfo['totalColumns'] > 6) {
                $this->invalid('Format Excel tidak sesuai atau melebihi 1.000 baris / 6 kolom.');
            }
            $reader->setLoadSheetsOnly($sheetInfo['worksheetName']);
            $book = $reader->load($path);
            $sheet = $book->getSheet(0);
            $rows = [];
            $seen = [];
            for ($line = 1; $line <= $sheetInfo['totalRows']; $line++) {
                $raw = [];
                foreach (range('A', 'F') as $column) {
                    $cell = $sheet->getCell($column.$line);
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        $this->invalid("Baris {$line}: formula tidak diperbolehkan.");
                    }
                    $raw[] = $cell->getValue();
                }
                if ($line === 1) {
                    if (array_map(fn ($value) => strtolower(trim((string) $value)), $raw) !== self::HEADERS) {
                        $this->invalid('Header tidak sesuai. Gunakan template Excel.');
                    }
                    continue;
                }
                if (!array_filter($raw, fn ($value) => $value !== null && trim((string) $value) !== '')) {
                    continue;
                }
                $data = array_combine(self::HEADERS, array_map(fn ($value) => trim((string) $value), $raw));
                if (is_numeric($raw[0])) {
                    $serial = (float) $raw[0];
                    if ($serial < 1 || $serial === 60.0 || $serial > 73415 || floor($serial) !== $serial) {
                        $this->invalid("Baris {$line}: tanggal Excel tidak valid.");
                    }
                    $data['tanggal'] = Date::excelToDateTimeObject($serial)->format('Y-m-d');
                }
                if (str_starts_with($data['sumber'], 'CONTOH - ')) {
                    $this->invalid("Baris {$line}: ganti sumber contoh dengan dasar penetapan resmi.");
                }
                $data['jenis'] = strtolower($data['jenis']);
                foreach (MasterHariLibur::JENIS as $key => $label) {
                    if ($data['jenis'] === strtolower($label)) {
                        $data['jenis'] = $key;
                        break;
                    }
                }
                $data['aktif'] = $data['aktif'] === '' ? '1' : $data['aktif'];
                $data['tautan_sumber'] = $data['tautan_sumber'] ?: null;
                $validator = Validator::make($data, [
                    'tanggal' => ['required','date_format:Y-m-d','after_or_equal:1900-01-01','before_or_equal:2100-12-31'],
                    'jenis' => ['required', Rule::in(array_keys(MasterHariLibur::JENIS))],
                    'keterangan' => ['required','string','max:200'],
                    'sumber' => ['required','string','max:255'],
                    'tautan_sumber' => ['nullable','url:http,https','max:2048'],
                    'aktif' => ['required','boolean'],
                ]);
                if ($validator->fails()) {
                    $this->invalid("Baris {$line}: ".$validator->errors()->first());
                }
                if (isset($seen[$data['tanggal']])) {
                    $this->invalid("Baris {$line}: tanggal ganda dalam file.");
                }
                $seen[$data['tanggal']] = true;
                $rows[] = $validator->validated();
            }
            if (!$rows) {
                $this->invalid('Tidak ada data hari libur dalam Excel.');
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            $this->invalid('File Excel tidak dapat dibaca. Gunakan template yang tersedia.');
        } finally {
            $book?->disconnectWorksheets();
        }

        return DB::transaction(function () use ($rows) {
            $added = 0;
            foreach ($rows as $row) {
                $record = MasterHariLibur::firstOrCreate(['tanggal' => $row['tanggal']], $row);
                $added += (int) $record->wasRecentlyCreated;
            }
            return ['added' => $added, 'skipped' => count($rows)-$added];
        });
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
