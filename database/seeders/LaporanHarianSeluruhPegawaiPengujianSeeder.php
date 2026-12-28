<?php

namespace Database\Seeders;

use App\Models\LaporanHarian;
use App\Models\MasterKpi;
use App\Models\MasterTemplateLaporan;
use App\Models\Pegawai;
use App\Models\PeriodePenilaian;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class LaporanHarianSeluruhPegawaiPengujianSeeder extends Seeder
{
    private const CATATAN_UJI = 'Data uji seeder laporan kinerja.';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'Seeder laporan kinerja hanya boleh dijalankan pada lingkungan local atau testing.'
            );
        }

        $tanggal = now()->toDateString();
        if (HariLibur::detail($tanggal)) {
            throw new RuntimeException(
                'Seeder laporan kinerja dijalankan pada hari kerja. Tanggal hari ini merupakan hari libur.'
            );
        }

        $hasil = DB::transaction(function () use ($tanggal): array {
            $periode = $this->periodeUntukTanggal($tanggal);
            $jumlah = [
                'template_baru' => 0,
                'laporan_dibuat' => 0,
                'laporan_diperbarui' => 0,
                'laporan_ada' => 0,
                'tanpa_atasan' => 0,
                'direktur' => 0,
                'tanpa_jabatan' => 0,
            ];

            $pegawais = Pegawai::query()
                ->where('status', 'aktif')
                ->whereHas('user', fn ($query) => $query->whereIn('role', [
                    'pegawai',
                    'atasan',
                    'kepala_bagian',
                    'direktur',
                ]))
                ->with(['user', 'jabatan.divisi', 'atasan.user'])
                ->orderBy('id')
                ->get();

            foreach ($pegawais as $pegawai) {
                if (! $pegawai->jabatan || ! $pegawai->jabatan->divisi_id) {
                    $jumlah['tanpa_jabatan']++;
                    continue;
                }

                $templatesBaru = $this->seedTemplates($pegawai);
                $jumlah['template_baru'] += $templatesBaru;

                if ($pegawai->user->role === 'direktur') {
                    $jumlah['direktur']++;
                    continue;
                }

                $rolePenyetuju = match ($pegawai->user->role) {
                    'pegawai' => 'atasan',
                    'atasan' => 'kepala_bagian',
                    'kepala_bagian' => 'direktur',
                    default => null,
                };
                $atasanAktif = $pegawai->atasan
                    && $pegawai->atasan->status === 'aktif'
                    && $pegawai->atasan->user?->role === $rolePenyetuju;

                if (! $atasanAktif) {
                    $jumlah['tanpa_atasan']++;
                    continue;
                }

                $laporan = LaporanHarian::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->whereDate('tanggal', $tanggal)
                    ->first();

                if ($laporan && $laporan->catatan !== self::CATATAN_UJI) {
                    $jumlah['laporan_ada']++;
                    continue;
                }

                if ($laporan && in_array($laporan->status, ['disetujui', 'diverifikasi', 'ditolak'], true)) {
                    $jumlah['laporan_ada']++;
                    continue;
                }

                $templates = $this->templatesFor($pegawai);
                if ($templates->isEmpty()) {
                    throw new RuntimeException(
                        "Template laporan tidak berhasil disiapkan untuk pegawai {$pegawai->nama}."
                    );
                }

                if (! $laporan) {
                    $laporan = LaporanHarian::create([
                        'pegawai_id' => $pegawai->id,
                        'tanggal' => $tanggal,
                        'catatan' => self::CATATAN_UJI,
                        'status' => 'diajukan',
                    ]);
                    $jumlah['laporan_dibuat']++;
                } else {
                    $laporan->update([
                        'status' => 'diajukan',
                        'disetujui_oleh' => null,
                        'disetujui_at' => null,
                    ]);
                    $jumlah['laporan_diperbarui']++;
                }

                foreach ($templates as $template) {
                    $laporan->details()->updateOrCreate(
                        ['master_template_laporan_id' => $template->id],
                        ['nilai' => $this->nilaiUji($template)]
                    );
                }
            }

            $jumlah['nama_periode'] = $periode->nama_periode;

            return $jumlah;
        });

        $this->command?->info('Seeder laporan kinerja pegawai berhasil dijalankan.');
        $this->command?->line("Tanggal laporan: {$tanggal}");
        $this->command?->line('Periode: ' . $hasil['nama_periode']);
        $this->command?->line("Template baru: {$hasil['template_baru']}");
        $this->command?->line("Laporan diajukan: {$hasil['laporan_dibuat']}");
        $this->command?->line("Laporan uji diperbarui: {$hasil['laporan_diperbarui']}");
        $this->command?->line("Dilewati (laporan hari ini sudah ada): {$hasil['laporan_ada']}");
        $this->command?->line("Dilewati (tidak punya atasan langsung): {$hasil['tanpa_atasan']}");
        $this->command?->line("Direktur (template saja, tanpa laporan): {$hasil['direktur']}");
        $this->command?->line("Dilewati (belum punya jabatan/divisi): {$hasil['tanpa_jabatan']}");
        $this->command?->line('Laporan berstatus diajukan dan menunggu persetujuan atasan langsung.');
    }

    private function periodeUntukTanggal(string $tanggal): PeriodePenilaian
    {
        $periode = PeriodePenilaian::query()
            ->aktif()
            ->orderByDesc('tanggal_mulai')
            ->first();

        if ($periode) {
            return $periode;
        }

        $periodeFinal = PeriodePenilaian::query()
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->where('status', 'final')
            ->orderByDesc('tanggal_mulai')
            ->first();

        if ($periodeFinal) {
            throw new RuntimeException(
                'Tanggal laporan berada pada periode final. Seeder tidak akan membuka kembali periode final.'
            );
        }

        $tanggalCarbon = Carbon::parse($tanggal);
        $awalBulan = $tanggalCarbon->toDateString();
        $akhirBulan = $tanggalCarbon->copy()->endOfMonth()->toDateString();
        $namaPeriode = 'Uji Laporan Kinerja ' . $tanggal;
        $periodeUji = PeriodePenilaian::where('nama_periode', $namaPeriode)->first();

        if ($periodeUji && $periodeUji->status !== 'berjalan') {
            throw new RuntimeException(
                'Periode uji laporan sudah tidak berjalan. Seeder tidak akan membukanya kembali.'
            );
        }

        return $periodeUji ?? PeriodePenilaian::create([
            'nama_periode' => $namaPeriode,
            'tanggal_mulai' => $awalBulan,
            'tanggal_selesai' => $akhirBulan,
            'status' => 'berjalan',
        ]);
    }

    private function seedTemplates(Pegawai $pegawai): int
    {
        $jabatan = $pegawai->jabatan;
        $divisiId = $jabatan->divisi_id;
        $kpis = MasterKpi::query()
            ->where('jabatan_id', $jabatan->id)
            ->orderBy('urutan')
            ->get();
        $templatesBaru = 0;

        foreach ($kpis as $kpi) {
            $adaTemplate = MasterTemplateLaporan::query()
                ->where('divisi_id', $divisiId)
                ->where('terhubung_ke_kpi_id', $kpi->id)
                ->where(function ($query) use ($jabatan) {
                    $query->whereNull('jabatan_id')
                        ->orWhere('jabatan_id', $jabatan->id);
                })
                ->exists();

            if ($adaTemplate) {
                continue;
            }

            $namaField = Str::limit('Realisasi KPI: ' . $kpi->indikator, 250, '');
            MasterTemplateLaporan::firstOrCreate(
                [
                    'divisi_id' => $divisiId,
                    'jabatan_id' => $jabatan->id,
                    'nama_field' => $namaField,
                ],
                [
                    'tipe_field' => 'angka',
                    'satuan' => 'nilai',
                    'terhubung_ke_kpi_id' => $kpi->id,
                ]
            );
            $templatesBaru++;
        }

        if ($kpis->isEmpty()) {
            $hasUsableTemplate = $this->templatesFor($pegawai)
                ->contains(fn (MasterTemplateLaporan $template) => ! $template->terhubung_ke_kpi_id);

            if (! $hasUsableTemplate) {
                foreach ([
                    [
                        'nama_field' => 'Ringkasan pekerjaan harian',
                        'tipe_field' => 'teks',
                        'satuan' => null,
                    ],
                    [
                        'nama_field' => 'Jumlah hasil kerja',
                        'tipe_field' => 'angka',
                        'satuan' => 'hasil',
                    ],
                ] as $field) {
                    MasterTemplateLaporan::firstOrCreate(
                        [
                            'divisi_id' => $divisiId,
                            'jabatan_id' => $jabatan->id,
                            'nama_field' => $field['nama_field'],
                        ],
                        [
                            'tipe_field' => $field['tipe_field'],
                            'satuan' => $field['satuan'],
                            'terhubung_ke_kpi_id' => null,
                        ]
                    );
                    $templatesBaru++;
                }
            }
        }

        return $templatesBaru;
    }

    private function templatesFor(Pegawai $pegawai)
    {
        return MasterTemplateLaporan::query()
            ->with(['masterKpi', 'options'])
            ->where('divisi_id', $pegawai->jabatan->divisi_id)
            ->where(function ($query) use ($pegawai) {
                $query->whereNull('jabatan_id')
                    ->orWhere('jabatan_id', $pegawai->jabatan_id);
            })
            ->orderBy('id')
            ->get();
    }

    private function nilaiUji(MasterTemplateLaporan $template): ?string
    {
        if ($template->tipe_field === 'dropdown') {
            return $template->options->first()?->label;
        }

        if ($template->tipe_field === 'angka') {
            return (string) ($template->masterKpi?->target_default ?? 1);
        }

        return 'Contoh kegiatan untuk pengujian laporan.';
    }
}
