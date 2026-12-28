@if ($absensi && ($durasiLembur = $absensi->durasiLembur()) !== null)
    <small class="attendance-overtime-result" title="Pulang {{ $absensi->lemburSelesai()->format('d/m/Y H:i:s') }} WIB">(+ {{ $durasiLembur }})</small>
@elseif ($absensi?->lemburBisaPulangPada($waktuLembur))
    <small class="attendance-overtime-result"><i class="fa-solid fa-clock" aria-hidden="true"></i> Sedang lembur</small>
@elseif ($absensi?->lembur_dibuka_timestamp !== null && ! $absensi?->jam_pulang && $absensi->lembur_batas_timestamp !== null && $waktuLembur->timestamp > $absensi->lembur_batas_timestamp)
    <small class="attendance-overtime-result">Izin lembur kedaluwarsa</small>
@endif
