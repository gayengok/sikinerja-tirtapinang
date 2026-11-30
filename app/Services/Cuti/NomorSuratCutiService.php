<?php

namespace App\Services\Cuti;

use App\Models\SuratPermohonanCuti;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

class NomorSuratCutiService
{
    private const MAKSIMAL_PANJANG_NOMOR = 150;

    private const BULAN_ROMAWI = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function __construct(
        protected TemplateSuratCutiService $templateService
    ) {}

    public function buatPlaceholder(
        array $pengajuanSnapshot
    ): array {
        $fieldWajib = [
            'pengajuan_cuti_id',
            'nomor_pengajuan',
            'jenis_cuti_id',
            'tanggal_pengajuan',
            'kebijakan_snapshot',
        ];

        if (
            array_diff(
                $fieldWajib,
                array_keys($pengajuanSnapshot)
            ) !== []
        ) {
            throw new RuntimeException(
                'Snapshot pengajuan untuk penomoran surat tidak lengkap.'
            );
        }

        $pengajuanId = $pengajuanSnapshot['pengajuan_cuti_id'];

        $nomorPengajuan = $pengajuanSnapshot['nomor_pengajuan'];

        $jenisCutiId = $pengajuanSnapshot['jenis_cuti_id'];

        $tanggalPengajuan = $pengajuanSnapshot['tanggal_pengajuan'];

        $kebijakan = $pengajuanSnapshot['kebijakan_snapshot'];

        if (
            !is_int($pengajuanId)
            || $pengajuanId <= 0
        ) {
            throw new RuntimeException(
                'Identitas pengajuan cuti tidak valid.'
            );
        }

        if (
            !is_string($nomorPengajuan)
            || trim($nomorPengajuan) === ''
            || !preg_match(
                '/\A[A-Za-z0-9\/._ -]+\z/',
                $nomorPengajuan
            )
        ) {
            throw new RuntimeException(
                'Nomor pengajuan cuti tidak valid.'
            );
        }

        if (
            !is_int($jenisCutiId)
            || $jenisCutiId <= 0
            || !is_array($kebijakan)
            || !isset(
                $kebijakan['jenis_cuti_id'],
                $kebijakan['kode']
            )
        ) {
            throw new RuntimeException(
                'Snapshot kebijakan jenis cuti tidak lengkap.'
            );
        }

        if (
            !is_int($kebijakan['jenis_cuti_id'])
            || $kebijakan['jenis_cuti_id']
            !== $jenisCutiId
        ) {
            throw new RuntimeException(
                'Identitas jenis cuti tidak sesuai dengan snapshot kebijakan.'
            );
        }

        $kodeJenisCuti = $kebijakan['kode'];

        if (
            !is_string($kodeJenisCuti)
            || trim($kodeJenisCuti) === ''
        ) {
            throw new RuntimeException(
                'Kode jenis cuti tidak tersedia.'
            );
        }

        $tanggal = $this->uraikanTanggal(
            $tanggalPengajuan
        );

        return [
            'nomor_pengajuan' => $nomorPengajuan,

            'id_pengajuan' => (string) $pengajuanId,

            'nomor_urut' => str_pad(
                (string) $pengajuanId,
                6,
                '0',
                STR_PAD_LEFT
            ),

            'tahun' => $tanggal['tahun'],

            'bulan' => $tanggal['bulan'],

            'bulan_romawi' => self::BULAN_ROMAWI[(int) $tanggal['bulan']],

            'tanggal' => $tanggal['tanggal'],

            'kode_jenis_cuti' => $kodeJenisCuti,
        ];
    }

    public function renderNomor(
        array $templateSnapshot,
        array $pengajuanSnapshot
    ): string {
        $format = $templateSnapshot['format_nomor_surat'] ?? null;

        if (!is_string($format)) {
            throw new RuntimeException(
                'Format nomor surat tidak tersedia dalam snapshot template.'
            );
        }

        $format = $this->templateService
            ->validasiFormatNomor($format);

        $placeholder = $this->buatPlaceholder(
            $pengajuanSnapshot
        );

        $pengganti = [];

        foreach ($placeholder as $nama => $nilai) {
            $pengganti['{' . $nama . '}'] = $nilai;
        }

        $nomor = strtr(
            $format,
            $pengganti
        );

        $this->validasiNomor($nomor);

        return $nomor;
    }

    public function validasiKetersediaanNomor(
        string $nomor,
        int $pengajuanId
    ): void {
        $this->wajibTransaksi();

        $this->validasiNomor($nomor);

        if ($pengajuanId <= 0) {
            throw new RuntimeException(
                'Identitas pengajuan cuti tidak valid.'
            );
        }

        $surat = SuratPermohonanCuti::query()
            ->nomorSurat($nomor)
            ->where(
                'pengajuan_cuti_id',
                '!=',
                $pengajuanId
            )
            ->lockForUpdate()
            ->first();

        if ($surat !== null) {
            throw ValidationException::withMessages([
                'nomor_surat' =>
                'Nomor surat telah digunakan oleh pengajuan cuti lain.',
            ]);
        }
    }

    public function buatNomor(
        array $templateSnapshot,
        array $pengajuanSnapshot
    ): string {
        $this->wajibTransaksi();

        $nomor = $this->renderNomor(
            $templateSnapshot,
            $pengajuanSnapshot
        );

        $this->validasiKetersediaanNomor(
            $nomor,
            $pengajuanSnapshot['pengajuan_cuti_id']
        );

        return $nomor;
    }

    private function uraikanTanggal(
        mixed $tanggal
    ): array {
        if (
            !is_string($tanggal)
            || !preg_match(
                '/\A(\d{4})-(\d{2})-(\d{2})\z/',
                $tanggal,
                $matches
            )
        ) {
            throw new RuntimeException(
                'Format tanggal pengajuan tidak valid.'
            );
        }

        $tahun = $matches[1];
        $bulan = $matches[2];
        $hari = $matches[3];

        if (
            !checkdate(
                (int) $bulan,
                (int) $hari,
                (int) $tahun
            )
        ) {
            throw new RuntimeException(
                'Tanggal pengajuan tidak valid.'
            );
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'tanggal' => $hari,
        ];
    }

    private function validasiNomor(
        string $nomor
    ): void {
        if (
            trim($nomor) === ''
            || strlen($nomor)
            > self::MAKSIMAL_PANJANG_NOMOR
        ) {
            throw ValidationException::withMessages([
                'nomor_surat' =>
                'Nomor surat wajib diisi dan maksimal 150 karakter.',
            ]);
        }

        if (
            !preg_match(
                '/\A[A-Za-z0-9\/._ -]+\z/',
                $nomor
            )
        ) {
            throw ValidationException::withMessages([
                'nomor_surat' =>
                'Nomor surat mengandung karakter yang tidak diperbolehkan.',
            ]);
        }
    }

    private function wajibTransaksi(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'Penetapan nomor surat wajib berada dalam transaksi pengajuan cuti.'
            );
        }
    }
}
