<?php

namespace App\Http\Controllers;

use App\Models\AdHandoff;
use App\Models\Payout;
use App\Models\Video;
use App\Models\Week;
use App\Services\Clock;
use App\Services\Decisions;
use App\Services\Ranking;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Steps 5 and 6: see the top 20% creators, and say yes or no. */
class ReviewController extends Controller
{
    public function index(Request $request, Ranking $ranking, Clock $clock): View
    {
        $weekStarts = Video::whereNotNull('week_start')->distinct()->orderByDesc('week_start')->pluck('week_start');
        $locked = Week::orderByDesc('week_start')->get()->keyBy('week_start');
        $weekStart = $weekStarts->contains($request->query('week')) ? $request->query('week') : $locked->keys()->first();
        $show = in_array($request->query('show'), ['yes', 'no', 'all'], true) ? $request->query('show') : 'open';

        $top = $weekStart ? $this->inReviewOrder($weekStart) : collect();
        $list = $top->filter(fn (Video $v) => match ($show) {
            'open' => $v->decision === null,
            'all' => true,
            default => $v->decision === $show,
        })->values();

        $current = $list->firstWhere('id', $request->integer('video')) ?? $list->first();
        $current?->load('handoff', 'payout', 'decider');

        return view('review', [
            'weekStarts' => $weekStarts,
            'weekStart' => $weekStart,
            'week' => $locked->get($weekStart),
            'opensAt' => $weekStart ? $ranking->opensAt($weekStart) : null,
            'waitingFor' => $weekStart ? Video::where('week_start', $weekStart)->where('metrics_final', false)->count() : 0,
            'steps' => $weekStart ? $this->steps($weekStart, $top) : [],
            'show' => $show,
            'counts' => [
                'open' => $top->whereNull('decision')->count(),
                'yes' => $top->where('decision', 'yes')->count(),
                'no' => $top->where('decision', 'no')->count(),
                'all' => $top->count(),
            ],
            'groups' => $list->groupBy('creator_id'),
            'current' => $current,
        ]);
    }

    public function decide(Request $request, Video $video, Decisions $decisions): RedirectResponse
    {
        $answer = $request->validate(['answer' => 'required|in:yes,no'])['answer'];

        // Work out who is next before this one leaves the list.
        $open = $this->inReviewOrder((string) $video->week_start)->whereNull('decision')->values();
        $at = $open->search(fn (Video $v) => $v->id === $video->id);
        $next = $at === false ? null : ($open[$at + 1] ?? $open[$at - 1] ?? null);

        if ($answer === 'yes') {
            $payout = $decisions->yes($video, $request->user());
            $message = 'Sent to the Meta team. '.$video->creator->name.' is owed '.money($payout->amount_cents).'.';
        } else {
            $decisions->no($video, $request->user());
            $message = 'Said no to '.$video->creator->name.'’s video.';
        }

        return redirect()
            ->route('review', array_filter(['week' => $video->week_start, 'video' => $next?->id]))
            ->with('status', $message)->with('undo', $video->id);
    }

    public function undo(Request $request, Video $video, Decisions $decisions): RedirectResponse
    {
        $decisions->undo($video, $request->user());

        return redirect()->route('review', ['week' => $video->week_start, 'video' => $video->id])
            ->with('status', 'Undone. This video is waiting for a decision again.');
    }

    /** Creators ordered by their best video, each creator's videos kept together. */
    private function inReviewOrder(string $weekStart): Collection
    {
        return Video::with('creator')->where('week_start', $weekStart)->where('is_top', true)
            ->orderBy('rank')->get()
            ->groupBy('creator_id')->flatten(1)->values();
    }

    private function steps(string $weekStart, Collection $top): array
    {
        $from = CarbonImmutable::parse($weekStart);
        $received = Video::where('received_at', '>=', $from)->where('received_at', '<', $from->addWeek());
        $inWeek = fn ($q) => $q->where('week_start', $weekStart);
        $failed = (clone $received)->where('post_status', 'failed')->count();
        $owed = Payout::whereHas('video', $inWeek)->whereNull('payment_id')->sum('amount_cents');

        return [
            ['label' => 'Came in', 'value' => (clone $received)->count(), 'stage' => null],
            ['label' => 'Posted', 'value' => Video::where('week_start', $weekStart)->count(), 'note' => $failed ? "$failed failed" : null, 'stage' => $failed ? 'failed' : null],
            ['label' => 'Top 20%', 'value' => $top->count(), 'stage' => 'top'],
            ['label' => 'Yes', 'value' => $top->where('decision', 'yes')->count(), 'stage' => 'yes'],
            ['label' => 'Ads started', 'value' => AdHandoff::whereHas('video', $inWeek)->where('status', '!=', 'new')->count(), 'stage' => 'yes'],
            ['label' => 'Paid', 'value' => money((int) Payout::whereHas('video', $inWeek)->whereNotNull('payment_id')->sum('amount_cents')), 'note' => $owed ? money((int) $owed).' owed' : null, 'stage' => 'paid'],
        ];
    }
}
