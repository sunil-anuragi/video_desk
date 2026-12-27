<?php

namespace App\Channel;

use App\Models\Video;
use Carbon\CarbonImmutable;

/**
 * Everything the desk needs from the dumping channel. To go live, write one
 * class that does this against the real channel and bind it in AppServiceProvider.
 */
interface DumpingChannel
{
    /**
     * Post the video and return the channel's own ID for it.
     *
     * @throws ChannelError when the channel does not take it
     */
    public function post(Video $video): string;

    /**
     * Numbers so far, or null if the channel has none.
     *
     * @return array{views: int, hold_rate: float, engagements: int}|null
     */
    public function numbers(Video $video, CarbonImmutable $asOf): ?array;
}
