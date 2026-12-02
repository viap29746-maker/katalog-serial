@extends('layouts.app')

@section('title', $query !== '' ? 'Hasil "'.$query.'"' : 'Cari Serial')

@section('content')
    <section class="hero p-4 p-md-5 mb-4 shadow-sm">
        <h1 class="h3 fw-bold mb-1">Katalog Serial TV</h1>
        <p class="mb-4 opacity-75">Cari serial TV favorit Anda dari database TVmaze.</p>

        <form method="GET" action="{{ route('serial.index') }}" class="row g-2">
            <div class="col-12 col-md-6">
                <input type="text" name="q" value="{{ old('q', $query) }}"
                       class="form-control form-control-lg @error('q') is-invalid @enderror"
                       placeholder="Judul serial, mis. office" aria-label="Kata kunci">
                @error('q')
                    <div class="invalid-feedback d-block text-warning fw-semibold">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-8 col-md-4">
                <select name="genre" class="form-select form-select-lg" aria-label="Filter genre">
                    <option value="">Semua Genre</option>
                    @foreach ($genres as $g)
                        <option value="{{ $g }}" @selected(old('genre', $genre) === $g)>{{ $g }}</option>
                    @endforeach
                </select>
                @error('genre')
                    <div class="invalid-feedback d-block text-warning fw-semibold">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-4 col-md-2 d-grid">
                <button type="submit" class="btn btn-warning btn-lg fw-semibold">Cari</button>
            </div>
        </form>
    </section>

    @if ($error)
        <div class="alert alert-danger" role="alert">{{ $error }}</div>
    @elseif ($query === '')
        <div class="alert alert-info" role="alert">Masukkan judul serial untuk mulai mencari.</div>
    @elseif (count($shows) === 0)
        <div class="alert alert-warning" role="alert">Serial tidak ditemukan. Coba kata lain.</div>
    @else
        <p class="text-muted mb-3">
            Ditemukan {{ count($shows) }} serial untuk "<strong>{{ $query }}</strong>"@if ($genre !== '') dengan genre <strong>{{ $genre }}</strong>@endif.
        </p>

        <div class="row g-4">
            @foreach ($shows as $show)
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card card-serial h-100 shadow-sm">
                        <img src="{{ $show['image']['medium'] ?? asset('images/no-poster.svg') }}"
                             class="card-img-top" alt="Poster {{ $show['name'] ?? 'serial' }}" loading="lazy">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 card-title fw-bold">{{ $show['name'] ?? 'Tanpa judul' }}</h2>
                            <div class="mb-2">
                                @forelse ((array) ($show['genres'] ?? []) as $g)
                                    <span class="badge badge-genre me-1">{{ $g }}</span>
                                @empty
                                    <span class="badge text-bg-light">Genre tidak tersedia</span>
                                @endforelse
                            </div>
                            <ul class="list-unstyled small text-muted mb-3">
                                <li>Bahasa: {{ $show['language'] ?? '-' }}</li>
                                <li>Rating: {{ $show['rating']['average'] ?? '-' }}</li>
                            </ul>
                            @isset($show['id'])
                                <a href="{{ route('serial.show', $show['id']) }}" class="btn btn-primary mt-auto">Lihat detail</a>
                            @endisset
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
