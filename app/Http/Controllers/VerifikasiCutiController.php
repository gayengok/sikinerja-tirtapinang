<?php

namespace App\Http\Controllers;

use App\Models\SuratPermohonanCuti;
use App\Services\Cuti\FileSuratPermohonanCutiService;
use Illuminate\Http\Response;

class VerifikasiCutiController extends Controller
{
    public function show(
        string $token,
        FileSuratPermohonanCutiService $fileService
    ): Response {
        abort_unless(
            preg_match('/\A[a-f0-9]{64}\z/', $token),
            404
        );

        $surat = SuratPermohonanCuti::query()
            ->tokenVerifikasi($token)
            ->diterbitkan()
            ->whereIn('status_dokumen', [
                SuratPermohonanCuti::STATUS_FINAL,
                SuratPermohonanCuti::STATUS_SUPERSEDED,
            ])
            ->firstOrFail();

        abort_unless(
            hash_equals($surat->token_verifikasi, $token),
            404
        );

        $integritas = $surat->memilikiFile()
            && $fileService->verifikasiIntegritas(
                $surat->file_path,
                $surat->pengajuan_cuti_id,
                $surat->versi,
                $surat->file_hash,
                $surat->ukuran_file
            );

        $aktif = $integritas
            && $surat->isFinal()
            && $surat->isLatest();

        return response()
            ->view('verifikasi.cuti', [
                'nomorSurat' => $surat->nomor_surat,
                'versi' => $surat->versi,
                'tanggalTerbit' => $surat->diterbitkan_pada
                    ->format('d-m-Y'),
                'integritas' => $integritas,
                'aktif' => $aktif,
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }
}