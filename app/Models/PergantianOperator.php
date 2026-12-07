<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PergantianOperator extends Model
{
    protected $table = 'pergantian_operator';

    protected $fillable = [
        'jadwal_operator_id',
        'operator_asli_id',
        'operator_pengganti_id',
        'dicatat_oleh',
        'tanggal',
        'shift_digantikan',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function jadwalOperator()
    {
        return $this->belongsTo(JadwalOperator::class);
    }

    public function operatorAsli()
    {
        return $this->belongsTo(Pegawai::class, 'operator_asli_id');
    }

    public function operatorPengganti()
    {
        return $this->belongsTo(Pegawai::class, 'operator_pengganti_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(Pegawai::class, 'dicatat_oleh');
    }
}
