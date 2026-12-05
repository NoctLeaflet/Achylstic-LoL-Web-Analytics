{{-- Content of the "Saran Pelatih" pop-up. $coach comes from App\Services\Stats\PlayerCoach. --}}
@php $minimum = \App\Services\Stats\PlayerCoach::MIN_GAMES; @endphp

@if (! $coach['enough'])
    <p class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">
        @if (in_array($queue, [\App\Enums\MatchQueue::Aram, \App\Enums\MatchQueue::AramMayhem], true))
            {{ $queue->label() }} tidak punya lane, jadi pelatih tidak menilai mode ini. Pilih mode lain di atas halaman.
        @else
            Pelatih butuh minimal {{ $minimum }} game dengan lane untuk menilai. Sekarang baru {{ $coach['games'] }} game ({{ $queueLabel }}).
        @endif
    </p>
@else
    <p class="rounded-r-xl border-l-4 border-indigo-400 bg-slate-950/60 px-3.5 py-2.5 italic text-slate-100">"{{ $coach['verdict'] }}"</p>

    @php $cards = $coach['weaknesses'] ?: array_filter([$coach['sharpen']]); @endphp

    @if ($coach['weaknesses'] === [])
        <p class="mt-3 rounded-xl border border-emerald-700 bg-emerald-950/60 p-4 text-sm text-emerald-100">
            Tidak ada kelemahan yang mencolok: tidak ada angka yang tertinggal {{ (int) round(\App\Services\Stats\PlayerCoach::GAP * 100) }}% atau lebih dari lawan lane.
        </p>
    @endif

    @if ($cards !== [])
        <ul @class(['mt-3 grid gap-3', 'md:grid-cols-2' => count($cards) === 2, 'md:grid-cols-3' => count($cards) === 3])>
            @foreach ($cards as $weak)
                <li class="fx-lift flex flex-col rounded-2xl border p-3.5" style="--fx:{{ $weak['color'] }};border-color:{{ $weak['color'] }};background:linear-gradient(180deg,color-mix(in srgb,{{ $weak['color'] }} 16%,#0b1224),#0b1224 65%)">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-bold text-white"><span aria-hidden="true">{{ $weak['icon'] }}</span> {{ $weak['title'] }}</h3>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-slate-950" style="background:{{ $weak['color'] }}">{{ $weak['priority'] }}</span>
                    </div>
                    <p class="mt-2 flex flex-wrap items-baseline gap-x-2">
                        <span class="text-3xl font-bold tabular-nums" style="color:{{ $weak['color'] }}">{{ $weak['value'] }}</span>
                        <span class="text-xs text-slate-400">{{ $weak['caption'] }}</span>
                    </p>
                    <div class="relative mt-1.5 h-1.5 rounded-full bg-white/10" title="Garis putih = lawan lane">
                        <div class="h-full rounded-full" style="width:{{ $weak['bar'] }}%;background:{{ $weak['color'] }}"></div>
                        <span class="absolute -inset-y-1 w-0.5 bg-white" style="left:{{ $weak['marker'] }}%" aria-hidden="true"></span>
                    </div>
                    <p class="mt-3 text-sm italic text-slate-200"><span aria-hidden="true">💬</span> {{ $weak['joke'] }}</p>
                    <div class="mt-auto pt-3">
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Coba ini</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[13px] text-slate-300">
                            @foreach ($weak['tips'] as $tip)
                                <li>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($coach['praise'])
        <div class="mt-3 flex items-center gap-3 rounded-xl border border-emerald-700 bg-emerald-950/60 px-3.5 py-3">
            <span class="text-2xl" aria-hidden="true">🌟</span>
            <div class="min-w-0">
                <p class="text-sm font-bold text-emerald-300">Yang sudah bagus: {{ $coach['praise']['title'] }}</p>
                <p class="text-[13px] text-emerald-100/80">{{ $coach['praise']['text'] }}</p>
            </div>
        </div>
    @endif
@endif

@if ($coach['role'])
    @php $role = $coach['role']; @endphp
    <section class="mt-3 rounded-2xl border border-cyan-700 p-3.5 sm:p-4" style="background:linear-gradient(135deg,#083344cc,#0b1224 60%)" aria-labelledby="coach-role-heading">
        <div class="flex items-center gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-cyan-400 bg-slate-950 text-xl" aria-hidden="true">{{ $role['icon'] }}</span>
            <div class="min-w-0">
                <h3 id="coach-role-heading" class="font-bold text-cyan-200">Tips role utama: {{ $role['label'] }}</h3>
                <p class="text-xs text-slate-400">{{ $role['games'] }} dari {{ $coach['games'] }} game terakhir · {{ $role['winrate'] }}% menang · andalan {{ implode(', ', $role['champions']) }}</p>
            </div>
        </div>
        <p class="mt-2.5 text-sm italic text-slate-200"><span aria-hidden="true">💬</span> "{{ $role['joke'] }}"</p>
        <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
            @foreach ($role['tips'] as $topic => $tip)
                <div class="rounded-xl border border-cyan-900 bg-slate-950/70 px-3 py-2.5">
                    <p class="text-[11px] font-black uppercase tracking-wider text-cyan-300">{{ $topic }}</p>
                    <p class="mt-1 text-[13px] text-slate-300">{{ $tip }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif

<p class="mt-3 text-[11px] text-slate-500">
    Saran dihitung otomatis dari data match. "Map awareness" hanya bisa diperkirakan dari vision dan jumlah mati, karena posisi pemain tidak disimpan. Support tidak dinilai dari CS dan damage. Game tanpa lane dan remake tidak dihitung. Mengikuti filter mode di atas halaman.
</p>
