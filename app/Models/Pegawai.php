<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    use HasFactory;

    public const JENIS_PEGAWAI = [
        'pegawai' => 'Pegawai',
        'operator' => 'Operator',
    ];

    public const SHIFT_OPERATOR = [
        1 => 'Shift 1',
        2 => 'Shift 2',
        3 => 'Shift 3',
    ];

    public const LOKASI_IPA = [
        'bacang' => 'IPA Bacang',
        'pedindang' => 'IPA Pedindang',
    ];

    public const LOKASI_KANTOR_KOLOM_UTAMA = 'kolom_utama';

    public const LOKASI_KANTOR_KOLONG_BACANG = 'kolong_bacang';

    public const LOKASI_KANTOR = [
        self::LOKASI_KANTOR_KOLOM_UTAMA => 'Kantor PDAM Kota Pangkal Pinang',
        self::LOKASI_KANTOR_KOLONG_BACANG => 'Kantor Bacang',
    ];

    protected $fillable = [
        'status_kepegawaian',
        'user_id',
        'nama',
        'nip',
        'jenis_pegawai',
        'shift_operator',
        'lokasi_ipa_diizinkan',
        'foto_profil',
        'jabatan_id',
        'lokasi_kantor',
        'lokasi_absensi_kantor',
        'atasan_id',
        'tanggal_lahir',
        'tanggal_masuk',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'shift_operator' => 'integer',
            'lokasi_absensi_kantor' => 'array',
            'lokasi_ipa_diizinkan' => 'array',
        ];
    }

    public function masaKerjaLabel(): string
    {
        if (! $this->tanggal_masuk) {
            return '-';
        }
        $masuk = $this->tanggal_masuk->copy()->startOfDay();
        $sekarang = now()->startOfDay();
        if ($masuk->gt($sekarang)) {
            return 'Belum mulai bekerja';
        }
        $selisih = $masuk->diff($sekarang);

        return $selisih->y.' tahun '.$selisih->m.' bulan '.$selisih->d.' hari';
    }

    public function employmentLabel(): string
    {
        return match ($this->status_kepegawaian) {
            'tetap' => 'Pegawai Tetap',
            'kontrak' => 'Pegawai Kontrak',
            default => '-',
        };
    }

    public function workTypeLabel(): string
    {
        return match ($this->jenis_pegawai) {
            'pegawai' => 'Kantoran',
            'operator' => 'Operator Shift',
            default => '-',
        };
    }

    public function lokasiIpaDiperbolehkan(): array
    {
        if ($this->lokasi_ipa_diizinkan === null) {
            return array_keys(self::LOKASI_IPA);
        }

        return array_values(array_intersect(
            $this->lokasi_ipa_diizinkan,
            array_keys(self::LOKASI_IPA)
        ));
    }

    public function lokasiAbsensiDiperbolehkan(): array
    {
        $lokasi = is_array($this->lokasi_absensi_kantor)
            ? array_values(array_unique(array_filter($this->lokasi_absensi_kantor)))
            : [];

        if ($lokasi === []) {
            $lokasi = filled($this->lokasi_kantor) ? [$this->lokasi_kantor] : [];
        }

        return array_values(array_intersect(
            $lokasi,
            array_keys(self::LOKASI_KANTOR)
        ));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function atasan()
    {
        return $this->belongsTo(Pegawai::class, 'atasan_id');
    }

    public function bawahans()
    {
        return $this->hasMany(Pegawai::class, 'atasan_id');
    }

    public function laporanHarians()
    {
        return $this->hasMany(LaporanHarian::class);
    }

    public function laporanDisetujui()
    {
        return $this->hasMany(LaporanHarian::class, 'disetujui_oleh');
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function penilaianKpis()
    {
        return $this->hasMany(PenilaianKpi::class);
    }

    public function penilaianKompetensis()
    {
        return $this->hasMany(PenilaianKompetensi::class);
    }

    public function presensiPotongans()
    {
        return $this->hasMany(PresensiPotongan::class);
    }

    public function hasilPenilaians()
    {
        return $this->hasMany(HasilPenilaian::class);
    }

    public function kuotaCutis()
    {
        return $this->hasMany(KuotaCuti::class, 'pegawai_id');
    }

    public function pengajuanCutis()
    {
        return $this->hasMany(
            PengajuanCuti::class,
            'pegawai_id'
        );
    }

    public function pengajuanCutiMenungguPersetujuan()
    {
        return $this->hasMany(
            PengajuanCuti::class,
            'current_approver_id'
        )->pending();
    }

    public function detailCutiDitolak()
    {
        return $this->hasMany(
            DetailPengajuanCuti::class,
            'ditolak_oleh'
        );
    }

    public function persetujuanCutis()
    {
        return $this->hasMany(
            PersetujuanCuti::class,
            'approver_id'
        );
    }

    public function persetujuanCutiPending()
    {
        return $this->persetujuanCutis()->pending();
    }

    public function persetujuanCutiSelesai()
    {
        return $this->persetujuanCutis()->sudahDiproses();
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function riwayatCuti()
    {
        return $this->hasMany(RiwayatCutiPegawai::class, 'pegawai_id');
    }

    public function scopeTetap($query)
    {
        return $query->where('status_kepegawaian', 'tetap');
    }
}
