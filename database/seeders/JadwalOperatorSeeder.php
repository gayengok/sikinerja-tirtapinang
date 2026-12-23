<?php

namespace Database\Seeders;

use App\Models\JadwalOperator;
use App\Models\Pegawai;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class JadwalOperatorSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->warn('Seeder jadwal operator tidak dijalankan pada environment production.');

            return;
        }

        $atasan = User::where('email', 'atasan.produksi@sikinerja.test')
            ->first()?->pegawai;

        if (! $atasan) {
            $this->command->warn('Atasan produksi belum tersedia. Jalankan UserSeeder dan PegawaiSeeder terlebih dahulu.');

            return;
        }

        $operatorEmails = [
            'pegawai.deni@sikinerja.test',
            'pegawai.eka@sikinerja.test',
        ];

        $operators = User::whereIn('email', $operatorEmails)
            ->get()
            ->map(fn (User $user) => $user->pegawai)
            ->filter();

        if ($operators->isEmpty()) {
            $this->command->warn('Operator demo belum tersedia. Jalankan PegawaiSeeder terlebih dahulu.');

            return;
        }

        foreach ($operators as $index => $operator) {
            $operator->update([
                'jenis_pegawai' => 'operator',
                'shift_operator' => ($index % 3) + 1,
                'atasan_id' => $atasan->id,
                'lokasi_ipa_diizinkan' => $index === 0
                    ? ['bacang', 'pedindang']
                    : ['pedindang'],
            ]);
        }

        $current = Carbon::now()->startOfMonth();

        foreach ([0, 1] as $monthOffset) {
            $period = $current->copy()->addMonths($monthOffset);

            foreach ($operators as $index => $operator) {
                $location = $index === 0 ? 'bacang' : 'pedindang';
                $status = $monthOffset === 0 ? 'published' : 'draft';

                $schedule = JadwalOperator::updateOrCreate(
                    [
                        'atasan_id' => $atasan->id,
                        'pegawai_id' => $operator->id,
                        'lokasi_ipa' => $location,
                        'bulan' => $period->month,
                        'tahun' => $period->year,
                    ],
                    [
                        'status' => $status,
                        'jam_lembur' => $monthOffset === 0 ? 4 : 0,
                        'published_at' => $status === 'published' ? now() : null,
                    ]
                );

                $schedule->details()->delete();

                for ($day = 1; $day <= $period->daysInMonth; $day++) {
                    $date = $period->copy()->day($day);
                    $isClosingDay = $day === $period->daysInMonth;

                    if ($isClosingDay && $index === 0) {
                        $code = 'I';
                        $secondCode = 'II';
                    } elseif ($date->isWeekend()) {
                        $code = 'L';
                        $secondCode = null;
                    } else {
                        $code = ['I', 'II', 'III'][($day + $index) % 3];
                        $secondCode = null;
                    }

                    $schedule->details()->create([
                        'tanggal' => $date->toDateString(),
                        'kode_shift' => $code,
                        'shift_ke' => 1,
                        'keterangan' => $code === 'L' ? 'Libur mingguan' : null,
                    ]);

                    if ($secondCode) {
                        $schedule->details()->create([
                            'tanggal' => $date->toDateString(),
                            'kode_shift' => $secondCode,
                            'shift_ke' => 2,
                            'keterangan' => 'Shift tutup buku',
                        ]);
                    }
                }
            }
        }

        $this->command->info('Data sementara jadwal operator berhasil dibuat untuk bulan berjalan dan bulan berikutnya.');
    }
}
