@extends('layouts.app')

@section('title', 'Panduan pemula · Belajar · '.config('app.name'))
@section('description', 'Arti istilah League of Legends dan kenalan dengan lima role, dalam bahasa santai.')

@section('content')
    @include('learn._tabs')

    <h1 class="text-2xl font-semibold tracking-tight text-white">🧭 Panduan pemula</h1>
    <p class="mt-1 text-sm text-slate-400">Istilah yang sering dipakai teman-teman, dalam bahasa santai.</p>

    <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
        @foreach ($terms as [$term, $meaning])
            <div class="rounded-xl border border-slate-800 bg-slate-900 px-3.5 py-2.5">
                <b class="text-sky-400">{{ $term }}</b>
                <p class="text-sm text-slate-300">{{ $meaning }}</p>
            </div>
        @endforeach
    </div>

    <h2 class="mt-6 text-lg font-semibold text-white">Mengenal tiap role</h2>
    <div class="mt-2 grid grid-cols-2 gap-2.5 lg:grid-cols-5">
        @foreach ($roles as $role)
            <div class="rounded-2xl border border-cyan-900 bg-linear-to-b from-cyan-950/60 to-slate-900 p-3">
                <span class="text-2xl" aria-hidden="true">{{ $role['icon'] }}</span>
                <b class="block text-cyan-200">{{ $role['name'] }}</b>
                <p class="mt-1 text-xs text-slate-300">{{ $role['text'] }}</p>
            </div>
        @endforeach
    </div>

    @include('learn._footer')
@endsection
