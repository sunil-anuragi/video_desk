<?php

namespace Tests\Feature;

use App\Models\Video;
use App\Models\Week;
use App\Services\Numbers;
use App\Services\Ranking;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('sizes')]
    public function test_it_picks_the_best_20_percent_rounded_up(int $videos, int $expected): void
    {
        $creator = $this->creator();
        for ($i = 1; $i <= $videos; $i++) {
            $this->measured($creator, $i * 1000);
        }

        $week = $this->rankWeek();

        $this->assertSame($expected, $week->top_count);
        $this->assertSame($expected, Video::where('is_top', true)->count());
        $this->assertSame($videos * 1000, Video::where('rank', 1)->value('views'));
        $this->assertGreaterThan(Video::where('is_top', false)->max('views') ?? 0, Video::where('is_top', true)->min('views'));
    }

    public static function sizes(): array
    {
        return [[1, 1], [5, 1], [6, 2], [35, 7], [100, 20]];
    }

    public function test_a_week_is_not_ranked_before_its_last_video_could_be_72_hours_old(): void
    {
        $this->measured($this->creator(), 5000);

        $this->goTo('2026-06-10 23:59');
        app(Ranking::class)->lockReadyWeeks();
        $this->assertSame(0, Week::count());

        $this->goTo('2026-06-11 00:00');
        app(Ranking::class)->lockReadyWeeks();
        $this->assertSame(1, Week::count());
    }

    public function test_a_week_waits_while_a_video_has_no_final_numbers(): void
    {
        $this->measured($this->creator(), 5000);
        $this->measured($this->creator(), 5000, ['views' => null, 'metrics_final' => false]);

        $this->assertNull($this->rankWeek());
    }

    public function test_a_ranked_week_never_changes(): void
    {
        $video = $this->topVideo();
        app(Ranking::class)->lockReadyWeeks();
        $this->assertSame(1, Week::count());

        $this->expectException(DomainException::class);
        app(Numbers::class)->enterByHand($video, ['views' => 1, 'hold_rate' => 1, 'engagements' => 1], $this->user());
    }

    public function test_great_rates_on_a_handful_of_views_do_not_win(): void
    {
        $creator = $this->creator();
        $tiny = $this->measured($creator, 40, ['hold_rate' => 95, 'engagements' => 30]);
        foreach ([3000, 4000, 5000, 6000] as $views) {
            $this->measured($creator, $views);
        }
        $this->rankWeek();

        $this->assertSame(5, $tiny->refresh()->rank);
    }

    public function test_numbers_typed_by_hand_are_not_overwritten(): void
    {
        $video = $this->measured($this->creator(), 100, ['metrics_final' => false]);
        $this->goTo('2026-06-02 10:00');
        app(Numbers::class)->enterByHand($video, ['views' => 777, 'hold_rate' => 50, 'engagements' => 7], $this->user());

        $this->goTo('2026-06-11 10:00');
        app(Numbers::class)->collect();

        $this->assertSame(777, $video->refresh()->views);
        $this->assertTrue($video->metrics_final);
    }
}
