<?php

namespace App\Services;

use App\Models\Video;
use App\Models\Week;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Step 4, second half: score each week's videos once, and mark the top 20%. */
class Ranking
{
    public function __construct(private Clock $clock) {}

    /** The moment the last possible post of that week turns 72 hours old. */
    public function opensAt(string $weekStart): CarbonImmutable
    {
        return CarbonImmutable::parse($weekStart)->addWeek()->addHours(config('desk.measure_hours'));
    }

    /** Rank every week whose numbers are all in. */
    public function lockReadyWeeks(): void
    {
        $weeks = Video::whereNotNull('week_start')
            ->whereNotIn('week_start', Week::select('week_start'))
            ->distinct()->orderBy('week_start')->pluck('week_start');

        foreach ($weeks as $weekStart) {
            $stillWaiting = Video::where('week_start', $weekStart)->where('metrics_final', false)->exists();

            if ($this->opensAt($weekStart) <= $this->clock->now() && ! $stillWaiting) {
                $this->lock($weekStart);
            }
        }
    }

    private function lock(string $weekStart): void
    {
        DB::transaction(function () use ($weekStart) {
            $videos = Video::where('week_start', $weekStart)->get();
            $count = $videos->count();
            // Whole-number maths: rounds up, with no float surprises.
            $top = intdiv($count * config('desk.top_percent') + 99, 100);

            Week::create([
                'week_start' => $weekStart,
                'video_count' => $count,
                'top_count' => $top,
                'locked_at' => $this->clock->now(),
            ]);

            foreach ($this->score($videos) as $i => $video) {
                $video->rank = $i + 1;
                $video->is_top = $i < $top;
                $video->save();
            }
        });
    }

    /**
     * @param  Collection<int, Video>  $videos
     * @return Collection<int, Video> best first
     */
    private function score(Collection $videos): Collection
    {
        $weights = config('desk.weights');
        $enough = fn (Video $v) => $v->views >= config('desk.min_views_for_rates');

        $views = $this->percentiles($videos->mapWithKeys(fn ($v) => [$v->id => $v->views]));
        $hold = $this->percentiles($videos->mapWithKeys(fn ($v) => [$v->id => $enough($v) ? $v->hold_rate : 0]));
        $engagement = $this->percentiles($videos->mapWithKeys(fn ($v) => [$v->id => $enough($v) ? $v->engagementRate() : 0]));

        foreach ($videos as $video) {
            [$a, $b, $c] = [$views[$video->id], $hold[$video->id], $engagement[$video->id]];
            $video->views_pct = (int) floor($a);
            $video->hold_pct = (int) floor($b);
            $video->engagement_pct = (int) floor($c);
            $video->score = round(($a * $weights['views'] + $b * $weights['hold'] + $c * $weights['engagement']) / 100, 2);
        }

        // Ties go to more views, then to whoever sent theirs first.
        return $videos->sortBy([['score', 'desc'], ['views', 'desc'], ['received_at', 'asc'], ['id', 'asc']])->values();
    }

    /** For each video, the percentage of the others it beats. */
    private function percentiles(Collection $values): array
    {
        $others = $values->count() - 1;
        $sorted = $values->sort();
        $result = [];
        $position = $beaten = 0;
        $previous = null;

        foreach ($sorted as $id => $value) {
            if ($previous === null || $value != $previous) {
                $beaten = $position;
            }
            $result[$id] = $others > 0 ? $beaten / $others * 100 : 100;
            $previous = $value;
            $position++;
        }

        return $result;
    }
}
