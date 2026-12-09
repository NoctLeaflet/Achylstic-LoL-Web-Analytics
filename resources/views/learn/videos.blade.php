@extends('layouts.app')

@section('title', 'Video guide · Belajar · '.config('app.name'))
@section('description', 'Video pendek guide League of Legends: laning, wave, vision, rotasi, gank, dan tips lain, dalam bahasa Indonesia.')

@section('content')
    @php
        $playable = $videos->map(fn ($v) => ['id' => $v->video_id, 'title' => $v->title, 'url' => $v->watchUrl()])->values();
    @endphp

    <x-page-hero accent="#a78bfa" eyebrow="🎬 Belajar · Video" title="Video guide" splash="Lux">
        <x-slot:lead>Guide singkat tentang laning, rotasi, gank, dan hal kecil yang sering terlewat. Ketuk video untuk memutar.</x-slot:lead>
    </x-page-hero>
    <div class="mt-3.5">@include('learn._tabs')</div>

    @if ($total === 0)
        <p class="mt-5 rounded-2xl border border-dashed border-slate-700 px-4 py-8 text-center text-sm text-slate-400">Belum ada video. Video baru muncul di sini beberapa saat setelah tayang di YouTube.</p>
    @else
        <nav class="mt-4 flex flex-wrap gap-1.5" aria-label="Topik video">
            <a href="{{ route('learn.videos') }}" @if ($topic === null) aria-current="page" @endif
               @class(['rounded-full border px-3 py-1 text-xs font-bold', 'border-violet-400 bg-violet-950 text-white' => $topic === null, 'border-slate-700 bg-slate-900 text-slate-300 hover:border-slate-500' => $topic !== null])>Semua <span class="text-slate-400">{{ $total }}</span></a>
            @foreach ($topics as $key => $info)
                @if ($info['count'] > 0)
                    <a href="{{ route('learn.videos', ['topik' => $key]) }}" @if ($topic === $key) aria-current="page" @endif
                       @class(['rounded-full border px-3 py-1 text-xs font-bold', 'border-violet-400 bg-violet-950 text-white' => $topic === $key, 'border-slate-700 bg-slate-900 text-slate-300 hover:border-slate-500' => $topic !== $key])>{{ $info['icon'] }} {{ $info['label'] }} <span class="text-slate-400">{{ $info['count'] }}</span></a>
                @endif
            @endforeach
        </nav>

        {{-- The player is only built when a video is chosen, so no YouTube code loads before that. --}}
        <div x-data="{ playing: @js($open) }" @keydown.escape.window="playing = null">
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($videos as $i => $video)
                    <button type="button" @click="playing = {{ \Illuminate\Support\Js::from($playable[$i]) }}" aria-haspopup="dialog" aria-label="Putar: {{ $video->title }}"
                            class="fx-lift group relative block aspect-[9/16] overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 text-left hover:border-violet-500">
                        <img src="{{ $video->thumbnail() }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105 motion-reduce:transform-none">
                        <span class="absolute inset-0 bg-linear-to-t from-slate-950 via-slate-950/30 to-transparent" aria-hidden="true"></span>
                        <span class="absolute left-2 top-2 flex flex-wrap gap-1 text-[10.5px] font-extrabold">
                            @if ($video->topic)
                                <span class="rounded-full bg-slate-950/80 px-2 py-0.5 text-slate-200">{{ $video->topicLabel() }}</span>
                            @endif
                            @if ($video->published_at->gt(now()->subDays(7)))
                                <span class="rounded-full bg-rose-600 px-2 py-0.5 text-white">BARU</span>
                            @endif
                        </span>
                        <span class="absolute left-1/2 top-1/2 grid size-12 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-slate-950/70 text-xl text-white transition group-hover:bg-violet-700" aria-hidden="true">▶</span>
                        <span class="absolute inset-x-2.5 bottom-2.5 block text-sm font-bold leading-snug text-white">{{ $video->title }}</span>
                    </button>
                @endforeach
            </div>

            @if ($videos->isEmpty())
                <p class="mt-4 rounded-2xl border border-dashed border-slate-700 px-4 py-6 text-center text-sm text-slate-400">Belum ada video di topik ini.</p>
            @endif

            <div x-show="playing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/90 p-3" @click.self="playing = null" role="dialog" aria-modal="true" aria-label="Pemutar video">
                <div class="flex max-h-full w-full max-w-sm flex-col gap-2">
                    <template x-if="playing">
                        <iframe :src="'https://www.youtube-nocookie.com/embed/' + playing.id + '?autoplay=1&rel=0&playsinline=1'" :title="playing.title"
                                allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"
                                class="aspect-[9/16] max-h-[78vh] w-full rounded-2xl border border-slate-700 bg-black"></iframe>
                    </template>
                    <div class="flex items-center justify-between gap-3">
                        <a :href="playing?.url" target="_blank" rel="noopener" class="text-xs font-bold text-sky-300 hover:text-sky-200">Buka di YouTube ↗</a>
                        <button type="button" @click="playing = null" class="rounded-lg border border-slate-600 bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:border-slate-400">Tutup ✕</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @include('learn._footer')
@endsection