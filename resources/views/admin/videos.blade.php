@extends('layouts.app')

@section('title', 'Video · Admin · '.config('app.name'))

@section('content')
    @php
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
        $select = 'rounded-lg border border-slate-700 bg-slate-950 px-2 py-1.5 text-xs text-white focus:border-sky-400 focus:outline-none';
        // Needs the admin: no topic yet, or a topic that was only guessed from the title.
        $waiting = $videos->where('hidden', false)->filter(fn ($video) => $video->topic === null || $video->topic_guessed)->count();
    @endphp

    @include('admin._banner')
    @include('admin._tabs', ['active' => 'video'])

    @if (session('status'))
        <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert" class="mt-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ $errors->first() }}</p>
    @endif

    <div class="mt-3 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-800 bg-slate-900 px-4 py-3">
        <p class="min-w-0 flex-1 text-sm text-slate-300">{{ $videos->count() }} video · <b class="{{ $waiting > 0 ? 'text-amber-300' : 'text-slate-200' }}">{{ $waiting }} perlu dicek</b> (belum punya topik atau topiknya masih tebakan). Video baru diambil otomatis tiap jam dan diumumkan ke Discord.</p>
        <form method="POST" action="{{ route('admin.videos.sync') }}">@csrf
            <button type="submit" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-1.5 text-xs font-bold text-slate-200 hover:border-slate-400">Ambil video baru sekarang</button>
        </form>
    </div>

    <div class="mt-3 space-y-2">
        @forelse ($videos as $video)
            <div @class(['flex flex-wrap items-center gap-3 rounded-2xl border bg-slate-900 p-3', 'border-amber-700/60' => ($video->topic === null || $video->topic_guessed) && ! $video->hidden, 'border-slate-800' => ($video->topic !== null && ! $video->topic_guessed) || $video->hidden, 'opacity-60' => $video->hidden])>
                <img src="{{ $video->thumbnail() }}" alt="" loading="lazy" class="aspect-[9/16] h-20 shrink-0 rounded-lg object-cover">
                <div class="min-w-0 flex-1">
                    <a href="{{ $video->watchUrl() }}" target="_blank" rel="noopener" class="font-semibold text-white hover:underline">{{ $video->title }}</a>
                    <p class="text-xs text-slate-400">{{ $video->published_at->copy()->setTimezone($tz)->translatedFormat('j M Y') }}@if ($video->hidden) · <b class="text-rose-300">disembunyikan</b>@endif</p>
                </div>
                <form method="POST" action="{{ route('admin.videos.update', $video) }}" class="flex items-center gap-1.5">@csrf @method('PATCH')
                    <label for="topic_{{ $video->id }}" class="sr-only">Topik {{ $video->title }}</label>
                    <select id="topic_{{ $video->id }}" name="topic" onchange="this.form.submit()" class="{{ $select }}">
                        <option value="">Belum ada topik</option>
                        @foreach ($topics as $key => $info)
                            <option value="{{ $key }}" @selected($video->topic === $key)>{{ $info['icon'] }} {{ $info['label'] }}</option>
                        @endforeach
                    </select>
                    @if ($video->topic_guessed)
                        {{-- Sending the same topic again confirms the guess --}}
                        <button type="submit" class="rounded-lg border border-amber-600/60 bg-amber-500/10 px-2 py-1.5 text-xs font-bold text-amber-200 hover:bg-amber-500/20" title="Tebakan dari judul. Tekan jika sudah benar.">Tebakan, benar?</button>
                    @endif
                </form>
                <form method="POST" action="{{ route('admin.videos.update', $video) }}">@csrf @method('PATCH')
                    <input type="hidden" name="hidden" value="{{ $video->hidden ? 0 : 1 }}">
                    <button type="submit" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs font-bold text-slate-200 hover:border-slate-500">{{ $video->hidden ? 'Tampilkan' : 'Sembunyikan' }}</button>
                </form>
            </div>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-700 px-4 py-8 text-center text-sm text-slate-400">Belum ada video. Tekan "Ambil video baru sekarang".</p>
        @endforelse
    </div>
@endsection