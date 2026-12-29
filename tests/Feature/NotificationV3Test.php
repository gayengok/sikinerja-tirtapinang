<?php
namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\MasterHariLibur;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\WebPushDelivery;
use App\Models\WebPushSubscription;
use App\Services\DailyPushService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NotificationV3Test extends TestCase
{
    use RefreshDatabase;

    private function employee(): User
    {
        $user=User::create(['name'=>'Uji V3','email'=>'v3@example.test','password'=>bcrypt('password'),'role'=>'pegawai']);
        $division=Divisi::create(['nama_divisi'=>'V3']);
        $position=Jabatan::create(['nama_jabatan'=>'V3','divisi_id'=>$division->id]);
        Pegawai::create(['nama'=>'Uji V3','user_id'=>$user->id,'jabatan_id'=>$position->id,'status'=>'aktif','tanggal_lahir'=>'1990-12-29']);
        WebPushSubscription::create(['user_id'=>$user->id,
            'endpoint_hash'=>hash('sha256','v3-endpoint'),'device_hash'=>hash('sha256','v3-device'),
            'endpoint'=>'https://fcm.googleapis.com/fcm/send/v3','public_key'=>'test','auth_token'=>'test']);
        return $user->fresh();
    }

    public function test_daily_motivation_is_deduplicated_and_holidays_do_not_get_work_motivation(): void
    {
        $this->employee();
        MasterJamKerja::create(['hari'=>'Kerja','jenis_jadwal'=>'normal','jam_masuk'=>'07:30:00','jam_pulang'=>'16:00:00',
            'toleransi_menit'=>5,'jam_buka_absen_masuk'=>'06:30:00','batas_absen_masuk'=>'09:00:00',
            'jam_buka_absen_pulang'=>'16:00:00','jam_tutup_absen_pulang'=>'17:00:00']);
        $now=Carbon::parse('2026-12-29 06:00:00','Asia/Jakarta');
        $this->travelTo($now);
        app(DailyPushService::class)->generate($now);
        app(DailyPushService::class)->generate($now);
        $this->assertSame(1,WebPushDelivery::where('kind','motivation')->count());
        $birthday=$now->copy()->setTime(8,0);
        $this->travelTo($birthday);
        app(DailyPushService::class)->generate($birthday);
        $this->assertSame(1,WebPushDelivery::where('kind','birthday')->count());
        MasterHariLibur::create(['tanggal'=>'2026-12-30','jenis'=>'nasional','keterangan'=>'Libur Uji','sumber'=>'Pengujian','aktif'=>true]);
        $next=$now->copy()->addDay();
        $this->travelTo($next);
        app(DailyPushService::class)->generate($next);
        $this->assertSame(1,WebPushDelivery::where('kind','motivation')->count());
        $holiday=$next->copy()->setTime(7,0);
        $this->travelTo($holiday);
        app(DailyPushService::class)->generate($holiday);
        $this->assertSame(1,WebPushDelivery::where('kind','holiday')->count());
        $this->travelBack();
    }

    public function test_notifications_run_automatically_without_admin_configuration(): void
    {
        $user=$this->employee();
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('master.notifikasi.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('master.notifikasi.settings'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('notification_settings'));
        $policy=app(\App\Services\NotificationPolicy::class);
        $this->assertSame(['06:00','12:00','15:30'], $policy->times('motivation'));
        $this->assertTrue($policy->allows($user, 'motivation'));
        app(WebPushService::class)->enqueue($user,'test-auto','motivation',now()->toDateString(),'Test','Test','/',now()->addHour());
        $this->assertSame(1,WebPushDelivery::where('kind','motivation')->count());
        $user->forceFill(['web_push_enabled'=>false])->save();
        app(WebPushService::class)->enqueue($user,'test-disabled-device','motivation',now()->toDateString(),'Test','Test','/',now()->addHour());
        $this->assertSame(1,WebPushDelivery::where('kind','motivation')->count());
    }

    public function test_weather_is_generated_only_by_the_separate_weather_job(): void
    {
        $user = $this->employee();
        $now = Carbon::parse('2026-12-29 06:05:00', 'Asia/Jakarta');
        $this->travelTo($now);
        Cache::put('weather-location:'.$user->id, [
            'latitude' => -2.14, 'longitude' => 106.10, 'name' => 'Lokasi uji',
        ], 7200);

        $this->mock(\App\Services\WeatherService::class, function ($mock) {
            $mock->shouldReceive('card')->once()->andReturn([
                'condition' => 'clear', 'label' => 'Cerah', 'temperature' => 28,
                'location' => 'Lokasi uji', 'message' => 'Semangat!',
            ]);
        });

        $service = app(\App\Services\AdditionalPushReminderService::class);
        $service->generate($now);
        $this->assertSame(0, WebPushDelivery::where('kind', 'weather')->count());
        $service->generate($now, true);
        $this->assertSame(1, WebPushDelivery::where('kind', 'weather')->count());
        $this->travelBack();
    }

    public function test_weather_location_is_rounded_and_can_be_revoked(): void
    {
        $user=$this->employee();
        $this->actingAs($user)->postJson(route('web-push.weather-location'),['enabled'=>true,'latitude'=>-2.14456,'longitude'=>106.10103])->assertOk();
        $location=Cache::get('weather-location:'.$user->id);
        $this->assertSame(-2.14,$location['latitude']);
        $this->assertSame(106.1,$location['longitude']);
        $this->postJson(route('web-push.weather-location'),['enabled'=>false])->assertOk();
        $this->assertNull(Cache::get('weather-location:'.$user->id));
    }
}
