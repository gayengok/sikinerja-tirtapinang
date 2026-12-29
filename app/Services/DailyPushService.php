<?php
namespace App\Services;

use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Models\WebPushDelivery;
use App\Services\Cuti\PresensiCutiService;
use App\Support\HariLibur;
use Carbon\Carbon;

class DailyPushService
{
    public function __construct(private WebPushService $push, private NotificationPolicy $policy) {}

    private function work(Pegawai $p, Carbon $date): array
    {
        $day = $date->toDateString();
        if (app(PresensiCutiService::class)->tanggalDisetujui($p->id,$day,$day)) return ['leave','Cuti',[]];
        if ($p->jenis_pegawai === 'operator') {
            [$codes,$off] = app(JadwalShiftOperatorService::class)->jadwalKalender($p,$date,$date)->get($day,[[],false]);
            if (!$codes) return [$off?'holiday':'unknown','Libur shift',[]];
        } else {
            $holiday = HariLibur::detail($day);
            if ($holiday) return ['holiday',$holiday['keterangan'] ?? 'Hari libur',[]];
            $codes = ['hadir'];
        }
        $schedules = [];
        foreach ($codes as $code) {
            $schedule = MasterJamKerja::untukPegawaiPadaTanggal($p,$date,$code);
            if ($schedule) $schedules[$code] = $schedule;
        }
        return [$schedules?'work':'unknown','',$schedules];
    }

    public function generate(Carbon $now): void
    {
        $now = $now->copy()->timezone('Asia/Jakarta');
        $clock = $now->format('H:i');
        $day = $now->toDateString();
        $due = fn ($kind) => in_array($clock,$this->policy->times($kind),true);
        $daily = $due('motivation') || $due('leave_daily') || $due('holiday') || $due('birthday') || $due('report');
        if ($daily) {
            User::query()->whereIn('role',['pegawai','atasan','kepala_bagian','direktur'])
                ->where('web_push_enabled',true)->whereIn('id',WebPushSubscription::query()->select('user_id'))
                ->whereHas('pegawai',fn($q)=>$q->where('status','aktif'))->with('pegawai')->chunkById(100,function($users) use($now,$clock,$day,$due) {
                    foreach ($users as $user) {
                        $p=$user->pegawai;
                        $home=route($user->role.'.dashboard',[],false);
                        [$state,$reason] = $this->work($p,$now->copy()->startOfDay());
                        $send = function($kind,$event,$title,$body,$url=null) use($user,$now,$day,$home) {
                            $this->push->enqueue($user,$kind.':'.$day.':'.$event,$kind,$day,$title,$body,$url??$home,$now->copy()->addHours(3));
                        };
                        if ($due('birthday') && $p->tanggal_lahir?->format('m-d')===$now->format('m-d')) {
                            $send('birthday','today','Selamat ulang tahun!',$p->nama.', semoga selalu sehat, bahagia, dan sukses dalam setiap langkah.');
                        }
                        if ($state==='leave') {
                            if ($due('leave_daily')) $send('leave_daily','today','Selamat menikmati cuti',$p->nama.', '.$this->policy->message('leave_daily',['Nikmati waktu istirahat hari ini, semoga kembali dengan energi baru.','Selamat menjalani hari cuti. Luangkan waktu untuk diri dan keluarga.']));
                        } elseif ($state==='work') {
                            if ($due('motivation')) {
                                $period=$now->hour<11?'pagi':($now->hour<15?'siang':'sore');
                                $defaults=match($period){
                                    'pagi'=>['Awali hari dengan senyum dan semangat baru!','Hari baru, kesempatan baru. Yuk berikan yang terbaik.'],
                                    'siang'=>['Sudah sejauh ini, lanjutkan dengan semangat! Jangan lupa istirahat.','Tetap fokus dan jaga kesehatan di tengah kesibukan.'],
                                    default=>['Terima kasih atas kerja keras hari ini.','Setiap usaha hari ini berarti. Tetap semangat sampai selesai.'],
                                };
                                $send('motivation',$clock,'Selamat '.$period,$p->nama.', '.$this->policy->message('motivation',$defaults));
                            }
                            if ($due('report') && in_array($user->role,['pegawai','atasan','kepala_bagian'],true)
                                && !\App\Http\Middleware\ModuleMaintenance::moduleFor($user->role.'.laporan-harian.create')
                                && $p->absensis()->whereDate('tanggal',$day)->whereNotNull('jam_masuk')->exists()
                                && !$p->laporanHarians()->whereDate('tanggal',$day)->whereIn('status',['diajukan','disetujui','diverifikasi'])->exists()) {
                                $send('report','reminder','Pengingat laporan harian','Jangan lupa lengkapi dan ajukan laporan kegiatan hari ini.',route($user->role.'.laporan-harian.create',[],false));
                            }
                        }
                        if ($due('holiday')) {
                            $times=$this->policy->times('holiday');
                            if ($clock===($times[0]??null)) {
                                if ($state==='holiday') $send('holiday','today','Selamat berlibur','Hari ini '.$reason.'. Nikmati waktu istirahat.');
                                if ($state==='work' && in_array($this->work($p,$now->copy()->subDay()->startOfDay())[0],['holiday','leave'],true)) $send('holiday','return','Selamat kembali bekerja','Semoga hari pertama kembali bekerja penuh energi dan semangat baru.');
                            }
                            if ($clock===($times[1]??null)) {
                                [$tomorrow,$label]=$this->work($p,$now->copy()->addDay()->startOfDay());
                                if ($tomorrow==='holiday') $send('holiday','tomorrow','Besok libur','Besok '.$label.'. Selamat merencanakan waktu istirahat!');
                            }
                        }
                    }
                });
        }

        // One or more encouragements at 2h, 4h and 6h after overtime was opened.
        Absensi::query()->whereNotNull('lembur_dibuka_timestamp')->whereNull('lembur_selesai_timestamp')
            ->whereNull('jam_pulang')->where('lembur_batas_timestamp','>=',$now->timestamp)
            ->with('pegawai.user')->chunkById(100,function($records) use($now) {
                foreach($records as $record) {
                    $user=$record->pegawai?->user;
                    if (!$user || !WebPushService::personalAttendanceEligible($user) || !$record->lemburAktifPada($now)) continue;
                    foreach([2,4,6] as $hours) {
                        $due=Carbon::createFromTimestamp($record->lembur_dibuka_timestamp,'Asia/Jakarta')->addHours($hours);
                        if ($now->lt($due)||$now->gte($due->copy()->addMinute())) continue;
                        $this->push->enqueue($user,"overtime:{$record->id}:{$hours}",'overtime',$record->tanggal->toDateString(),
                            'Tetap semangat lembur',$this->policy->message('overtime',['Terima kasih atas dedikasi hari ini. Jangan lupa istirahat sejenak.','Semangat menyelesaikan tugas. Utamakan kesehatan dan keselamatan.']),
                            route(WebPushService::attendanceRoute($user).'.index',[],false),$now->copy()->addMinutes(15),$record->id);
                    }
                }
            });

        if ($now->minute % 5 === 0) $this->missing($now);
    }

