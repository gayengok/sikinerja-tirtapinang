<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanPembatasanCuti extends Model
{
    protected $table = 'aturan_pembatasan_cuti';

    protected $fillable = [
        'jenis_cuti_pemicu_id',
        'jenis_cuti_target_id',
        'periode',
        'tindakan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function pemicu()
    {
        return $this->belongsTo(JenisCuti::class, 'jenis_cuti_pemicu_id');
    }

    public function target()
    {
        return $this->belongsTo(JenisCuti::class, 'jenis_cuti_target_id');
    }
}
