@extends('layouts.app')

@section('title', $serial['name'] ?? 'Detail Serial')

@section('content')
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('serial.index') }}"
       class="btn btn-outline-secondary mb-4">&larr; Kembali ke pencarian</a>

    @if ($error)
        <div class="alert alert-danger" role="alert">{{ $error }}</div>
    @elseif ($serial)
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-12 col-md-4 text-center">
                        <img src="{{ $serial['image']['original'] ?? $serial['image']['medium'] ?? asset('images/no-poster.svg') }}"
                             class="poster-detail shadow-sm" alt="Poster {{ $serial['name'] }}">
                    </div>
                    <div class="col-12 col-md-8">
                        <h1 class="h2 fw-bold">{{ $serial['name'] }}</h1>

                        <dl class="row mt-3 mb-4">
                            <dt class="col-4 col-lg-3">Bahasa</dt>
                            <dd class="col-8 col-lg-9">{{ $serial['language'] ?? '-' }}</dd>

                            <dt class="col-4 col-lg-3">Genre</dt>
                            <dd class="col-8 col-lg-9">{{ implode(', ', (array) ($serial['genres'] ?? [])) ?: '-' }}</dd>

                            <dt class="col-4 col-lg-3">Status</dt>
                            <dd class="col-8 col-lg-9">{{ $serial['status'] ?? '-' }}</dd>

                            <dt class="col-4 col-lg-3">Rating</dt>
                            <dd class="col-8 col-lg-9">{{ $serial['rating']['average'] ?? '-' }}</dd>
                        </dl>

                        <h2 class="h5 fw-semibold">Ringkasan</h2>
                        <p class="text-secondary">{{ trim(strip_tags($serial['summary'] ?? '')) ?: 'Ringkasan belum tersedia.' }}</p>

                        @if (! empty($serial['url']))
                            <a href="{{ $serial['url'] }}" target="_blank" rel="noopener" class="btn btn-primary">
                                Lihat sumber data di TVmaze
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
