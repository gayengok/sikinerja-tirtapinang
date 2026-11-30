<?php

namespace App\Services\Cuti;

use RuntimeException;

class ValidasiPdfCutiService
{
    public const MAKSIMAL_BYTE = 10485760;

    public const MIME_TYPE = 'application/pdf';

    public function validasiBinary(
        string $binary
    ): void {
        $this->periksaBinary($binary);
    }

    public function metadata(
        string $binary
    ): array {
        $metadata = $this->periksaBinary(
            $binary
        );

        return [
            'file_hash' => hash('sha256', $binary),
            'mime_type' => $metadata['mime_type'],
            'ukuran_file' => $metadata['ukuran_file'],
        ];
    }

    public function verifikasiIntegritas(
        string $binary,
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
                'Hash file PDF tidak valid.'
            );
        }

        if (
            $ukuran <= 0
            || $ukuran > self::MAKSIMAL_BYTE
        ) {
            throw new RuntimeException(
                'Ukuran metadata file PDF tidak valid.'
            );
        }

        if (strlen($binary) !== $ukuran) {
            throw new RuntimeException(
                'Ukuran file PDF tidak sesuai dengan metadata.'
            );
        }

        $metadata = $this->metadata(
            $binary
        );

        if (
            !hash_equals(
                $hash,
                $metadata['file_hash']
            )
        ) {
            throw new RuntimeException(
                'Integritas file PDF tidak sesuai dengan metadata.'
            );
        }
    }

    private function periksaBinary(
        string $binary
    ): array {
        $ukuran = strlen($binary);

        if ($ukuran === 0) {
            throw new RuntimeException(
                'Binary PDF tidak boleh kosong.'
            );
        }

        if ($ukuran > self::MAKSIMAL_BYTE) {
            throw new RuntimeException(
                'Ukuran file PDF melebihi batas maksimal 10 MiB.'
            );
        }

        if (
            !preg_match(
                '/\A%PDF-(?:1\.[0-7]|2\.0)(?:\r\n|\r|\n)/',
                $binary
            )
        ) {
            throw new RuntimeException(
                'Header file PDF tidak valid.'
            );
        }

        if (
            !preg_match(
                '/(?:\r\n|\r|\n)%%EOF[ \t\r\n]*\z/',
                $binary
            )
        ) {
            throw new RuntimeException(
                'Penanda akhir file PDF tidak valid.'
            );
        }

        $mime = (new \finfo(
            FILEINFO_MIME_TYPE
        ))->buffer($binary);

        if ($mime !== self::MIME_TYPE) {
            throw new RuntimeException(
                'MIME type file PDF tidak valid.'
            );
        }

        return [
            'mime_type' => $mime,
            'ukuran_file' => $ukuran,
        ];
    }
}