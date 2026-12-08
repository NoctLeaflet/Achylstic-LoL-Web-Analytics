@extends('layouts.app')

@section('title', $champion['name'].' · Belajar · '.config('app.name'))
@section('description', $champion['name'].', '.$champion['title'].': skill, statistik, cerita, dan tips memainkan atau melawannya.')

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        $skills = array_merge(
            [['key' => 'P', 'name' => $champion['passive']['name'], 'description' => $champion['passive']['description'], 'icon' => $champion['passive']['icon'], 'cooldown' => '', 'range' => '']],
            $champion['spells'],
        );
        $stats = [
            ['HP', $champion['stats']['hp']], ['Mana', $champion['stats']['mp']], ['Armor', $champion['stats']['armor']], ['Resist sihir', $champion['stats']['spellblock']],
            ['Damage', $champion['stats']['attackdamage']], ['Jarak serang', $champion['stats']['attackrange']], ['Kecepatan', $champion['stats']['movespeed']], ['Regen HP', $champion['stats']['hpregen']],
        ];
    @endphp

    @include('learn._tabs')

    {{-- Goes back to the page the visitor came from (keeping its filter and scroll); the champion list when there is none. --}}
    <a href="{{ route('learn.champions') }}" x-data
       @click="if (history.length > 1 && document.referrer.startsWith(location.origin + '/')) { $event.preventDefault(); history.back() }"
       class="mb-3 inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm font-bold text-slate-200 hover:border-slate-500 hover:text-white">
        <span aria-hidden="true">←</span> Kembali
    </a>

    <div class="relative flex min-h-56 items-end overflow-hidden rounded-2xl border border-slate-700 bg-slate-900">
        <img src="{{ $dragon->championSplash($champion['file']) }}" alt="" class="absolute inset-0 size-full object-cover object-[center_18%] opacity-75">
        <span class="absolute inset-0 bg-linear-to-r from-slate-950/95 from-20% via-slate-950/30 to-slate-950/60"></span>
        <div class="relative p-5">
            <h1 class="text-3xl font-semibold tracking-tight text-white">{{ $champion['name'] }}</h1>
            <p class="text-sm capitalize text-slate-200">{{ $champion['title'] }}</p>
            <div class="mt-2 flex flex-wrap gap-1.5 text-xs font-bold">
                @foreach ($champion['tags'] as $tag)
                    <span class="rounded-full border border-white/25 bg-slate-950/70 px-2.5 py-0.5">{{ $tag }}</span>
                @endforeach
                @if ($champion['difficulty'] > 0)
                    <span class="rounded-full border border-white/25 bg-slate-950/70 px-2.5 py-0.5">Kesulitan {{ $champion['difficulty'] }}/10</span>
                @endif
            </div>
        </div>
    </div>

    {{-- "#skin" in the address opens the skin menu; replaceState keeps the Kembali button one step. --}}
    <div x-data="{ view: location.hash === '#skin' ? 'skin' : 'info', skill: 1, video: false }">
    @if ($skins !== [])
        <div class="mt-4 inline-flex rounded-lg border border-slate-800 bg-slate-900 p-1 text-sm font-bold">
            <button type="button" @click="view = 'info'; history.replaceState(null, '', location.pathname)" :aria-pressed="view === 'info'"
                    :class="view === 'info' ? 'bg-sky-900 text-white' : 'text-slate-400 hover:text-white'" class="rounded-md px-4 py-1.5">Info</button>
            <button type="button" @click="view = 'skin'; video = false; history.replaceState(null, '', '#skin')" :aria-pressed="view === 'skin'"
                    :class="view === 'skin' ? 'bg-sky-900 text-white' : 'text-slate-400 hover:text-white'" class="rounded-md px-4 py-1.5">Skin ({{ count($skins) }})</button>
        </div>
        @include('learn._skins')
    @endif

    <div x-show="view === 'info'" class="mt-4 grid items-start gap-4 lg:grid-cols-[1.4fr_1fr]">
        <div class="space-y-5">
            <section>
                <div class="mb-2 flex flex-wrap items-baseline justify-between gap-x-3">
                    <h2 class="text-lg font-semibold text-white">Kemampuan</h2>
                    <p class="text-xs text-slate-500">Klik ikon skill untuk melihat videonya</p>
                </div>
                <div class="mb-3 flex gap-2">
                    @foreach ($skills as $i => $skill)
                        <button type="button" @click="skill = {{ $i }}; video = true" :aria-pressed="skill === {{ $i }}" :class="skill === {{ $i }} ? 'border-amber-400' : 'border-slate-800'"
                                class="relative size-12 rounded-xl border-2 bg-slate-900 sm:size-14" title="{{ $skill['name'] }}">
                            @if ($skill['icon'])
                                <img src="{{ $skill['icon'] }}" alt="{{ $skill['name'] }}" loading="lazy" class="size-full rounded-[9px]">
                            @endif
                            <span class="absolute -bottom-2 left-1/2 -translate-x-1/2 rounded-md border border-slate-700 bg-slate-950 px-1.5 text-[10px] font-extrabold text-white">{{ $skill['key'] }}</span>
                        </button>
                    @endforeach
                </div>
                @foreach ($skills as $i => $skill)
                    <div x-show="skill === {{ $i }}" @if ($i !== 1) x-cloak @endif class="rounded-xl border border-slate-800 bg-slate-900 p-4">
                        <h3 class="font-semibold text-amber-400">{{ $skill['key'] }} · {{ $skill['name'] }}</h3>
                        <p class="mt-1 text-sm text-slate-300">{{ $skill['description'] }}</p>
                        @if ($skill['cooldown'] !== '')
                            <p class="mt-2 text-xs text-slate-500">Cooldown {{ $skill['cooldown'] }} detik · Jarak {{ $skill['range'] }}</p>
                        @endif
                    </div>
                @endforeach

                {{-- Inside x-if so a clip is only downloaded after its skill was clicked, and stops when another one is. --}}
                @foreach ($skills as $i => $skill)
                    @php
                        $clip = $dragon->abilityVideo($champion['id'], $skill['key']);
                    @endphp
                    <template x-if="video && skill === {{ $i }}">
                        <div x-data="{ missing: false }" class="mt-3 overflow-hidden rounded-xl border border-slate-700 bg-slate-950">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-800 bg-slate-900 px-3 py-1.5">
                                <p class="truncate text-xs font-bold text-slate-300">Video {{ $skill['key'] }} · {{ $skill['name'] }}</p>
                                <button type="button" @click="video = false" aria-label="Tutup video" class="rounded-md px-2 py-0.5 text-sm text-slate-400 hover:bg-slate-800 hover:text-white">✕</button>
                            </div>
                            <video x-show="! missing" x-init="$el.muted = true; $el.play()?.catch(() => {})" poster="{{ $clip['poster'] }}"
                                   autoplay muted loop playsinline controls preload="metadata" class="aspect-video w-full bg-black">
                                <source src="{{ $clip['webm'] }}" type="video/webm">
                                {{-- The browser tries the sources in order: an error on the last one means none can be played. --}}
                                <source src="{{ $clip['mp4'] }}" type="video/mp4" x-on:error="missing = true">
                            </video>
                            <p x-show="missing" x-cloak class="px-4 py-8 text-center text-sm text-slate-400">Video untuk skill ini belum tersedia.</p>
                        </div>
                    </template>
                @endforeach
            </section>

            <section>
                <h2 class="mb-2 text-lg font-semibold text-white">Statistik dasar</h2>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($stats as [$label, $value])
                        <div class="rounded-xl border border-slate-800 bg-slate-900 px-3 py-2">
                            <span class="block text-[10px] uppercase tracking-wider text-slate-500">{{ $label }}</span>
                            <b class="text-lg text-white">{{ $value !== null ? \App\Support\Format::number((float) $value, floor((float) $value) == (float) $value ? 0 : 1) : '-' }}</b>
                        </div>
                    @endforeach
                </div>
            </section>

            @if ($champion['blurb'] !== '')
                <section>
                    <h2 class="mb-2 text-lg font-semibold text-white">Cerita singkat</h2>
                    <p class="rounded-xl border border-slate-800 bg-slate-900 p-4 text-sm leading-relaxed text-slate-300">{{ trim(strip_tags($champion['blurb'])) }}</p>
                </section>
            @endif
        </div>

        <div class="space-y-3">
            @if ($champion['ally_tips'] !== [])
                <section class="rounded-xl border border-slate-800 bg-slate-900 p-4">
                    <h2 class="font-semibold text-emerald-400">💡 Tips memainkan</h2>
                    <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-slate-300">
                        @foreach ($champion['ally_tips'] as $tip) <li>{{ $tip }}</li> @endforeach
                    </ul>
                </section>
            @endif

            @if ($champion['enemy_tips'] !== [])
                <section class="rounded-xl border border-slate-800 bg-slate-900 p-4">
                    <h2 class="font-semibold text-rose-400">🛡️ Tips melawan</h2>
                    <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-slate-300">
                        @foreach ($champion['enemy_tips'] as $tip) <li>{{ $tip }}</li> @endforeach
                    </ul>
                </section>
            @endif

            <section class="rounded-xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Di grup kita</h2>
                @forelse ($players as $row)
                    <div class="mt-2 flex items-center gap-3">
                        <x-profile-icon :player="$row['player']" size="size-9" />
                        <div>
                            <b class="block text-sm text-white">{{ $row['player']->name }}</b>
                            <span class="text-xs text-slate-400">{{ $row['games'] }} game · {{ $row['winrate'] }}% menang · KDA {{ \App\Support\Format::number($row['kda'], 1) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-slate-400">Belum ada yang memainkan {{ $champion['name'] }} di game yang tersimpan.</p>
                @endforelse
                <a href="{{ route('builds.show', $champion['id']) }}" class="mt-3 block text-sm font-bold text-sky-400 hover:text-sky-300">Lihat build grup →</a>
            </section>
        </div>
    </div>
    </div>

    <p class="mt-5"><a href="{{ route('learn.champions') }}" class="text-sm font-bold text-sky-400 hover:text-sky-300">← Semua champion</a></p>

    @include('learn._footer')
@endsection
