<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebPushDelivery extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'expires_at' => 'datetime', 'work_date' => 'date'];
    }

    public function subscription()
    {
        return $this->belongsTo(WebPushSubscription::class);
    }
}
