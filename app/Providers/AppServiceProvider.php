<?php

namespace App\Providers;

use App\Channel\DumpingChannel;
use App\Channel\FakeDumpingChannel;
use App\Services\Clock;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Clock::class);
        $this->app->bind(DumpingChannel::class, FakeDumpingChannel::class);
    }

    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('send', fn (Request $request) => Limit::perMinute(10)->by($request->route('token')));
    }
}