    public function missingStillNeeded(User $reviewer, WebPushDelivery $delivery): bool
    {
        if (! $delivery->work_date) return false;
        parse_str((string) parse_url($delivery->url, PHP_URL_QUERY), $params);
        $id = filter_var($params['pegawai_id'] ?? null, FILTER_VALIDATE_INT);
        if (! $id) return false; // Legacy notification without a reliable recipient scope.
        $employee = Pegawai::whereKey($id)->where('status', 'aktif')->with('atasan.user')->first();
        if (! $employee || app(TeamAttendancePushService::class)->reviewerFor($employee)?->id !== $reviewer->id) return false;
        $date = Carbon::parse($delivery->work_date->toDateString(), 'Asia/Jakarta')->startOfDay();
        [$state, , $schedules] = $this->work($employee, $date);
        if ($state !== 'work' || count($schedules) !== 1) return false;
        $code = array_key_first($schedules);
        $window = app(AttendancePushReminderService::class)->window($schedules[$code], $date, 'masuk', $code);
        if (! $window || now('Asia/Jakarta')->lte($window[1])) return false;
        $record = $employee->absensis()->whereDate('tanggal', $date->toDateString())->first();
        return ! filled($record?->jam_masuk) && ! in_array($record?->status, ['cuti', 'izin', 'sakit'], true);
    }

    private function missing(Carbon $now): void
    {
        Pegawai::query()->where('status','aktif')->whereHas('user',fn($q)=>$q->whereIn('role',['pegawai','atasan','kepala_bagian']))
            ->with('atasan.user','user')->chunkById(100,function($employees) use($now) {
                $team=app(TeamAttendancePushService::class);
                $reminders=app(AttendancePushReminderService::class);
                foreach($employees as $p) {
                    $reviewer=$team->reviewerFor($p);
                    if (!$reviewer || !$reviewer->web_push_enabled) continue;
                    foreach([$now->copy()->startOfDay(),$now->copy()->subDay()->startOfDay()] as $date) {
                        [$state,,$schedules]=$this->work($p,$date);
                        if ($state!=='work') continue;
                        // Absensi has one work-date record; do not infer missing individual punches on double shift.
                        if (count($schedules)!==1) continue;
                        $code=array_key_first($schedules);
                        $window=$reminders->window($schedules[$code],$date,'masuk',$code);
                        if (!$window) continue;
                        $closed=$window[1];
                        if ($now->lte($closed)||$now->gte($closed->copy()->addMinutes(6))) continue;
                        $day=$date->toDateString();
                        $record=$p->absensis()->whereDate('tanggal',$day)->first();
                        if ($record?->jam_masuk||in_array($record?->status,['cuti','izin','sakit'],true)) continue;
                        $this->push->enqueue($reviewer,"missing:{$p->id}:{$day}",'team_missing',$day,'Bawahan belum absen',
                            $p->nama.' belum melakukan presensi masuk tanggal '.$date->format('d/m/Y').'. Batas presensi telah lewat.',
                            route($reviewer->role.'.absensi.index',['tahun'=>$date->year,'bulan'=>$date->month,'tanggal'=>$date->day,'pegawai_id'=>$p->id],false),$now->copy()->addMinutes(30));
                    }
                }
            });
    }
}
