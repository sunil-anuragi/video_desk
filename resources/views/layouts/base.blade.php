<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Creator video desk</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%230057eb'/%3E%3Cpath d='M12 9l11 7-11 7z' fill='white'/%3E%3C/svg%3E">
    <link rel="preload" href="/fonts/sans.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/desk.css?v={{ filemtime(public_path('desk.css')) }}">
    <script src="/desk.js?v={{ filemtime(public_path('desk.js')) }}" defer></script>
</head>
<body class="{{ $bodyClass ?? '' }}">
@yield('body')
</body>
</html>
