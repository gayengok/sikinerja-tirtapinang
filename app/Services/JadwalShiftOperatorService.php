<?php

namespace App\Services;

use App\Models\JadwalOperatorDetail;
use App\Models\Pegawai;
use App\Models\PergantianOperator;
use Carbon\Carbon;

class JadwalShiftOperatorService
{
    private const STATUS_TERBIT = ['published', 'revised'];

    public function statusPadaTanggal(Pegawai $pegawai, Carbon $tanggal): ?string
    {
        if ($pegawai->jenis_pegawai !== 'operator') {
            return null;
        }

        $tanggalKey = $tanggal->toDateString();
        $statusShift = [];
        $hariLiburTerjadwal = false;

        $jadwalAsli = JadwalOperatorDetail::query()
            ->whereDate('tanggal', $tanggalKey)
            ->whereHas('jadwalOperator', fn ($query) => $query
                ->where('pegawai_id', $pegawai->id)
                ->whereIn('status', self::STATUS_TERBIT))
            ->with('jadwalOperator.pergantians')
            ->get();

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

        $jadwalPengganti = PergantianOperator::query()
            ->where('operator_pengganti_id', $pegawai->id)
            ->whereDate('tanggal', $tanggalKey)
            ->whereHas('jadwalOperator', fn ($query) => $query
                ->whereIn('status', self::STATUS_TERBIT))
            ->with('jadwalOperator.details')
            ->get();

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

        $statusShift = array_values(array_unique($statusShift));

        if (count($statusShift) === 1) {
            return $statusShift[0];
        }

        if ($statusShift !== []) {
            return null;
        }

        return $hariLiburTerjadwal ? 'L' : null;
    }
}
