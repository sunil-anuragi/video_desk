<?php

use App\Services\Numbers;
use App\Services\Ranking;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('desk:update', function (Numbers $numbers, Ranking $ranking) {
    $numbers->collect();
    $ranking->lockReadyWeeks();
    $this->info('Numbers collected. Finished weeks ranked.');
})->purpose('Collect numbers from the dumping channel and rank finished weeks');

Schedule::command('desk:update')->hourly()->withoutOverlapping();
