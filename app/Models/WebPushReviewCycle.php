<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebPushReviewCycle extends Model
{
    protected $fillable = ['user_id', 'work_date', 'next_due_at', 'last_due_at', 'closed_at'];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'next_due_at' => 'datetime',
            'last_due_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
