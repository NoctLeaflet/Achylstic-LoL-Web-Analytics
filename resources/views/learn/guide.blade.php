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
                    @if ($role['group']['king'])
                        <span class="mt-2.5 block rounded-xl border border-white/10 bg-slate-950/70 px-2 py-1.5 text-left text-[11.5px] text-slate-300">
                            <span class="block text-[10px] font-extrabold uppercase tracking-wider text-amber-400">👑 Jagoan {{ $role['name'] }}</span>
                            <b class="text-[13px] text-white">{{ $role['group']['king']['name'] }}</b> · {{ $role['group']['king']['value'] }}% menang
                        </span>
                    @else
                        <span class="mt-2.5 block rounded-xl border border-white/10 bg-slate-950/50 px-2 py-1.5 text-left text-[11px] text-slate-500">
                            <span class="block text-[10px] font-extrabold uppercase tracking-wider">👑 Belum ada jagoan</span>
                            Belum ada yang main {{ \App\Services\Stats\GuideCallouts::MIN_ROLE_GAMES }} game di sini.
                        </span>
                    @endif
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

                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <section class="rounded-xl border border-rose-900 bg-rose-950/60 px-3 py-2.5 text-rose-100">
                                <h3 class="mb-1 text-[11px] font-extrabold uppercase tracking-wider text-rose-400">❌ Kesalahan yang sering terjadi</h3>
                                <ul class="list-disc space-y-0.5 pl-4 text-[12.5px]">@foreach ($role['mistakes'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                            </section>
                            <section class="rounded-xl border border-green-900 bg-green-950/60 px-3 py-2.5 text-green-100">
                                <h3 class="mb-1 text-[11px] font-extrabold uppercase tracking-wider text-green-400">✅ Tips cepat</h3>
                                <ul class="list-disc space-y-0.5 pl-4 text-[12.5px]">@foreach ($role['tips'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                            </section>
                        </div>

                        {{-- The friends of the group, last so the guide itself comes first --}}
                        @php
                            $rows = [
                                ['king', '👑 Jagoan '.$role['name'], 'text-amber-400', '%'],
                                ['most', '🧭 Paling betah di '.$role['name'], 'text-sky-300', ' game'],
                                ['deaths', '💀 Paling sering mati di '.$role['name'], 'text-rose-400', ' mati'],
                            ];
                        @endphp
                        @if (collect($role['group'])->filter()->isNotEmpty())
                            <section class="rounded-2xl border border-pink-800 bg-linear-to-br from-pink-950 to-indigo-950 p-3">
                                <h3 class="mb-1 text-[12px] font-extrabold uppercase tracking-wider text-pink-300">👥 Di grup kalian · 30 hari terakhir</h3>
                                @foreach ($rows as [$kind, $label, $color, $unit])
                                    @if ($role['group'][$kind])
                                        <div class="flex items-center gap-2.5 border-t border-white/10 py-2 first-of-type:border-t-0">
                                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-pink-900 text-sm font-black text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($role['group'][$kind]['name'], 0, 1)) }}</span>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-[10.5px] font-black uppercase tracking-wider {{ $color }}">{{ $label }}</p>
                                                <p class="text-[12.5px] italic text-pink-100">{{ $role['group'][$kind]['text'] }}</p>
                                            </div>
                                            <b class="shrink-0 text-sm text-white">{{ $role['group'][$kind]['value'] }}{{ $unit }}</b>
                                        </div>
                                    @endif
                                @endforeach
                            </section>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Terms: grouped, with a search box and an example sentence each --}}
    <div x-data="{ q: '', cat: 'all', empty: false }" x-effect="q; cat; $nextTick(() => empty = ! [...$el.querySelectorAll('[data-term]')].some((card) => card.offsetParent !== null))">
        <h2 class="mt-7 text-lg font-semibold text-white">Istilah sehari-hari</h2>
        <p class="text-sm text-slate-400">Dikelompokkan supaya mudah dicari. Tiap istilah punya contoh kalimat seperti yang dipakai teman-teman.</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <label class="sr-only" for="term-search">Cari istilah</label>
            <input id="term-search" type="search" x-model="q" placeholder="🔍 Cari istilah (gank, cs, kite...)" autocomplete="off"
                   class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500 sm:w-72">
            <div class="flex flex-wrap gap-1.5">
                <button type="button" @click="cat = 'all'" :class="cat === 'all' ? 'border-sky-400 bg-sky-500/20 text-white' : 'border-slate-700 bg-slate-900 text-slate-400'" class="rounded-full border px-3 py-1 text-xs font-bold">Semua · {{ collect($terms)->sum(fn ($group) => count($group['items'])) }}</button>
                @foreach ($terms as $key => $group)
                    <button type="button" @click="cat = '{{ $key }}'" :class="cat === '{{ $key }}' ? 'text-white' : 'border-slate-700 bg-slate-900 text-slate-400'"
                            :style="cat === '{{ $key }}' ? 'border-color: {{ $group['color'] }}; background: color-mix(in srgb, {{ $group['color'] }} 22%, #0b1224)' : ''"
                            class="rounded-full border px-3 py-1 text-xs font-bold"><span aria-hidden="true">{{ $group['icon'] }}</span> {{ $group['label'] }}</button>
                @endforeach
            </div>
        </div>

        <p x-show="empty" x-cloak class="mt-4 rounded-xl border border-dashed border-slate-700 px-4 py-6 text-center text-sm text-slate-400">Tidak ada istilah yang cocok. Coba kata lain.</p>

        @foreach ($terms as $key => $group)
            <div x-show="cat === 'all' || cat === '{{ $key }}'">
                <div x-effect="q; $nextTick(() => $el.hidden = ! [...$el.querySelectorAll('[data-term]')].some((card) => card.style.display !== 'none'))">
                    <h3 class="mb-2 mt-5 flex items-center gap-2 text-base font-extrabold" style="color: {{ $group['color'] }}">
                        <span class="grid size-8 place-items-center rounded-xl text-base" style="background: color-mix(in srgb, {{ $group['color'] }} 22%, #0b1224)" aria-hidden="true">{{ $group['icon'] }}</span>
                        {{ $group['label'] }} <small class="text-xs font-semibold text-slate-500">· {{ $group['hint'] }}</small>
                    </h3>
                    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($group['items'] as [$term, $abbr, $meaning, $example])
                            <div data-term data-text="{{ mb_strtolower($term.' '.$abbr.' '.$meaning.' '.$example) }}" x-show="q === '' || $el.dataset.text.includes(q.toLowerCase().trim())"
                                 class="rounded-2xl border border-slate-800 p-3.5" style="border-left: 4px solid {{ $group['color'] }}; background: linear-gradient(180deg, color-mix(in srgb, {{ $group['color'] }} 9%, #0f172a), #0f172a)">
                                <b class="text-[15px]" style="color: {{ $group['color'] }}">{{ $term }}</b>@if ($abbr)<span class="ml-1.5 text-[11px] font-semibold text-slate-500">{{ $abbr }}</span>@endif
                                <p class="mt-0.5 text-[13px] text-slate-300">{{ $meaning }}</p>
                                <q class="mt-1.5 block rounded-lg bg-slate-950/70 px-2.5 py-1.5 text-xs italic text-slate-400" style="quotes: none"><span class="not-italic" aria-hidden="true">💬</span> "{{ $example }}"</q>
                                @foreach ($relatedVideos[$term] ?? [] as $video)
                                    <a href="{{ route('learn.videos', ['video' => $video->video_id]) }}" class="mt-1.5 flex items-center gap-2 rounded-lg border border-violet-500/30 bg-violet-500/10 px-2.5 py-1.5 text-xs font-semibold text-violet-200 transition hover:border-violet-400 hover:bg-violet-500/20">
                                        <span aria-hidden="true">▶</span><span class="min-w-0 flex-1 truncate">{{ $video->title }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Common mistakes of every role, each with a joke about the friend who does it most --}}
    <div x-data="{ group: 'all' }">
        <h2 class="mt-9 text-lg font-semibold text-white">Kesalahan yang sering dilakukan</h2>
        <p class="text-sm text-slate-400">Berlaku untuk semua role. Tiap kartu menunjukkan yang salah, yang benar, alasannya, dan celetukan dari data kalian (30 hari terakhir).</p>
        <div class="mt-3 flex flex-wrap gap-1.5">
            <button type="button" @click="group = 'all'" :class="group === 'all' ? 'border-sky-400 bg-sky-500/20 text-white' : 'border-slate-700 bg-slate-900 text-slate-400'" class="rounded-full border px-3 py-1 text-xs font-bold">Semua · {{ count($mistakes) }}</button>
            @foreach (collect($mistakes)->unique('group') as $m)
                <button type="button" @click="group = '{{ $m['group'] }}'" :class="group === '{{ $m['group'] }}' ? 'text-white' : 'border-slate-700 bg-slate-900 text-slate-400'"
                        :style="group === '{{ $m['group'] }}' ? 'border-color: {{ $m['color'] }}; background: color-mix(in srgb, {{ $m['color'] }} 22%, #0b1224)' : ''"
                        class="rounded-full border px-3 py-1 text-xs font-bold">{{ $m['group'] }}</button>
            @endforeach
        </div>

        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($mistakes as $i => $m)
                <article x-show="group === 'all' || group === '{{ $m['group'] }}'" class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900">
                    <header class="flex items-center gap-2.5 border-b border-slate-800 px-3.5 py-2.5" style="background: linear-gradient(90deg, color-mix(in srgb, {{ $m['color'] }} 18%, #0f172a), #0f172a)">
                        <span class="grid size-7 shrink-0 place-items-center rounded-lg text-sm font-black text-slate-950" style="background: {{ $m['color'] }}">{{ $i + 1 }}</span>
                        <h3 class="flex-1 text-sm font-bold leading-tight text-white">{{ $m['title'] }}</h3>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide" style="color: {{ $m['color'] }}; background: color-mix(in srgb, {{ $m['color'] }} 18%, #0b1224)">{{ $m['group'] }}</span>
                    </header>
                    <div class="grid gap-2 p-3.5 text-[13px]">
                        <div class="rounded-xl border border-rose-900 bg-rose-950/60 px-3 py-2 text-rose-100"><b class="block text-[11px] uppercase tracking-wider text-rose-400">❌ Salah</b>{{ $m['wrong'] }}</div>
                        <div class="rounded-xl border border-green-900 bg-green-950/60 px-3 py-2 text-green-100"><b class="block text-[11px] uppercase tracking-wider text-green-400">✅ Benar</b>{{ $m['right'] }}</div>
                        <p class="text-xs text-slate-400"><span aria-hidden="true">💡</span> {{ $m['why'] }}</p>
                        @if ($m['callout'])
                            <div class="flex items-center gap-2 rounded-xl border px-2.5 py-1.5 text-xs italic {{ $m['callout_player'] ? 'border-pink-800 bg-linear-to-r from-pink-950 to-indigo-950 text-pink-100' : 'border-slate-700 bg-slate-950/70 text-slate-400' }}">
                                @if ($m['callout_player'])
                                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-pink-900 text-xs font-black not-italic text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($m['callout_player'], 0, 1)) }}</span>
                                @endif
                                <span>{{ $m['callout'] }}</span>
                            </div>
                        @endif
                        <span class="text-[11px] font-extrabold text-amber-400">{{ $m['freq'] >= 2 ? '🔥 ' : '' }}{{ [1 => 'Cukup sering', 2 => 'Sering', 3 => 'Sering banget'][$m['freq']] }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
    @include('learn._footer')
@endsection
