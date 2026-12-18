@props(['title', 'back' => null, 'backLabel' => null])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>{{ $title }} · RuangStok</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace">
    <a href="#konten" class="ws-skip">Lewati navigasi</a>
    <x-ui.navigation />
    <main id="konten" class="ws-container ws-main">
        @if ($back)
            <a class="ws-back" href="{{ $back }}"><x-icon name="arrow-left" />{{ $backLabel }}</a>
        @endif
        <div class="ws-head">
            <div>
                <h1>{{ $title }}</h1>
                @isset($caption)<div class="ws-sub">{{ $caption }}</div>@endisset
            </div>
            @isset($actions)<div class="ws-actions">{{ $actions }}</div>@endisset
        </div>
        @if (session('success'))
            <x-ui.message>{{ session('success') }}</x-ui.message>
        @endif
        @if (session('error') || $errors->any())
            <x-ui.message error>{{ session('error') ?: $errors->first() }}</x-ui.message>
        @endif
        {{ $slot }}
    </main>
    <x-ui.confirmation />
</body>
</html>
