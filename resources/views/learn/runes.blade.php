@extends('layouts.app')

@section('title', 'Rune · Belajar · '.config('app.name'))
@section('description', 'Lima pohon rune League of Legends dan arti tiap rune, dalam bahasa Indonesia.')

@section('content')
    @php $dragon = app(\App\Services\Riot\DataDragonService::class); @endphp

    <x-page-hero accent="#a78bfa" eyebrow="🔮 Belajar · Rune" title="Lima pohon rune" subtitle="Lima pohon rune. Rune utama (keystone) ada di baris pertama tiap pohon." splash="Ryze" />
    <div class="mt-3.5">@include('learn._tabs')</div>

    @if ($tree === null)
        <p class="mt-4 rounded-xl border border-amber-900 bg-amber-950/40 p-4 text-sm text-amber-200">Data rune belum bisa diambil dari Data Dragon. Coba lagi beberapa menit lagi.</p>
    @else
        <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-5">
            @foreach ($trees as $item)
                <a href="{{ route('learn.runes', ['tree' => $item['id']]) }}" @if ($item['id'] === $tree['id']) aria-current="page" @endif
                   @class(['rounded-xl border bg-slate-900 p-2.5 text-center text-xs font-bold', 'border-amber-400 text-white' => $item['id'] === $tree['id'], 'border-slate-800 text-slate-300 hover:border-sky-500' => $item['id'] !== $tree['id']])>
                    <img src="{{ $dragon->perkImage($item['icon']) }}" alt="" class="mx-auto mb-1 size-8">{{ $item['name'] }}
                </a>
            @endforeach
        </div>

        @foreach ($tree['slots'] as $i => $slot)
            <h2 class="mt-5 text-sm font-bold uppercase tracking-wider text-slate-400">{{ $i === 0 ? 'Rune utama (keystone)' : 'Baris '.$i }}</h2>
            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($slot as $rune)
                    <div class="flex gap-3 rounded-xl border border-slate-800 bg-slate-900 p-3">
                        <img src="{{ $dragon->perkImage($rune['icon']) }}" alt="" loading="lazy" class="size-11 flex-none">
                        <div>
                            <b class="text-sm text-white">{{ $rune['name'] }}</b>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $rune['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    @endif

    @include('learn._footer')
@endsection
