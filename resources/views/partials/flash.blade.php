@if (session('status'))
    <div class="flash" role="status">
        <span>{{ session('status') }}</span>
        @if (session('undo'))
            <form method="post" action="{{ route('videos.undo', session('undo')) }}">@csrf @method('delete')<button class="link">Undo</button></form>
        @endif
    </div>
@endif
@if (session('error') || $errors->any())
    <div class="flash bad" role="alert">{{ session('error') ?? $errors->first() }}</div>
@endif
