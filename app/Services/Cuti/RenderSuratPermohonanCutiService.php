<?php

namespace App\Services\Cuti;

use App\Models\SuratPermohonanCuti;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

class RenderSuratPermohonanCutiService
{
    private const VIEW = 'pdf.cuti.surat-permohonan';

    private const UKURAN_KERTAS = [
        'A4' => 'a4',
        'A5' => 'a5',
        'F4' => [0, 0, 595.2755905512, 935.4330708661],
        'Letter' => 'letter',
        'Legal' => 'legal',
    ];

    private const FIELD_DATA = [
        'surat',
        'perusahaan',
        'pemohon',
        'pengajuan',
        'detail',
        'tanda_tangan',
        'pengaturan',
        'verifikasi',
    ];

    public function __construct(
        protected DataSuratPermohonanCutiService $dataService,
        protected TemplateSuratCutiService $templateService
    ) {}

    public function renderSnapshot(
        array $snapshot,
        string $nomorSurat
    ): string {
        return $this->renderData(
            $this->dataService->siapkanData(
                $snapshot,
                $nomorSurat
            )
        );
    }

    public function renderSurat(
        SuratPermohonanCuti $surat
    ): string {
        return $this->renderData(
            $this->dataService->dariSurat(
                $surat
            )
        );
    }

    public function renderData(
        array $data
    ): string {
        $this->validasiStrukturData($data);

        $data['pengaturan'] = $this->templateService
            ->validasiPengaturan(
                $data['pengaturan']
            );

        $this->validasiResourceGambar($data);

        $pengaturan = $data['pengaturan'];

        $ukuranKertas = $this->ambilUkuranKertas(
            $pengaturan['ukuran_kertas']
        );

        $orientasi = $pengaturan['orientasi'];

        if (!in_array(
            $orientasi,
            ['portrait', 'landscape'],
            true
        )) {
            throw new RuntimeException(
                'Orientasi kertas PDF tidak valid.'
            );
        }

        if (!view()->exists(self::VIEW)) {
            throw new RuntimeException(
                'Template PDF surat permohonan cuti tidak ditemukan.'
            );
        }

        $html = view(
            self::VIEW,
            $data
        )->render();

        if (trim($html) === '') {
            throw new RuntimeException(
                'Hasil rendering HTML surat permohonan cuti kosong.'
            );
        }

        $dompdf = new Dompdf(
            $this->buatOptions($pengaturan)
        );

        $dompdf->setPaper(
            $ukuranKertas,
            $orientasi
        );

        $dompdf->loadHtml(
            $html,
            'UTF-8'
        );

        $dompdf->render();

        $binary = $dompdf->output();

        if (
            !is_string($binary)
            || $binary === ''
        ) {
            throw new RuntimeException(
                'Hasil rendering PDF surat permohonan cuti kosong.'
            );
        }

        return $binary;
    }

    private function validasiStrukturData(
        array $data
    ): void {
        $fieldKurang = array_diff(
            self::FIELD_DATA,
            array_keys($data)
        );

        if ($fieldKurang !== []) {
            throw new RuntimeException(
                'Data rendering PDF tidak lengkap: '
                    . implode(', ', $fieldKurang)
                    . '.'
            );
        }

        foreach (self::FIELD_DATA as $field) {
            if (!is_array($data[$field])) {
                throw new RuntimeException(
                    "Data rendering PDF {$field} tidak valid."
                );
            }
        }
    }

    private function ambilUkuranKertas(
        string $ukuran
    ): string|array {
        if (!array_key_exists(
            $ukuran,
            self::UKURAN_KERTAS
        )) {
            throw new RuntimeException(
                'Ukuran kertas PDF tidak valid.'
            );
        }

        return self::UKURAN_KERTAS[$ukuran];
    }

    private function buatOptions(
        array $pengaturan
    ): Options {
        $fontDir = $this->direktoriValid(
            storage_path('fonts'),
            'font'
        );

        $tempDir = $this->direktoriValid(
            sys_get_temp_dir(),
            'temporary'
        );

        $options = new Options();

        $options->setFontDir($fontDir);
        $options->setFontCache($fontDir);
        $options->setTempDir($tempDir);
        $options->setChroot([$fontDir]);

        $options->setDefaultFont(
            $pengaturan['font_family']
        );

        $options->setDpi(96);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setIsFontSubsettingEnabled(true);

        $options->setAllowedProtocols([
            'data://' => [
                'rules' => [],
            ],
        ]);

        return $options;
    }

    private function direktoriValid(
        string $path,
        string $nama
    ): string {
        $realPath = realpath($path);

        if (
            $realPath === false
            || !is_dir($realPath)
            || !is_readable($realPath)
            || !is_writable($realPath)
        ) {
            throw new RuntimeException(
                "Direktori {$nama} PDF tidak tersedia atau tidak dapat ditulis."
            );
        }

        return $realPath;
    }

    private function validasiResourceGambar(
        array $data
    ): void {
        if (
            !array_key_exists(
                'logo_data_uri',
                $data['perusahaan']
            )
            || !array_key_exists(
                'data_uri',
                $data['tanda_tangan']
            )
            || !array_key_exists(
                'qr_code_data_uri',
                $data['verifikasi']
            )
        ) {
            throw new RuntimeException(
                'Data resource gambar PDF tidak lengkap.'
            );
        }

        $this->validasiDataUri(
            $data['perusahaan']['logo_data_uri'],
            'logo',
            true
        );

        $this->validasiDataUri(
            $data['tanda_tangan']['data_uri'],
            'tanda tangan',
            false
        );

        foreach ($data['persetujuan_ttd'] ?? [] as $ttd) {
            $this->validasiDataUri($ttd['data_uri'], 'tanda tangan persetujuan', false);
        }

        $this->validasiDataUri(
            $data['verifikasi']['qr_code_data_uri'],
            'QR Code',
            true
        );
    }

    private function validasiDataUri(
        mixed $dataUri,
        string $nama,
        bool $bolehNull
    ): void {
        if ($dataUri === null && $bolehNull) {
            return;
        }

        $prefix = 'data:image/png;base64,';

        if (
            !is_string($dataUri)
            || !str_starts_with($dataUri, $prefix)
            || strlen($dataUri) > 2796226
        ) {
            throw new RuntimeException(
                "Data URI {$nama} PDF tidak valid."
            );
        }

        $encoded = substr(
            $dataUri,
            strlen($prefix)
        );

        $binary = base64_decode(
            $encoded,
            true
        );

        if (
            $binary === false
            || $binary === ''
            || strlen($binary) > 2097152
            || base64_encode($binary) !== $encoded
        ) {
            throw new RuntimeException(
                "Data gambar {$nama} PDF tidak valid."
            );
        }

        $informasi = @getimagesizefromstring(
            $binary
        );

        if (
            $informasi === false
            || $informasi[2] !== IMAGETYPE_PNG
            || $informasi[0] < 1
            || $informasi[1] < 1
            || $informasi[0] > 2000
            || $informasi[1] > 2000
        ) {
            throw new RuntimeException(
                "Format gambar {$nama} PDF tidak valid."
            );
        }
    }
}
