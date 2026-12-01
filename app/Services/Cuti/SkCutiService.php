<?php

namespace App\Services\Cuti;

use App\Models\Pegawai;
use App\Models\User;
use App\Models\PengajuanCuti;
use App\Models\PersetujuanCuti;
use App\Models\SkCuti;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use Throwable;

class SkCutiService
{
    public const DIREKTORI = 'cuti/sk';

    public function __construct(
        protected KuotaCutiService $kuotaService,
        protected PersetujuanCutiService $persetujuanService,
        protected TandaTanganPenggunaService $tandaTanganService,
        protected SnapshotTandaTanganCutiService $snapshotTandaTanganService,
        protected ValidasiPdfCutiService $pdfService,
        protected FileSuratPermohonanCutiService $fileSuratService
    ) {}

    public function finalisasi(
        int $userId,
        int $pengajuanId,
        array $tanggalDisetujui,
        string $nomorSk,
        string $tanggalSk,
        UploadedFile $file,
        ?string $catatan = null
    ): PengajuanCuti {
        if (DB::transactionLevel() !== 0) {
            throw new LogicException(
                'Finalisasi SK wajib mengelola transaksi utama.'
            );
        }

        $tanggalDisetujui = $this->normalisasiTanggal(
            $tanggalDisetujui
        );

        if (!$tanggalDisetujui) {
            throw ValidationException::withMessages([
                'tanggal_disetujui' => 'Minimal satu tanggal harus disetujui untuk menerbitkan SK.',
            ]);
        }

        $nomorSk = trim($nomorSk);
        $catatan = trim($catatan ?? '');

        $this->validasiNomorSk($nomorSk);
        $this->normalisasiTanggal([$tanggalSk]);
        $this->validasiCatatan($catatan);

        $dokumen = $this->validasiUpload($file);

        $path = null;
        $commitDimulai = false;

        try {
            DB::beginTransaction();

            $pengajuan = PengajuanCuti::query()
                ->lockForUpdate()
                ->findOrFail($pengajuanId);

            $pegawai = Pegawai::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($userId);

            $tahapan = $pengajuan->persetujuans()
                ->lockForUpdate()
                ->get();

            $aktif = $tahapan
                ->filter(fn($item) => $item->isPending())
                ->values();

            if ($aktif->count() !== 1) {
                throw new LogicException(
                    'Tahapan persetujuan aktif tidak valid.'
                );
            }

            $persetujuan = $aktif->first();

            $this->validasiDirektur(
                $pengajuan,
                $persetujuan,
                $pegawai,
                $user
            );

            foreach ($tahapan as $tahap) {
                if ($tahap->id === $persetujuan->id) {
                    continue;
                }

                if (
                    $tahap->urutan >= $persetujuan->urutan
                    || !$tahap->isDisetujui()
                    || !$this->persetujuanService->verifikasiKeputusan($tahap)
                ) {
                    throw new LogicException(
                        'Riwayat persetujuan sebelumnya tidak valid.'
                    );
                }
            }

            $surat = $pengajuan->suratPermohonanFinal()
                ->lockForUpdate()
                ->firstOrFail();

            $this->fileSuratService->bacaSurat($surat);

            if (
                SkCuti::query()
                ->where('nomor_sk', $nomorSk)
                ->lockForUpdate()
                ->first()
            ) {
                throw ValidationException::withMessages([
                    'nomor_sk' => 'Nomor SK sudah digunakan.',
                ]);
            }

            $details = $pengajuan->details()
                ->lockForUpdate()
                ->get();

            $detailPending = $details
                ->filter(fn($detail) => $detail->bisaDiproses())
                ->values();

            $tanggalDiterima = $detailPending
                ->map(fn($detail) => $detail->tanggal->toDateString())
                ->sort()
                ->values()
                ->all();

            if (
                !$tanggalDiterima
                || $tanggalDiterima !== $this->normalisasiTanggal(
                    $persetujuan->tanggal_diterima ?? []
                )
                || count($tanggalDiterima) !== $persetujuan->jumlah_hari_diterima
            ) {
                throw new LogicException(
                    'Tanggal persetujuan Direktur tidak konsisten.'
                );
            }

            if (array_diff($tanggalDisetujui, $tanggalDiterima)) {
                throw ValidationException::withMessages([
                    'tanggal_disetujui' => 'Terdapat tanggal yang tidak tersedia untuk disetujui.',
                ]);
            }

            $tanggalDitolak = array_values(
                array_diff($tanggalDiterima, $tanggalDisetujui)
            );

            if ($tanggalDitolak && $catatan === '') {
                throw ValidationException::withMessages([
                    'catatan' => 'Catatan wajib diisi apabila terdapat tanggal yang ditolak.',
                ]);
            }

            $waktu = now('Asia/Jakarta');

            if (
                $tanggalSk < $pengajuan->tanggal_pengajuan->toDateString()
                || $tanggalSk > $waktu->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'tanggal_sk' => 'Tanggal SK harus berada antara tanggal pengajuan dan hari ini.',
                ]);
            }

