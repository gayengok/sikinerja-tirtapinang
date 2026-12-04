<?php

namespace App\Services\Cuti;

use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\DetailPengajuanCuti;
use App\Models\PersetujuanCuti;
use App\Models\SkCuti;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class KuotaCutiService
{
    public function __construct(
        protected AkumulasiCutiService $akumulasiService,
        protected MutasiKuotaCutiService $mutasiService
    ) {}

    public function snapshotKebijakan(
        JenisCuti $jenisCuti
    ): array {
        return [
            'jenis_cuti_id' => $jenisCuti->getKey(),
            'kategori_cuti_id' => $jenisCuti->kategori_cuti_id,
            'dasar_peraturan' => $jenisCuti->dasar_peraturan,
            'kebijakan' => app(KebijakanCutiService::class)->ambilKebijakan($jenisCuti),
            'kode' => $jenisCuti->kode,
            'nama' => $jenisCuti->nama,
            'deskripsi' => $jenisCuti->deskripsi,
            'kuota_hari' => $jenisCuti->kuota_hari,
            'periode_kuota' => $jenisCuti->periode_kuota,
            'minimal_hari_pengajuan' =>
            (int) $jenisCuti->minimal_hari_pengajuan,
            'maksimal_hari_pengajuan' =>
            $jenisCuti->maksimal_hari_pengajuan,
            'boleh_hari_h' =>
            (bool) $jenisCuti->boleh_hari_h,
            'metode_hitung_hari' =>
            $jenisCuti->metode_hitung_hari,
            'minimal_masa_kerja_bulan' =>
            (int) $jenisCuti->minimal_masa_kerja_bulan,
            'bisa_akumulasi' =>
            (bool) $jenisCuti->bisa_akumulasi,
            'tambahan_akumulasi_hari' =>
            (int) $jenisCuti->tambahan_akumulasi_hari,
            'maksimal_tahun_akumulasi' =>
            (int) $jenisCuti->maksimal_tahun_akumulasi,
            'tahun_awal_siklus' =>
            $jenisCuti->tahun_awal_siklus,
            'wajib_lampiran' =>
            (bool) $jenisCuti->wajib_lampiran,
            'is_active' =>
            (bool) $jenisCuti->is_active,
            'snapshot_pada' => now()->toIso8601String(),
        ];
    }

    public function cariKuotaTahunan(
        int $pegawaiId,
        int $jenisCutiId,
        int $tahun
    ): ?KuotaCuti {
        $this->akumulasiService->validasiTahun($tahun);

        return KuotaCuti::query()
            ->pegawai($pegawaiId)
            ->jenisCuti($jenisCutiId)
            ->tahun($tahun)
            ->where('kode_periode', (string) $tahun)
            ->first();
    }

    public function berikanKuotaTahunan(
        int $pegawaiId,
        int $jenisCutiId,
        int $tahun,
        ?int $userId = null
    ): KuotaCuti {
        $this->akumulasiService->validasiTahun($tahun);

        if ($tahun > now()->year) {
            throw new InvalidArgumentException(
                'Kuota tahun mendatang belum dapat diterbitkan.'
            );
        }

        return DB::transaction(function () use (
            $pegawaiId,
            $jenisCutiId,
            $tahun,
            $userId
        ) {
            $pegawai = Pegawai::query()
                ->lockForUpdate()
                ->findOrFail($pegawaiId);

            $jenisCuti = JenisCuti::query()
                ->lockForUpdate()
                ->findOrFail($jenisCutiId);

            app(KebijakanCutiService::class)->validasiKelayakan($pegawai, $jenisCuti);

            if (app(PembatasanCutiService::class)->hakDibatasi($pegawai, $jenisCuti, $tahun)) {
                throw new LogicException('Hak cuti tahunan dibatasi oleh cuti ibadah.');
            }

            $kuotaExisting = KuotaCuti::query()
                ->pegawai($pegawaiId)
                ->jenisCuti($jenisCutiId)
                ->where('kode_periode', (string) $tahun)
                ->lockForUpdate()
                ->first();

            if ($kuotaExisting) {
                return $kuotaExisting;
            }

            $this->akumulasiService->validasiKebijakan(
                $jenisCuti
            );

            $kuotaLebihBaru = KuotaCuti::query()
                ->pegawai($pegawaiId)
                ->jenisCuti($jenisCutiId)
                ->where('tahun', '>', $tahun)
                ->exists();

            if ($kuotaLebihBaru) {
                throw new LogicException(
                    'Tidak dapat menerbitkan kuota lama setelah kuota periode berikutnya tersedia.'
                );
            }

            $kuotaSebelumnya = KuotaCuti::query()
                ->pegawai($pegawaiId)
                ->jenisCuti($jenisCutiId)
                ->tahun($tahun - 1)
                ->whereNull('dihapus_manual_pada')
                ->where('kode_periode', (string) ($tahun - 1))
                ->lockForUpdate()
                ->first();

            if (app(PembatasanCutiService::class)->hakDibatasi($pegawai, $jenisCuti, $tahun - 1, false)) {
                $kuotaSebelumnya = null;
            }

            $hasil = $this->akumulasiService->hitung(
                $pegawai,
                $jenisCuti,
                $tahun,
                $kuotaSebelumnya
            );

            if (!$hasil['berhak_kuota']) {
                throw new LogicException(
                    $hasil['keterangan']
                );
            }

            if ($hasil['perlu_evaluasi_ulang']) {
                throw new LogicException(
                    'Penerbitan kuota ditunda karena reservasi periode sebelumnya belum selesai.'
                );
            }

            $tanggalMulai = CarbonImmutable::parse(
                $hasil['tanggal_mulai_berlaku']
            )->startOfDay();

            $tanggalAkhir = CarbonImmutable::create(
                $tahun,
                12,
                31
            )->startOfDay();

            if ($tanggalMulai->greaterThan(today())) {
                throw new LogicException(
                    'Pegawai belum mencapai tanggal mulai hak cuti.'
                );
            }

            $snapshot = $this->snapshotKebijakan(
                $jenisCuti
            );

            $snapshot['perhitungan_akumulasi'] = $hasil;

            $kuota = KuotaCuti::query()->create([
                'pegawai_id' => $pegawaiId,
                'jenis_cuti_id' => $jenisCutiId,
                'kode_periode' => (string) $tahun,
                'tahun' => $tahun,
                'tanggal_mulai_periode' =>
                $tanggalMulai->toDateString(),
                'tanggal_akhir_periode' =>
                $tanggalAkhir->toDateString(),
                'kuota_dasar' => $hasil['kuota_dasar'],
                'kuota_akumulasi' => 0,
                'kuota_penyesuaian' => 0,
                'kuota_terpakai' => 0,
                'kuota_direservasi' => 0,
                'kuota_hangus' => 0,
                'tahun_ke_siklus' =>
                $hasil['tahun_ke_siklus'],
                'kebijakan_snapshot' => $snapshot,
                'is_active' =>
                !$tanggalAkhir->lessThan(today()),
            ]);

            $kodePemberian = $this->mutasiService
                ->buatKodeMutasi(
                    MutasiKuotaCuti::JENIS_PEMBERIAN_KUOTA,
                    $kuota->getKey(),
                    'periode-' . $tahun
                );

            $this->mutasiService->catat(
                kuota: $kuota,
                jenisMutasi: MutasiKuotaCuti::JENIS_PEMBERIAN_KUOTA,
                jumlahHari: $hasil['kuota_dasar'],
                saldoSebelum: $this->mutasiService->snapshotAwal(),
                kodeMutasi: $kodePemberian,
                keterangan: "Pemberian kuota dasar cuti tahun {$tahun}.",
                userId: $userId,
                metadata: [
                    'tahun' => $tahun,
                    'tahun_ke_siklus' =>
                    $hasil['tahun_ke_siklus'],
                    'kode_alasan' =>
                    $hasil['kode_alasan'],
                ]
            );

            if ($hasil['kuota_akumulasi'] > 0) {
                $saldoSebelum = $kuota->snapshotSaldo();

                $kuota->kuota_akumulasi =
                    $hasil['kuota_akumulasi'];

                $kuota->save();

                $kodeAkumulasi = $this->mutasiService
                    ->buatKodeMutasi(
                        MutasiKuotaCuti::JENIS_AKUMULASI,
                        $kuota->getKey(),
                        'periode-' . $tahun
                    );

                $this->mutasiService->catat(
                    kuota: $kuota,
                    jenisMutasi: MutasiKuotaCuti::JENIS_AKUMULASI,
                    jumlahHari: $hasil['kuota_akumulasi'],
                    saldoSebelum: $saldoSebelum,
                    kodeMutasi: $kodeAkumulasi,
                    keterangan: "Pemberian akumulasi cuti tahun {$tahun}.",
                    userId: $userId,
                    metadata: [
                        'tahun' => $tahun,
                        'kuota_sebelumnya_id' =>
                        $hasil['kuota_sebelumnya_id'],
                        'akumulasi_sebelumnya' =>
                        $hasil['akumulasi_sebelumnya'],
                        'tambahan_akumulasi' =>
                        $hasil['tambahan_akumulasi'],
                        'tahun_ke_siklus' =>
                        $hasil['tahun_ke_siklus'],
                    ]
                );
            }

            return $kuota->refresh();
        }, 3);
    }

    public function ringkasanKuotaTahunan(
        int $pegawaiId,
        int $jenisCutiId,
        int $tahun
    ): ?array {
        $kuota = $this->cariKuotaTahunan(
            $pegawaiId,
            $jenisCutiId,
            $tahun
        );

        if ($kuota === null) {
            return null;
        }

        return [
            'kuota_id' => $kuota->getKey(),
            'pegawai_id' => $kuota->pegawai_id,
            'jenis_cuti_id' => $kuota->jenis_cuti_id,
            'tahun' => $kuota->tahun,
            'kode_periode' => $kuota->kode_periode,
            'tanggal_mulai_periode' =>
            $kuota->tanggal_mulai_periode->toDateString(),
            'tanggal_akhir_periode' =>
            $kuota->tanggal_akhir_periode?->toDateString(),
            'tahun_ke_siklus' => $kuota->tahun_ke_siklus,
            'is_active' => $kuota->is_active,
            ...$kuota->snapshotSaldo(),
        ];
    }

    public function validasiKebijakanNonTahunan(
        JenisCuti $jenisCuti
    ): void {
        if (!in_array($jenisCuti->periode_kuota, [
            'per_kejadian',
            'seumur_kerja',
            'tanpa_batas',
        ], true)) {
            throw new InvalidArgumentException(
                'Periode kuota non-tahunan tidak valid.'
            );
        }

        if (!$jenisCuti->is_active) {
            throw new LogicException(
                'Jenis cuti tidak berstatus aktif.'
            );
        }

        if ($jenisCuti->bisa_akumulasi) {
            throw new InvalidArgumentException(
                'Kuota non-tahunan tidak mendukung akumulasi.'
            );
        }

        if ($jenisCuti->minimal_masa_kerja_bulan < 0) {
            throw new InvalidArgumentException(
                'Minimal masa kerja tidak valid.'
            );
        }

        if ($jenisCuti->periode_kuota === 'tanpa_batas') {
            if ($jenisCuti->kuota_hari !== null) {
                throw new InvalidArgumentException(
                    'Kuota tanpa batas harus memiliki kuota hari null.'
                );
            }

            return;
        }

        if (
            $jenisCuti->kuota_hari === null
            || $jenisCuti->kuota_hari <= 0
        ) {
            throw new InvalidArgumentException(
                'Jumlah kuota hari harus lebih dari nol.'
            );
        }
    }

    public function buatReferensiKejadian(): string
    {
        return (string) Str::uuid();
    }

    public function buatKodePeriodeNonTahunan(
        JenisCuti $jenisCuti,
        ?string $referensiKejadian = null
    ): string {
        if ($jenisCuti->periode_kuota === 'per_kejadian') {
            if (
                $referensiKejadian === null
                || !Str::isUuid($referensiKejadian)
            ) {
                throw new InvalidArgumentException(
                    'Referensi kejadian harus berupa UUID yang valid.'
                );
            }

            return 'KEJADIAN-' . strtolower($referensiKejadian);
        }

        if ($referensiKejadian !== null) {
            throw new InvalidArgumentException(
                'Referensi kejadian hanya berlaku untuk kuota per kejadian.'
            );
        }

        return match ($jenisCuti->periode_kuota) {
            'seumur_kerja' => 'SEUMUR-KERJA',
            'tanpa_batas' => 'TANPA-BATAS',
            default => throw new InvalidArgumentException(
                'Periode kuota non-tahunan tidak valid.'
            ),
        };
    }

    public function berikanKuotaNonTahunan(
        int $pegawaiId,
        int $jenisCutiId,
        ?string $referensiKejadian = null,
        ?int $userId = null
    ): KuotaCuti {
        return DB::transaction(function () use (
            $pegawaiId,
            $jenisCutiId,
            $referensiKejadian,
            $userId
        ) {
            $pegawai = Pegawai::query()
                ->lockForUpdate()
                ->findOrFail($pegawaiId);

            $jenisCuti = JenisCuti::query()
                ->lockForUpdate()
                ->findOrFail($jenisCutiId);

            $kodePeriode = $this->buatKodePeriodeNonTahunan(
                $jenisCuti,
                $referensiKejadian
            );

            app(KebijakanCutiService::class)->validasiKelayakan($pegawai, $jenisCuti);

            $kuotaExisting = KuotaCuti::query()
                ->pegawai($pegawaiId)
                ->jenisCuti($jenisCutiId)
                ->where('kode_periode', $kodePeriode)
                ->lockForUpdate()
                ->first();

            if ($kuotaExisting) {
                return $kuotaExisting;
            }

            $this->validasiKebijakanNonTahunan($jenisCuti);

            if ($pegawai->status !== 'aktif') {
                throw new LogicException(
                    'Pegawai tidak berstatus aktif.'
                );
            }

            $tanggalMemenuhi = $this->akumulasiService
                ->tanggalMemenuhiMasaKerja(
                    $pegawai,
                    $jenisCuti
                );

            if ($tanggalMemenuhi === null) {
                throw new LogicException(
                    'Tanggal masuk pegawai belum tersedia.'
                );
            }

            if ($tanggalMemenuhi->greaterThan(today())) {
                throw new LogicException(
                    'Pegawai belum memenuhi minimal masa kerja.'
                );
            }

            $tanpaBatas =
                $jenisCuti->periode_kuota === 'tanpa_batas';

            $snapshot = $this->snapshotKebijakan($jenisCuti);

            $snapshot['referensi_kejadian'] =
                $referensiKejadian;

            $snapshot['tanggal_memenuhi_masa_kerja'] =
                $tanggalMemenuhi->toDateString();

            $kuota = KuotaCuti::query()->create([
                'pegawai_id' => $pegawaiId,
                'jenis_cuti_id' => $jenisCutiId,
                'kode_periode' => $kodePeriode,
                'tahun' => null,
                'tanggal_mulai_periode' =>
                $tanggalMemenuhi->toDateString(),
                'tanggal_akhir_periode' => null,
                'kuota_dasar' => $tanpaBatas
                    ? null
                    : (int) $jenisCuti->kuota_hari,
                'kuota_akumulasi' => 0,
                'kuota_penyesuaian' => 0,
                'kuota_terpakai' => 0,
                'kuota_direservasi' => 0,
                'kuota_hangus' => 0,
                'tahun_ke_siklus' => null,
                'kebijakan_snapshot' => $snapshot,
                'is_active' => true,
            ]);

            $kodeMutasi = $this->mutasiService
                ->buatKodeMutasi(
                    MutasiKuotaCuti::JENIS_PEMBERIAN_KUOTA,
                    $kuota->getKey(),
                    $kodePeriode
                );

            $this->mutasiService->catat(
                kuota: $kuota,
                jenisMutasi: MutasiKuotaCuti::JENIS_PEMBERIAN_KUOTA,
                jumlahHari: $tanpaBatas
                    ? 0
                    : (int) $jenisCuti->kuota_hari,
                saldoSebelum: $this->mutasiService
                    ->snapshotAwal($tanpaBatas),
                kodeMutasi: $kodeMutasi,
                keterangan: "Pemberian kuota {$jenisCuti->nama}.",
                userId: $userId,
                metadata: [
                    'periode_kuota' => $jenisCuti->periode_kuota,
                    'kode_periode' => $kodePeriode,
                    'referensi_kejadian' => $referensiKejadian,
                ]
            );

            return $kuota->refresh();
        }, 3);
    }

    public function cariKuotaNonTahunan(
        int $pegawaiId,
        int $jenisCutiId,
        string $kodePeriode
    ): ?KuotaCuti {
        return KuotaCuti::query()
            ->pegawai($pegawaiId)
            ->jenisCuti($jenisCutiId)
            ->whereNull('tahun')
            ->where('kode_periode', $kodePeriode)
            ->first();
    }

    public function jumlahReservasiPengajuan(
        int $kuotaId,
        int $pengajuanId
    ): int {
        $mutasis = MutasiKuotaCuti::query()
            ->where('kuota_cuti_id', $kuotaId)
            ->where('pengajuan_cuti_id', $pengajuanId)
            ->whereIn('jenis_mutasi', [
                MutasiKuotaCuti::JENIS_RESERVASI,
                MutasiKuotaCuti::JENIS_PELEPASAN_RESERVASI,
                MutasiKuotaCuti::JENIS_PENGGUNAAN,
            ])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $jumlah = 0;

        foreach ($mutasis as $mutasi) {
            $jumlah += match ($mutasi->jenis_mutasi) {
                MutasiKuotaCuti::JENIS_RESERVASI =>
                (int) $mutasi->jumlah_hari,

                MutasiKuotaCuti::JENIS_PELEPASAN_RESERVASI,
                MutasiKuotaCuti::JENIS_PENGGUNAAN =>
                -(int) $mutasi->jumlah_hari,

                default => 0,
            };
        }

        if ($jumlah < 0) {
            throw new LogicException(
                'Riwayat reservasi pengajuan tidak konsisten.'
            );
        }

        return $jumlah;
    }

    protected function validasiKepemilikanKuota(
        KuotaCuti $kuota,
        PengajuanCuti $pengajuan
    ): void {
        if (
            (int) $kuota->pegawai_id
            !== (int) $pengajuan->pegawai_id
        ) {
            throw new LogicException(
                'Kuota bukan milik pegawai yang mengajukan cuti.'
            );
        }

        if (
            (int) $kuota->jenis_cuti_id
            !== (int) $pengajuan->jenis_cuti_id
        ) {
            throw new LogicException(
                'Jenis kuota tidak sesuai dengan pengajuan cuti.'
            );
        }
    }

    protected function validasiTanggalKuota(
        KuotaCuti $kuota,
        DetailPengajuanCuti $detail
    ): void {
        if (
            $detail->tanggal->lessThan(
                $kuota->tanggal_mulai_periode
            )
        ) {
            throw new LogicException(
                'Tanggal cuti berada sebelum periode kuota.'
            );
        }

        if (
            $kuota->tanggal_akhir_periode !== null
            && $detail->tanggal->greaterThan(
                $kuota->tanggal_akhir_periode
            )
        ) {
            throw new LogicException(
                'Tanggal cuti berada di luar periode kuota.'
            );
        }
    }

    public function reservasiPengajuan(
        int $pengajuanId,
        ?int $userId = null
    ): array {
        return DB::transaction(function () use (
            $pengajuanId,
            $userId
        ) {
            $pengajuan = PengajuanCuti::query()
                ->lockForUpdate()
                ->findOrFail($pengajuanId);

            if (!$pengajuan->isDraft()) {
                throw new LogicException(
                    'Reservasi awal hanya dapat dilakukan pada pengajuan draft.'
                );
            }

            $details = DetailPengajuanCuti::query()
                ->where('pengajuan_cuti_id', $pengajuanId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $detailDihitung = $details
                ->filter(fn($detail) => $detail->dihitung_kuota);

            if ($detailDihitung->isEmpty()) {
                throw new LogicException(
                    'Tidak terdapat tanggal cuti yang dihitung.'
                );
            }

            if (
                $detailDihitung->count()
                !== (int) $pengajuan->jumlah_hari_diajukan
            ) {
                throw new LogicException(
                    'Jumlah hari pengajuan tidak sesuai dengan detail tanggal.'
                );
            }

            foreach ($details as $detail) {
                if (
                    $detail->tanggal->lessThan(
                        $pengajuan->tanggal_mulai
                    )
                    || $detail->tanggal->greaterThan(
                        $pengajuan->tanggal_selesai
                    )
                ) {
                    throw new LogicException(
                        'Detail tanggal berada di luar rentang pengajuan.'
                    );
                }

                if (!$detail->dihitung_kuota) {
                    if (!$detail->isExcluded()) {
                        throw new LogicException(
                            'Tanggal yang tidak dihitung harus berstatus excluded.'
                        );
                    }

                    continue;
                }

                if (!$detail->bisaDiproses()) {
                    throw new LogicException(
                        'Terdapat detail cuti yang tidak dapat direservasi.'
                    );
                }

                if ($detail->kuota_cuti_id === null) {
                    throw new LogicException(
                        'Detail tanggal belum memiliki kuota cuti.'
                    );
                }
            }

            $kelompokKuota = $detailDihitung
                ->groupBy('kuota_cuti_id')
                ->sortKeys();

            $hasil = [];

            foreach ($kelompokKuota as $kuotaId => $daftarDetail) {
                $kuota = KuotaCuti::query()
                    ->lockForUpdate()
                    ->findOrFail($kuotaId);

                $this->validasiKepemilikanKuota(
                    $kuota,
                    $pengajuan
                );

                $jumlahHari = $daftarDetail->count();

                $tanggal = $daftarDetail
                    ->map(
                        fn($detail) =>
                        $detail->tanggal->toDateString()
                    )
                    ->sort()
                    ->values()
                    ->all();

                foreach ($daftarDetail as $detail) {
                    $this->validasiTanggalKuota(
                        $kuota,
                        $detail
                    );
                }

                $kodeMutasi = $this->mutasiService
                    ->buatKodeMutasi(
                        MutasiKuotaCuti::JENIS_RESERVASI,
                        $kuota->getKey(),
                        'pengajuan-' . $pengajuanId
                    );

                $mutasiExisting = MutasiKuotaCuti::query()
                    ->where('kode_mutasi', $kodeMutasi)
                    ->lockForUpdate()
                    ->first();

                if ($mutasiExisting) {
                    if (
                        (int) $mutasiExisting->pengajuan_cuti_id
                        !== $pengajuanId
                        || (int) $mutasiExisting->jumlah_hari
                        !== $jumlahHari
                        || ($mutasiExisting->metadata['tanggal'] ?? [])
                        !== $tanggal
                        || $this->jumlahReservasiPengajuan(
                            $kuota->getKey(),
                            $pengajuanId
                        ) !== $jumlahHari
                    ) {
                        throw new LogicException(
                            'Reservasi sebelumnya tidak sesuai dengan pengajuan.'
                        );
                    }

                    $hasil[] = [
                        'kuota_id' => $kuota->getKey(),
                        'jumlah_hari' => $jumlahHari,
                        'sudah_tercatat' => true,
                        'saldo' => $kuota->snapshotSaldo(),
                    ];

                    continue;
                }

                if (!$kuota->is_active) {
                    throw new LogicException(
                        'Periode kuota tidak aktif.'
                    );
                }

                $saldoSebelum = $kuota->snapshotSaldo();

                $this->mutasiService->validasiSnapshot(
                    $saldoSebelum
                );

                if (
                    !$kuota->tanpa_batas
                    && $kuota->sisa_kuota < $jumlahHari
                ) {
                    throw new LogicException(
                        'Sisa kuota cuti tidak mencukupi.'
                    );
                }

                $kuota->kuota_direservasi += $jumlahHari;

                $kuota->save();

                $this->mutasiService->catat(
                    kuota: $kuota,
                    jenisMutasi: MutasiKuotaCuti::JENIS_RESERVASI,
                    jumlahHari: $jumlahHari,
                    saldoSebelum: $saldoSebelum,
                    kodeMutasi: $kodeMutasi,
                    keterangan: "Reservasi kuota pengajuan cuti #{$pengajuanId}.",
                    userId: $userId,
                    pengajuanId: $pengajuanId,
                    metadata: [
                        'tanggal' => $tanggal,
                        'kode_periode' => $kuota->kode_periode,
                    ]
                );

                $hasil[] = [
                    'kuota_id' => $kuota->getKey(),
                    'jumlah_hari' => $jumlahHari,
                    'sudah_tercatat' => false,
                    'saldo' => $kuota->snapshotSaldo(),
                ];
            }

            return $hasil;
        }, 3);
    }
    public function pelepasanReservasiPengajuan(
        int $pengajuanId,
        array $detailIds,
        int $persetujuanId,
        int $userId
    ): array {
        return DB::transaction(function () use ($pengajuanId, $detailIds, $persetujuanId, $userId) {
            $pengajuan = PengajuanCuti::query()->lockForUpdate()->findOrFail($pengajuanId);
            $persetujuan = PersetujuanCuti::query()->lockForUpdate()->findOrFail($persetujuanId);

            if (
                !$pengajuan->isPending() || $pengajuan->terkunciOlehSk()
                || (int) $persetujuan->pengajuan_cuti_id !== $pengajuanId
                || !$persetujuan->isPending()
                || (int) $pengajuan->current_approver_id !== (int) $persetujuan->approver_id
                || (int) $persetujuan->approver->user_id !== $userId
                || $pengajuan->status !== 'pending_' . $persetujuan->role_approver
            ) {
                throw new LogicException('Persetujuan tidak berwenang atau tidak aktif.');
            }

            if (!$detailIds || count(array_unique($detailIds)) !== count($detailIds)) {
                throw new InvalidArgumentException('Daftar detail kosong atau duplikat.');
            }
            foreach ($detailIds as $id) {
                if (!is_int($id) || $id <= 0) {
                    throw new InvalidArgumentException('ID detail harus berupa integer positif.');
                }
            }

            $details = DetailPengajuanCuti::query()->where('pengajuan_cuti_id', $pengajuanId)
                ->whereIn('id', $detailIds)->orderBy('id')->lockForUpdate()->get();
            if ($details->count() !== count($detailIds)) {
                throw new LogicException('Detail bukan milik pengajuan.');
            }
            foreach ($details as $detail) {
                if (!$detail->dihitung_kuota || $detail->kuota_cuti_id === null) {
                    throw new LogicException('Detail tidak memiliki reservasi.');
                }
            }

            $hasil = [];
            foreach ($details->groupBy('kuota_cuti_id')->sortKeys() as $kuotaId => $daftar) {
                $kuota = KuotaCuti::query()->lockForUpdate()->findOrFail($kuotaId);
                $this->validasiKepemilikanKuota($kuota, $pengajuan);
                $tanggal = $daftar->map(fn($d) => $d->tanggal->toDateString())->sort()->values()->all();
                $ids = $daftar->pluck('id')->map(fn($id) => (int) $id)->sort()->values()->all();
                $kode = $this->mutasiService->buatKodeMutasi(
                    MutasiKuotaCuti::JENIS_PELEPASAN_RESERVASI,
                    $kuota->id,
                    'pengajuan-' . $pengajuanId . '-persetujuan-' . $persetujuanId . '-detail-' . implode(',', $ids)
                );
                $existing = MutasiKuotaCuti::query()->where('kode_mutasi', $kode)->lockForUpdate()->first();
                if ($existing) {
                    if (($existing->metadata['detail_ids'] ?? []) !== $ids
                        || ($existing->metadata['tanggal'] ?? []) !== $tanggal
                        || (int) $existing->persetujuan_cuti_id !== $persetujuanId
                        || $daftar->contains(fn($d) => !$d->isRejected() || (int) $d->ditolak_oleh !== (int) $persetujuan->approver_id)
                    ) {
                        throw new LogicException('Riwayat pelepasan tidak konsisten.');
                    }
                    $hasil[] = ['kuota_id' => $kuota->id, 'jumlah_hari' => count($ids), 'sudah_tercatat' => true, 'saldo' => $kuota->snapshotSaldo()];
                    continue;
                }
                $this->validasiPelepasanReservasi($kuota, $pengajuan, $daftar, $persetujuan);
                $saldo = $kuota->snapshotSaldo();
                $kuota->kuota_direservasi -= count($ids);
                $kuota->save();
                $this->mutasiService->catat(
                    kuota: $kuota,
                    jenisMutasi: MutasiKuotaCuti::JENIS_PELEPASAN_RESERVASI,
                    jumlahHari: count($ids),
                    saldoSebelum: $saldo,
                    kodeMutasi: $kode,
                    keterangan: "Pengembalian reservasi pengajuan #{$pengajuanId}.",
                    userId: $userId,
                    pengajuanId: $pengajuanId,
                    persetujuanId: $persetujuanId,
                    metadata: ['detail_ids' => $ids, 'tanggal' => $tanggal, 'kode_periode' => $kuota->kode_periode]
                );
                foreach ($daftar as $detail) {
                    $detail->update(['status' => DetailPengajuanCuti::STATUS_REJECTED, 'ditolak_oleh' => $persetujuan->approver_id, 'ditolak_pada' => now()]);
                }
                $hasil[] = ['kuota_id' => $kuota->id, 'jumlah_hari' => count($ids), 'sudah_tercatat' => false, 'saldo' => $kuota->snapshotSaldo()];
            }
            return $hasil;
        }, 3);
    }

    protected function validasiPelepasanReservasi(KuotaCuti $kuota, PengajuanCuti $pengajuan, $daftar, PersetujuanCuti $persetujuan): void
    {
        $this->mutasiService->validasiSnapshot($kuota->snapshotSaldo());
        $jumlah = $daftar->count();
        if ($jumlah > $kuota->kuota_direservasi || $jumlah > $this->jumlahReservasiPengajuan($kuota->id, $pengajuan->id)) {
            throw new LogicException('Reservasi pengajuan tidak mencukupi.');
        }
        $mutasis = MutasiKuotaCuti::query()->where('kuota_cuti_id', $kuota->id)
            ->where('pengajuan_cuti_id', $pengajuan->id)->orderBy('id')->lockForUpdate()->get();
        $tersedia = [];
        foreach ($mutasis as $mutasi) {
            if (!in_array($mutasi->jenis_mutasi, [MutasiKuotaCuti::JENIS_RESERVASI, MutasiKuotaCuti::JENIS_PELEPASAN_RESERVASI, MutasiKuotaCuti::JENIS_PENGGUNAAN], true)) {
                continue;
            }
            $tanggal = $mutasi->metadata['tanggal'] ?? [];
            if (count(array_unique($tanggal)) !== (int) $mutasi->jumlah_hari || count($tanggal) !== (int) $mutasi->jumlah_hari) {
                throw new LogicException('Riwayat tanggal reservasi tidak lengkap.');
            }
            foreach ($tanggal as $hari) {
                if ($mutasi->jenis_mutasi === MutasiKuotaCuti::JENIS_RESERVASI) {
                    if (isset($tersedia[$hari])) {
                        throw new LogicException('Reservasi tanggal ganda.');
                    }
                    $tersedia[$hari] = true;
                } else {
                    if (!isset($tersedia[$hari])) {
                        throw new LogicException('Riwayat pelepasan tanggal tidak konsisten.');
                    }
                    unset($tersedia[$hari]);
                }
            }
        }
        foreach ($daftar as $detail) {
            $hari = $detail->tanggal->toDateString();
            if (!$detail->bisaDiproses() || !isset($tersedia[$hari]) || !in_array($hari, $persetujuan->tanggal_diterima ?? [], true)) {
                throw new LogicException('Tanggal tidak tersedia untuk dilepaskan pada tahap ini.');
            }
            $this->validasiTanggalKuota($kuota, $detail);
        }
    }

    public function pelepasanSeluruhReservasi(int $pengajuanId, int $persetujuanId, int $userId): array
    {
        return DB::transaction(function () use ($pengajuanId, $persetujuanId, $userId) {
            $pengajuan = PengajuanCuti::query()->lockForUpdate()->findOrFail($pengajuanId);
            $ids = $pengajuan->detailBisaDiproses()->lockForUpdate()->get()->pluck('id')->map(fn($id) => (int) $id)->all();
            if (!$ids) {
                throw new LogicException('Tidak ada detail reservasi tersisa.');
            }
            return $this->pelepasanReservasiPengajuan($pengajuanId, $ids, $persetujuanId, $userId);
        }, 3);
    }

    public function penggunaanKuotaPengajuan(int $pengajuanId, int $persetujuanId, int $skId, int $userId): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Penggunaan kuota wajib berada dalam transaksi finalisasi cuti.');
        }

        return DB::transaction(function () use ($pengajuanId, $persetujuanId, $skId, $userId) {
            $pengajuan = PengajuanCuti::query()->lockForUpdate()->findOrFail($pengajuanId);
            $persetujuan = PersetujuanCuti::query()->lockForUpdate()->findOrFail($persetujuanId);
            $sk = SkCuti::query()->lockForUpdate()->findOrFail($skId);
            $aktor = User::query()->findOrFail($userId);

            if (
                $aktor->role !== 'direktur' || $persetujuan->role_approver !== 'direktur'
                || !$persetujuan->isDisetujui() || (int) $persetujuan->pengajuan_cuti_id !== $pengajuanId
                || (int) $persetujuan->approver->user_id !== $userId
                || (int) $sk->pengajuan_cuti_id !== $pengajuanId
                || (int) $sk->persetujuan_cuti_id !== $persetujuanId
                || (int) $sk->diunggah_oleh !== $userId || !$sk->metadataLengkap() || !$sk->sudahDiterbitkan()
            ) {
                throw new LogicException('Persetujuan Direktur atau SK tidak valid.');
            }

            $surat = $sk->suratPermohonan()->lockForUpdate()->firstOrFail();
            if ((int) $surat->pengajuan_cuti_id !== $pengajuanId || !$surat->isFinal() || !$surat->isLatest()) {
                throw new LogicException('Surat permohonan final tidak sesuai.');
            }

            $tanggal = $persetujuan->tanggal_disetujui ?? [];
            $tanggalSk = $sk->tanggal_disetujui_snapshot ?? [];
            sort($tanggal);
            sort($tanggalSk);
            if (
                !$tanggal || $tanggal !== $tanggalSk || count(array_unique($tanggal)) !== count($tanggal)
                || count($tanggal) !== (int) $persetujuan->jumlah_hari_disetujui
                || count($tanggal) !== (int) $sk->jumlah_hari_disetujui
                || $tanggal[0] !== $sk->tanggal_mulai_cuti->toDateString()
                || end($tanggal) !== $sk->tanggal_selesai_cuti->toDateString()
            ) {
                throw new LogicException('Tanggal persetujuan dan SK tidak sesuai.');
            }

            $details = DetailPengajuanCuti::query()->where('pengajuan_cuti_id', $pengajuanId)
                ->orderBy('id')->lockForUpdate()->get();
            $dipilih = $details->filter(fn($d) => in_array($d->tanggal->toDateString(), $tanggal, true));
            if ($dipilih->count() !== count($tanggal) || $dipilih->contains(fn($d) => !$d->dihitung_kuota || $d->kuota_cuti_id === null)) {
                throw new LogicException('Detail tanggal disetujui tidak lengkap.');
            }
            foreach ($details as $detail) {
                if (!$dipilih->contains('id', $detail->id) && !$detail->isRejected() && !$detail->isExcluded()) {
                    throw new LogicException('Masih terdapat tanggal yang belum diselesaikan.');
                }
            }

            $hasil = [];
            foreach ($dipilih->groupBy('kuota_cuti_id')->sortKeys() as $kuotaId => $daftar) {
                $kuota = KuotaCuti::query()->lockForUpdate()->findOrFail($kuotaId);
                $this->validasiKepemilikanKuota($kuota, $pengajuan);
                $hari = $daftar->map(fn($d) => $d->tanggal->toDateString())->sort()->values()->all();
                $ids = $daftar->pluck('id')->map(fn($id) => (int) $id)->sort()->values()->all();
                $jumlah = count($ids);
                $kode = $this->mutasiService->buatKodeMutasi(MutasiKuotaCuti::JENIS_PENGGUNAAN, $kuota->id, 'pengajuan-' . $pengajuanId);
                $existing = MutasiKuotaCuti::query()->where('kode_mutasi', $kode)->lockForUpdate()->first();
                if ($existing) {
                    if (
                        (int) $existing->pengajuan_cuti_id !== $pengajuanId || (int) $existing->persetujuan_cuti_id !== $persetujuanId
                        || (int) $existing->jumlah_hari !== $jumlah || (int) ($existing->metadata['sk_id'] ?? 0) !== $skId
                        || ($existing->metadata['tanggal'] ?? []) !== $hari || ($existing->metadata['detail_ids'] ?? []) !== $ids
                        || $daftar->contains(fn($d) => !$d->isApproved()) || $this->jumlahReservasiPengajuan($kuota->id, $pengajuanId) !== 0
                    ) {
                        throw new LogicException('Riwayat penggunaan kuota tidak konsisten.');
                    }
                    $hasil[] = ['kuota_id' => $kuota->id, 'jumlah_hari' => $jumlah, 'sudah_tercatat' => true, 'saldo' => $kuota->snapshotSaldo()];
                    continue;
                }
                if (
                    $pengajuan->status !== 'pending_penerbitan_sk'
                    || $pengajuan->dikonfirmasi_pada === null
                    || (int) $pengajuan->current_approver_id !== (int) $persetujuan->approver_id
                    || $this->jumlahReservasiPengajuan($kuota->id, $pengajuanId) !== $jumlah
                ) {
                    throw new LogicException('Pengajuan atau saldo reservasi belum siap difinalisasi.');
                }
                $this->validasiPelepasanReservasi($kuota, $pengajuan, $daftar, $persetujuan);
                $saldo = $kuota->snapshotSaldo();
                $kuota->kuota_direservasi -= $jumlah;
                $kuota->kuota_terpakai += $jumlah;
                $kuota->save();
                $this->mutasiService->catat(
                    kuota: $kuota,
                    jenisMutasi: MutasiKuotaCuti::JENIS_PENGGUNAAN,
                    jumlahHari: $jumlah,
                    saldoSebelum: $saldo,
                    kodeMutasi: $kode,
                    keterangan: "Penggunaan kuota pengajuan #{$pengajuanId}.",
                    userId: $userId,
                    pengajuanId: $pengajuanId,
                    persetujuanId: $persetujuanId,
                    metadata: ['sk_id' => $skId, 'detail_ids' => $ids, 'tanggal' => $hari, 'kode_periode' => $kuota->kode_periode]
                );
                foreach ($daftar as $detail) {
                    $detail->update(['status' => DetailPengajuanCuti::STATUS_APPROVED, 'disetujui_pada' => now()]);
                }
                $hasil[] = ['kuota_id' => $kuota->id, 'jumlah_hari' => $jumlah, 'sudah_tercatat' => false, 'saldo' => $kuota->snapshotSaldo()];
            }
            $mutasis = MutasiKuotaCuti::query()->where('pengajuan_cuti_id', $pengajuanId)
                ->where('jenis_mutasi', MutasiKuotaCuti::JENIS_RESERVASI)->orderBy('kuota_cuti_id')->lockForUpdate()->get();
            foreach ($mutasis as $mutasi) {
                if ($this->jumlahReservasiPengajuan($mutasi->kuota_cuti_id, $pengajuanId) !== 0) {
                    throw new LogicException('Masih terdapat reservasi yang belum diselesaikan.');
                }
            }
            return $hasil;
        });
    }

    public function penambahanKuota(
        int $kuotaId,
        int $jumlahHari,
        string $alasan,
        string $referensi,
        int $userId
    ): array {
        $alasan = trim($alasan);
        $referensi = strtolower(trim($referensi));

        if ($jumlahHari <= 0 || $jumlahHari > 2147483647) {
            throw new InvalidArgumentException('Jumlah penambahan harus berupa bilangan bulat positif dalam batas penyimpanan.');
        }
        if ($alasan === '' || strlen($alasan) > 65535) {
            throw new InvalidArgumentException('Alasan penambahan wajib diisi dan tidak boleh melebihi kapasitas penyimpanan.');
        }
        if (!Str::isUuid($referensi)) {
            throw new InvalidArgumentException('Referensi transaksi harus berupa UUID yang valid.');
        }

        return DB::transaction(function () use ($kuotaId, $jumlahHari, $alasan, $referensi, $userId) {
            $kuota = KuotaCuti::query()->lockForUpdate()->findOrFail($kuotaId);
            $aktor = User::query()->lockForUpdate()->findOrFail($userId);
            if ($aktor->role !== 'master') {
                throw new LogicException('Penambahan kuota hanya dapat dilakukan oleh Master.');
            }

            $jenis = MutasiKuotaCuti::JENIS_PENYESUAIAN_TAMBAH;
            $kode = $this->mutasiService->buatKodeMutasi($jenis, $kuotaId, $referensi);
            $existing = MutasiKuotaCuti::query()->where('kode_mutasi', $kode)->lockForUpdate()->first();
            $saldo = $kuota->snapshotSaldo();
            $this->mutasiService->validasiSnapshot($saldo);

            if ($existing) {
                if (
                    (int) $existing->kuota_cuti_id !== $kuotaId
                    || $existing->jenis_mutasi !== $jenis
                    || (int) $existing->jumlah_hari !== $jumlahHari
                    || (int) $existing->user_id !== $userId
                    || $existing->keterangan !== $alasan
                    || ($existing->metadata['referensi'] ?? null) !== $referensi
                ) {
                    throw new LogicException('Referensi transaksi telah digunakan dengan data berbeda.');
                }
                return ['kuota_id' => $kuotaId, 'mutasi_id' => $existing->id, 'jumlah_hari' => $jumlahHari, 'sudah_tercatat' => true, 'saldo' => $saldo];
            }

            if (
                !$kuota->is_active || $kuota->tanggal_mulai_periode->greaterThan(today())
                || ($kuota->tanggal_akhir_periode !== null && $kuota->tanggal_akhir_periode->lessThan(today()))
            ) {
                throw new LogicException('Periode kuota tidak aktif atau tidak berlaku.');
            }
            if ($kuota->tanpa_batas) {
                throw new LogicException('Kuota tanpa batas tidak dapat ditambah.');
            }
            if ($saldo['kuota_penyesuaian'] + $jumlahHari > 2147483647) {
                throw new InvalidArgumentException('Kuota penyesuaian melebihi batas penyimpanan.');
            }

            $kuota->kuota_penyesuaian += $jumlahHari;
            $kuota->save();
            $mutasi = $this->mutasiService->catat(
                kuota: $kuota,
                jenisMutasi: $jenis,
                jumlahHari: $jumlahHari,
                saldoSebelum: $saldo,
                kodeMutasi: $kode,
                keterangan: $alasan,
                userId: $userId,
                metadata: ['referensi' => $referensi, 'kode_periode' => $kuota->kode_periode]
            );

            return ['kuota_id' => $kuotaId, 'mutasi_id' => $mutasi->id, 'jumlah_hari' => $jumlahHari, 'sudah_tercatat' => false, 'saldo' => $kuota->snapshotSaldo()];
        }, 3);
    }

    public function penguranganKuota(
        int $kuotaId,
        int $jumlahHari,
        string $alasan,
        string $referensi,
        int $userId
    ): array {
        $alasan = trim($alasan);
        $referensi = strtolower(trim($referensi));

        if ($jumlahHari <= 0 || $jumlahHari > 2147483647) {
            throw new InvalidArgumentException('Jumlah pengurangan harus berupa bilangan bulat positif dalam batas penyimpanan.');
        }
        if ($alasan === '' || strlen($alasan) > 65535) {
            throw new InvalidArgumentException('Alasan pengurangan wajib diisi dan tidak boleh melebihi kapasitas penyimpanan.');
        }
        if (!Str::isUuid($referensi)) {
            throw new InvalidArgumentException('Referensi transaksi harus berupa UUID yang valid.');
        }

        return DB::transaction(function () use ($kuotaId, $jumlahHari, $alasan, $referensi, $userId) {
            $kuota = KuotaCuti::query()->lockForUpdate()->findOrFail($kuotaId);
            $aktor = User::query()->lockForUpdate()->findOrFail($userId);
            if ($aktor->role !== 'master') {
                throw new LogicException('Pengurangan kuota hanya dapat dilakukan oleh Master.');
            }

            $jenis = MutasiKuotaCuti::JENIS_PENYESUAIAN_KURANG;
            $kode = $this->mutasiService->buatKodeMutasi($jenis, $kuotaId, $referensi);
            $existing = MutasiKuotaCuti::query()->where('kode_mutasi', $kode)->lockForUpdate()->first();
            $saldo = $kuota->snapshotSaldo();
            $this->mutasiService->validasiSnapshot($saldo);

            if ($existing) {
                if (
                    (int) $existing->kuota_cuti_id !== $kuotaId
                    || $existing->jenis_mutasi !== $jenis
                    || (int) $existing->jumlah_hari !== $jumlahHari
                    || (int) $existing->user_id !== $userId
                    || $existing->keterangan !== $alasan
                    || ($existing->metadata['referensi'] ?? null) !== $referensi
                ) {
                    throw new LogicException('Referensi transaksi telah digunakan dengan data berbeda.');
                }
                return ['kuota_id' => $kuotaId, 'mutasi_id' => $existing->id, 'jumlah_hari' => $jumlahHari, 'sudah_tercatat' => true, 'saldo' => $saldo];
            }

            if (
                !$kuota->is_active || $kuota->tanggal_mulai_periode->greaterThan(today())
                || ($kuota->tanggal_akhir_periode !== null && $kuota->tanggal_akhir_periode->lessThan(today()))
            ) {
                throw new LogicException('Periode kuota tidak aktif atau tidak berlaku.');
            }
            if ($kuota->tanpa_batas) {
                throw new LogicException('Kuota tanpa batas tidak dapat dikurangi.');
            }
            if ($jumlahHari > $saldo['sisa_kuota']) {
                throw new LogicException('Jumlah pengurangan melebihi sisa kuota cuti.');
            }
            if ($saldo['kuota_penyesuaian'] - $jumlahHari < -2147483648) {
                throw new InvalidArgumentException('Kuota penyesuaian melebihi batas penyimpanan.');
            }

            $kuota->kuota_penyesuaian -= $jumlahHari;
            $kuota->save();
            $mutasi = $this->mutasiService->catat(
                kuota: $kuota,
                jenisMutasi: $jenis,
                jumlahHari: $jumlahHari,
                saldoSebelum: $saldo,
                kodeMutasi: $kode,
                keterangan: $alasan,
                userId: $userId,
                metadata: ['referensi' => $referensi, 'kode_periode' => $kuota->kode_periode]
            );

            return ['kuota_id' => $kuotaId, 'mutasi_id' => $mutasi->id, 'jumlah_hari' => $jumlahHari, 'sudah_tercatat' => false, 'saldo' => $kuota->snapshotSaldo()];
        }, 3);
    }

    public function hapusManual(int $kuotaId, int $userId, string $alasan): void
    {
        DB::transaction(function () use ($kuotaId, $userId, $alasan) {
            $awal = KuotaCuti::findOrFail($kuotaId);
            Pegawai::query()->lockForUpdate()->findOrFail($awal->pegawai_id);
            $kuota = KuotaCuti::query()->lockForUpdate()->findOrFail($kuotaId);
            if (!$kuota->is_active || $kuota->tanpa_batas || $kuota->dihapus_manual_pada || $kuota->kuota_terpakai || $kuota->kuota_direservasi || $kuota->detailPengajuanCutis()->exists()) {
                throw new LogicException('Kuota tidak dapat dihapus karena tidak aktif, tanpa batas, atau memiliki riwayat pengajuan.');
            }
            if (KuotaCuti::query()->pegawai($kuota->pegawai_id)->jenisCuti($kuota->jenis_cuti_id)->where('tahun', '>', $kuota->tahun)->exists()) {
                throw new LogicException('Kuota periode berikutnya sudah tersedia.');
            }
            $saldo = $kuota->snapshotSaldo();
            $this->mutasiService->validasiSnapshot($saldo);
            $jumlah = $saldo['sisa_kuota'];
            $kuota->kuota_hangus += $jumlah;
            $kuota->is_active = false;
            $kuota->dihapus_manual_pada = now();
            $kuota->alasan_hapus_manual = $alasan;
            $kuota->dihapus_manual_oleh = $userId;
            $kuota->save();
            if ($jumlah > 0) {
                $jenis = MutasiKuotaCuti::JENIS_KEDALUWARSA;
                $this->mutasiService->catat(kuota: $kuota, jenisMutasi: $jenis, jumlahHari: $jumlah, saldoSebelum: $saldo, kodeMutasi: $this->mutasiService->buatKodeMutasi($jenis, $kuotaId, 'hapus-manual'), keterangan: $alasan, userId: $userId, metadata: ['alasan' => 'hapus_manual']);
            }
        }, 3);
    }

    public function tutupPeriodeKuota(int $kuotaId): array
    {
        return DB::transaction(function () use ($kuotaId) {
            $kuota = KuotaCuti::query()->lockForUpdate()->findOrFail($kuotaId);
            if ($kuota->tanpa_batas || $kuota->tanggal_akhir_periode === null || !$kuota->tanggal_akhir_periode->lessThan(today())) {
                throw new LogicException('Periode kuota belum dapat ditutup.');
            }
            $saldo = $kuota->snapshotSaldo();
            $this->mutasiService->validasiSnapshot($saldo);
            if ($saldo['kuota_direservasi'] !== 0) {
                throw new LogicException('Masih terdapat reservasi pada periode kuota.');
            }
            $jenis = MutasiKuotaCuti::JENIS_KEDALUWARSA;
            $kode = $this->mutasiService->buatKodeMutasi($jenis, $kuotaId, 'penutupan-periode');
            $existing = MutasiKuotaCuti::query()->where('kode_mutasi', $kode)->lockForUpdate()->first();
            if ($existing && ($saldo['sisa_kuota'] !== 0 || $kuota->is_active)) {
                throw new LogicException('Riwayat penutupan kuota tidak konsisten.');
            }
            $jumlah = $saldo['sisa_kuota'];
            $sudah = !$kuota->is_active && $jumlah === 0;
            if ($jumlah > 2147483648 || $saldo['kuota_hangus'] + $jumlah > 4294967295) {
                throw new InvalidArgumentException('Kuota hangus melebihi batas penyimpanan.');
            }
            $mutasi = $existing;
            if (!$sudah) {
                $kuota->kuota_hangus += $jumlah;
                $kuota->is_active = false;
                $kuota->save();
                if ($jumlah > 0) {
                    $mutasi = $this->mutasiService->catat(
                        kuota: $kuota,
                        jenisMutasi: $jenis,
                        jumlahHari: $jumlah,
                        saldoSebelum: $saldo,
                        kodeMutasi: $kode,
                        keterangan: 'Penutupan periode kuota cuti.',
                        metadata: ['kode_periode' => $kuota->kode_periode, 'tanggal_akhir_periode' => $kuota->tanggal_akhir_periode->toDateString()]
                    );
                }
            }
            return ['kuota_id' => $kuotaId, 'mutasi_id' => $mutasi?->id, 'jumlah_hari' => $mutasi?->jumlah_hari ?? 0, 'sudah_tercatat' => $sudah, 'saldo' => $kuota->snapshotSaldo()];
        }, 3);
    }

    public function tutupKuotaKedaluwarsa(): array
    {
        $hasil = ['ditutup' => [], 'ditunda' => [], 'gagal' => []];
        KuotaCuti::query()->whereNotNull('kuota_dasar')
            ->whereDate('tanggal_akhir_periode', '<', today()->toDateString())
            ->where(function ($query) {
                $query->where('is_active', true)->orWhereRaw('CAST(kuota_dasar AS SIGNED) + CAST(kuota_akumulasi AS SIGNED) + kuota_penyesuaian > CAST(kuota_terpakai AS SIGNED) + CAST(kuota_direservasi AS SIGNED) + CAST(kuota_hangus AS SIGNED)')->orWhere('kuota_direservasi', '>', 0);
            })->chunkById(100, function ($daftar) use (&$hasil) {
                foreach ($daftar as $kuota) {
                    try {
                        $hasil['ditutup'][] = $this->tutupPeriodeKuota($kuota->id);
                    } catch (LogicException $e) {
                        $key = $e->getMessage() === 'Masih terdapat reservasi pada periode kuota.' ? 'ditunda' : 'gagal';
                        $hasil[$key][] = ['kuota_id' => $kuota->id, 'alasan' => $e->getMessage()];
                    } catch (\Exception $e) {
                        $hasil['gagal'][] = ['kuota_id' => $kuota->id, 'alasan' => $e->getMessage()];
                    }
                }
            });
        return $hasil;
    }
}