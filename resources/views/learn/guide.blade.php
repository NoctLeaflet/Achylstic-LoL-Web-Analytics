@extends('layouts.app')

@section('title', 'Panduan pemula · Belajar · '.config('app.name'))
@section('description', 'Arti istilah League of Legends dan panduan tiap role (Top, Jungle, Mid, ADC, Support), dalam bahasa santai.')

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        // Full class names so Tailwind finds them.
        $tones = [
            'orange' => ['card' => 'border-orange-800 from-orange-950 text-orange-200', 'head' => 'from-orange-950', 'level' => 'bg-orange-950 text-orange-300'],
            'green' => ['card' => 'border-green-800 from-green-950 text-green-200', 'head' => 'from-green-950', 'level' => 'bg-green-950 text-green-300'],
            'purple' => ['card' => 'border-purple-800 from-purple-950 text-purple-200', 'head' => 'from-purple-950', 'level' => 'bg-purple-950 text-purple-300'],
            'red' => ['card' => 'border-red-800 from-red-950 text-red-200', 'head' => 'from-red-950', 'level' => 'bg-red-950 text-red-300'],
            'cyan' => ['card' => 'border-cyan-800 from-cyan-950 text-cyan-200', 'head' => 'from-cyan-950', 'level' => 'bg-cyan-950 text-cyan-300'],
        ];
    @endphp

    <x-page-hero accent="#a78bfa" eyebrow="🧭 Belajar · Panduan" title="Panduan pemula" splash="Soraka">
        <x-slot:lead>Mulai dari mengenal role, lalu istilah yang sering dipakai teman-teman.</x-slot:lead>
    </x-page-hero>
    <div class="mt-3.5">@include('learn._tabs')</div>

    {{-- Roles: a card each, a pop-up with the full guide --}}
    <div x-data="{ role: null }" @keydown.escape.window="role = null">
        <h2 class="mt-5 text-lg font-semibold text-white">Mengenal tiap role <span class="text-xs font-normal text-slate-500">· tekan untuk panduan lengkap</span></h2>
        <div class="mt-2 grid grid-cols-2 gap-2.5 lg:grid-cols-5">
            @foreach ($roles as $i => $role)
                <button type="button" @click="role = {{ $i }}" class="fx-lift rounded-2xl border bg-linear-to-b to-slate-900 p-3.5 text-center {{ $tones[$role['tone']]['card'] }}" aria-haspopup="dialog">
                    <span class="block text-3xl" aria-hidden="true">{{ $role['icon'] }}</span>
                    <b class="block text-base">{{ $role['name'] }}</b>
                    <span class="mt-0.5 block text-xs opacity-85">{{ $role['text'] }}</span>
                    <span class="mt-2 inline-block rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-extrabold">Lihat panduan</span>
                </button>
            @endforeach
        </div>

        @foreach ($roles as $i => $role)
            <div x-show="role === {{ $i }}" x-cloak x-transition.opacity.duration.150ms
                 class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="role = null">
                <div class="flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Panduan {{ $role['name'] }}">
                    <div class="flex items-center gap-3 border-b border-slate-800 bg-linear-to-r px-4 py-3.5 to-slate-900 {{ $tones[$role['tone']]['head'] }}">
                        <span class="text-4xl" aria-hidden="true">{{ $role['icon'] }}</span>
                        <h2 class="flex-1 text-xl font-bold text-white">{{ $role['name'] }}</h2>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold {{ $tones[$role['tone']]['level'] }}">Tingkat sulit: {{ strtolower($role['level']) }}</span>
                        <button type="button" @click="role = null" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
                    </div>

                    <div class="space-y-4 overflow-y-auto px-4 pb-5 pt-4 text-sm text-slate-300">
                        <section>
                            <h3 class="mb-1 text-[12px] font-extrabold uppercase tracking-wider text-amber-400">Tugas utama</h3>
                            <p>{{ $role['task'] }}</p>
                        </section>

                        <section>
                            <h3 class="mb-1.5 text-[12px] font-extrabold uppercase tracking-wider text-amber-400">Dari awal sampai akhir</h3>
                            <div class="grid gap-2 sm:grid-cols-3">
                                @foreach ($role['phases'] as [$phase, $text])
                                    <div class="rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2"><b class="block text-xs text-white">{{ $phase }}</b><span class="text-[12.5px]">{{ $text }}</span></div>
                                @endforeach
                            </div>
                        </section>

                        <section>
                            <h3 class="mb-1.5 text-[12px] font-extrabold uppercase tracking-wider text-amber-400">Champion untuk pemula</h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($role['starters'] as [$file, $name])
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-800 bg-slate-950/60 py-0.5 pl-0.5 pr-3 text-xs font-semibold text-slate-200">
                                        <img src="{{ $dragon->championTile($file) }}" alt="" loading="lazy" class="size-6 rounded-full bg-slate-800 object-cover">{{ $name }}
                                    </span>
                                @endforeach
                            </div>
                        </section>

                        <section>
                            <h3 class="mb-1 text-[12px] font-extrabold uppercase tracking-wider text-amber-400">Kesalahan yang sering terjadi</h3>
                            <ul class="list-disc space-y-0.5 pl-5">@foreach ($role['mistakes'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                        </section>

                        <section>
                            <h3 class="mb-1 text-[12px] font-extrabold uppercase tracking-wider text-amber-400">Tips cepat</h3>
                            <ul class="list-disc space-y-0.5 pl-5">@foreach ($role['tips'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                        </section>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Terms with a search box --}}
    <div x-data="{ q: '' }">
        <h2 class="mt-7 text-lg font-semibold text-white">Istilah sehari-hari</h2>
        <label class="sr-only" for="term-search">Cari istilah</label>
        <input id="term-search" type="search" x-model="q" placeholder="🔍 Cari istilah (gank, cs, kite...)" autocomplete="off"
               class="mt-2 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500 sm:w-80">
        <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
            @foreach ($terms as [$term, $meaning])
                <div data-text="{{ mb_strtolower($term.' '.$meaning) }}" x-show="q === '' || $el.dataset.text.includes(q.toLowerCase().trim())" class="rounded-xl border border-slate-800 bg-slate-900 px-3.5 py-2.5">
                    <b class="text-sky-400">{{ $term }}</b>
                    <p class="text-sm text-slate-300">{{ $meaning }}</p>
                </div>
            @endforeach
        </div>
    </div>

    @include('learn._footer')
@endsection
