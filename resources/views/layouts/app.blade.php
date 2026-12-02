<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Cari Serial') - {{ config('app.name', 'Katalog Serial') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6fb; min-height: 100vh; display: flex; flex-direction: column; }
        main { flex: 1; }
        .navbar-katalog { background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 60%, #7c3aed 100%); }
        .navbar-katalog .navbar-brand { font-weight: 700; letter-spacing: .3px; }
        .hero { background: linear-gradient(135deg, #312e81, #6d28d9); color: #fff; border-radius: 1rem; }
        .card-serial { border: 0; border-radius: .9rem; overflow: hidden; transition: transform .15s ease, box-shadow .15s ease; }
        .card-serial:hover { transform: translateY(-4px); box-shadow: 0 .75rem 1.5rem rgba(30, 27, 75, .15); }
        .card-serial img { aspect-ratio: 210 / 295; object-fit: cover; background: #e5e7eb; }
        .poster-detail { border-radius: .9rem; width: 100%; max-width: 320px; aspect-ratio: 210 / 295; object-fit: cover; background: #e5e7eb; }
        .badge-genre { background: #ede9fe; color: #5b21b6; font-weight: 500; }
        footer { background: #1e1b4b; color: #c7d2fe; }
        footer a { color: #fff; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-katalog shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="{{ route('serial.index') }}">📺 Katalog Serial</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navUtama">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('serial.index') ? 'active' : '' }}" href="{{ route('serial.index') }}">Cari Serial</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="https://www.tvmaze.com/api" target="_blank" rel="noopener">TVmaze API</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
    @yield('content')
</main>

<footer class="py-3 mt-4">
    <div class="container small text-center">
        Data serial berasal dari <a href="https://www.tvmaze.com/" target="_blank" rel="noopener">TVmaze</a>,
        dilisensikan di bawah <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener">CC BY-SA 4.0</a>.
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
