<?php
namespace App\Http\Controllers;

use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class WeatherLocationController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(WebPushService::personalAttendanceEligible($request->user()),403);
        $data=$request->validate([
            'enabled'=>['required','boolean'],
            'latitude'=>['required_if:enabled,1','nullable','numeric','between:-90,90'],
            'longitude'=>['required_if:enabled,1','nullable','numeric','between:-180,180'],
        ]);
        $key='weather-location:'.$request->user()->id;
        if (!$data['enabled']) {
            Cache::forget($key);
            Cache::forget('push-weather-state:'.$request->user()->id);
        } else {
            // Approximate area only, no location history; expires after two hours.
            Cache::put($key,['latitude'=>round((float)$data['latitude'],2),'longitude'=>round((float)$data['longitude'],2),
                'name'=>'Sekitar lokasi terakhir Anda'],now()->addHours(2));
        }
        return response()->json(['success'=>true]);
    }
}
