<?php

namespace App\Services\Cuti;

use App\Models\TandaTanganPengguna;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SnapshotTandaTanganCutiService
{
    private const FIELD_WAJIB = [
        'tanda_tangan_id',
        'user_id',
        'versi',
        'metode',
        'file_path',
        'file_hash',
        'mime_type',
        'ukuran_file',
        'lebar',
        'tinggi',
        'snapshot_pada',
    ];

    public function validasiSnapshot(
        array $snapshot,
        int $userId,
        int $tandaTanganId
    ): void {
        if (
            $userId <= 0
            || $tandaTanganId <= 0
        ) {
            throw new RuntimeException(
                'Identitas pemilik atau tanda tangan historis tidak valid.'
            );
        }

        if (
            array_diff(
                self::FIELD_WAJIB,
                array_keys($snapshot)
            ) !== []
        ) {
            throw new RuntimeException(
                'Snapshot tanda tangan historis tidak lengkap.'
            );
        }

        if (
            !is_int($snapshot['user_id'])
            || $snapshot['user_id'] !== $userId
            || !is_int($snapshot['tanda_tangan_id'])
            || $snapshot['tanda_tangan_id'] !== $tandaTanganId
        ) {
            throw new RuntimeException(
                'Identitas snapshot tanda tangan historis tidak sesuai.'
            );
        }

        if (
            !is_int($snapshot['versi'])
            || $snapshot['versi'] <= 0
            || $snapshot['versi'] > 4294967295
        ) {
            throw new RuntimeException(
                'Versi snapshot tanda tangan historis tidak valid.'
            );
        }

        if (
            !in_array(
                $snapshot['metode'],
                [
                    TandaTanganPengguna::METODE_CANVAS,
                    TandaTanganPengguna::METODE_UPLOAD,
                ],
                true
            )
        ) {
            throw new RuntimeException(
                'Metode snapshot tanda tangan historis tidak valid.'
            );
        }

        if (
            $snapshot['mime_type'] !== 'image/png'
        ) {
            throw new RuntimeException(
                'MIME type snapshot tanda tangan historis tidak valid.'
            );
        }

        if (
            !is_string($snapshot['file_hash'])
            || !preg_match(
                '/\A[a-f0-9]{64}\z/',
                $snapshot['file_hash']
            )
        ) {
            throw new RuntimeException(
                'Hash snapshot tanda tangan historis tidak valid.'
            );
        }

        if (
            !is_int($snapshot['ukuran_file'])
            || $snapshot['ukuran_file'] <= 0
            || $snapshot['ukuran_file']
            > GambarTandaTanganService::MAKSIMAL_BYTE
        ) {
            throw new RuntimeException(
                'Ukuran snapshot tanda tangan historis tidak valid.'
            );
        }

        if (
            !is_int($snapshot['lebar'])
            || !is_int($snapshot['tinggi'])
            || $snapshot['lebar']
            < GambarTandaTanganService::MINIMAL_LEBAR
            || $snapshot['tinggi']
            < GambarTandaTanganService::MINIMAL_TINGGI
            || $snapshot['lebar']
            > GambarTandaTanganService::MAKSIMAL_DIMENSI
            || $snapshot['tinggi']
            > GambarTandaTanganService::MAKSIMAL_DIMENSI
        ) {
            throw new RuntimeException(
                'Dimensi snapshot tanda tangan historis tidak valid.'
            );
        }

        if (
            !is_string($snapshot['snapshot_pada'])
            || trim($snapshot['snapshot_pada']) === ''
        ) {
            throw new RuntimeException(
                'Waktu snapshot tanda tangan historis tidak valid.'
            );
        }

        $this->validasiPath(
            $snapshot['file_path'],
            $userId,
            $snapshot['versi']
        );
    }

    public function bacaFileSnapshot(
        array $snapshot,
        int $userId,
        int $tandaTanganId
    ): string {
        $this->validasiSnapshot(
            $snapshot,
            $userId,
            $tandaTanganId
        );

        $disk = Storage::disk('local');

        $path = $snapshot['file_path'];

        if (!$disk->exists($path)) {
            throw new RuntimeException(
                'File tanda tangan historis tidak ditemukan.'
            );
        }

        $ukuranFile = $disk->size($path);

        if (
            $ukuranFile !== $snapshot['ukuran_file']
            || $ukuranFile <= 0
            || $ukuranFile
            > GambarTandaTanganService::MAKSIMAL_BYTE
        ) {
            throw new RuntimeException(
                'Ukuran file tanda tangan historis tidak sesuai dengan snapshot.'
            );
        }

        $stream = $disk->readStream($path);

        if (!is_resource($stream)) {
            throw new RuntimeException(
                'File tanda tangan historis tidak dapat dibaca.'
            );
        }

        try {
            $isiFile = stream_get_contents(
                $stream,
                GambarTandaTanganService::MAKSIMAL_BYTE + 1
            );
        } finally {
            fclose($stream);
        }

        if (
            !is_string($isiFile)
            || $isiFile === ''
            || strlen($isiFile)
            !== $snapshot['ukuran_file']
            || strlen($isiFile)
            > GambarTandaTanganService::MAKSIMAL_BYTE
        ) {
            throw new RuntimeException(
                'Isi file tanda tangan historis tidak valid.'
            );
        }

        if (
            !hash_equals(
                $snapshot['file_hash'],
                hash('sha256', $isiFile)
            )
        ) {
            throw new RuntimeException(
                'Integritas file tanda tangan historis tidak sesuai dengan snapshot.'
            );
        }

        $this->validasiGambar(
            $isiFile,
            $snapshot
        );

        return $isiFile;
    }

    public function dataUriSnapshot(
        array $snapshot,
        int $userId,
        int $tandaTanganId
    ): string {
        $isiFile = $this->bacaFileSnapshot(
            $snapshot,
            $userId,
            $tandaTanganId
        );

        return 'data:image/png;base64,'
            . base64_encode($isiFile);
    }

    private function validasiPath(
        mixed $path,
        int $userId,
        int $versi
    ): void {
        $prefix = sprintf(
            'cuti/tanda-tangan/%d/v%d-',
            $userId,
            $versi
        );

        $pattern = '~\A'
            . preg_quote($prefix, '~')
            . '[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}'
            . '\.png\z~';

        if (
            !is_string($path)
            || !preg_match($pattern, $path)
        ) {
            throw new RuntimeException(
                'Path file tanda tangan historis tidak valid.'
            );
        }
    }

    private function validasiGambar(
        string $isiFile,
        array $snapshot
    ): void {
        $mime = (new \finfo(
            FILEINFO_MIME_TYPE
        ))->buffer($isiFile);

        $informasi = @getimagesizefromstring(
            $isiFile
        );

        if (
            $mime !== 'image/png'
            || $informasi === false
            || ($informasi['mime'] ?? null) !== 'image/png'
        ) {
            throw new RuntimeException(
                'Format file tanda tangan historis bukan PNG yang valid.'
            );
        }

        if (
            $informasi[0] !== $snapshot['lebar']
            || $informasi[1] !== $snapshot['tinggi']
        ) {
            throw new RuntimeException(
                'Dimensi file tanda tangan historis tidak sesuai dengan snapshot.'
            );
        }

        $gambar = @imagecreatefromstring(
            $isiFile
        );

        if ($gambar === false) {
            throw new RuntimeException(
                'File tanda tangan historis rusak atau tidak dapat didekode.'
            );
        }

        try {
            if (
                imagesx($gambar) !== $snapshot['lebar']
                || imagesy($gambar) !== $snapshot['tinggi']
            ) {
                throw new RuntimeException(
                    'Dimensi hasil decoding tanda tangan historis tidak sesuai.'
                );
            }
        } finally {
            imagedestroy($gambar);
        }
    }
}