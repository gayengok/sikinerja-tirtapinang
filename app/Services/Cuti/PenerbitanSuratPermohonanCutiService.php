<?php

namespace App\Services\Cuti;

use App\Models\SuratPermohonanCuti;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Throwable;

class PenerbitanSuratPermohonanCutiService
{
    public function __construct(
        protected SnapshotSuratPermohonanCutiService $snapshotService,
        protected NomorSuratCutiService $nomorService,
        protected RenderSuratPermohonanCutiService $renderService,
        protected FileSuratPermohonanCutiService $fileService,
        protected VersioningSuratPermohonanCutiService $versioningService,
        protected DataSuratPermohonanCutiService $dataService,
        protected QrCodeCutiService $qrCodeService
    ) {}

    public function terbitkan(
        int $pengajuanId,
        int $userId
    ): SuratPermohonanCuti {
        if (DB::transactionLevel() !== 0) {
            throw new LogicException(
                'Penerbitan surat wajib mengelola transaksi utama.'
            );
        }

        $metadata = null;
        $commitDimulai = false;

        try {
            DB::beginTransaction();

            $surat = $this->terbitkanDalamTransaksi(
                $pengajuanId,
                $userId,
                $metadata
            );

            $commitDimulai = true;

            DB::commit();

            return $surat;
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            if (!$commitDimulai && $metadata !== null) {
                $this->bersihkanFile(
                    $metadata,
                    $pengajuanId
                );
            }

            throw $e;
        }
    }

