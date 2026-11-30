<?php

namespace App\Services\Cuti;

use App\Models\SuratPermohonanCuti;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FileSuratPermohonanCutiService
{
    public const DIREKTORI = 'cuti/surat-permohonan';

    public const MAKSIMAL_VERSI = 4294967295;

    public function __construct(
        protected ValidasiPdfCutiService $validasiService
    ) {}

    public function simpan(
        int $pengajuanId,
        int $versi,
        string $binary
    ): array {
        $this->validasiIdentitas(
            $pengajuanId,
            $versi
        );

        $metadata = $this->validasiService->metadata(
            $binary
        );

        $path = sprintf(
            '%s/%d/v%d-%s.pdf',
            self::DIREKTORI,
            $pengajuanId,
            $versi,
            Str::uuid()->toString()
        );

        $this->validasiPath(
            $path,
            $pengajuanId,
            $versi
        );

        $disk = Storage::disk('local');

        if ($disk->exists($path)) {
            throw new RuntimeException(
                'Path penyimpanan surat permohonan cuti sudah digunakan.'
            );
        }

        try {
            if (!$disk->put($path, $binary)) {
                throw new RuntimeException(
                    'Gagal menyimpan file surat permohonan cuti.'
                );
            }

            $this->bacaFile(
                $path,
                $pengajuanId,
                $versi,
                $metadata['file_hash'],
                $metadata['ukuran_file']
            );

            return array_merge(
                ['file_path' => $path],
                $metadata
            );
        } catch (Throwable $e) {
            try {
                if (
                    $disk->exists($path)
                    && !$disk->delete($path)
                ) {
                    throw new RuntimeException(
                        'Gagal membersihkan file surat permohonan cuti.'
                    );
                }
            } catch (Throwable $cleanup) {
                report($cleanup);
            }

            throw $e;
        }
    }

    public function bacaFile(
        string $path,
        int $pengajuanId,
        int $versi,
        string $hash,
        int $ukuran
    ): string {
        $this->validasiPath(
            $path,
            $pengajuanId,
            $versi
        );

        $this->validasiMetadata(
            $hash,
            $ukuran
        );

        $disk = Storage::disk('local');

        if (!$disk->fileExists($path)) {
            throw new RuntimeException(
                'File surat permohonan cuti tidak ditemukan.'
            );
        }

        $ukuranTersimpan = $disk->size($path);

        if (
            $ukuranTersimpan <= 0
            || $ukuranTersimpan > ValidasiPdfCutiService::MAKSIMAL_BYTE
        ) {
            throw new RuntimeException(
                'Ukuran file surat permohonan cuti tersimpan tidak valid.'
            );
        }

        if ($ukuranTersimpan !== $ukuran) {
            throw new RuntimeException(
                'Ukuran file surat permohonan cuti tidak sesuai dengan metadata.'
            );
        }

        $stream = $disk->readStream($path);

        if (!is_resource($stream)) {
            throw new RuntimeException(
                'File surat permohonan cuti tidak dapat dibaca.'
            );
        }

        try {
            $binary = stream_get_contents(
                $stream,
                ValidasiPdfCutiService::MAKSIMAL_BYTE + 1
            );

            if (!is_string($binary)) {
                throw new RuntimeException(
                    'Gagal membaca binary surat permohonan cuti.'
                );
            }
        } finally {
            fclose($stream);
        }

        $this->validasiService->verifikasiIntegritas(
            $binary,
            $hash,
            $ukuran
        );

        return $binary;
    }

    public function bacaSurat(
        SuratPermohonanCuti $surat
    ): string {
        if (
            !$surat->exists
            || !$surat->getKey()
        ) {
            throw new RuntimeException(
                'Record surat permohonan cuti belum tersimpan.'
            );
        }

        if (!$surat->memilikiFile()) {
            throw new RuntimeException(
                'Metadata file surat permohonan cuti belum lengkap.'
            );
        }

        return $this->bacaFile(
            $surat->file_path,
            (int) $surat->pengajuan_cuti_id,
            $surat->versi,
            $surat->file_hash,
            $surat->ukuran_file
        );
    }

    public function verifikasiIntegritas(
        string $path,
        int $pengajuanId,
        int $versi,
        string $hash,
        int $ukuran
    ): bool {
        try {
            $this->bacaFile(
                $path,
                $pengajuanId,
                $versi,
                $hash,
                $ukuran
            );

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function validasiPath(
        string $path,
        int $pengajuanId,
        int $versi
    ): void {
        $this->validasiIdentitas(
            $pengajuanId,
            $versi
        );

        $pola = sprintf(
            '~\Acuti/surat-permohonan/%d/v%d-[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\.pdf\z~',
            $pengajuanId,
            $versi
        );

        if (!preg_match($pola, $path)) {
            throw new RuntimeException(
                'Path file surat permohonan cuti tidak valid.'
            );
        }
    }

    private function validasiIdentitas(
        int $pengajuanId,
        int $versi
    ): void {
        if ($pengajuanId <= 0) {
            throw new RuntimeException(
                'ID pengajuan cuti tidak valid.'
            );
        }

        if (
            $versi <= 0
            || $versi > self::MAKSIMAL_VERSI
        ) {
            throw new RuntimeException(
                'Versi surat permohonan cuti tidak valid.'
            );
        }
    }

    private function validasiMetadata(
        string $hash,
        int $ukuran
    ): void {
        if (
            !preg_match(
                '/\A[a-f0-9]{64}\z/',
                $hash
            )
        ) {
            throw new RuntimeException(
                'Hash file surat permohonan cuti tidak valid.'
            );
        }

        if (
            $ukuran <= 0
            || $ukuran > ValidasiPdfCutiService::MAKSIMAL_BYTE
        ) {
            throw new RuntimeException(
                'Ukuran metadata surat permohonan cuti tidak valid.'
            );
        }
    }
}