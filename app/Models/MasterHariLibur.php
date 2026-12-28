<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterHariLibur extends Model
{
    public const JENIS = [
        'nasional' => 'Libur Nasional',
        'daerah' => 'Libur Daerah',
        'cuti_bersama' => 'Cuti Bersama',
    ];

    protected $table = 'master_hari_liburs';

    protected $fillable = [
        'tanggal', 'jenis', 'keterangan', 'sumber', 'tautan_sumber', 'aktif',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'aktif' => 'boolean',
    ];

    // A holiday is a calendar date, not a timestamp. Keep its database value
    // as YYYY-MM-DD on both SQLite and MySQL, including for unique lookups.
    public function setTanggalAttribute($value): void
    {
        $this->attributes['tanggal'] = $this->asDateTime($value)->toDateString();
    }
}
