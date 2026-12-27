<?php

namespace App\Models;

use App\Services\Clock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    protected $table = 'activity';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['at' => 'immutable_datetime'];
    }

    public static function note(int $videoId, ?User $user, string $what): void
    {
        self::create(['video_id' => $videoId, 'user_id' => $user?->id, 'what' => $what, 'at' => app(Clock::class)->now()]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
