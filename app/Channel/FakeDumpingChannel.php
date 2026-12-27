<?php

namespace App\Channel;

use App\Models\Video;
use Carbon\CarbonImmutable;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Stands in for the real channel. The same video always gets the same numbers,
 * some creators are steadily better than others, and about 1 in 150 first
 * posts fails so the retry path can be tried.
 */
class FakeDumpingChannel implements DumpingChannel
{
    public function post(Video $video): string
    {
        if ($video->post_attempts === 0 && $this->seed($video, 'post') % 150 === 0) {
            throw new ChannelError('The channel timed out.');
        }

        return 'dump-'.str_pad((string) $video->id, 6, '0', STR_PAD_LEFT);
    }

    public function numbers(Video $video, CarbonImmutable $asOf): ?array
    {
        $talent = $this->normal(new Randomizer(new Mt19937(crc32("talent-{$video->creator_id}"))));
        $luck = new Randomizer(new Mt19937($this->seed($video, 'numbers')));

        // Views climb fast, then flatten out at around three days.
        $hours = max(0, $video->posted_at->diffInHours($asOf));
        $growth = min(1, (1 - exp(-$hours / 24)) / (1 - exp(-3)));

        $views = (int) round(exp(8.3 + 0.35 * $talent + 0.95 * $this->normal($luck)) * $growth);
        $hold = 27 + 2.5 * $talent + 8 * $this->normal($luck);
        $engagement = 4.5 + 0.4 * $talent + 1.6 * $this->normal($luck);

        return [
            'views' => $views,
            'hold_rate' => round(max(3, min(85, $hold)), 2),
            'engagements' => (int) round($views * max(0.3, $engagement) / 100),
        ];
    }

    private function seed(Video $video, string $use): int
    {
        return crc32("$use-{$video->creator_id}-{$video->received_at->toDateTimeString()}-{$video->title}");
    }

    private function normal(Randomizer $random): float
    {
        $u = max(1e-9, $random->getFloat(0, 1));

        return sqrt(-2 * log($u)) * cos(2 * M_PI * $random->getFloat(0, 1));
    }
}
