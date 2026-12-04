<?php

namespace App\Services\Cuti;

use App\Models\Pegawai;
use App\Models\User;
use App\Models\PengajuanCuti;
use App\Models\PersetujuanCuti;
use App\Models\DetailPengajuanCuti;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

class PersetujuanCutiService
{
    public function __construct(
        protected KuotaCutiService $kuotaService,
        protected TandaTanganPenggunaService $tandaTanganService,
        protected SnapshotTandaTanganCutiService $snapshotTandaTanganService
    ) {}

    public function proses(
        int $userId,
        int $pengajuanId,
        array $tanggalDisetujui,
        ?string $catatan = null
    ): PengajuanCuti {
        if (DB::transactionLevel() !== 0) {
            throw new LogicException('Persetujuan wajib mengelola transaksi utama.');
        }
        $metadata = null;
        $commitDimulai = false;
        $penerbit = app(PenerbitanSuratPermohonanCutiService::class);
        try {
            DB::beginTransaction();
            $hasil = (function () use (
                $userId,
                $pengajuanId,
                $tanggalDisetujui,
                $catatan,
                &$metadata,
                $penerbit
            ) {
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

                $aktif = $tahapan->filter(
                    fn($item) => $item->isPending()
                )->values();

                if ($aktif->count() !== 1) {
                    throw new LogicException(
                        'Tahapan persetujuan aktif tidak valid.'
                    );
                }

                $persetujuan = $aktif->first();

                $this->validasiApprover(
                    $pengajuan,
                    $persetujuan,
                    $pegawai,
                    $user
                );

                $details = $pengajuan->details()
                    ->lockForUpdate()
                    ->get();

                $detailPending = $details->filter(
                    fn($detail) => $detail->bisaDiproses()
                )->values();

                $tanggalDiterima = $detailPending
                    ->map(fn($detail) => $detail->tanggal->toDateString())
                    ->sort()
                    ->values()
                    ->all();

                $tanggalTahapan = $this->normalisasiTanggal(
                    $persetujuan->tanggal_diterima ?? []
                );

                if (
                    !$tanggalDiterima
                    || $tanggalDiterima !== $tanggalTahapan
                    || count($tanggalDiterima) !== $persetujuan->jumlah_hari_diterima
                ) {
                    throw new LogicException(
                        'Detail tanggal dan tahapan persetujuan tidak konsisten.'
                    );
                }

                $tanggalDisetujui = $this->normalisasiTanggal(
                    $tanggalDisetujui
                );

                if (array_diff($tanggalDisetujui, $tanggalDiterima)) {
                    throw ValidationException::withMessages([
                        'tanggal_disetujui' => 'Terdapat tanggal yang tidak tersedia untuk disetujui.',
                    ]);
                }

                $tanggalDitolak = array_values(
                    array_diff($tanggalDiterima, $tanggalDisetujui)
                );

                $catatan = $this->validasiCatatan(
                    $catatan,
                    count($tanggalDitolak) > 0
                );

                $tahapanBerikutnya = $tahapan
                    ->filter(
                        fn($item) => $item->urutan > $persetujuan->urutan
                    )
                    ->values();

                foreach ($tahapan as $tahap) {
                    if (
                        $tahap->urutan < $persetujuan->urutan
                        && (!$tahap->isDisetujui() || !$this->verifikasiKeputusan($tahap))
                    ) {
                        throw new LogicException(
                            'Tahapan sebelumnya belum disetujui.'
                        );
                    }

                    if (
                        $tahap->urutan > $persetujuan->urutan
                        && !$tahap->isWaiting()
                    ) {
                        throw new LogicException(
                            'Tahapan berikutnya tidak berstatus waiting.'
                        );
                    }
                }

                $berikutnya = $tahapanBerikutnya->first();

                if ($tanggalDisetujui && !$berikutnya && $persetujuan->role_approver !== 'direktur') {
                    throw new LogicException(
                        'Tahapan persetujuan berikutnya tidak tersedia.'
                    );
                }

                if ($tanggalDisetujui && $persetujuan->role_approver !== 'direktur') {
                    $roleBerikutnya = match ($persetujuan->role_approver) {
                        'atasan' => 'kepala_bagian',
                        'kepala_bagian' => 'direktur',
                        default => null,
                    };

                    if (
                        $berikutnya->role_approver !== $roleBerikutnya
                        || $berikutnya->urutan !== $persetujuan->urutan + 1
                    ) {
                        throw new LogicException(
                            'Urutan hierarki persetujuan tidak valid.'
                        );
                    }
                }

                $snapshotApprover = $persetujuan->approver_snapshot;

                if (!is_array($snapshotApprover)) {
                    throw new LogicException(
                        'Snapshot approver tidak valid.'
                    );
                }

                $snapshotTandaTangan = null;

                if ($tanggalDisetujui) {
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
                }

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

                $status = match (true) {
                    !$tanggalDisetujui => PersetujuanCuti::STATUS_REJECTED,
                    !$tanggalDitolak => PersetujuanCuti::STATUS_APPROVED,
                    default => PersetujuanCuti::STATUS_PARTIALLY_APPROVED,
                };

                $waktu = now('Asia/Jakarta');

                $snapshotApprover['tanda_tangan_snapshot'] =
                    $snapshotTandaTangan;

                $snapshotApprover['keputusan_user_id'] = $userId;

                $snapshotApprover['keputusan_pada'] =
                    $waktu->toIso8601String();

                $persetujuan->fill([
                    'status' => $status,
                    'jumlah_hari_disetujui' => count($tanggalDisetujui),
                    'jumlah_hari_ditolak' => count($tanggalDitolak),
                    'tanggal_disetujui' => $tanggalDisetujui,
                    'tanggal_ditolak' => $tanggalDitolak,
                    'catatan' => $catatan,
                    'approver_snapshot' => $snapshotApprover,
                    'tanda_tangan_path' => $snapshotTandaTangan['file_path'] ?? null,
                    'token_verifikasi' => bin2hex(random_bytes(32)),
                    'diproses_pada' => $waktu,
                ]);

                $persetujuan->hash_verifikasi =
                    $this->buatHashVerifikasi($persetujuan);

                $this->simpan($persetujuan);

                if (!$tanggalDisetujui) {
                    foreach ($tahapanBerikutnya as $tahap) {
                        $tahap->status = PersetujuanCuti::STATUS_SKIPPED;

                        $this->simpan($tahap);
                    }

                    $pengajuan->fill([
                        'status' => PengajuanCuti::STATUS_REJECTED,
                        'jumlah_hari_disetujui' => 0,
                        'current_approver_id' => null,
                        'diselesaikan_pada' => $waktu,
                    ]);
                } elseif ($persetujuan->role_approver === 'direktur') {
                    $pengajuan->fill([
                        'status' => 'pending_konfirmasi_pemohon',
                        'jumlah_hari_disetujui' => count($tanggalDisetujui),
                        'current_approver_id' => null,
                        'dikonfirmasi_pada' => null,
                        'diselesaikan_pada' => null,
                    ]);
                } else {
                    $berikutnya->fill([
                        'status' => PersetujuanCuti::STATUS_PENDING,
                        'jumlah_hari_diterima' => count($tanggalDisetujui),
                        'tanggal_diterima' => $tanggalDisetujui,
                        'diterima_pada' => $waktu,
                    ]);

                    $this->simpan($berikutnya);

                    $pengajuan->fill([
                        'status' => 'pending_' . $berikutnya->role_approver,
                        'current_approver_id' => $berikutnya->approver_id,
                    ]);
                }

                $this->simpan($pengajuan);

                if ($tanggalDisetujui && $persetujuan->role_approver !== 'direktur') {
                    $penerbit->perbaruiPersetujuanDalamTransaksi($pengajuanId, $metadata);
                }

                return $pengajuan->refresh()->load([
                    'details',
                    'persetujuans',
                ]);
            })();
            $commitDimulai = true;
            DB::commit();
            return $hasil;
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if (!$commitDimulai && $metadata !== null) {
                $penerbit->bersihkanFile($metadata, $pengajuanId);
            }
            throw $e;
        }
    }

