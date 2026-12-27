<?php

namespace Tests;

use App\Models\Creator;
use App\Models\User;
use App\Models\Video;
use App\Models\Week;
use App\Services\Clock;
use App\Services\Ranking;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /** A Monday. */
    protected const WEEK = '2026-06-01';

    protected function user(string $role = 'admin'): User
    {
        return User::firstOrCreate(['email' => "$role@test.example"], ['name' => ucfirst($role), 'role' => $role, 'password' => 'password']);
    }

    protected function creator(array $with = []): Creator
    {
        $n = Creator::count() + 1;

        return Creator::create([
            'name' => "Creator $n", 'handle' => "creator$n", 'email' => "c$n@test.example",
            'send_token' => Str::random(32), 'fee_cents' => 15000, 'pay_to' => 'Bank 1234', ...$with,
        ]);
    }

    /** A posted video with final numbers. */
    protected function measured(Creator $creator, int $views, array $with = []): Video
    {
        return Video::create([
            'creator_id' => $creator->id, 'title' => "Video $views", 'sample_key' => 'coffee',
            'received_at' => self::WEEK.' 09:00:00', 'post_status' => 'posted', 'posted_at' => self::WEEK.' 09:05:00',
            'week_start' => self::WEEK, 'views' => $views, 'hold_rate' => 30, 'engagements' => (int) ($views * .05),
            'metrics_final' => true, ...$with,
        ])->refresh();
    }

    protected function goTo(string $time): void
    {
        app(Clock::class)->travelTo(CarbonImmutable::parse($time));
        app(Clock::class)->save();
    }

    protected function rankWeek(): ?Week
    {
        $this->goTo('2026-06-11 10:00');
        app(Ranking::class)->lockReadyWeeks();

        return Week::first();
    }

    /** A ranked week whose only video is in the top 20%. */
    protected function topVideo(array $creator = []): Video
    {
        $video = $this->measured($this->creator($creator), 9000);
        $this->rankWeek();

        return $video->refresh();
    }
}
