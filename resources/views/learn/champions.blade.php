@extends('layouts.app')

@section('title', 'Ensiklopedia champion · '.config('app.name'))
@section('description', 'Semua champion League of Legends: skill, statistik, cerita, dan tips dalam bahasa Indonesia.')

@section('content')
    @include('learn._tabs')

    <h1 class="text-2xl font-semibold tracking-tight text-white">🐾 Ensiklopedia champion</h1>

    @if ($champions === [])
        <p class="mt-4 rounded-xl border border-amber-900 bg-amber-950/40 p-4 text-sm text-amber-200">Data champion belum bisa diambil dari Data Dragon. Coba lagi beberapa menit lagi.</p>
    @else
        <p class="mt-1 text-sm text-slate-400">{{ count($champions) }} champion. Tekan salah satu untuk melihat detailnya.</p>

        <div x-data="{ q: '', role: '' }">
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <label class="sr-only" for="learn-search">Cari champion</label>
                <input id="learn-search" type="search" x-model="q" placeholder="🔍 Cari champion..." autocomplete="off"
                       class="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500 sm:w-64">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" @click="role = ''" :class="role === '' ? 'border-sky-500 bg-sky-900 text-sky-200' : 'border-slate-800 bg-slate-900 text-slate-400'" class="rounded-full border px-3 py-1 text-xs font-bold">Semua</button>
                    @foreach ($roles as $role)
                        <button type="button" @click="role = '{{ $role }}'" :class="role === '{{ $role }}' ? 'border-sky-500 bg-sky-900 text-sky-200' : 'border-slate-800 bg-slate-900 text-slate-400'" class="rounded-full border px-3 py-1 text-xs font-bold">{{ $role }}</button>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 grid grid-cols-3 gap-2 min-[28rem]:grid-cols-4 sm:grid-cols-6 lg:grid-cols-8">
                @foreach ($champions as $champion)
                    <a href="{{ route('learn.champion', $champion['id']) }}"
                       data-name="{{ mb_strtolower($champion['name'].' '.$champion['file']) }}" data-roles="{{ implode(' ', $champion['tags']) }}"
                       x-show="(q === '' || $el.dataset.name.includes(q.toLowerCase().trim())) && (role === '' || $el.dataset.roles.split(' ').includes(role))"
                       class="fx-lift block rounded-xl border border-slate-800 bg-slate-900 p-2 text-center text-xs text-slate-200 transition hover:border-sky-500">
                        <x-champion-icon :name="$champion['file']" :id="$champion['id']" size="size-14" class="mx-auto mb-1" />
                        {{ $champion['name'] }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @include('learn._footer')
@endsection