            $tandaTangan = $this->tandaTanganService
                ->wajibAktif($userId);

            $snapshotTandaTangan = $this->tandaTanganService
                ->buatSnapshot($userId, $tandaTangan->id);

            $this->snapshotTandaTanganService
                ->bacaFileSnapshot(
                    $snapshotTandaTangan,
                    $userId,
                    $tandaTangan->id
                );

            if ($tanggalDitolak) {
                $detailIds = $detailPending
                    ->filter(
                        fn($detail) => in_array(
                            $detail->tanggal->toDateString(),
                            $tanggalDitolak,
                            true
                        )
                    )
                    ->pluck('id')
                    ->map(fn($id) => (int) $id)
                    ->values()
                    ->all();

                $this->kuotaService->pelepasanReservasiPengajuan(
                    $pengajuanId,
                    $detailIds,
                    $persetujuan->id,
                    $userId
                );
            }

            $snapshotDirektur = $persetujuan->approver_snapshot;

            if (!is_array($snapshotDirektur)) {
                throw new LogicException(
                    'Snapshot Direktur tidak valid.'
                );
            }

            $snapshotDirektur['tanda_tangan_snapshot'] =
                $snapshotTandaTangan;

            $snapshotDirektur['keputusan_user_id'] = $userId;

            $snapshotDirektur['keputusan_pada'] =
                $waktu->toIso8601String();

            $persetujuan->fill([
                'status' => $tanggalDitolak
                    ? PersetujuanCuti::STATUS_PARTIALLY_APPROVED
                    : PersetujuanCuti::STATUS_APPROVED,
                'jumlah_hari_disetujui' => count($tanggalDisetujui),
                'jumlah_hari_ditolak' => count($tanggalDitolak),
                'tanggal_disetujui' => $tanggalDisetujui,
                'tanggal_ditolak' => $tanggalDitolak,
                'catatan' => $catatan === '' ? null : $catatan,
                'approver_snapshot' => $snapshotDirektur,
                'tanda_tangan_path' => $snapshotTandaTangan['file_path'],
                'token_verifikasi' => bin2hex(random_bytes(32)),
                'diproses_pada' => $waktu,
            ]);

            $persetujuan->hash_verifikasi =
                $this->persetujuanService
                ->buatHashVerifikasi($persetujuan);

            $this->simpan($persetujuan);

            $path = sprintf(
                '%s/%d/%s.pdf',
                self::DIREKTORI,
                $pengajuanId,
                Str::uuid()->toString()
            );

            $this->simpanFile(
                $path,
                $pengajuanId,
                $dokumen
            );

            $sk = new SkCuti([
                'pengajuan_cuti_id' => $pengajuanId,
                'persetujuan_cuti_id' => $persetujuan->id,
                'surat_permohonan_cuti_id' => $surat->id,
                'nomor_sk' => $nomorSk,
                'tanggal_sk' => $tanggalSk,
                'tanggal_mulai_cuti' => $tanggalDisetujui[0],
                'tanggal_selesai_cuti' => $tanggalDisetujui[count($tanggalDisetujui) - 1],
                'jumlah_hari_disetujui' => count($tanggalDisetujui),
                'tanggal_disetujui_snapshot' => $tanggalDisetujui,
                'pemohon_snapshot' => $surat->pemohon_snapshot,
                'direktur_snapshot' => $snapshotDirektur,
                'nama_file_asli' => $dokumen['nama_file_asli'],
                'file_path' => $path,
                'file_hash' => $dokumen['file_hash'],
                'mime_type' => $dokumen['mime_type'],
                'ukuran_file' => $dokumen['ukuran_file'],
                'catatan' => $catatan === '' ? null : $catatan,
                'diunggah_oleh' => $userId,
                'diunggah_pada' => $waktu,
                'diterbitkan_pada' => $waktu,
            ]);

            if (!$sk->metadataLengkap()) {
                throw new LogicException(
                    'Metadata SK belum lengkap.'
                );
            }

            $this->simpan($sk);

            $this->kuotaService->penggunaanKuotaPengajuan(
                $pengajuanId,
                $persetujuan->id,
                $sk->id,
                $userId
            );

