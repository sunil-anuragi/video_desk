<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    /** The first page this person should see. */
    public function homeRoute(): string
    {
        return ['meta' => 'meta', 'pay' => 'pay'][$this->role] ?? 'review';
    }
}
