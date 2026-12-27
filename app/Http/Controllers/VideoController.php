<?php

namespace App\Http\Controllers;

use App\Jobs\PostVideo;
use App\Models\Video;
use App\Models\Week;
use App\Services\Numbers;
use App\Services\Ranking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class VideoController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'stage' => array_key_exists((string) $request->query('stage'), Video::STAGES) ? $request->query('stage') : '',
            'week' => (string) $request->query('week'),
        ];

        $videos = Video::with('creator', 'payout')
            ->when($filters['q'] !== '', fn ($query) => $query->where(fn ($q) => $q
                ->whereLike('title', "%{$filters['q']}%")
                ->orWhereHas('creator', fn ($c) => $c->whereLike('name', "%{$filters['q']}%"))))
            ->when($filters['stage'], fn ($query, $stage) => $query->inStage($stage))
            ->when($filters['week'], fn ($query, $week) => $query->where('week_start', $week)->orderByRaw('rank is null, rank'))
            ->orderByDesc('received_at')->orderByDesc('id')
            ->paginate(40)->withQueryString();

        return view('videos.index', [
            'videos' => $videos,
            'filters' => $filters,
            'weekStarts' => Video::whereNotNull('week_start')->distinct()->orderByDesc('week_start')->pluck('week_start'),
        ]);
    }

    public function show(Video $video, Ranking $ranking): View
    {
        $video->load('creator', 'decider', 'handoff', 'payout.payment', 'activity.user');
        $week = Week::where('week_start', $video->week_start)->first();

        return view('videos.show', [
            'video' => $video,
            'week' => $week,
            'opensAt' => $video->week_start ? $ranking->opensAt($video->week_start) : null,
        ]);
    }

    public function retry(Video $video): RedirectResponse
    {
        abort_unless($video->post_status === 'failed', 409);
        PostVideo::dispatch($video->id);
        $video->refresh();

        return $video->post_status === 'failed'
            ? back()->with('error', "Still not posted. {$video->post_error}")
            : back()->with('status', "“{$video->title}” is on its way to the dumping channel.");
    }

    public function numbers(Request $request, Video $video, Numbers $numbers): RedirectResponse
    {
        $data = $request->validate([
            'views' => 'required|integer|min:0|max:10000000000',
            'hold_rate' => 'required|numeric|min:0|max:100',
            'engagements' => 'required|integer|min:0|max:10000000000',
        ]);
        $numbers->enterByHand($video, $data, $request->user());

        return back()->with('status', 'Numbers saved. They will be used when this week is ranked.');
    }

    /** Uploaded files are private, so they are only served to signed-in staff. */
    public function file(Request $request, Video $video): Response
    {
        abort_unless($video->file_path && Storage::exists($video->file_path), 404);

        // The Meta team only gets videos that were sent to them. Pay has no need for files.
        $role = $request->user()->role;
        abort_unless($role === 'admin' || ($role === 'meta' && $video->handoff()->exists()), 403);

        return response()->file(Storage::path($video->file_path), ['X-Content-Type-Options' => 'nosniff']);
    }
}
