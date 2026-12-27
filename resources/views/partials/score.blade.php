<dl class="bars">
    @foreach ([
        ['Views', number_format($video->views), $video->views_pct],
        ['Watched to the end', number_format($video->hold_rate, 1).'%', $video->hold_pct],
        ['Likes, comments, shares', number_format($video->engagementRate(), 1).'%', $video->engagement_pct],
    ] as [$label, $value, $pct])
        <div>
            <dt>{{ $label }}</dt>
            <dd><b>{{ $value }}</b> <span>beats {{ $pct }}% of the week</span></dd>
            <div class="bar" aria-hidden="true"><i style="width: {{ $pct }}%"></i></div>
        </div>
    @endforeach
</dl>
