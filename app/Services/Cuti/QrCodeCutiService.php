<?php

namespace App\Services\Cuti;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use RuntimeException;

class QrCodeCutiService
{
    public function buatToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function validasiToken(string $token): void
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            throw new RuntimeException(
                'Token verifikasi cuti tidak valid.'
            );
        }
    }

    public function buatUrl(string $token): string
    {
        $this->validasiToken($token);

        $baseUrl = rtrim(
            (string) config('app.url'),
            '/'
        );

        if (
            !filter_var($baseUrl, FILTER_VALIDATE_URL)
            || !in_array(
                parse_url($baseUrl, PHP_URL_SCHEME),
                ['http', 'https'],
                true
            )
            || parse_url($baseUrl, PHP_URL_QUERY) !== null
            || parse_url($baseUrl, PHP_URL_FRAGMENT) !== null
            || parse_url($baseUrl, PHP_URL_USER) !== null
        ) {
            throw new RuntimeException(
                'APP_URL tidak valid untuk verifikasi cuti.'
            );
        }

        return $baseUrl . '/verifikasi/cuti/' . $token;
    }

    public function buatDataVerifikasi(
        string $token
    ): array {
        $url = $this->buatUrl($token);

        $qrCode = new QrCode(
            data: $url,
            size: 300,
            margin: 10
        );

        $result = (new PngWriter())->write($qrCode);

        return [
            'qr_code_data_uri' => $result->getDataUri(),
            'url' => $url,
        ];
    }
}