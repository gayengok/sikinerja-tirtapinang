<?php
namespace App\Services;

use App\Models\User;
use App\Models\MasterJamKerja;
use App\Models\WebPushSubscription;
use App\Services\Cuti\PresensiCutiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AdditionalPushReminderService
{
    public function generate(Carbon $now, bool $weatherOnly = false): void
    {
        $now = $now->copy()->timezone('Asia/Jakarta');
        $clock = $now->format('H:i');
        $weatherPolicy = app(NotificationPolicy::class);
        $weatherSlot = in_array($clock,$weatherPolicy->times('weather'),true) ? ($now->hour<11?'pagi':($now->hour<15?'siang':'sore')) : null;
        $checkWeather = $weatherOnly && ($weatherSlot || ((int)$now->minute % 5 === 0 && $now->hour >= 6 && $now->hour < 19));
        if ($weatherOnly && ! $checkWeather) return;
        User::query()->where('web_push_enabled', true)
            ->whereIn('role', ['pegawai','atasan','kepala_bagian'])
            ->whereIn('id', WebPushSubscription::query()->select('user_id'))
            ->whereHas('pegawai', fn($q) => $q->where('status','aktif'))
            ->with('pegawai')->chunkById(100, function($users) use ($now,$clock,$weatherSlot,$checkWeather,$weatherOnly) {
                foreach ($users as $user) {
                    $p = $user->pegawai;
                    $url = route(WebPushService::attendanceRoute($user).'.index', [], false);
                    $push = app(WebPushService::class);
                    $day = $now->toDateString();
                    $gps=Cache::get('weather-location:'.$user->id);
                    if ($checkWeather && ($gps || $p->lokasi_kantor) && app(NotificationPolicy::class)->allows($user,'weather')) {
                        $office = $p->lokasi_kantor;
                        $card = app(WeatherService::class)->card($office, 'Selamat '.($weatherSlot ?? 'siang'),$gps);
                        if ($card['condition'] !== 'unknown') {
                            $key = 'push-weather-state:'.$user->id;
                            $source = hash('sha256', $gps ? $gps['latitude'].','.$gps['longitude'] : (string)$office);
                            $previous = Cache::get($key);
                            if (($previous['source'] ?? null) !== $source) $previous = null;
                            $changed = $previous && $previous['condition'] !== $card['condition'];
                            $severe = in_array($card['condition'], ['storm','heavy-rain'], true);
                            if ($weatherSlot || ($changed && ($severe || $now->timestamp - $previous['sent'] >= 1800))) {
                                $event = $weatherSlot ? 'slot:'.$clock : 'change:'.$now->format('Hi');
                                $push->enqueue($user, 'weather:'.$day.':'.$event, 'weather', $day,
                                    $weatherSlot ? 'Cuaca '.$weatherSlot : 'Perubahan cuaca',
                                    $card['location'].': '.$card['label'].', '.$card['temperature'].'°C. '.app(NotificationPolicy::class)->message('weather',[$card['message'], in_array($card['condition'],['rain','heavy-rain','storm'],true) ? 'Jaga keselamatan dan tetap semangat.' : 'Semoga hari ini berjalan lancar!']), $url, $now->copy()->addMinutes(15));
                                Cache::put($key, ['condition'=>$card['condition'],'sent'=>$now->timestamp,'source'=>$source], $gps ? 7200 : 86400);
                            } elseif (!$previous) {
                                Cache::put($key, ['condition'=>$card['condition'],'sent'=>0,'source'=>$source], $gps ? 7200 : 86400);
                            }
                        }
                    }
                    if ($weatherOnly || $p->jenis_pegawai !== 'operator') continue;
                    foreach ([$now->copy()->startOfDay(),$now->copy()->addDay()->startOfDay()] as $date) {
                        $d = $date->toDateString();
                        if (app(PresensiCutiService::class)->tanggalDisetujui($p->id,$d,$d)) continue;
                        $entry = app(JadwalShiftOperatorService::class)->jadwalKalender($p,$date,$date)->get($d);
                        if (!$entry) continue;
                        foreach ($entry[0] as $shift) {
                            $schedule = MasterJamKerja::untukPegawaiPadaTanggal($p,$date,$shift);
                            if (!$schedule) continue;
                            $start = $date->copy()->setTimeFromTimeString($schedule->jam_masuk);
                            $label = str_replace('shift_', 'Shift ', $shift);
                            $events = ['h1'=>$date->copy()->subDay()->setTime(18,0)];
                            foreach ([180,60,30,15] as $minutes) $events['before_'.$minutes] = $start->copy()->subMinutes($minutes);
                            foreach ($events as $event=>$due) {
                                if ($now->lt($due) || $now->gte($due->copy()->addMinute())) continue;
                                $push->enqueue($user,"operator:$d:$shift:$event",'operator_shift',$d,'Jadwal '.$label,
                                    $label.' tanggal '.$date->format('d/m/Y').' dimulai pukul '.$start->format('H:i').' WIB. Siapkan diri untuk bertugas.', $url,$now->copy()->addMinutes(10));
                            }
                        }
                    }
                }
            });
    }
}
