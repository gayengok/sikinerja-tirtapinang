<?php

namespace Database\Seeders;

use App\Models\AturanPembatasanCuti;
use App\Models\JenisCuti;
use App\Models\KategoriCuti;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisCutiSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(KategoriCutiSeeder::class);

        DB::transaction(function () {
            $kategori = KategoriCuti::pluck('id', 'kode');

            $defaults = [
                'deskripsi' => null,
                'kuota_hari' => null,
                'periode_kuota' => 'tanpa_batas',
                'minimal_hari_pengajuan' => 3,
                'maksimal_hari_pengajuan' => null,
                'boleh_hari_h' => false,
                'metode_hitung_hari' => 'hari_kerja',
                'minimal_masa_kerja_bulan' => 0,
                'bisa_akumulasi' => false,
                'tambahan_akumulasi_hari' => 0,
                'maksimal_tahun_akumulasi' => 0,
                'tahun_awal_siklus' => null,
                'wajib_lampiran' => false,
                'is_active' => false,
            ];

            $kebijakanUmum = [
                'khusus_pegawai_tetap' => true,
                'minimal_durasi_hari' => 1,
                'satuan_batas_pengajuan' => 'hari_kerja',
                'boleh_pengajuan_mundur' => false,
                'boleh_bertahap' => true,
                'wajib_serah_terima' => true,
                'wajib_lapor_kembali' => false,
                'wajib_persetujuan_direktur' => true,
                'tembusan_kepegawaian' => true,
                'maksimal_frekuensi' => null,
                'periode_frekuensi' => null,
                'satuan_durasi' => 'hari',
            ];

            $simpan = function (
                string $kategoriKode,
                string $kode,
                string $nama,
                string $pasal,
                array $atribut = [],
                array $kebijakan = []
            ) use ($kategori, $defaults, $kebijakanUmum): JenisCuti {
                return JenisCuti::updateOrCreate(
                    ['kode' => $kode],
                    array_replace($defaults, $atribut, [
                        'kategori_cuti_id' => $kategori->get($kategoriKode),
                        'nama' => $nama,
                        'dasar_peraturan' => $pasal,
                        'kebijakan' => array_replace(
                            $kebijakanUmum,
                            $kebijakan
                        ),
                    ])
                );
            };

            $tahunan = $simpan(
                'CT',
                'CT-PDAM',
                'Cuti Tahunan',
                'Pasal 40',
                [
                    'deskripsi' => 'Hak cuti tahunan pegawai tetap.',
                    'kuota_hari' => 12,
                    'periode_kuota' => 'tahunan',
                    'minimal_hari_pengajuan' => 3,
                    'maksimal_hari_pengajuan' => 24,
                    'minimal_masa_kerja_bulan' => 12,
                    'bisa_akumulasi' => true,
                    'tambahan_akumulasi_hari' => 6,
                    'maksimal_tahun_akumulasi' => 2,
                    'tahun_awal_siklus' => 2026,
                ],
                [
                    'maksimal_penundaan_bulan' => 2,
                    'boleh_pengajuan_terlambat' => true,
                    'reset_akumulasi_setelah_penggunaan' => true,
                    'akumulasi_tahun_terakhir_setelah_reset' => true,
                ]
            );

            $haji = $simpan(
                'CI',
                'CH-PDAM',
                'Cuti Haji',
                'Pasal 41 dan Pasal 45 ayat (12)',
                [
                    'kuota_hari' => 45,
                    'periode_kuota' => 'seumur_kerja',
                    'minimal_hari_pengajuan' => 7,
                    'maksimal_hari_pengajuan' => 45,
                    'metode_hitung_hari' => 'hari_kalender',
                ],
                [
                    'maksimal_frekuensi' => 1,
                    'periode_frekuensi' => 'seumur_kerja',
                    'kelompok_frekuensi' => 'haji',
                    'boleh_bertahap' => false,
                ]
            );

            $umroh = $simpan(
                'CI',
                'CU-PDAM',
                'Cuti Umroh',
                'Pasal 41 dan Pasal 45 ayat (12)',
                [
                    'kuota_hari' => 15,
                    'periode_kuota' => 'seumur_kerja',
                    'minimal_hari_pengajuan' => 7,
                    'maksimal_hari_pengajuan' => 15,
                    'metode_hitung_hari' => 'hari_kalender',
                ],
                [
                    'maksimal_frekuensi' => 1,
                    'periode_frekuensi' => 'seumur_kerja',
                    'kelompok_frekuensi' => 'umroh',
                    'boleh_bertahap' => false,
                ]
            );

            $ibadahLain = $simpan(
                'CI',
                'CIL-PDAM',
                'Cuti Melaksanakan Ibadah Lainnya',
                'Pasal 41',
                [
                    'kuota_hari' => 45,
                    'periode_kuota' => 'per_kejadian',
                    'minimal_hari_pengajuan' => 7,
                    'maksimal_hari_pengajuan' => 45,
                    'metode_hitung_hari' => 'hari_kalender',
                ],
                [
                    'boleh_bertahap' => false,
                ]
            );

            foreach ([$haji, $umroh, $ibadahLain] as $ibadah) {
                AturanPembatasanCuti::updateOrCreate(
                    [
                        'jenis_cuti_pemicu_id' => $ibadah->id,
                        'jenis_cuti_target_id' => $tahunan->id,
                        'periode' => 'tahun_berjalan',
                        'tindakan' => 'hilangkan_hak',
                    ],
                    [
                        'is_active' => false,
                    ]
                );
            }

            $simpan(
                'CS',
                'CS-PDAM',
                'Cuti Sakit',
                'Pasal 42',
                [
                    'minimal_hari_pengajuan' => 0,
                    'boleh_hari_h' => true,
                    'wajib_lampiran' => true,
                    'metode_hitung_hari' => 'hari_kalender',
                ],
                [
                    'boleh_pengajuan_mundur' => true,
                    'boleh_mendesak' => true,
                    'wajib_surat_dokter' => true,
                    'wajib_serah_terima' => false,
                    'batas_evaluasi_hari' => 14,
                    'maksimal_durasi_bulan' => 12,
                ]
            );

            $simpan(
                'CS',
                'CSB-PDAM',
                'Cuti Sakit Berkepanjangan',
                'Pasal 42',
                [
                    'minimal_hari_pengajuan' => 0,
                    'boleh_hari_h' => true,
                    'wajib_lampiran' => true,
                    'metode_hitung_hari' => 'hari_kalender',
                ],
                [
                    'satuan_durasi' => 'bulan',
                    'maksimal_durasi_bulan' => 6,
                    'minimal_riwayat_sakit_bulan' => 12,
                    'wajib_dokter_perusahaan' => true,
                    'wajib_serah_terima' => false,
                    'perlu_verifikasi_manual' => true,
                ]
            );

            $simpan(
                'CS',
                'CSKK-PDAM',
                'Cuti Sakit Akibat Kecelakaan Kerja',
                'Pasal 42',
                [
                    'minimal_hari_pengajuan' => 0,
                    'boleh_hari_h' => true,
                    'wajib_lampiran' => true,
                    'metode_hitung_hari' => 'hari_kalender',
                ],
                [
                    'boleh_pengajuan_mundur' => true,
                    'boleh_mendesak' => true,
                    'wajib_surat_dokter' => true,
                    'wajib_serah_terima' => false,
                    'sampai_sembuh' => true,
                    'perlu_verifikasi_manual' => true,
                ]
            );

            $alasanPenting = [
                ['CAP-01', 'Cuti Pernikahan Pegawai', 5, false],
                ['CAP-02', 'Cuti Pernikahan Anak', 2, false],
                ['CAP-03', 'Cuti Khitanan Anak', 2, false],
                ['CAP-04', 'Cuti Pembaptisan Anak', 2, false],
                ['CAP-05', 'Cuti Istri Melahirkan atau Keguguran', 3, true],
                ['CAP-06', 'Cuti Kedukaan Suami, Istri, Orang Tua, Mertua, Anak atau Menantu', 3, true],
                ['CAP-07', 'Cuti Kedukaan Anggota Keluarga Serumah', 3, true],
                ['CAP-08', 'Cuti Kedukaan Saudara Kandung, Ipar, Tiri atau Angkat', 3, true],
            ];

            foreach ($alasanPenting as [$kode, $nama, $hari, $mendesak]) {
                $simpan(
                    'CAP',
                    $kode,
                    $nama,
                    'Pasal 43',
                    [
                        'kuota_hari' => $hari,
                        'periode_kuota' => 'per_kejadian',
                        'minimal_hari_pengajuan' => $mendesak ? 0 : 6,
                        'maksimal_hari_pengajuan' => $hari,
                        'boleh_hari_h' => $mendesak,
                    ],
                    [
                        'boleh_mendesak' => $mendesak,
                        'boleh_pengajuan_mundur' => $mendesak,
                        'administrasi_setelah_kembali' => $mendesak,
                        'wajib_serah_terima' => !$mendesak,
                        'boleh_bertahap' => false,
                    ]
                );
            }

            $simpan(
                'CB',
                'CB-PDAM',
                'Cuti Melahirkan',
                'Pasal 44',
                [
                    'metode_hitung_hari' => 'hari_kalender',
                    'wajib_lampiran' => true,
                ],
                [
                    'satuan_durasi' => 'bulan',
                    'bulan_sebelum_melahirkan' => 1,
                    'bulan_setelah_melahirkan' => 2,
                    'maksimal_urutan_anak' => 2,
                    'khusus_pegawai_perempuan' => true,
                    'boleh_bertahap' => false,
                    'perlu_verifikasi_manual' => true,
                    'perlu_verifikasi_hukum' => true,
                ]
            );

            $simpan(
                'CB',
                'CK-PDAM',
                'Cuti Keguguran',
                'Pasal 44',
                [
                    'minimal_hari_pengajuan' => 0,
                    'boleh_hari_h' => true,
                    'metode_hitung_hari' => 'hari_kalender',
                    'wajib_lampiran' => true,
                ],
                [
                    'satuan_durasi' => 'bulan',
                    'durasi_bulan' => 1.5,
                    'durasi_sesuai_surat_medis' => true,
                    'khusus_pegawai_perempuan' => true,
                    'boleh_mendesak' => true,
                    'boleh_pengajuan_mundur' => true,
                    'wajib_serah_terima' => false,
                    'perlu_verifikasi_manual' => true,
                ]
            );

            $simpan(
                'CLTP',
                'CLTP-PDAM',
                'Cuti di Luar Tanggungan Perusahaan',
                'Pasal 45',
                [
                    'minimal_hari_pengajuan' => 6,
                    'minimal_masa_kerja_bulan' => 120,
                    'metode_hitung_hari' => 'hari_kalender',
                ],
                [
                    'satuan_durasi' => 'bulan',
                    'minimal_durasi_bulan' => 2,
                    'maksimal_durasi_bulan' => 12,
                    'maksimal_frekuensi' => 1,
                    'periode_frekuensi' => 'siklus_masa_kerja',
                    'panjang_siklus_masa_kerja_bulan' => 120,
                    'boleh_bertahap' => false,
                    'bukan_hak_otomatis' => true,
                    'dibebaskan_dari_jabatan' => true,
                    'wajib_lapor_kembali' => true,
                ]
            );

            $ibadahBerulang = [
                ['CLTP-HAJI', 'Cuti Haji Kedua dan Seterusnya', 45, 'haji'],
                ['CLTP-UMROH', 'Cuti Umroh Kedua dan Seterusnya', 15, 'umroh'],
            ];

            foreach ($ibadahBerulang as [$kode, $nama, $hari, $kelompok]) {
                $simpan(
                    'CLTP',
                    $kode,
                    $nama,
                    'Pasal 45 ayat (12)',
                    [
                        'kuota_hari' => $hari,
                        'periode_kuota' => 'per_kejadian',
                        'minimal_hari_pengajuan' => 7,
                        'maksimal_hari_pengajuan' => $hari,
                        'metode_hitung_hari' => 'hari_kalender',
                    ],
                    [
                        'kelompok_frekuensi' => $kelompok,
                        'minimal_riwayat_pengambilan' => 1,
                        'boleh_bertahap' => false,
                        'bukan_hak_otomatis' => true,
                        'dibebaskan_dari_jabatan' => false,
                        'wajib_lapor_kembali' => true,
                        'perlu_verifikasi_manual' => true,
                    ]
                );
            }

            $simpan(
                'CLTP',
                'CLTP-BERSALIN',
                'Cuti Melahirkan Anak Ketiga dan Seterusnya',
                'Pasal 44 dan Pasal 45',
                [
                    'metode_hitung_hari' => 'hari_kalender',
                    'wajib_lampiran' => true,
                ],
                [
                    'khusus_pegawai_perempuan' => true,
                    'minimal_urutan_anak' => 3,
                    'satuan_durasi' => 'bulan',
                    'bukan_hak_otomatis' => true,
                    'wajib_lapor_kembali' => true,
                    'perlu_verifikasi_manual' => true,
                    'perlu_verifikasi_hukum' => true,
                ]
            );
        });
    }
}