<?php

namespace App\Services;

use App\Models\JadwalOperatorDetail;
use App\Models\Pegawai;
use App\Models\PergantianOperator;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class JadwalShiftOperatorService
{
    private const STATUS_TERBIT = ['published', 'revised'];

    public function statusPadaTanggal(Pegawai $pegawai, Carbon $tanggal): ?string
    {
        if ($pegawai->jenis_pegawai !== 'operator') {
            return null;
        }

        [$statusShift, $hariLiburTerjadwal] = $this->jadwalPadaTanggal($pegawai, $tanggal);

        if (count($statusShift) === 1) {
            return $statusShift[0];
        }

        if ($statusShift !== []) {
            return null;
        }

        return $hariLiburTerjadwal ? 'L' : null;
    }

    public function jumlahHariKerja(Pegawai $pegawai, Carbon $mulai, Carbon $selesai): int
    {
        if ($pegawai->jenis_pegawai !== 'operator') {
            return 0;
        }

        return $this->ringkasanJadwal($pegawai, $mulai, $selesai)
            ->filter(fn (array $jadwal) => $jadwal[0] !== [])->count();
    }

    public function tanggalLibur(Pegawai $pegawai): Collection
    {
        return $this->ringkasanJadwal($pegawai)
            ->filter(fn (array $jadwal) => $jadwal[0] === [] && $jadwal[1])
            ->keys();
    }

    public function jadwalKalender(Pegawai $pegawai, Carbon $mulai, Carbon $selesai): Collection
    {
        if ($pegawai->jenis_pegawai !== 'operator') {
            return collect();
        }

        return $this->ringkasanJadwal($pegawai, $mulai, $selesai);
    }

    private function ringkasanJadwal(Pegawai $pegawai, ?Carbon $mulai = null, ?Carbon $selesai = null): Collection
    {
        $queryAsli = $this->queryJadwalAsli($pegawai);
        $queryPengganti = $this->queryJadwalPengganti($pegawai);
        if ($mulai && $selesai) {
            $akhirEksklusif = $selesai->copy()->addDay()->toDateString();
            $queryAsli->where('tanggal', '>=', $mulai->toDateString())->where('tanggal', '<', $akhirEksklusif);
            $queryPengganti->where('tanggal', '>=', $mulai->toDateString())->where('tanggal', '<', $akhirEksklusif);
        }
        $asli = $queryAsli->get()->groupBy(fn ($detail) => $detail->tanggal->toDateString());
        $pengganti = $queryPengganti->get()->groupBy(fn ($detail) => $detail->tanggal->toDateString());

        return $asli->keys()->merge($pengganti->keys())->unique()->mapWithKeys(fn ($tanggalKey) => [
            $tanggalKey => $this->hitungJadwal(
                $pegawai, $tanggalKey, $asli->get($tanggalKey, collect()), $pengganti->get($tanggalKey, collect())
            ),
        ]);
    }

    private function queryJadwalAsli(Pegawai $pegawai)
    {
        return JadwalOperatorDetail::query()
            ->whereHas('jadwalOperator', fn ($query) => $query
                ->where('pegawai_id', $pegawai->id)
                ->whereIn('status', self::STATUS_TERBIT))
            ->with('jadwalOperator.pergantians');
    }

    private function queryJadwalPengganti(Pegawai $pegawai)
    {
        return PergantianOperator::query()
            ->where('operator_pengganti_id', $pegawai->id)
            ->whereHas('jadwalOperator', fn ($query) => $query
                ->whereIn('status', self::STATUS_TERBIT))
            ->with('jadwalOperator.details');
    }

    private function jadwalPadaTanggal(Pegawai $pegawai, Carbon $tanggal): array
    {
        $tanggalKey = $tanggal->toDateString();

        return $this->hitungJadwal(
            $pegawai, $tanggalKey,
            $this->queryJadwalAsli($pegawai)->whereDate('tanggal', $tanggalKey)->get(),
            $this->queryJadwalPengganti($pegawai)->whereDate('tanggal', $tanggalKey)->get()
        );
    }

    private function hitungJadwal(Pegawai $pegawai, string $tanggalKey, Collection $jadwalAsli, Collection $jadwalPengganti): array
    {
        $statusShift = [];
        $hariLiburTerjadwal = false;

        foreach ($jadwalAsli as $detail) {
            $digantikan = $detail->jadwalOperator->pergantians->contains(
                fn (PergantianOperator $pergantian) => $pergantian->tanggal->toDateString() === $tanggalKey
                    && (int) $pergantian->operator_asli_id === (int) $pegawai->id
                    && $pergantian->shift_digantikan === $detail->kode_shift
            );

            if ($digantikan) {
                continue;
            }

            if (in_array($detail->kode_shift, ['I', 'II', 'III'], true)) {
                $statusShift[] = 'shift_' . ['I' => 1, 'II' => 2, 'III' => 3][$detail->kode_shift];
            } elseif ($detail->kode_shift === 'L') {
                $hariLiburTerjadwal = true;
            }
        }

        foreach ($jadwalPengganti as $pergantian) {
            $detailAsliAda = $pergantian->jadwalOperator->details->contains(
                fn (JadwalOperatorDetail $detail) => $detail->tanggal->toDateString() === $tanggalKey
                    && $detail->kode_shift === $pergantian->shift_digantikan
            );

            if (
                (int) $pergantian->operator_asli_id !== (int) $pergantian->jadwalOperator->pegawai_id
                || ! $detailAsliAda
            ) {
                continue;
            }

            if (in_array($pergantian->shift_digantikan, ['I', 'II', 'III'], true)) {
                $statusShift[] = 'shift_' . ['I' => 1, 'II' => 2, 'III' => 3][$pergantian->shift_digantikan];
            }
        }

        return [array_values(array_unique($statusShift)), $hariLiburTerjadwal];
    }
}
