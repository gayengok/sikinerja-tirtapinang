<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalOperator extends Model
{
    protected $table = 'jadwal_operator';

    protected $fillable = [
        'atasan_id',
        'pegawai_id',
        'lokasi_ipa',
        'bulan',
        'tahun',
        'status',
        'jam_lembur',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'jam_lembur' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    public function atasan()
    {
        return $this->belongsTo(Pegawai::class, 'atasan_id');
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function details()
    {
        return $this->hasMany(JadwalOperatorDetail::class);
    }

    public function pergantians()
    {
        return $this->hasMany(PergantianOperator::class);
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatJadwalOperator::class);
    }
}
