<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Availability extends Model
{
    protected $fillable = ['user_id', 'weekday', 'date', 'start_time', 'end_time', 'recurring'];
    protected function casts(): array { return ['date' => 'date', 'recurring' => 'boolean']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
