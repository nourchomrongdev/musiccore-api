<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Listen to {{ $track->title }} by {{ $track->artist_name ?: $track->username ?: 'Music App artist' }} on Music App.">
    <meta property="og:type" content="music.song">
    <meta property="og:title" content="{{ $track->title }} - Music App">
    <meta property="og:description" content="Listen to {{ $track->title }} by {{ $track->artist_name ?: $track->username ?: 'Music App artist' }} on Music App.">
    @if ($track->cover_url)
        <meta property="og:image" content="{{ $track->cover_url }}">
    @endif
    <meta property="og:url" content="{{ request()->url() }}">
    <title>{{ $track->title }} - Music App</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; background: #101015; color: #fff; }
        main { width: min(420px, calc(100% - 40px)); padding: 24px; box-sizing: border-box; border-radius: 20px; background: #1d1d25; text-align: center; }
        img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 14px; background: #30303a; }
        h1 { margin: 20px 0 4px; font-size: 1.5rem; }
        p { margin: 0 0 20px; color: #b7b7c2; }
        audio { width: 100%; margin-bottom: 16px; }
        a { display: block; padding: 12px; border-radius: 12px; background: #7650b5; color: white; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        @if ($track->cover_url)
            <img src="{{ $track->cover_url }}" alt="Cover art for {{ $track->title }}">
        @endif
        <h1>{{ $track->title }}</h1>
        <p>{{ $track->artist_name ?: $track->username ?: 'Unknown artist' }}</p>
        <audio controls preload="none" src="{{ request()->getSchemeAndHttpHost() }}/api/tracks/{{ $track->id }}/stream">Your browser does not support audio playback.</audio>
        <a href="musicapp://track/{{ $track->id }}">Open in Music App</a>
    </main>
</body>
</html>
