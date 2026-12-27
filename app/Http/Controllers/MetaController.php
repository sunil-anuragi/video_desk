<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AdHandoff;
use App\Services\Clock;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Where approved videos arrive for the Meta team. */
class MetaController extends Controller
{
    public function index(Request $request): View
    {
        $show = in_array($request->query('show'), ['running', 'done'], true) ? $request->query('show') : 'new';

        return view('meta', [
            'show' => $show,
            'counts' => AdHandoff::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'handoffs' => AdHandoff::with('video.creator')->where('status', $show)
                ->orderBy('sent_at', $show === 'new' ? 'asc' : 'desc')->orderBy('id')
                ->paginate(24)->withQueryString(),
        ]);
    }

    public function start(Request $request, AdHandoff $handoff, Clock $clock): RedirectResponse
    {
        $campaign = $request->validate(['campaign' => 'required|string|max:80'], ['campaign.required' => 'Add the campaign name first.'])['campaign'];
        $this->move($request, $handoff, 'new', ['status' => 'running', 'campaign' => $campaign, 'started_at' => $clock->now()], "Started ads ($campaign)");

        return back()->with('status', "Ads started on “{$handoff->video->title}”.");
    }

    public function end(Request $request, AdHandoff $handoff, Clock $clock): RedirectResponse
    {
        $this->move($request, $handoff, 'running', ['status' => 'done', 'ended_at' => $clock->now()], 'Ended ads');

        return back()->with('status', "Ads ended on “{$handoff->video->title}”.");
    }

    private function move(Request $request, AdHandoff $handoff, string $from, array $changes, string $note): void
    {
        DB::transaction(function () use ($request, $handoff, $from, $changes, $note) {
            if (AdHandoff::whereKey($handoff->id)->where('status', $from)->update($changes) === 0) {
                throw new DomainException('Someone already changed this one.');
            }
            Activity::note($handoff->video_id, $request->user(), $note);
        });
    }
}