    public function terbitkanDalamTransaksi(
        int $pengajuanId,
        int $userId,
        ?array &$metadata
    ): SuratPermohonanCuti {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'Penerbitan surat wajib berada dalam transaksi database.'
            );
        }

        if ($metadata !== null) {
            throw new LogicException(
                'Metadata penyimpanan harus kosong sebelum penerbitan.'
            );
        }

        $snapshot = $this->snapshotService->buatSnapshot(
            $pengajuanId,
            $userId
        );

        $this->versioningService
            ->validasiPenerbitanAwal($pengajuanId);

        $versi = $this->versioningService
            ->versiBerikutnya($pengajuanId);

        $nomor = $this->nomorService->buatNomor(
            $snapshot['template_snapshot'],
            $snapshot['pengajuan_snapshot']
        );

        $token = $this->qrCodeService->buatToken();

        $data = $this->dataService->siapkanData(
            $snapshot,
            $nomor
        );

        if ($data['pengaturan']['tampilkan_qr_code']) {
            $data['verifikasi'] = $this->qrCodeService
                ->buatDataVerifikasi($token);
        }

        $binary = $this->renderService->renderData(
            $data
        );

        $metadata = $this->fileService->simpan(
            $pengajuanId,
            $versi,
            $binary
        );

        $surat = new SuratPermohonanCuti(
            array_merge($snapshot, [
                'nomor_surat' => $nomor,
                'versi' => $versi,
                'status_dokumen' =>
                SuratPermohonanCuti::STATUS_FINAL,
                'file_path' => $metadata['file_path'],
                'file_hash' => $metadata['file_hash'],
                'ukuran_file' => $metadata['ukuran_file'],
                'token_verifikasi' => $token,
                'is_latest' => true,
                'diterbitkan_pada' => now('Asia/Jakarta'),
            ])
        );

        if (!$surat->save()) {
            throw new RuntimeException(
                'Gagal menyimpan surat permohonan cuti.'
            );
        }

        return $surat;
    }

    public function perbaruiPersetujuanDalamTransaksi(
        int $pengajuanId,
        ?array &$metadata
    ): SuratPermohonanCuti {
        if (DB::transactionLevel() === 0 || $metadata !== null) {
            throw new LogicException('Transaksi pembaruan surat tidak valid.');
        }

        $lama = $this->versioningService->ambilVersiAktif($pengajuanId);
        if (!$lama || !$lama->isFinal()) {
            throw new LogicException('Surat aktif tidak tersedia.');
        }

        $pengajuan = \App\Models\PengajuanCuti::query()->lockForUpdate()->findOrFail($pengajuanId);
        $keputusan = [];
        foreach ($pengajuan->persetujuans()->orderBy('urutan')->lockForUpdate()->get() as $tahap) {
            if (!in_array($tahap->role_approver, ['atasan', 'kepala_bagian'], true)) {
                continue;
            }
            if (!in_array($tahap->status, ['approved', 'partially_approved'], true)) {
                continue;
            }
            if (!app(PersetujuanCutiService::class)->verifikasiKeputusan($tahap)) {
                throw new LogicException('Integritas keputusan persetujuan tidak valid.');
            }
            $keputusan[] = [
                'role' => $tahap->role_approver,
                'nama' => $tahap->approver_snapshot['nama'],
                'nip' => $tahap->approver_snapshot['nip'] ?? null,
                'jabatan' => \App\Models\Pegawai::with('jabatan')->find($tahap->approver_id)?->jabatan?->nama_jabatan,
                'user_id' => $tahap->approver_snapshot['keputusan_user_id'],
                'tanda_tangan' => $tahap->approver_snapshot['tanda_tangan_snapshot'],
                'tanggal_disetujui' => $tahap->tanggal_disetujui,
                'status' => $tahap->status,
            ];
        }

        $baru = $lama->replicate(['latest_pengajuan_id']);
        $snapshot = $lama->pengajuan_snapshot;
        $snapshot['keputusan_surat'] = $keputusan;
        $snapshot['status_terkini'] = $pengajuan->status;
        $baru->pengajuan_snapshot = $snapshot;
        $versi = $this->versioningService->versiBerikutnya($pengajuanId);
        $token = $this->qrCodeService->buatToken();
        $data = $this->dataService->dariSurat($lama);
        $data['persetujuan_ttd'] = $this->dataService->siapkanTandaTanganPersetujuan($keputusan);
        if ($data['pengaturan']['tampilkan_qr_code']) {
            $data['verifikasi'] = $this->qrCodeService->buatDataVerifikasi($token);
        }
        $binary = $this->renderService->renderData($data);
        $metadata = $this->fileService->simpan($pengajuanId, $versi, $binary);
        $this->versioningService->nonaktifkanVersiAktif($pengajuanId);
        $baru->fill([
            'versi' => $versi,
            'status_dokumen' => SuratPermohonanCuti::STATUS_FINAL,
            'file_path' => $metadata['file_path'],
            'file_hash' => $metadata['file_hash'],
            'ukuran_file' => $metadata['ukuran_file'],
            'token_verifikasi' => $token,
            'is_latest' => true,
            'diterbitkan_pada' => now('Asia/Jakarta'),
        ]);
        if (!$baru->save()) {
            throw new RuntimeException('Gagal menyimpan versi surat.');
        }
        return $baru;
    }

    public function bersihkanFile(
        array $metadata,
        int $pengajuanId
    ): void {
        try {
            if (DB::transactionLevel() !== 0) {
                throw new LogicException(
                    'Pembersihan file wajib dilakukan setelah rollback.'
                );
            }

            $path = $metadata['file_path'] ?? null;

            if (!is_string($path)) {
                throw new RuntimeException(
                    'Path file surat tidak valid.'
                );
            }

            if (
                !preg_match(
                    '~\Acuti/surat-permohonan/'
                        . preg_quote((string) $pengajuanId, '~')
                        . '/v([1-9][0-9]*)-~',
                    $path,
                    $matches
                )
            ) {
                throw new RuntimeException(
                    'Path pembersihan surat tidak valid.'
                );
            }

            $this->fileService->validasiPath(
                $path,
                $pengajuanId,
                (int) $matches[1]
            );

            if (
                SuratPermohonanCuti::query()
                ->where('file_path', $path)
                ->exists()
            ) {
                throw new LogicException(
                    'File surat masih memiliki referensi database.'
                );
            }

            $disk = Storage::disk('local');

            if (
                $disk->fileExists($path)
                && !$disk->delete($path)
            ) {
                throw new RuntimeException(
                    'Gagal membersihkan file surat permohonan cuti.'
                );
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}