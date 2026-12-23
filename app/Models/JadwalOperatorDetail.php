<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalOperatorDetail extends Model
{
    protected $table = 'jadwal_operator_detail';

    protected $fillable = [
        'jadwal_operator_id',
        'tanggal',
        'kode_shift',
        'shift_ke',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'shift_ke' => 'integer',
        ];
    }

    public function jadwalOperator()
    {
        return $this->belongsTo(JadwalOperator::class);
    }
}