    public function tolakSeluruh(
        int $userId,
        int $pengajuanId,
        string $catatan
    ): PengajuanCuti {
        return $this->proses(
            $userId,
            $pengajuanId,
            [],
            $catatan
        );
    }

    public function buatHashVerifikasi(
        PersetujuanCuti $persetujuan
    ): string {
        $data = [
            'persetujuan_id' => (int) $persetujuan->id,
            'pengajuan_cuti_id' => (int) $persetujuan->pengajuan_cuti_id,
            'approver_id' => (int) $persetujuan->approver_id,
            'role_approver' => $persetujuan->role_approver,
            'urutan' => $persetujuan->urutan,
            'status' => $persetujuan->status,
            'jumlah_hari_diterima' => $persetujuan->jumlah_hari_diterima,
            'jumlah_hari_disetujui' => $persetujuan->jumlah_hari_disetujui,
            'jumlah_hari_ditolak' => $persetujuan->jumlah_hari_ditolak,
            'tanggal_diterima' => $persetujuan->tanggal_diterima,
            'tanggal_disetujui' => $persetujuan->tanggal_disetujui,
            'tanggal_ditolak' => $persetujuan->tanggal_ditolak,
            'catatan' => $persetujuan->catatan,
            'approver_snapshot' => $persetujuan->approver_snapshot,
            'tanda_tangan_path' => $persetujuan->tanda_tangan_path,
            'token_verifikasi' => $persetujuan->token_verifikasi,
            'diproses_pada' => $persetujuan->diproses_pada
                ?->format('Y-m-d H:i:s'),
        ];

        return hash(
            'sha256',
            json_encode(
                $this->urutkanData($data),
                JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            )
        );
    }