            app(PenghangusanHakCutiService::class)->proses($pengajuan, $tanggalDisetujui, $userId);

            $jumlahDisetujui = count($tanggalDisetujui);

            if (
                $jumlahDisetujui > $pengajuan->jumlah_hari_diajukan
                || $pengajuan->detailDisetujui()->count() !== $jumlahDisetujui
                || $pengajuan->detailPending()->exists()
                || $pengajuan->detailDitolak()->count() + $jumlahDisetujui
                !== $pengajuan->jumlah_hari_diajukan
            ) {
                throw new LogicException(
                    'Hasil finalisasi detail cuti tidak konsisten.'
                );
            }

            $pengajuan->fill([
                'status' => $jumlahDisetujui === $pengajuan->jumlah_hari_diajukan
                    ? PengajuanCuti::STATUS_APPROVED
                    : PengajuanCuti::STATUS_PARTIALLY_APPROVED,
                'jumlah_hari_disetujui' => $jumlahDisetujui,
                'current_approver_id' => null,
                'diselesaikan_pada' => $waktu,
            ]);

            $this->simpan($pengajuan);

            app(PresensiCutiService::class)->sinkronkan($pengajuan);

            $hasil = $pengajuan->refresh()->load([
                'details',
                'persetujuans',
                'skCuti',
            ]);

            $commitDimulai = true;

            DB::commit();

            return $hasil;
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            if (!$commitDimulai && $path !== null) {
                $this->bersihkanFile(
                    $path,
                    $pengajuanId
                );
            }

