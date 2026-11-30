<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Passkey extends Model
{
    protected $fillable = ['user_id', 'credential_id', 'public_key', 'sign_count', 'name'];
    protected $hidden = ['public_key'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
