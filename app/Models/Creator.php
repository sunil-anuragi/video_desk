<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Creator extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['send_token', 'pay_to', 'password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
