@if ($video->playUrl())
    <video class="player" controls playsinline preload="metadata" @if ($video->posterUrl()) poster="{{ $video->posterUrl() }}" @endif src="{{ $video->playUrl() }}" @if ($loop ?? false) loop @endif aria-label="{{ $video->title }}"></video>
@else
    <div class="player empty"><p>This one was sent as a link.</p><a class="btn" href="{{ $video->link_url }}" target="_blank" rel="noopener noreferrer">Open the video</a></div>
@endif
