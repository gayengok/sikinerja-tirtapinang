<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VersiKebijakanCuti extends Model
{
    protected $table = 'versi_kebijakan_cuti';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_ARSIP = 'arsip';

    protected $fillable = [
        'jenis_cuti_id',
        'versi',
        'snapshot',
        'berlaku_mulai',
        'berlaku_sampai',
        'status',
        'dasar_peraturan',
        'alasan_perubahan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'snapshot' => 'array',
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
        ];
    }

    public function jenisCuti()
    {
        return $this->belongsTo(
            JenisCuti::class,
            'jenis_cuti_id'
        );
    }

    public function pembuat()
    {
        return $this->belongsTo(
            User::class,
            'dibuat_oleh'
        );
    }

    public function scopeAktif($query)
    {
        return $query->where(
            'status',
            self::STATUS_AKTIF
        );
    }
}