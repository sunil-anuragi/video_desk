<?php

namespace App\Jobs;

use App\Channel\ChannelError;
use App\Channel\DumpingChannel;
use App\Models\Video;
use App\Services\Clock;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Step 3: put one video on the dumping channel. */
class PostVideo implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 600;

    public function __construct(public int $videoId) {}

    public function uniqueId(): string
    {
        return (string) $this->videoId;
    }

    public function handle(DumpingChannel $channel, Clock $clock): void
    {
        $video = Video::findOrFail($this->videoId);

        if ($video->post_status === 'posted') {
            return;
        }

        try {
            $externalId = $channel->post($video);
        } catch (ChannelError $e) {
            $video->update([
                'post_status' => 'failed',
                'post_attempts' => $video->post_attempts + 1,
                'post_error' => $e->getMessage(),
            ]);

            return;
        }

        $now = $clock->now();

        // The week comes from the post date, so a late retry competes with
        // videos that went up at the same time.
        $video->update([
            'post_status' => 'posted',
            'post_attempts' => $video->post_attempts + 1,
            'post_error' => null,
            'external_id' => $externalId,
            'posted_at' => $now,
            'week_start' => $now->startOfWeek(CarbonInterface::MONDAY)->toDateString(),
        ]);
    }
}
