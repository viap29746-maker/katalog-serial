@extends('layouts.app')

@section('title', 'Tidak Ditemukan')

@section('content')
    <div class="text-center py-5">
        <div class="display-4 fw-bold text-primary">404</div>
        <p class="lead mb-4">{{ $exception->getMessage() ?: 'Halaman tidak ditemukan.' }}</p>
        <a href="{{ route('serial.index') }}" class="btn btn-primary">Kembali ke pencarian</a>
    </div>
@endsection
