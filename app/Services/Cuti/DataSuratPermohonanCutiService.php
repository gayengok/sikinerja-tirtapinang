<?php

namespace App\Services\Cuti;

use App\Models\PengajuanCuti;
use App\Models\SuratPermohonanCuti;
use App\Models\TemplateSuratCuti;
use Carbon\CarbonImmutable;
use RuntimeException;

class DataSuratPermohonanCutiService
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const STATUS_AWAL = [
        'pegawai' => PengajuanCuti::STATUS_PENDING_ATASAN,
        'atasan' => PengajuanCuti::STATUS_PENDING_KEPALA_BAGIAN,
        'kepala_bagian' => PengajuanCuti::STATUS_PENDING_DIREKTUR,
    ];

    private const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const HARI = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function __construct(
        protected SnapshotTemplateSuratCutiService $snapshotTemplateService,
        protected SnapshotTandaTanganCutiService $snapshotTandaTanganService,
        protected NomorSuratCutiService $nomorService,
        protected TemplateSuratCutiService $templateService
    ) {}

    public function siapkanData(
        array $snapshot,
        string $nomorSurat
    ): array {
        $this->wajibField(
            $snapshot,
            [
                'pengajuan_cuti_id',
                'template_surat_cuti_id',
                'tanda_tangan_pemohon_id',
                'persetujuan_cuti_id',
                'status_pengajuan_snapshot',
                'template_snapshot',
                'pemohon_snapshot',
                'pengajuan_snapshot',
                'detail_snapshot',
                'persetujuan_snapshot',
                'tanda_tangan_snapshot',
                'dibuat_oleh',
            ],
            'surat permohonan'
        );

        foreach (
            [
                'template_snapshot',
                'pemohon_snapshot',
                'pengajuan_snapshot',
                'detail_snapshot',
                'persetujuan_snapshot',
                'tanda_tangan_snapshot',
            ] as $field
        ) {
            if (!is_array($snapshot[$field])) {
                throw new RuntimeException(
                    "Data {$field} tidak valid."
                );
            }
        }

        $template = $snapshot['template_snapshot'];

        $pemohon = $snapshot['pemohon_snapshot'];

        $pengajuan = $snapshot['pengajuan_snapshot'];

        $detail = $snapshot['detail_snapshot'];

        $persetujuan = $snapshot['persetujuan_snapshot'];

        $tandaTangan = $snapshot['tanda_tangan_snapshot'];

        $this->validasiIdentitas(
            $snapshot,
            $template,
            $pemohon,
            $pengajuan
        );

        $dataTemplate = $this->siapkanTemplate(
            $template
        );

        $dataPemohon = $this->siapkanPemohon(
            $pemohon
        );

        $dataPengajuan = $this->siapkanPengajuan(
            $pengajuan
        );

        $dataDetail = $this->siapkanDetail(
            $detail,
            $pengajuan
        );

        $this->validasiPersetujuan(
            $persetujuan,
            $pengajuan,
            $dataDetail['tanggal_dihitung']
        );

        $nomorDiharapkan = $this->nomorService
            ->renderNomor(
                $template,
                $pengajuan
            );

        if ($nomorSurat !== $nomorDiharapkan) {
            throw new RuntimeException(
                'Nomor surat tidak sesuai dengan snapshot pengajuan dan template.'
            );
        }

        $logo = $this->snapshotTemplateService
            ->logoDataUriSnapshot(
                $template
            );

        $gambarTandaTangan = $this->snapshotTandaTanganService
            ->dataUriSnapshot(
                $tandaTangan,
                $pemohon['user_id'],
                $snapshot['tanda_tangan_pemohon_id']
            );

        $tempatTerbit = $dataTemplate['tempat_terbit'];

        $tanggalTerbit = $dataPengajuan['tanggal_pengajuan_label'];

        $tempatTanggalTerbit = $tempatTerbit !== null
            ? $tempatTerbit . ', ' . $tanggalTerbit
            : $tanggalTerbit;

        return [
            'surat' => [
                'nomor_surat' => $nomorSurat,
                'judul_surat' => $dataTemplate['judul_surat'],
                'tanggal_terbit' => $pengajuan['tanggal_pengajuan'],
                'tanggal_terbit_label' => $tanggalTerbit,
                'tempat_terbit' => $tempatTerbit,
                'tempat_tanggal_terbit' => $tempatTanggalTerbit,
                'isi_pembuka' => $dataTemplate['isi_pembuka'],
                'isi_penutup' => $dataTemplate['isi_penutup'],
                'footer_surat' => $dataTemplate['footer_surat'],
            ],

            'perusahaan' => [
                'nama' => $dataTemplate['nama_perusahaan'],
                'alamat' => $dataTemplate['alamat_perusahaan'],
                'telepon' => $dataTemplate['telepon_perusahaan'],
                'email' => $dataTemplate['email_perusahaan'],
                'website' => $dataTemplate['website_perusahaan'],
                'logo_data_uri' => $logo,
            ],

            'pemohon' => array_merge($dataPemohon, ['role' => $pemohon['role']]),

            'pengajuan' => $dataPengajuan,

            'detail' => $dataDetail,

            'tanda_tangan' => [
                'nama' => $dataPemohon['nama'],
                'nip' => $dataPemohon['nip'],
                'data_uri' => $gambarTandaTangan,
                'lebar' => $tandaTangan['lebar'],
                'tinggi' => $tandaTangan['tinggi'],
            ],

            'persetujuan_ttd' => $this->siapkanTandaTanganPersetujuan($pengajuan['keputusan_surat'] ?? []),

            'pengaturan' => $dataTemplate['pengaturan_tampilan'],

            'verifikasi' => [
                'qr_code_data_uri' => null,
                'url' => null,
            ],
        ];
    }

    public function siapkanTandaTanganPersetujuan(array $keputusan): array
    {
        $hasil = [];
        foreach ($keputusan as $item) {
            $ttd = $item['tanda_tangan'];
            $hasil[] = [
                'role' => $item['role'],
                'nama' => $item['nama'],
                'nip' => $item['nip'],
                'jabatan' => $item['jabatan'] ?? null,
                'data_uri' => $this->snapshotTandaTanganService->dataUriSnapshot($ttd, $item['user_id'], $ttd['tanda_tangan_id']),
                'tanggal_disetujui' => $item['tanggal_disetujui'],
                'status' => $item['status'],
            ];
        }
        return $hasil;
    }

    public function dariSurat(
        SuratPermohonanCuti $surat
    ): array {
        if (
            !$surat->exists
            || !$surat->getKey()
        ) {
            throw new RuntimeException(
                'Surat permohonan cuti belum tersimpan.'
            );
        }

        return $this->siapkanData(
            [
                'pengajuan_cuti_id' => $surat->pengajuan_cuti_id,
                'template_surat_cuti_id' => $surat->template_surat_cuti_id,
                'tanda_tangan_pemohon_id' => $surat->tanda_tangan_pemohon_id,
                'persetujuan_cuti_id' => $surat->persetujuan_cuti_id,
                'status_pengajuan_snapshot' => $surat->status_pengajuan_snapshot,
                'template_snapshot' => $surat->template_snapshot,
                'pemohon_snapshot' => $surat->pemohon_snapshot,
                'pengajuan_snapshot' => $surat->pengajuan_snapshot,
                'detail_snapshot' => $surat->detail_snapshot,
                'persetujuan_snapshot' => $surat->persetujuan_snapshot,
                'tanda_tangan_snapshot' => $surat->tanda_tangan_snapshot,
                'dibuat_oleh' => $surat->dibuat_oleh,
            ],
            $this->teksWajib(
                $surat->nomor_surat,
                'nomor surat'
            )
        );
    }

    public function formatTanggal(
        string $tanggal
    ): string {
        $objekTanggal = $this->tanggalValid(
            $tanggal
        );

        return $objekTanggal->format('d')
            . ' '
            . self::BULAN[$objekTanggal->month]
            . ' '
            . $objekTanggal->format('Y');
    }

    public function formatHariTanggal(
        string $tanggal
    ): string {
        $objekTanggal = $this->tanggalValid(
            $tanggal
        );

        return self::HARI[$objekTanggal->dayOfWeek]
            . ', '
            . $this->formatTanggal($tanggal);
    }

    public function formatRentangTanggal(
        string $tanggalMulai,
        string $tanggalSelesai
    ): string {
        $mulai = $this->tanggalValid(
            $tanggalMulai
        );

        $selesai = $this->tanggalValid(
            $tanggalSelesai
        );

        if ($selesai->lt($mulai)) {
            throw new RuntimeException(
                'Rentang tanggal surat tidak valid.'
            );
        }

        if ($mulai->equalTo($selesai)) {
            return $this->formatTanggal(
                $tanggalMulai
            );
        }

        return $this->formatTanggal($tanggalMulai)
            . ' s.d. '
            . $this->formatTanggal($tanggalSelesai);
    }

    private function validasiIdentitas(
        array $snapshot,
        array $template,
        array $pemohon,
        array $pengajuan
    ): void {
        $this->wajibField(
            $template,
            [
                'template_id',
                'kode_template',
                'versi',
            ],
            'template'
        );

        $this->wajibField(
            $pemohon,
            [
                'pegawai_id',
                'user_id',
                'role',
            ],
            'pemohon'
        );

        $this->wajibField(
            $pengajuan,
            [
                'pengajuan_cuti_id',
                'pegawai_id',
                'role_pemohon',
                'status',
            ],
            'pengajuan'
        );

        foreach (
            [
                'pengajuan_cuti_id',
                'template_surat_cuti_id',
                'tanda_tangan_pemohon_id',
                'dibuat_oleh',
            ] as $field
        ) {
            $this->idValid(
                $snapshot[$field],
                $field
            );
        }

        $this->idValid(
            $pemohon['pegawai_id'],
            'pegawai pemohon'
        );

        $this->idValid(
            $pemohon['user_id'],
            'pengguna pemohon'
        );

        $this->idValid(
            $template['versi'],
            'versi template'
        );

        if (
            $snapshot['pengajuan_cuti_id']
            !== $pengajuan['pengajuan_cuti_id']
            || $snapshot['template_surat_cuti_id']
            !== $template['template_id']
            || $pemohon['pegawai_id']
            !== $pengajuan['pegawai_id']
            || $snapshot['dibuat_oleh']
            !== $pemohon['user_id']
        ) {
            throw new RuntimeException(
                'Identitas snapshot surat permohonan tidak konsisten.'
            );
        }

        if (
            $template['kode_template']
            !== TemplateSuratCuti::KODE_PERMOHONAN_CUTI
        ) {
            throw new RuntimeException(
                'Kode template surat permohonan tidak valid.'
            );
        }

        if ($snapshot['persetujuan_cuti_id'] !== null) {
            throw new RuntimeException(
                'Surat permohonan asli tidak boleh terikat pada keputusan persetujuan.'
            );
        }

        $role = $pemohon['role'];

        if (
            !is_string($role)
            || !isset(self::STATUS_AWAL[$role])
            || $pengajuan['role_pemohon'] !== $role
            || $pengajuan['status'] !== self::STATUS_AWAL[$role]
            || $snapshot['status_pengajuan_snapshot']
            !== $pengajuan['status']
        ) {
            throw new RuntimeException(
                'Status atau role snapshot pengajuan tidak valid.'
            );
        }
    }

    private function siapkanTemplate(
        array $template
    ): array {
        $fieldWajib = [
            'nama_template',
            'nama_perusahaan',
            'alamat_perusahaan',
            'telepon_perusahaan',
            'email_perusahaan',
            'website_perusahaan',
            'logo_path',
            'logo_metadata',
            'judul_surat',
            'format_nomor_surat',
            'isi_pembuka',
            'isi_penutup',
            'tempat_terbit',
            'footer_surat',
            'pengaturan_tampilan',
        ];

        $this->wajibField(
            $template,
            $fieldWajib,
            'template'
        );

        if (!is_array($template['pengaturan_tampilan'])) {
            throw new RuntimeException(
                'Pengaturan tampilan snapshot tidak valid.'
            );
        }

        $pengaturanDefault = (new TemplateSuratCuti())
            ->pengaturanDefault();

        $this->wajibField(
            $template['pengaturan_tampilan'],
            array_keys($pengaturanDefault),
            'pengaturan tampilan'
        );

        $pengaturan = $this->templateService
            ->validasiPengaturan(
                $template['pengaturan_tampilan']
            );

        $hasil = [];

        foreach (
            [
                'nama_perusahaan',
                'judul_surat',
                'isi_pembuka',
                'isi_penutup',
            ] as $field
        ) {
            $hasil[$field] = $this->teksWajib(
                $template[$field],
                $field
            );
        }

        foreach (
            [
                'alamat_perusahaan',
                'telepon_perusahaan',
                'email_perusahaan',
                'website_perusahaan',
                'tempat_terbit',
                'footer_surat',
            ] as $field
        ) {
            $hasil[$field] = $this->teksOpsional(
                $template[$field],
                $field
            );
        }

        $hasil['pengaturan_tampilan'] = $pengaturan;

        return $hasil;
    }

    private function siapkanPemohon(
        array $pemohon
    ): array {
        $this->wajibField(
            $pemohon,
            [
                'nama',
                'nip',
                'nama_jabatan',
                'nama_divisi',
                'status',
            ],
            'pemohon'
        );

        if ($pemohon['status'] !== 'aktif') {
            throw new RuntimeException(
                'Status pemohon pada snapshot tidak valid.'
            );
        }

        return [
            'nama' => $this->teksWajib(
                $pemohon['nama'],
                'nama pemohon'
            ),

            'nip' => $this->teksOpsional(
                $pemohon['nip'],
                'NIP pemohon'
            ),

            'jabatan' => $this->teksOpsional(
                $pemohon['nama_jabatan'],
                'jabatan pemohon'
            ),

            'divisi' => $this->teksOpsional(
                $pemohon['nama_divisi'],
                'divisi pemohon'
            ),
        ];
    }

    private function siapkanPengajuan(
        array $pengajuan
    ): array {
        $this->wajibField(
            $pengajuan,
            [
                'nomor_pengajuan',
                'jenis_cuti_id',
                'tanggal_pengajuan',
                'tanggal_mulai',
                'tanggal_selesai',
                'jumlah_hari_diajukan',
                'jumlah_hari_disetujui',
                'alasan',
                'kebijakan_snapshot',
                'current_approver_id',
            ],
            'pengajuan'
        );

        if (!is_array($pengajuan['kebijakan_snapshot'])) {
            throw new RuntimeException(
                'Snapshot kebijakan cuti tidak valid.'
            );
        }

        $kebijakan = $pengajuan['kebijakan_snapshot'];

        $this->wajibField(
            $kebijakan,
            [
                'jenis_cuti_id',
                'kode',
                'nama',
                'metode_hitung_hari',
            ],
            'kebijakan cuti'
        );

        $this->idValid(
            $pengajuan['jenis_cuti_id'],
            'jenis cuti'
        );

        if (
            $kebijakan['jenis_cuti_id']
            !== $pengajuan['jenis_cuti_id']
        ) {
            throw new RuntimeException(
                'Identitas jenis cuti tidak konsisten.'
            );
        }

        $metode = $kebijakan['metode_hitung_hari'];

        if (!in_array(
            $metode,
            ['hari_kerja', 'hari_kalender'],
            true
        )) {
            throw new RuntimeException(
                'Metode perhitungan hari cuti tidak valid.'
            );
        }

        $jumlahHari = $pengajuan['jumlah_hari_diajukan'];

        if (
            !is_int($jumlahHari)
            || $jumlahHari <= 0
            || $pengajuan['jumlah_hari_disetujui'] !== 0
        ) {
            throw new RuntimeException(
                'Jumlah hari snapshot pengajuan tidak valid.'
            );
        }

        $tanggalPengajuan = $this->tanggalValid(
            $pengajuan['tanggal_pengajuan']
        );

        $tanggalMulai = $this->tanggalValid(
            $pengajuan['tanggal_mulai']
        );

        $tanggalSelesai = $this->tanggalValid(
            $pengajuan['tanggal_selesai']
        );

        if (
            ($tanggalMulai->lt($tanggalPengajuan)
                && !($kebijakan['kebijakan']['boleh_pengajuan_mundur'] ?? false))
            || $tanggalSelesai->lt($tanggalMulai)
        ) {
            throw new RuntimeException(
                'Urutan tanggal snapshot pengajuan tidak valid.'
            );
        }

        $jumlahHariKalender = (int) $tanggalMulai
            ->diffInDays($tanggalSelesai) + 1;

        if (
            $jumlahHariKalender > 366
            || $jumlahHari > $jumlahHariKalender
        ) {
            throw new RuntimeException(
                'Durasi snapshot pengajuan tidak valid.'
            );
        }

        $labelMetode = $metode === 'hari_kerja'
            ? 'hari kerja'
            : 'hari kalender';

        return [
            'nomor_pengajuan' => $this->teksWajib(
                $pengajuan['nomor_pengajuan'],
                'nomor pengajuan'
            ),

            'kode_jenis_cuti' => $this->teksWajib(
                $kebijakan['kode'],
                'kode jenis cuti'
            ),

            'jenis_cuti' => $this->teksWajib(
                $kebijakan['nama'],
                'nama jenis cuti'
            ),

            'tanggal_pengajuan' => $pengajuan['tanggal_pengajuan'],

            'tanggal_pengajuan_label' => $this->formatTanggal(
                $pengajuan['tanggal_pengajuan']
            ),

            'tanggal_mulai' => $pengajuan['tanggal_mulai'],

            'tanggal_mulai_label' => $this->formatTanggal(
                $pengajuan['tanggal_mulai']
            ),

            'tanggal_selesai' => $pengajuan['tanggal_selesai'],

            'tanggal_selesai_label' => $this->formatTanggal(
                $pengajuan['tanggal_selesai']
            ),

            'rentang_tanggal_label' => $this->formatRentangTanggal(
                $pengajuan['tanggal_mulai'],
                $pengajuan['tanggal_selesai']
            ),

            'jumlah_hari' => $jumlahHari,

            'jumlah_hari_kalender' => $jumlahHariKalender,

            'metode_hitung_hari' => $metode,

            'metode_hitung_hari_label' => $labelMetode,

            'jumlah_hari_label' => $jumlahHari . ' ' . $labelMetode,

            'alasan' => $this->teksWajib(
                $pengajuan['alasan'],
                'alasan pengajuan'
            ),
        ];
    }

    private function siapkanDetail(
        array $detail,
        array $pengajuan
    ): array {
        if (
            !array_is_list($detail)
            || $detail === []
        ) {
            throw new RuntimeException(
                'Daftar detail snapshot pengajuan tidak valid.'
            );
        }

        $mulai = $this->tanggalValid(
            $pengajuan['tanggal_mulai']
        );

        $selesai = $this->tanggalValid(
            $pengajuan['tanggal_selesai']
        );

        $jumlahHariKalender = (int) $mulai
            ->diffInDays($selesai) + 1;

        if (count($detail) !== $jumlahHariKalender) {
            throw new RuntimeException(
                'Jumlah detail snapshot tidak sesuai dengan rentang tanggal.'
            );
        }

        $tanggalBerjalan = $mulai;

        $metode = $pengajuan['kebijakan_snapshot']['metode_hitung_hari'];

        $daftar = [];

        $tanggalDihitung = [];

        $tanggalDikecualikan = [];

        foreach ($detail as $item) {
            if (!is_array($item)) {
                throw new RuntimeException(
                    'Item detail snapshot tidak valid.'
                );
            }

            $this->wajibField(
                $item,
                [
                    'detail_pengajuan_cuti_id',
                    'pengajuan_cuti_id',
                    'kuota_cuti_id',
                    'tanggal',
                    'is_hari_kerja',
                    'dihitung_kuota',
                    'status',
                    'ditolak_oleh',
                    'ditolak_pada',
                    'disetujui_pada',
                ],
                'detail pengajuan'
            );

            $this->idValid(
                $item['detail_pengajuan_cuti_id'],
                'detail pengajuan'
            );

            if (
                $item['pengajuan_cuti_id']
                !== $pengajuan['pengajuan_cuti_id']
                || $item['tanggal']
                !== $tanggalBerjalan->toDateString()
                || !is_bool($item['is_hari_kerja'])
                || !is_bool($item['dihitung_kuota'])
                || $item['ditolak_oleh'] !== null
                || $item['ditolak_pada'] !== null
                || $item['disetujui_pada'] !== null
            ) {
                throw new RuntimeException(
                    'Isi detail snapshot pengajuan tidak konsisten.'
                );
            }

            $dihitung = $item['dihitung_kuota'];

            $seharusnyaDihitung = $metode === 'hari_kalender'
                || $item['is_hari_kerja'];

            if ($dihitung !== $seharusnyaDihitung) {
                throw new RuntimeException(
                    'Perhitungan detail tidak sesuai dengan kebijakan cuti.'
                );
            }

            if ($dihitung) {
                $this->idValid(
                    $item['kuota_cuti_id'],
                    'kuota detail pengajuan'
                );

                if ($item['status'] !== 'pending') {
                    throw new RuntimeException(
                        'Status detail cuti yang dihitung tidak valid.'
                    );
                }

                $tanggalDihitung[] = $item['tanggal'];
            } else {
                if (
                    $item['status'] !== 'excluded'
                    || $item['kuota_cuti_id'] !== null
                ) {
                    throw new RuntimeException(
                        'Status detail cuti yang dikecualikan tidak valid.'
                    );
                }

                $tanggalDikecualikan[] = $item['tanggal'];
            }

            $daftar[] = [
                'tanggal' => $item['tanggal'],

                'tanggal_label' => $this->formatTanggal(
                    $item['tanggal']
                ),

                'hari_tanggal_label' => $this->formatHariTanggal(
                    $item['tanggal']
                ),

                'nama_hari' => self::HARI[$tanggalBerjalan->dayOfWeek],

                'is_hari_kerja' => $item['is_hari_kerja'],

                'dihitung_kuota' => $dihitung,

                'keterangan' => $dihitung
                    ? 'Diajukan'
                    : 'Tidak dihitung',
            ];

            $tanggalBerjalan = $tanggalBerjalan->addDay();
        }

        if (
            count($tanggalDihitung)
            !== $pengajuan['jumlah_hari_diajukan']
        ) {
            throw new RuntimeException(
                'Jumlah detail yang dihitung tidak sesuai dengan pengajuan.'
            );
        }

        return [
            'daftar' => $daftar,

            'tanggal_dihitung' => $tanggalDihitung,

            'tanggal_dikecualikan' => $tanggalDikecualikan,

            'jumlah_dihitung' => count($tanggalDihitung),

            'jumlah_dikecualikan' => count($tanggalDikecualikan),

            'jumlah_hari_kalender' => count($daftar),
        ];
    }

    private function validasiPersetujuan(
        array $persetujuan,
        array $pengajuan,
        array $tanggalDihitung
    ): void {
        $hierarki = match ($pengajuan['role_pemohon']) {
            'pegawai' => [
                'atasan',
                'kepala_bagian',
                'direktur',
            ],

            'atasan' => [
                'kepala_bagian',
                'direktur',
            ],

            'kepala_bagian' => [
                'direktur',
            ],

            default => throw new RuntimeException(
                'Role pemohon tidak memiliki hierarki persetujuan.'
            ),
        };

        if (
            !array_is_list($persetujuan)
            || count($persetujuan) !== count($hierarki)
        ) {
            throw new RuntimeException(
                'Jumlah snapshot persetujuan tidak sesuai dengan hierarki.'
            );
        }

        $approverIds = [];

        foreach ($persetujuan as $index => $item) {
            if (!is_array($item)) {
                throw new RuntimeException(
                    'Item snapshot persetujuan tidak valid.'
                );
            }

            $this->wajibField(
                $item,
                [
                    'persetujuan_cuti_id',
                    'pengajuan_cuti_id',
                    'approver_id',
                    'role_approver',
                    'urutan',
                    'status',
                    'jumlah_hari_diterima',
                    'jumlah_hari_disetujui',
                    'jumlah_hari_ditolak',
                    'tanggal_diterima',
                    'tanggal_disetujui',
                    'tanggal_ditolak',
                    'catatan',
                    'diterima_pada',
                    'diproses_pada',
                ],
                'persetujuan'
            );

            $this->idValid(
                $item['persetujuan_cuti_id'],
                'persetujuan'
            );

            $this->idValid(
                $item['approver_id'],
                'approver'
            );

            if (
                $item['pengajuan_cuti_id']
                !== $pengajuan['pengajuan_cuti_id']
                || $item['urutan'] !== $index + 1
                || $item['role_approver'] !== $hierarki[$index]
                || $item['approver_id'] === $pengajuan['pegawai_id']
                || in_array(
                    $item['approver_id'],
                    $approverIds,
                    true
                )
                || $item['jumlah_hari_disetujui'] !== 0
                || $item['jumlah_hari_ditolak'] !== 0
                || $item['tanggal_disetujui'] !== null
                || $item['tanggal_ditolak'] !== null
                || $item['catatan'] !== null
                || $item['diproses_pada'] !== null
            ) {
                throw new RuntimeException(
                    'Snapshot persetujuan awal tidak konsisten.'
                );
            }

            $approverIds[] = $item['approver_id'];

            if ($index === 0) {
                if (
                    $item['status'] !== 'pending'
                    || $item['approver_id']
                    !== $pengajuan['current_approver_id']
                    || $item['jumlah_hari_diterima']
                    !== count($tanggalDihitung)
                    || $item['tanggal_diterima']
                    !== $tanggalDihitung
                    || !is_string($item['diterima_pada'])
                    || trim($item['diterima_pada']) === ''
                ) {
                    throw new RuntimeException(
                        'Snapshot persetujuan pertama tidak valid.'
                    );
                }
            } else {
                if (
                    $item['status'] !== 'waiting'
                    || $item['jumlah_hari_diterima'] !== 0
                    || $item['tanggal_diterima'] !== null
                    || $item['diterima_pada'] !== null
                ) {
                    throw new RuntimeException(
                        'Snapshot persetujuan berikutnya tidak valid.'
                    );
                }
            }
        }
    }

    private function tanggalValid(
        mixed $tanggal
    ): CarbonImmutable {
        if (
            !is_string($tanggal)
            || !preg_match(
                '/\A(\d{4})-(\d{2})-(\d{2})\z/',
                $tanggal,
                $matches
            )
            || !checkdate(
                (int) $matches[2],
                (int) $matches[3],
                (int) $matches[1]
            )
        ) {
            throw new RuntimeException(
                'Tanggal snapshot surat tidak valid.'
            );
        }

        return CarbonImmutable::create(
            (int) $matches[1],
            (int) $matches[2],
            (int) $matches[3],
            0,
            0,
            0,
            self::TIMEZONE
        );
    }

    private function wajibField(
        array $data,
        array $fields,
        string $nama
    ): void {
        $kurang = array_diff(
            $fields,
            array_keys($data)
        );

        if ($kurang !== []) {
            throw new RuntimeException(
                "Snapshot {$nama} tidak lengkap: "
                    . implode(', ', $kurang)
                    . '.'
            );
        }
    }

    private function idValid(
        mixed $nilai,
        string $nama
    ): void {
        if (
            !is_int($nilai)
            || $nilai <= 0
        ) {
            throw new RuntimeException(
                "Identitas {$nama} tidak valid."
            );
        }
    }

    private function teksWajib(
        mixed $nilai,
        string $nama
    ): string {
        if (
            !is_string($nilai)
            || trim($nilai) === ''
            || strlen($nilai) > 65535
            || !mb_check_encoding($nilai, 'UTF-8')
            || preg_match(
                '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',
                $nilai
            )
        ) {
            throw new RuntimeException(
                "Teks {$nama} tidak valid."
            );
        }

        return $nilai;
    }

    private function teksOpsional(
        mixed $nilai,
        string $nama
    ): ?string {
        if ($nilai === null) {
            return null;
        }

        if (
            is_string($nilai)
            && trim($nilai) === ''
        ) {
            return null;
        }

        return $this->teksWajib(
            $nilai,
            $nama
        );
    }
}