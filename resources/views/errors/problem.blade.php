<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ $title }} — RuangStok</title>
    <link rel="icon" href="/favicon.svg">
    @vite(['resources/css/app.css'])
</head>
<body class="landing">
    <main class="problem">
        <div><x-brand /></div>
        <h1>{{ $code }} · {{ $title }}</h1>
        <p>{{ $message }}</p>
        <div><a class="public-btn compact" href="{{ url('/') }}">Kembali ke beranda</a></div>
    </main>
</body>
</html>
