@php($stage = $video->stage())
<span class="tag {{ $stage }}">{{ \App\Models\Video::STAGES[$stage] }}</span>