    public function verifikasiKeputusan(
        PersetujuanCuti $persetujuan
    ): bool {
        if (!$persetujuan->memilikiDataVerifikasi()) {
            return false;
        }

        if (!hash_equals(
            $persetujuan->hash_verifikasi,
            $this->buatHashVerifikasi($persetujuan)
        )) {
            return false;
        }

        if (!$persetujuan->isDisetujui()) {
            return true;
        }

        $snapshot = $persetujuan->approver_snapshot['tanda_tangan_snapshot'] ?? null;

        $userId = $persetujuan->approver_snapshot['keputusan_user_id'] ?? null;

        if (
            !is_array($snapshot)
            || !is_int($userId)
            || !is_int($snapshot['tanda_tangan_id'] ?? null)
            || ($snapshot['file_path'] ?? null) !== $persetujuan->tanda_tangan_path
        ) {
            return false;
        }

        try {
            $this->snapshotTandaTanganService
                ->bacaFileSnapshot(
                    $snapshot,
                    $userId,
                    $snapshot['tanda_tangan_id']
                );

            return true;
        } catch (\RuntimeException | ValidationException $e) {
            return false;
        }
    }

    private function validasiApprover(
        PengajuanCuti $pengajuan,
        PersetujuanCuti $persetujuan,
        Pegawai $pegawai,
        User $user
    ): void {
        if (
            !$pengajuan->isPending()
            || $pengajuan->memilikiSkCuti()
            || !$pengajuan->memilikiSuratPermohonanFinal()
            || !$persetujuan->bisaDiproses()
            || $pegawai->status !== 'aktif'
            || (int) $pengajuan->pegawai_id === (int) $pegawai->id
            || (int) $pengajuan->current_approver_id !== (int) $pegawai->id
            || (int) $persetujuan->approver_id !== (int) $pegawai->id
            || $persetujuan->role_approver !== $user->role
            || $pengajuan->status !== 'pending_' . $user->role
            || !in_array($user->role, [
                'atasan',
                'kepala_bagian',
                'direktur',
            ], true)
        ) {
            throw ValidationException::withMessages([
                'persetujuan' => 'Pengguna tidak berwenang memproses pengajuan ini.',
            ]);
        }
    }

    private function normalisasiTanggal(array $tanggal): array
    {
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

    private function validasiCatatan(
        ?string $catatan,
        bool $wajib
    ): ?string {
        $catatan = trim($catatan ?? '');

        if ($wajib && $catatan === '') {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan wajib diisi apabila terdapat tanggal yang ditolak.',
            ]);
        }

        if (
            strlen($catatan) > 65535
            || !mb_check_encoding($catatan, 'UTF-8')
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $catatan)
        ) {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan persetujuan tidak valid.',
            ]);
        }

        return $catatan === '' ? null : $catatan;
    }

    private function urutkanData(array $data): array
    {
        if (!array_is_list($data)) {
            ksort($data, SORT_STRING);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->urutkanData($value);
            }
        }

        return $data;
    }

    private function simpan($model): void
    {
        if (!$model->save()) {
            throw new RuntimeException(
                'Gagal menyimpan perubahan persetujuan cuti.'
            );
        }
    }
}