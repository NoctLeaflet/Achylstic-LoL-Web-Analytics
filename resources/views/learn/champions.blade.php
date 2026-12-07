@extends('layouts.app')

@section('title', 'Ensiklopedia champion · '.config('app.name'))
@section('description', 'Semua champion League of Legends: skill, statistik, cerita, dan tips dalam bahasa Indonesia.')

@section('content')
    @php $dragon = app(\App\Services\Riot\DataDragonService::class); @endphp

    <x-page-hero accent="#a78bfa" eyebrow="🐾 Belajar · Champion" title="Ensiklopedia champion" subtitle="Skill, statistik, cerita, dan tips tiap champion." splash="Lux" />
    <div class="mt-3.5">@include('learn._tabs')</div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        @include('learn._champion-switch', ['on' => 'wiki'])
    </div>

    @if ($champions === [])
        <p class="mt-4 rounded-xl border border-amber-900 bg-amber-950/40 p-4 text-sm text-amber-200">Data champion belum bisa diambil dari Data Dragon. Coba lagi beberapa menit lagi.</p>
    @else
        @if ($feature)
            <a href="{{ route('learn.champion', $feature['id']) }}" class="fx-lift group relative mt-4 flex min-h-36 items-end overflow-hidden rounded-2xl border border-slate-700 bg-slate-900">
                <img src="{{ $dragon->championSplash($feature['file']) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-[center_20%] opacity-70 transition duration-500 group-hover:scale-105 motion-reduce:transform-none">
                <span class="absolute inset-0 bg-linear-to-r from-slate-950/95 from-25% via-slate-950/40 to-transparent"></span>
                <span class="relative block p-4">
                    <span class="rounded-full bg-amber-950 px-2.5 py-0.5 text-[11px] font-extrabold text-amber-300">Champion acak hari ini</span>
                    <span class="mt-2 block text-2xl font-semibold text-white">{{ $feature['name'] }}</span>
                    <span class="block text-sm capitalize text-slate-200">{{ $feature['title'] }} · {{ implode(', ', $feature['tags']) }}</span>
                </span>
            </a>
        @endif

        <div x-data="{ q: '', role: '' }">
            <label class="sr-only" for="learn-search">Cari champion</label>
            <input id="learn-search" type="search" x-model="q" placeholder="🔍 Cari champion..." autocomplete="off"
                   class="mt-4 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500 sm:w-80">

            <div class="mt-3 flex flex-wrap gap-1.5">
                <button type="button" @click="role = ''" :class="role === '' ? 'border-sky-600 bg-sky-900 text-sky-100' : 'border-slate-700 bg-slate-900 text-slate-400'" class="rounded-full border px-3 py-1 text-xs font-bold">Semua <span class="ml-0.5 text-slate-500">{{ count($champions) }}</span></button>
                @foreach ($roles as $role => $count)
                    <button type="button" @click="role = '{{ $role }}'" :class="role === '{{ $role }}' ? 'border-sky-600 bg-sky-900 text-sky-100' : 'border-slate-700 bg-slate-900 text-slate-400'" class="rounded-full border px-3 py-1 text-xs font-bold">{{ $role }} <span class="ml-0.5 text-slate-500">{{ $count }}</span></button>
                @endforeach
            </div>

            <div class="mt-4 grid grid-cols-3 gap-2.5 min-[28rem]:grid-cols-4 sm:grid-cols-5 lg:grid-cols-7">
                @foreach ($champions as $champion)
                    <a href="{{ route('learn.champion', $champion['id']) }}"
                       data-name="{{ mb_strtolower($champion['name'].' '.$champion['file']) }}" data-roles="{{ implode(' ', $champion['tags']) }}"
                       x-show="(q === '' || $el.dataset.name.includes(q.toLowerCase().trim())) && (role === '' || $el.dataset.roles.split(' ').includes(role))"
                       class="fx-lift block overflow-hidden rounded-xl border border-slate-800 bg-slate-900 transition hover:border-sky-500">
                        <img src="{{ $dragon->championTile($champion['file']) }}" alt="" loading="lazy" class="aspect-square w-full bg-slate-800 object-cover">
                        <span class="block px-2.5 pb-2 pt-1.5">
                            <b class="block truncate text-[13px] text-white">{{ $champion['name'] }}</b>
                            <small class="block truncate text-[11px] text-slate-500">{{ implode(', ', $champion['tags']) }}</small>
                            @if ($champion['difficulty'] > 0)
                                <span class="mt-1 flex gap-0.5" title="Kesulitan {{ $champion['difficulty'] }}/10" aria-hidden="true">
                                    @foreach (range(1, 4) as $dot)
                                        <u class="h-1 w-3 rounded-sm no-underline {{ $champion['difficulty'] >= $dot * 2.5 - 1.25 ? 'bg-amber-400' : 'bg-slate-700' }}"></u>
                                    @endforeach
                                </span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @include('learn._footer')
@endsection
