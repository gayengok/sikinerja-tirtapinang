<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriCuti extends Model
{
    protected $table = 'kategori_cuti';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function jenisCutis()
    {
        return $this->hasMany(JenisCuti::class, 'kategori_cuti_id');
    }
}
