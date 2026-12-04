<?php

namespace App\Services\Cuti;

use App\Models\JenisCuti;
use App\Models\AturanPembatasanCuti;
use App\Models\VersiKebijakanCuti;
use App\Models\VersiAturanPembatasanCuti;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;

class VersiKebijakanCutiService
{
    public function __construct(
        protected KebijakanCutiService $kebijakanService
    ) {}

    public function snapshotJenisCuti(JenisCuti $jenisCuti): array
    {
        $snapshot = $jenisCuti->only(
            $jenisCuti->getFillable()
        );

        $snapshot['jenis_cuti_id'] = (int) $jenisCuti->id;

        $snapshot['kebijakan'] = $this->kebijakanService
            ->ambilKebijakan($jenisCuti);

        $snapshot['kategori'] = $jenisCuti->kategoriCuti?->only([
            'id',
            'kode',
            'nama',
            'is_active',
        ]);

        return $snapshot;
    }

    public function snapshotAturan(
        AturanPembatasanCuti $aturan
    ): array {
        return [
            'aturan_pembatasan_cuti_id' => (int) $aturan->id,
            'jenis_cuti_pemicu_id' => (int) $aturan->jenis_cuti_pemicu_id,
            'jenis_cuti_target_id' => (int) $aturan->jenis_cuti_target_id,
            'periode' => $aturan->periode,
            'tindakan' => $aturan->tindakan,
            'is_active' => (bool) $aturan->is_active,
        ];
    }

    public function inisialisasi(): array
    {
        return DB::transaction(function () {
            $sekarang = CarbonImmutable::now('UTC');

            $hasil = [
                'jenis_cuti_dibuat' => 0,
                'jenis_cuti_dilewati' => 0,
                'aturan_dibuat' => 0,
                'aturan_dilewati' => 0,
            ];

            $jenisCutis = JenisCuti::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($jenisCutis as $jenisCuti) {
                $tersedia = VersiKebijakanCuti::query()
                    ->where('jenis_cuti_id', $jenisCuti->id)
                    ->exists();

                if ($tersedia) {
                    $hasil['jenis_cuti_dilewati']++;
                    continue;
                }

                VersiKebijakanCuti::create([
                    'jenis_cuti_id' => $jenisCuti->id,
                    'versi' => 1,
                    'snapshot' => $this->snapshotJenisCuti($jenisCuti),
                    'berlaku_mulai' => $sekarang,
                    'berlaku_sampai' => null,
                    'status' => VersiKebijakanCuti::STATUS_AKTIF,
                    'dasar_peraturan' => $jenisCuti->dasar_peraturan,
                    'alasan_perubahan' => 'Inisialisasi kebijakan dari master yang tersedia.',
                    'dibuat_oleh' => null,
                ]);

                $hasil['jenis_cuti_dibuat']++;
            }

            $aturans = AturanPembatasanCuti::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($aturans as $aturan) {
                $tersedia = VersiAturanPembatasanCuti::query()
                    ->where('aturan_pembatasan_cuti_id', $aturan->id)
                    ->exists();

                if ($tersedia) {
                    $hasil['aturan_dilewati']++;
                    continue;
                }

                VersiAturanPembatasanCuti::create([
                    'aturan_pembatasan_cuti_id' => $aturan->id,
                    'versi' => 1,
                    'snapshot' => $this->snapshotAturan($aturan),
                    'berlaku_mulai' => $sekarang,
                    'berlaku_sampai' => null,
                    'status' => VersiAturanPembatasanCuti::STATUS_AKTIF,
                    'dasar_peraturan' => null,
                    'alasan_perubahan' => 'Inisialisasi aturan pembatasan dari master yang tersedia.',
                    'dibuat_oleh' => null,
                ]);

                $hasil['aturan_dibuat']++;
            }

            return $hasil;
        }, 3);
    }
}