<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatJadwalOperator extends Model
{
    protected $table = 'riwayat_jadwal_operator';

    protected $fillable = [
        'jadwal_operator_id',
        'actor_id',
        'aksi',
        'data_sebelum',
        'data_sesudah',
    ];

    protected function casts(): array
    {
        return [
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
        ];
    }

    public function jadwalOperator()
    {
        return $this->belongsTo(JadwalOperator::class);
    }

    public function actor()
    {
        return $this->belongsTo(Pegawai::class, 'actor_id');
    }
}
