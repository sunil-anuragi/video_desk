<?php

namespace App\Http\Controllers;

use App\Jobs\PostVideo;
use App\Models\Creator;
use App\Services\Clock;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Step 1: the page a creator opens to send a video. */
class SendController extends Controller
{
    public function show(string $token, Clock $clock): View
    {
        $creator = $this->creator($token);

        return view('send', [
            'creator' => $creator,
            'videos' => $creator->videos()->with('payout')->orderByDesc('received_at')->orderByDesc('id')->limit(10)->get(),
            'thisWeek' => $creator->videos()->where('received_at', '>=', $clock->now()->startOfWeek(CarbonInterface::MONDAY))->count(),
        ]);
    }

    public function store(Request $request, string $token, Clock $clock): RedirectResponse
    {
        $creator = $this->creator($token);
        $maxMb = config('desk.max_upload_mb');

        $data = $request->validate([
            'title' => 'required|string|max:120',
            'file' => ['nullable', 'required_without:link', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm', 'max:'.$maxMb * 1024],
            'link' => 'nullable|required_without:file|url:http,https|max:2000',
        ], [
            'file.required_without' => 'Add a video file or a link to one.',
            'link.required_without' => 'Add a video file or a link to one.',
            'file.mimetypes' => 'Use an MP4, MOV or WebM video.',
            'file.uploaded' => "The upload did not finish. Files can be up to $maxMb MB.",
            'file.max' => "Files can be up to $maxMb MB.",
        ]);

        $file = $request->file('file');
        $video = $creator->videos()->create([
            'title' => $data['title'],
            'file_path' => $file?->store('creator-videos'),
            'link_url' => $file ? null : $data['link'],
            'received_at' => $clock->now(),
        ]);
        PostVideo::dispatch($video->id);

        return redirect()->route('send', $token)->with('status', 'Got it. Your video is in.');
    }

    /** A creator can watch the files they sent, and nobody else's. */
    public function file(string $token, int $video): Response
    {
        $path = $this->creator($token)->videos()->findOrFail($video)->file_path;
        abort_unless($path && Storage::exists($path), 404);

        return response()->file(Storage::path($path), ['X-Content-Type-Options' => 'nosniff']);
    }

    private function creator(string $token): Creator
    {
        return Creator::where('send_token', $token)->firstOrFail();
    }
}
