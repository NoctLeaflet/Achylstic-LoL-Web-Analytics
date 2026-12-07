@extends('layouts.app')

@section('title', 'Kuis grup · '.config('app.name'))
@section('description', 'Sepuluh pertanyaan baru tiap hari tentang teman-teman satu grup, dihitung dari game yang tersimpan.')

@section('content')
    @php $dragon = app(\App\Services\Riot\DataDragonService::class); @endphp

    @include('fun._tabs')

    <h1 class="text-2xl font-semibold tracking-tight text-white">🧠 Kuis tentang grup</h1>
    <p class="mt-1 text-sm text-slate-400">Sepuluh pertanyaan baru tiap hari dari data game kalian. Tiap jawaban benar {{ $perAnswer }} poin, ikut ke papan skor tebakan.</p>

    <form method="POST" action="{{ route('fun.choose') }}" class="mt-3 flex flex-wrap items-center gap-2 text-sm text-slate-400">
        @csrf
        <input type="hidden" name="next" value="fun.quiz">
        <label for="who">Bermain sebagai:</label>
        <select id="who" name="player" onchange="this.form.submit()"
                class="rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
            @unless ($player) <option value="">Pilih namamu...</option> @endunless
            @foreach ($players as $item)
                <option value="{{ $item->id }}" @selected($player && $player->id === $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="rounded-md border border-slate-700 px-3 py-1.5 text-slate-200">Pilih</button></noscript>
    </form>

    @if (! $ready)
        <p class="mt-5 rounded-xl border border-slate-800 bg-slate-900 p-4 text-sm text-slate-300">Belum cukup data untuk kuis hari ini. Kuis butuh minimal dua teman dan beberapa game yang tersimpan. Coba lagi nanti.</p>
    @elseif (! $player)
        <p class="mt-5 rounded-xl border border-slate-800 bg-slate-900 p-4 text-sm text-slate-300">Pilih namamu di atas untuk mulai bermain.</p>
    @else
        <div class="mt-4 grid items-start gap-4 lg:grid-cols-[1.3fr_1fr]">
            <div class="space-y-4">
                @if ($finished)
                    <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 text-center">
                        <div class="text-5xl" aria-hidden="true">{{ $correct * 2 >= $total ? '🎉' : '😅' }}</div>
                        <div class="mt-1 text-6xl font-extrabold leading-none text-amber-400">{{ $points }}</div>
                        <p class="mt-2 text-sm text-slate-400">{{ $correct }} dari {{ $total }} benar · +{{ $points }} poin ke papan skor</p>
                        <p class="mt-2 text-sm text-slate-200">{{ $correct * 2 >= $total ? 'Lumayan! Kamu cukup mengenal teman-temanmu.' : 'Waktunya lebih sering nongkrong bareng teman.' }}</p>
                        <p class="mt-3 text-xs text-slate-500">Kuis baru besok jam 00.00 WIB. Satu kali main per hari.</p>
                    </section>
                @elseif ($current)
                    <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                        <div class="flex justify-between text-xs text-slate-400">
                            <span>Soal {{ $number }} dari {{ $total }}</span>
                            <span>Benar sejauh ini: {{ $correct }}</span>
                        </div>
                        <div class="my-2.5 flex gap-1" aria-hidden="true">
                            @foreach (range(1, $total) as $step)
                                @php $item = $done[$step - 1] ?? null; @endphp
                                <i @class(['h-1.5 flex-1 rounded-full', 'bg-emerald-400' => $item && $item['right'], 'bg-rose-400' => $item && ! $item['right'], 'bg-amber-400' => ! $item && $step === $number, 'bg-slate-800' => ! $item && $step !== $number])></i>
                            @endforeach
                        </div>

                        <h2 class="mt-3 text-xl font-bold text-white">{{ $current['text'] }}</h2>

                        <form method="POST" action="{{ route('fun.quiz.answer') }}" class="mt-4 grid gap-2.5 sm:grid-cols-2">
                            @csrf
                            @foreach ($current['options'] as $index => $option)
                                <button type="submit" name="option" value="{{ $index }}" class="fx-lift flex items-center gap-2.5 rounded-xl border border-slate-700 bg-slate-950 p-3 text-left hover:border-pink-400">
                                    <span class="grid size-7 flex-none place-items-center rounded-lg bg-slate-800 text-sm font-extrabold text-slate-400">{{ chr(65 + $index) }}</span>
                                    @if ($option['champion'])
                                        <x-champion-icon :name="$option['label']" :id="$option['champion']" size="size-9" />
                                    @endif
                                    <b class="text-white">{{ $option['label'] }}</b>
                                </button>
                            @endforeach
                        </form>
                    </section>
                @endif

                @if ($done !== [])
                    <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                        <h2 class="text-sm font-semibold text-white">Jawabanmu</h2>
                        @foreach (array_reverse($done, true) as $index => $item)
                            <div class="mt-2 border-t border-slate-800 pt-2 text-sm">
                                <div class="flex items-start gap-2">
                                    <span aria-hidden="true">{{ $item['right'] ? '✅' : '❌' }}</span>
                                    <div>
                                        <span class="text-slate-200">{{ $index + 1 }}. {{ $item['text'] }}</span>
                                        <span class="mt-0.5 block text-xs text-slate-400">
                                            Jawaban: <b class="text-emerald-400">{{ $item['options'][$item['answer']]['label'] }}</b>
                                            @unless ($item['right']) · pilihanmu: <b class="text-rose-400">{{ $item['options'][$item['chosen']]['label'] }}</b> @endunless
                                        </span>
                                        <span class="mt-1 block border-l-2 border-amber-400 bg-amber-950/30 px-2 py-1 text-xs text-amber-200">{{ $item['fact'] }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </section>
                @endif
            </div>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Hari ini</h2>
                @forelse ($today as $row)
                    <div class="mt-2 flex items-center gap-2.5 text-sm">
                        <span class="w-6 text-center">{{ ['🥇', '🥈', '🥉'][$loop->index] ?? $loop->iteration }}</span>
                        <x-profile-icon :player="$row['player']" size="size-7" />
                        <span class="flex-1 text-white">{{ $row['player']->name }}</span>
                        <span class="text-slate-300">{{ $row['correct'] }}/{{ $total }} · <b class="text-white">{{ $row['points'] }}</b> poin</span>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-slate-400">Belum ada yang menyelesaikan kuis hari ini.</p>
                @endforelse
                <p class="mt-3 text-xs text-slate-500">Pertanyaannya sama untuk semua dan dihitung dari match yang tersimpan, dicek di server. <a href="{{ route('fun.board') }}" class="font-bold text-sky-400">Papan skor →</a></p>
            </section>
        </div>
    @endif
@endsection