            throw $e;
        }
    }

    public function bacaSk(SkCuti $sk): string
    {
        if (
            !$sk->exists
            || !$sk->getKey()
            || !$sk->metadataLengkap()
            || !$sk->sudahDiterbitkan()
        ) {
            throw new RuntimeException(
                'SK cuti belum tersedia atau tidak valid.'
            );
        }

        return $this->bacaFile(
            $sk->file_path,
            (int) $sk->pengajuan_cuti_id,
            $sk->file_hash,
            $sk->ukuran_file
        );
    }

    public function verifikasiIntegritas(SkCuti $sk): bool
    {
        try {
            $this->bacaSk($sk);

            return true;
        } catch (RuntimeException $e) {
            return false;
        }
    }

    private function validasiDirektur(
        PengajuanCuti $pengajuan,
        PersetujuanCuti $persetujuan,
        Pegawai $pegawai,
        User $user
    ): void {
        if (
            $user->role !== 'direktur'
            || $pegawai->status !== 'aktif'
            || $pengajuan->status !== PengajuanCuti::STATUS_PENDING_DIREKTUR
            || $pengajuan->memilikiSkCuti()
            || !$pengajuan->memilikiSuratPermohonanFinal()
            || !$persetujuan->bisaDiproses()
            || $persetujuan->role_approver !== 'direktur'
            || (int) $persetujuan->approver_id !== (int) $pegawai->id
            || (int) $pengajuan->current_approver_id !== (int) $pegawai->id
            || (int) $pengajuan->pegawai_id === (int) $pegawai->id
        ) {
            throw ValidationException::withMessages([
                'persetujuan' => 'Direktur tidak berwenang memfinalisasi pengajuan ini.',
            ]);
        }
    }

    private function validasiUpload(
        UploadedFile $file
    ): array {
        if (
            !$file->isValid()
            || strtolower($file->getClientOriginalExtension()) !== 'pdf'
            || $file->getSize() <= 0
            || $file->getSize() > ValidasiPdfCutiService::MAKSIMAL_BYTE
        ) {
            throw ValidationException::withMessages([
                'file_sk' => 'File SK wajib berupa PDF maksimal 10 MB.',
            ]);
        }

        $nama = basename(
            str_replace('\\', '/', $file->getClientOriginalName())
        );

        if (
            $nama === ''
            || !mb_check_encoding($nama, 'UTF-8')
            || mb_strlen($nama) > 255
            || preg_match('/[\x00-\x1F\x7F]/', $nama)
        ) {
            throw ValidationException::withMessages([
                'file_sk' => 'Nama file SK tidak valid.',
            ]);
        }

        $binary = file_get_contents(
            $file->getPathname(),
            false,
            null,
            0,
            ValidasiPdfCutiService::MAKSIMAL_BYTE + 1
        );

        if (!is_string($binary)) {
            throw ValidationException::withMessages([
                'file_sk' => 'File SK tidak dapat dibaca.',
            ]);
        }

        try {
            $metadata = $this->pdfService->metadata($binary);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'file_sk' => $e->getMessage(),
            ]);
        }

        return array_merge($metadata, [
            'nama_file_asli' => $nama,
            'binary' => $binary,
        ]);
    }

    private function simpanFile(
        string $path,
        int $pengajuanId,
        array $dokumen
    ): void {
        $this->validasiPath($path, $pengajuanId);

        $disk = Storage::disk('local');

        if ($disk->exists($path)) {
            throw new RuntimeException(
                'Path file SK sudah digunakan.'
            );
        }

        if (!$disk->put($path, $dokumen['binary'])) {
            throw new RuntimeException(
                'Gagal menyimpan PDF SK.'
            );
        }

        $this->bacaFile(
            $path,
            $pengajuanId,
            $dokumen['file_hash'],
            $dokumen['ukuran_file']
        );
    }

    private function bacaFile(
        string $path,
        int $pengajuanId,
        string $hash,
        int $ukuran
    ): string {
        $this->validasiPath($path, $pengajuanId);

        if (
            !preg_match('/\A[a-f0-9]{64}\z/', $hash)
            || $ukuran <= 0
            || $ukuran > ValidasiPdfCutiService::MAKSIMAL_BYTE
        ) {
            throw new RuntimeException(
                'Metadata file SK tidak valid.'
            );
        }

        $disk = Storage::disk('local');

        if (
            !$disk->fileExists($path)
            || $disk->size($path) !== $ukuran
        ) {
            throw new RuntimeException(
                'File SK hilang atau ukuran tidak sesuai.'
            );
        }

        $stream = $disk->readStream($path);

        if (!is_resource($stream)) {
            throw new RuntimeException(
                'File SK tidak dapat dibaca.'
            );
        }

        try {
            $binary = stream_get_contents(
                $stream,
                ValidasiPdfCutiService::MAKSIMAL_BYTE + 1
            );
        } finally {
            fclose($stream);
        }

        if (!is_string($binary)) {
            throw new RuntimeException(
                'Isi file SK tidak dapat dibaca.'
            );
        }

        $this->pdfService->verifikasiIntegritas(
            $binary,
            $hash,
            $ukuran
        );

        return $binary;
    }

    private function validasiPath(
        string $path,
        int $pengajuanId
    ): void {
        $pattern = sprintf(
            '~\Acuti/sk/%d/[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\.pdf\z~',
            $pengajuanId
        );

        if (
            $pengajuanId <= 0
            || !preg_match($pattern, $path)
        ) {
            throw new RuntimeException(
                'Path file SK tidak valid.'
            );
        }
    }

    private function bersihkanFile(
        string $path,
        int $pengajuanId
    ): void {
        try {
            $this->validasiPath($path, $pengajuanId);

            if (
                DB::transactionLevel() !== 0
                || SkCuti::query()->where('file_path', $path)->exists()
            ) {
                throw new LogicException(
                    'File SK masih terhubung dengan database.'
                );
            }

            $disk = Storage::disk('local');

            if ($disk->fileExists($path) && !$disk->delete($path)) {
                throw new RuntimeException(
                    'Gagal membersihkan file SK.'
                );
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function normalisasiTanggal(
        array $tanggal
    ): array {
        if (count($tanggal) > 366) {
            throw ValidationException::withMessages([
                'tanggal' => 'Jumlah tanggal melebihi batas pengajuan.',
            ]);
        }

        foreach ($tanggal as $hari) {
            if (
                !is_string($hari)
                || !preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $hari, $matches)
                || !checkdate(
                    (int) $matches[2],
                    (int) $matches[3],
                    (int) $matches[1]
                )
            ) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Format tanggal tidak valid.',
                ]);
            }
        }

        if (count(array_unique($tanggal)) !== count($tanggal)) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal persetujuan tidak boleh duplikat.',
            ]);
        }

        $tanggal = array_values($tanggal);

        sort($tanggal, SORT_STRING);

        return $tanggal;
    }

    private function validasiNomorSk(
        string $nomorSk
    ): void {
        if (
            $nomorSk === ''
            || strlen($nomorSk) > 150
            || !preg_match('/\A[A-Za-z0-9\/._ -]+\z/', $nomorSk)
        ) {
            throw ValidationException::withMessages([
                'nomor_sk' => 'Nomor SK tidak valid.',
            ]);
        }
    }

    private function validasiCatatan(
        string $catatan
    ): void {
        if (
            strlen($catatan) > 65535
            || !mb_check_encoding($catatan, 'UTF-8')
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $catatan)
        ) {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan SK tidak valid.',
            ]);
        }
    }

    private function simpan($model): void
    {
        if (!$model->save()) {
            throw new RuntimeException(
                'Gagal menyimpan finalisasi SK cuti.'
            );
        }
    }
}
