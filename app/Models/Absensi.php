<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $fillable = [
        'pegawai_id',
        'tanggal',
        'jenis_presensi',
        'detail_presensi',
        'jam_masuk',
        'jam_pulang',
        'status',
        'sumber',
        'keterangan',
        'foto_path',
        'latitude',
        'longitude',
        'jarak_lokasi',
        'di_luar_kantor',
        'lokasi_kantor',
        'akurasi_gps',
        'status_verifikasi',
        'catatan_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'lembur_dibuka_timestamp',
        'lembur_mulai_timestamp',
        'lembur_batas_timestamp',
        'lembur_selesai_timestamp',
        'lembur_diaktifkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'detail_presensi' => 'array',
            'di_luar_kantor' => 'boolean',
            'diverifikasi_pada' => 'datetime',
            'lembur_dibuka_timestamp' => 'integer',
            'lembur_mulai_timestamp' => 'integer',
            'lembur_batas_timestamp' => 'integer',
            'lembur_selesai_timestamp' => 'integer',
            'lembur_diaktifkan_oleh' => 'integer',
        ];
    }

    public const BUKTI_FIELDS = [
        'status', 'keterangan', 'foto_path', 'latitude', 'longitude',
        'jarak_lokasi', 'di_luar_kantor', 'lokasi_kantor', 'akurasi_gps',
    ];

    public function buktiPresensi(): array
    {
        if (is_array($this->detail_presensi) && $this->detail_presensi !== []) {
            return $this->detail_presensi;
        }

        // Older records have only the most recent punch's evidence. Never copy
        // the same evidence into both punches or fabricate a missing location.
        $jenis = $this->jenis_presensi;
        if (! in_array($jenis, ['masuk', 'pulang'], true) || ! filled($this->{'jam_'.$jenis})) {
            $jenis = filled($this->jam_masuk) && ! filled($this->jam_pulang) ? 'masuk'
                : (filled($this->jam_pulang) && ! filled($this->jam_masuk) ? 'pulang' : null);
        }
        if (! $jenis) {
            return [];
        }

        return [$jenis => $this->only(self::BUKTI_FIELDS)];
    }

    public function bolehLembur(): bool
    {
        return ! filled($this->jam_pulang)
            && in_array($this->status, ['hadir', 'dinas_luar', 'shift_1', 'shift_2', 'shift_3'], true);
    }

    public function lemburAktifPada(Carbon $now): bool
    {
        return $this->bolehLembur()
            && $this->lembur_dibuka_timestamp !== null
            && $this->lembur_mulai_timestamp !== null
            && $this->lembur_batas_timestamp !== null
            && $this->lembur_selesai_timestamp === null
            && $now->timestamp >= $this->lembur_dibuka_timestamp
            && $now->timestamp <= $this->lembur_batas_timestamp;
    }

    public function lemburBisaPulangPada(Carbon $now): bool
    {
        return $this->lemburAktifPada($now) && $now->timestamp >= $this->lembur_mulai_timestamp;
    }

    public function lemburSelesai(): ?Carbon
    {
        return filled($this->jam_pulang) && $this->lembur_selesai_timestamp !== null
            ? Carbon::createFromTimestamp($this->lembur_selesai_timestamp, 'Asia/Jakarta')
            : null;
    }

    public function durasiLembur(): ?string
    {
        if (! $this->lemburSelesai() || $this->lembur_mulai_timestamp === null) {
            return null;
        }

        $minutes = intdiv(max(0, $this->lembur_selesai_timestamp - $this->lembur_mulai_timestamp), 60);
        return ($minutes >= 60 ? intdiv($minutes, 60).' jam ' : '').($minutes % 60).' menit';
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function diverifikasiOleh()
    {
        return $this->belongsTo(Pegawai::class, 'diverifikasi_oleh');
    }

}
