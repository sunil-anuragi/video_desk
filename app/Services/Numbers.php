<?php

namespace App\Services;

use App\Channel\DumpingChannel;
use App\Models\Activity;
use App\Models\User;
use App\Models\Video;
use App\Models\Week;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Step 4, first half: collect each video's numbers until it is 72 hours old. */
class Numbers
{
    public function __construct(private DumpingChannel $channel, private Clock $clock) {}

    public function collect(): void
    {
        $now = $this->clock->now();

        Video::where('post_status', 'posted')->where('metrics_final', false)->chunkById(500, function ($videos) use ($now) {
            DB::transaction(function () use ($videos, $now) {
                foreach ($videos as $video) {
                    $cutoff = $video->posted_at->addHours(config('desk.measure_hours'));
                    $final = $cutoff <= $now;

                    if ($video->metrics_manual) {
                        $video->update(['metrics_final' => $final]);

                        continue;
                    }

                    $asOf = $final ? $cutoff : $now;

                    if ($numbers = $this->channel->numbers($video, $asOf)) {
                        $video->update([...$numbers, 'metrics_at' => $asOf, 'metrics_final' => $final]);
                    }
                }
            });
        });
    }

    /** For when the channel is down or wrong. Closed once the week is ranked. */
    public function enterByHand(Video $video, array $numbers, User $user): void
    {
        if ($video->post_status !== 'posted') {
            throw new DomainException('This video is not on the channel yet.');
        }

        if (Week::where('week_start', $video->week_start)->exists()) {
            throw new DomainException('That week is already ranked, so its numbers are fixed.');
        }

        $video->update([
            ...$numbers,
            'metrics_at' => $this->clock->now(),
            'metrics_manual' => true,
            'metrics_final' => $video->posted_at->addHours(config('desk.measure_hours')) <= $this->clock->now(),
        ]);
        Activity::note($video->id, $user, 'Entered the numbers by hand');
    }
}
