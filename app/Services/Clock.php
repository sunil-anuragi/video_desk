<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The desk's idea of "now". In demo mode the date is stored, so a week of
 * waiting for numbers can be skipped. Otherwise it is the real time.
 */
class Clock
{
    private ?CarbonImmutable $now = null;

    public function now(): CarbonImmutable
    {
        if (! config('desk.demo')) {
            return CarbonImmutable::now();
        }

        if (! $this->now) {
            $saved = DB::table('settings')->where('key', 'demo_now')->value('value');
            $this->now = $saved ? CarbonImmutable::parse($saved) : CarbonImmutable::now();
        }

        return $this->now;
    }

    /** Move for the rest of this request only. */
    public function travelTo(CarbonImmutable $time): void
    {
        $this->now = $time;
    }

    public function save(): void
    {
        DB::table('settings')->updateOrInsert(['key' => 'demo_now'], ['value' => $this->now()->toDateTimeString()]);
    }
}
