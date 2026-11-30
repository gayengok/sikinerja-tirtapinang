<?php

namespace App\Services\Cuti;

use App\Models\DetailPengajuanCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PersetujuanCuti;
use App\Models\TandaTanganPengguna;
use App\Models\TemplateSuratCuti;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

class SnapshotSuratPermohonanCutiService
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const HIERARKI = [
        'pegawai' => [
            'atasan',
            'kepala_bagian',
            'direktur',
        ],
        'atasan' => [
            'kepala_bagian',
            'direktur',
        ],
        'kepala_bagian' => [
            'direktur',
        ],
    ];

    private const STATUS_AWAL = [
        'pegawai' => PengajuanCuti::STATUS_PENDING_ATASAN,
        'atasan' => PengajuanCuti::STATUS_PENDING_KEPALA_BAGIAN,
        'kepala_bagian' => PengajuanCuti::STATUS_PENDING_DIREKTUR,
    ];

    public function __construct(
        protected TandaTanganPenggunaService $tandaTanganService,
        protected SnapshotTemplateSuratCutiService $templateService
    ) {}

    public function ambilPengajuan(
        int $pengajuanId,
        bool $gunakanLock = false
    ): PengajuanCuti {
        if ($gunakanLock) {
            $this->wajibTransaksi();
        }

        $query = PengajuanCuti::query();

        if ($gunakanLock) {
            $query->lockForUpdate();
        }

        $pengajuan = $query->find($pengajuanId);

        if (!$pengajuan) {
            throw ValidationException::withMessages([
                'pengajuan' => 'Pengajuan cuti tidak ditemukan.',
            ]);
        }

        $this->validasiPengajuan($pengajuan);

        return $pengajuan;
    }

    public function snapshotPemohon(
        PengajuanCuti $pengajuan
    ): array {
        $this->validasiPengajuan($pengajuan);

        $snapshot = $pengajuan->pemohon_snapshot;

        $fieldWajib = [
            'pegawai_id',
            'user_id',
            'nama',
            'nip',
            'role',
            'jabatan_id',
            'nama_jabatan',
            'divisi_id',
            'nama_divisi',
            'atasan_id',
            'tanggal_masuk',
            'status',
            'snapshot_pada',
        ];

        if (
            !is_array($snapshot)
            || array_diff(
                $fieldWajib,
                array_keys($snapshot)
            ) !== []
        ) {
            throw new RuntimeException(
                'Snapshot identitas pemohon tidak lengkap.'
            );
        }

        if (
            !is_int($snapshot['pegawai_id'])
            || $snapshot['pegawai_id']
            !== (int) $pengajuan->pegawai_id
            || !is_int($snapshot['user_id'])
            || $snapshot['user_id'] <= 0
            || !is_string($snapshot['nama'])
            || trim($snapshot['nama']) === ''
            || $snapshot['role'] !== $pengajuan->role_pemohon
            || $snapshot['status'] !== 'aktif'
        ) {
            throw new RuntimeException(
                'Snapshot identitas pemohon tidak valid.'
            );
        }

        return $snapshot;
    }

    public function snapshotPengajuan(
        PengajuanCuti $pengajuan
    ): array {
        $this->validasiPengajuan($pengajuan);

        $kebijakan = $pengajuan->kebijakan_snapshot;

        if (
            !is_array($kebijakan)
            || $kebijakan === []
        ) {
            throw new RuntimeException(
                'Snapshot kebijakan cuti tidak tersedia.'
            );
        }

        return [
            'pengajuan_cuti_id' => (int) $pengajuan->getKey(),
            'nomor_pengajuan' => $pengajuan->nomor_pengajuan,
            'pegawai_id' => (int) $pengajuan->pegawai_id,
            'jenis_cuti_id' => (int) $pengajuan->jenis_cuti_id,
            'role_pemohon' => $pengajuan->role_pemohon,
            'tanggal_pengajuan' => $pengajuan->tanggal_pengajuan
                ->toDateString(),
            'tanggal_mulai' => $pengajuan->tanggal_mulai
                ->toDateString(),
            'tanggal_selesai' => $pengajuan->tanggal_selesai
                ->toDateString(),
            'jumlah_hari_diajukan' => $pengajuan->jumlah_hari_diajukan,
            'jumlah_hari_disetujui' => $pengajuan->jumlah_hari_disetujui,
            'alasan' => $pengajuan->alasan,
            'lampiran' => $pengajuan->lampiran,
            'status' => $pengajuan->status,
            'current_approver_id' => (int) $pengajuan->current_approver_id,
            'kebijakan_snapshot' => $kebijakan,
            'diajukan_pada' => $pengajuan->diajukan_pada
                ->toIso8601String(),
            'diselesaikan_pada' => null,
            'snapshot_pada' => now(self::TIMEZONE)
                ->toIso8601String(),
        ];
    }

    public function snapshotDetail(
        PengajuanCuti $pengajuan,
        bool $gunakanLock = false
    ): array {
        $this->validasiPengajuan($pengajuan);

        $query = $pengajuan->details();

        if ($gunakanLock) {
            $this->wajibTransaksi();

            $query->lockForUpdate();
        }

        $details = $query->get();

        $jumlahKalender = (int) $pengajuan
            ->tanggal_mulai
            ->diffInDays(
                $pengajuan->tanggal_selesai
            ) + 1;

        if (
            $details->isEmpty()
            || $details->count() !== $jumlahKalender
        ) {
            throw new RuntimeException(
                'Detail rentang tanggal pengajuan tidak lengkap.'
            );
        }

        $snapshot = [];
        $jumlahDihitung = 0;

        $tanggalDiharapkan = $pengajuan
            ->tanggal_mulai
            ->copy();

        foreach ($details as $detail) {
            if (
                $detail->tanggal === null
                || $detail->tanggal->toDateString()
                !== $tanggalDiharapkan->toDateString()
            ) {
                throw new RuntimeException(
                    'Urutan detail tanggal pengajuan tidak valid.'
                );
            }

            if (
                (int) $detail->pengajuan_cuti_id
                !== (int) $pengajuan->getKey()
            ) {
                throw new RuntimeException(
                    'Detail bukan milik pengajuan cuti.'
                );
            }

            if (
                $detail->ditolak_oleh !== null
                || $detail->ditolak_pada !== null
                || $detail->disetujui_pada !== null
            ) {
                throw new RuntimeException(
                    'Detail telah memiliki riwayat persetujuan.'
                );
            }

            if (
                !is_bool($detail->is_hari_kerja)
                || !is_bool($detail->dihitung_kuota)
            ) {
                throw new RuntimeException(
                    'Penanda hari kerja atau perhitungan kuota tidak valid.'
                );
            }

            if ($detail->dihitung_kuota) {
                if (
                    $detail->status
                    !== DetailPengajuanCuti::STATUS_PENDING
                    || $detail->kuota_cuti_id === null
                    || (int) $detail->kuota_cuti_id <= 0
                ) {
                    throw new RuntimeException(
                        'Detail yang dihitung memiliki status atau pemetaan kuota tidak valid.'
                    );
                }

                $jumlahDihitung++;
            } else {
                if (
                    $detail->status
                    !== DetailPengajuanCuti::STATUS_EXCLUDED
                    || $detail->kuota_cuti_id !== null
                ) {
                    throw new RuntimeException(
                        'Detail yang dikecualikan tidak valid.'
                    );
                }
            }

            $snapshot[] = [
                'detail_pengajuan_cuti_id' => (int) $detail->getKey(),
                'pengajuan_cuti_id' => (int) $detail->pengajuan_cuti_id,
                'kuota_cuti_id' => $detail->kuota_cuti_id !== null
                    ? (int) $detail->kuota_cuti_id
                    : null,
                'tanggal' => $detail->tanggal->toDateString(),
                'is_hari_kerja' => $detail->is_hari_kerja,
                'dihitung_kuota' => $detail->dihitung_kuota,
                'status' => $detail->status,
                'ditolak_oleh' => null,
                'ditolak_pada' => null,
                'disetujui_pada' => null,
            ];

            $tanggalDiharapkan = $tanggalDiharapkan->addDay();
        }

        if (
            $jumlahDihitung
            !== $pengajuan->jumlah_hari_diajukan
        ) {
            throw new RuntimeException(
                'Jumlah hari pengajuan tidak sesuai dengan detail.'
            );
        }

        return $snapshot;
    }

    public function snapshotPersetujuan(
        PengajuanCuti $pengajuan,
        bool $gunakanLock = false
    ): array {
        $detailSnapshot = $this->snapshotDetail(
            $pengajuan,
            $gunakanLock
        );

        return $this->susunSnapshotPersetujuan(
            $pengajuan,
            $detailSnapshot,
            $gunakanLock
        );
    }

    private function susunSnapshotPersetujuan(
        PengajuanCuti $pengajuan,
        array $detailSnapshot,
        bool $gunakanLock
    ): array {
        $this->validasiPengajuan($pengajuan);

        $tanggalDiajukan = array_values(
            array_map(
                fn(array $detail): string =>
                $detail['tanggal'],
                array_filter(
                    $detailSnapshot,
                    fn(array $detail): bool =>
                    $detail['dihitung_kuota']
                )
            )
        );

        $hierarki = self::HIERARKI[$pengajuan->role_pemohon];

        $query = $pengajuan->persetujuans();

        if ($gunakanLock) {
            $this->wajibTransaksi();

            $query->lockForUpdate();
        }

        $persetujuans = $query->get();

        if (
            $persetujuans->count()
            !== count($hierarki)
        ) {
            throw new RuntimeException(
                'Jumlah tahapan persetujuan tidak sesuai dengan hierarki pemohon.'
            );
        }

        $snapshot = [];
        $approverIds = [];
        $userIds = [];

        $pemohon = $this->snapshotPemohon(
            $pengajuan
        );

        $atasanDiharapkan = $pemohon['atasan_id'];

        foreach (
            $persetujuans->values() as $index => $persetujuan
        ) {
            $urutan = $index + 1;
            $tahapPertama = $index === 0;

            $approverId = (int) $persetujuan->approver_id;

            if (
                (int) $persetujuan->pengajuan_cuti_id
                !== (int) $pengajuan->getKey()
                || $persetujuan->urutan !== $urutan
                || $persetujuan->role_approver !== $hierarki[$index]
            ) {
                throw new RuntimeException(
                    'Urutan atau role tahapan persetujuan tidak valid.'
                );
            }

            if (
                $approverId <= 0
                || $approverId === (int) $pengajuan->pegawai_id
                || in_array($approverId, $approverIds, true)
            ) {
                throw new RuntimeException(
                    'Identitas approver tidak valid atau berulang.'
                );
            }

            if (
                $atasanDiharapkan === null
                || (int) $atasanDiharapkan !== $approverId
            ) {
                throw new RuntimeException(
                    'Rantai hierarki snapshot persetujuan tidak sesuai.'
                );
            }

            $approverIds[] = $approverId;

            $statusDiharapkan = $tahapPertama
                ? PersetujuanCuti::STATUS_PENDING
                : PersetujuanCuti::STATUS_WAITING;

            if (
                $persetujuan->status
                !== $statusDiharapkan
            ) {
                throw new RuntimeException(
                    'Status awal tahapan persetujuan tidak valid.'
                );
            }

            if (
                $persetujuan->jumlah_hari_disetujui !== 0
                || $persetujuan->jumlah_hari_ditolak !== 0
                || $persetujuan->tanggal_disetujui !== null
                || $persetujuan->tanggal_ditolak !== null
                || $persetujuan->catatan !== null
                || $persetujuan->tanda_tangan_path !== null
                || $persetujuan->token_verifikasi !== null
                || $persetujuan->hash_verifikasi !== null
                || $persetujuan->diproses_pada !== null
            ) {
                throw new RuntimeException(
                    'Tahapan persetujuan telah memiliki riwayat pemrosesan.'
                );
            }

            if ($tahapPertama) {
                if (
                    $approverId
                    !== (int) $pengajuan->current_approver_id
                    || $persetujuan->jumlah_hari_diterima
                    !== count($tanggalDiajukan)
                    || $persetujuan->tanggal_diterima
                    !== $tanggalDiajukan
                    || $persetujuan->diterima_pada === null
                ) {
                    throw new RuntimeException(
                        'Data penerimaan persetujuan pertama tidak sesuai.'
                    );
                }
            } else {
                if (
                    $persetujuan->jumlah_hari_diterima !== 0
                    || $persetujuan->tanggal_diterima !== null
                    || $persetujuan->diterima_pada !== null
                ) {
                    throw new RuntimeException(
                        'Tahapan waiting belum boleh menerima tanggal cuti.'
                    );
                }
            }

            $approverSnapshot = $this
                ->validasiSnapshotApprover(
                    $persetujuan
                );

            if (
                $approverSnapshot['user_id'] === $pemohon['user_id']
                || in_array(
                    $approverSnapshot['user_id'],
                    $userIds,
                    true
                )
            ) {
                throw new RuntimeException(
                    'Akun approver tidak valid atau berulang.'
                );
            }

            $userIds[] = $approverSnapshot['user_id'];

            $atasanDiharapkan = $approverSnapshot['atasan_id'];

            $snapshot[] = [
                'persetujuan_cuti_id' => (int) $persetujuan->getKey(),
                'pengajuan_cuti_id' => (int) $persetujuan->pengajuan_cuti_id,
                'approver_id' => $approverId,
                'role_approver' => $persetujuan->role_approver,
                'urutan' => $persetujuan->urutan,
                'status' => $persetujuan->status,
                'jumlah_hari_diterima' => $persetujuan->jumlah_hari_diterima,
                'jumlah_hari_disetujui' => 0,
                'jumlah_hari_ditolak' => 0,
                'tanggal_diterima' => $persetujuan->tanggal_diterima,
                'tanggal_disetujui' => null,
                'tanggal_ditolak' => null,
                'catatan' => null,
                'approver_snapshot' => $approverSnapshot,
                'diterima_pada' => $persetujuan->diterima_pada
                    ?->toIso8601String(),
                'diproses_pada' => null,
            ];
        }

        return $snapshot;
    }

    public function snapshotTandaTangan(
        PengajuanCuti $pengajuan,
        int $userId
    ): array {
        $this->wajibTransaksi();

        $pemohon = $this->snapshotPemohon(
            $pengajuan
        );

        if ($pemohon['user_id'] !== $userId) {
            throw ValidationException::withMessages([
                'tanda_tangan' => 'Tanda tangan wajib milik pemohon cuti.',
            ]);
        }

        $this->tandaTanganService
            ->validasiPengguna(
                $userId,
                true
            );

        $tandaTangan = TandaTanganPengguna::query()
            ->pengguna($userId)
            ->aktif()
            ->lockForUpdate()
            ->first();

        if (!$tandaTangan) {
            throw ValidationException::withMessages([
                'tanda_tangan' => 'Pemohon belum memiliki tanda tangan aktif.',
            ]);
        }

        $snapshot = $this->tandaTanganService
            ->buatSnapshot(
                $userId,
                (int) $tandaTangan->getKey()
            );

        $this->validasiSnapshotTandaTangan(
            $snapshot,
            $userId,
            (int) $tandaTangan->getKey()
        );

        return $snapshot;
    }

    public function snapshotTemplate(): array
    {
        $this->wajibTransaksi();

        $template = TemplateSuratCuti::query()
            ->permohonanCuti()
            ->aktif()
            ->lockForUpdate()
            ->first();

        if (!$template) {
            throw ValidationException::withMessages([
                'template' => 'Belum tersedia template surat permohonan cuti yang aktif.',
            ]);
        }

        $snapshot = $this->templateService
            ->buatSnapshotAktif();

        if (
            !isset($snapshot['template_id'])
            || (int) $snapshot['template_id']
            !== (int) $template->getKey()
            || ($snapshot['kode_template'] ?? null)
            !== TemplateSuratCuti::KODE_PERMOHONAN_CUTI
            || (int) ($snapshot['versi'] ?? 0)
            !== (int) $template->versi
        ) {
            throw new RuntimeException(
                'Snapshot template surat tidak sesuai dengan template aktif.'
            );
        }

        $this->templateService
            ->bacaLogoSnapshot($snapshot);

        return $snapshot;
    }

    public function buatSnapshot(
        int $pengajuanId,
        int $userId
    ): array {
        $this->wajibTransaksi();

        $user = $this->tandaTanganService
            ->validasiPengguna(
                $userId,
                true
            );

        $pegawai = Pegawai::query()
            ->where('user_id', $userId)
            ->lockForUpdate()
            ->first();

        $pengajuan = $this->ambilPengajuan(
            $pengajuanId,
            true
        );

        if (
            !$pegawai
            || (int) $pegawai->getKey()
            !== (int) $pengajuan->pegawai_id
            || $user->role !== $pengajuan->role_pemohon
        ) {
            throw ValidationException::withMessages([
                'pengajuan' => 'Pengajuan cuti bukan milik pemohon yang berwenang.',
            ]);
        }

        $pemohonSnapshot = $this->snapshotPemohon(
            $pengajuan
        );

        if (
            $pemohonSnapshot['user_id'] !== $userId
        ) {
            throw new RuntimeException(
                'Identitas akun pemohon tidak sesuai dengan snapshot.'
            );
        }

        $surat = $pengajuan
            ->suratPermohonans()
            ->lockForUpdate()
            ->first();

        if ($surat !== null) {
            throw ValidationException::withMessages([
                'surat' => 'Pengajuan sudah memiliki riwayat surat permohonan cuti.',
            ]);
        }

        $sk = $pengajuan
            ->skCuti()
            ->lockForUpdate()
            ->first();

        if ($sk !== null) {
            throw ValidationException::withMessages([
                'surat' => 'Pengajuan sudah memiliki riwayat SK Cuti.',
            ]);
        }

        $pengajuanSnapshot = $this->snapshotPengajuan(
            $pengajuan
        );

        $detailSnapshot = $this->snapshotDetail(
            $pengajuan,
            true
        );

        $persetujuanSnapshot = $this
            ->susunSnapshotPersetujuan(
                $pengajuan,
                $detailSnapshot,
                true
            );

        $tandaTanganSnapshot = $this
            ->snapshotTandaTangan(
                $pengajuan,
                $userId
            );

        $templateSnapshot = $this->snapshotTemplate();

        return [
            'pengajuan_cuti_id' => (int) $pengajuan->getKey(),
            'template_surat_cuti_id' => (int) $templateSnapshot['template_id'],
            'tanda_tangan_pemohon_id' => (int) $tandaTanganSnapshot['tanda_tangan_id'],
            'persetujuan_cuti_id' => null,
            'status_pengajuan_snapshot' => $pengajuan->status,
            'template_snapshot' => $templateSnapshot,
            'pemohon_snapshot' => $pemohonSnapshot,
            'pengajuan_snapshot' => $pengajuanSnapshot,
            'detail_snapshot' => $detailSnapshot,
            'persetujuan_snapshot' => $persetujuanSnapshot,
            'tanda_tangan_snapshot' => $tandaTanganSnapshot,
            'dibuat_oleh' => $userId,
        ];
    }

    private function validasiSnapshotTandaTangan(
        array $snapshot,
        int $userId,
        int $tandaTanganId
    ): void {
        $fieldWajib = [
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

        if (
            array_diff(
                $fieldWajib,
                array_keys($snapshot)
            ) !== []
        ) {
            throw new RuntimeException(
                'Snapshot tanda tangan tidak lengkap.'
            );
        }

        if (
            !is_int($snapshot['tanda_tangan_id'])
            || $snapshot['tanda_tangan_id'] !== $tandaTanganId
            || !is_int($snapshot['user_id'])
            || $snapshot['user_id'] !== $userId
            || !is_int($snapshot['versi'])
            || $snapshot['versi'] <= 0
            || !in_array(
                $snapshot['metode'],
                [
                    TandaTanganPengguna::METODE_CANVAS,
                    TandaTanganPengguna::METODE_UPLOAD,
                ],
                true
            )
            || $snapshot['mime_type'] !== 'image/png'
            || !is_string($snapshot['file_hash'])
            || !preg_match(
                '/\A[a-f0-9]{64}\z/',
                $snapshot['file_hash']
            )
            || !is_int($snapshot['ukuran_file'])
            || $snapshot['ukuran_file'] <= 0
            || $snapshot['ukuran_file']
            > GambarTandaTanganService::MAKSIMAL_BYTE
            || !is_int($snapshot['lebar'])
            || $snapshot['lebar'] < 100
            || $snapshot['lebar'] > 2000
            || !is_int($snapshot['tinggi'])
            || $snapshot['tinggi'] < 50
            || $snapshot['tinggi'] > 2000
            || !is_string($snapshot['snapshot_pada'])
            || trim($snapshot['snapshot_pada']) === ''
        ) {
            throw new RuntimeException(
                'Metadata snapshot tanda tangan tidak valid.'
            );
        }

        $prefix = sprintf(
            'cuti/tanda-tangan/%d/v%d-',
            $userId,
            $snapshot['versi']
        );

        $pattern = '~\A'
            . preg_quote($prefix, '~')
            . '[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}'
            . '\.png\z~';

        if (
            !is_string($snapshot['file_path'])
            || !preg_match(
                $pattern,
                $snapshot['file_path']
            )
        ) {
            throw new RuntimeException(
                'Path snapshot tanda tangan tidak valid.'
            );
        }

        $isiFile = $this->tandaTanganService
            ->bacaFile(
                $userId,
                $tandaTanganId
            );

        $informasi = @getimagesizefromstring(
            $isiFile
        );

        if (
            strlen($isiFile) !== $snapshot['ukuran_file']
            || !hash_equals(
                $snapshot['file_hash'],
                hash('sha256', $isiFile)
            )
            || $informasi === false
            || ($informasi['mime'] ?? null) !== 'image/png'
            || $informasi[0] !== $snapshot['lebar']
            || $informasi[1] !== $snapshot['tinggi']
        ) {
            throw new RuntimeException(
                'Isi file tidak sesuai dengan metadata snapshot tanda tangan.'
            );
        }
    }

    private function validasiSnapshotApprover(
        PersetujuanCuti $persetujuan
    ): array {
        $snapshot = $persetujuan->approver_snapshot;

        $fieldWajib = [
            'pegawai_id',
            'user_id',
            'nama',
            'nip',
            'role',
            'jabatan_id',
            'nama_jabatan',
            'divisi_id',
            'nama_divisi',
            'atasan_id',
            'status',
            'snapshot_pada',
        ];

        if (
            !is_array($snapshot)
            || array_diff(
                $fieldWajib,
                array_keys($snapshot)
            ) !== []
        ) {
            throw new RuntimeException(
                'Snapshot identitas approver tidak lengkap.'
            );
        }

        if (
            !is_int($snapshot['pegawai_id'])
            || $snapshot['pegawai_id']
            !== (int) $persetujuan->approver_id
            || !is_int($snapshot['user_id'])
            || $snapshot['user_id'] <= 0
            || !is_string($snapshot['nama'])
            || trim($snapshot['nama']) === ''
            || $snapshot['role']
            !== $persetujuan->role_approver
            || $snapshot['status'] !== 'aktif'
        ) {
            throw new RuntimeException(
                'Snapshot identitas approver tidak valid.'
            );
        }

        return $snapshot;
    }

    private function validasiPengajuan(
        PengajuanCuti $pengajuan
    ): void {
        if (
            !$pengajuan->exists
            || !$pengajuan->getKey()
        ) {
            throw new RuntimeException(
                'Pengajuan cuti belum tersimpan.'
            );
        }

        if (
            !isset(
                self::HIERARKI[$pengajuan->role_pemohon]
            )
        ) {
            throw new RuntimeException(
                'Role pemohon cuti tidak valid.'
            );
        }

        if (
            $pengajuan->status
            !== self::STATUS_AWAL[$pengajuan->role_pemohon]
        ) {
            throw ValidationException::withMessages([
                'pengajuan' => 'Snapshot surat hanya dapat dibuat pada kondisi awal pengiriman pengajuan.',
            ]);
        }

        if (
            !is_string($pengajuan->nomor_pengajuan)
            || trim($pengajuan->nomor_pengajuan) === ''
            || $pengajuan->tanggal_pengajuan === null
            || $pengajuan->tanggal_mulai === null
            || $pengajuan->tanggal_selesai === null
            || $pengajuan->diajukan_pada === null
            || $pengajuan->current_approver_id === null
            || (int) $pengajuan->current_approver_id <= 0
        ) {
            throw new RuntimeException(
                'Data pengiriman pengajuan cuti tidak lengkap.'
            );
        }

        if (
            $pengajuan->tanggal_selesai
            ->lt($pengajuan->tanggal_mulai)
            || $pengajuan->jumlah_hari_diajukan <= 0
            || $pengajuan->jumlah_hari_disetujui !== 0
        ) {
            throw new RuntimeException(
                'Rentang tanggal atau jumlah hari cuti tidak valid.'
            );
        }

        if (
            $pengajuan->diselesaikan_pada !== null
            || $pengajuan->dibatalkan_pada !== null
            || $pengajuan->alasan_pembatalan !== null
        ) {
            throw new RuntimeException(
                'Pengajuan telah memiliki riwayat penyelesaian atau pembatalan.'
            );
        }

        if (
            !is_string($pengajuan->alasan)
            || trim($pengajuan->alasan) === ''
        ) {
            throw new RuntimeException(
                'Alasan pengajuan cuti tidak tersedia.'
            );
        }
    }

    private function wajibTransaksi(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'Pembuatan snapshot surat wajib berada dalam transaksi pengajuan cuti.'
            );
        }
    }
}