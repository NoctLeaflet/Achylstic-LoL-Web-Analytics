{{-- Winrate per lane, the group records, the top champions and the best duos. --}}
@php
    // One colour per kind of record (full class names, so Tailwind finds them).
    $recordTints = [
        'kills' => ['border-orange-400/40 from-orange-500/15', 'text-orange-300'],
        'assists' => ['border-sky-400/40 from-sky-500/15', 'text-sky-300'],
        'damage' => ['border-pink-400/40 from-pink-500/15', 'text-pink-300'],
        'score' => ['border-yellow-400/40 from-yellow-500/15', 'text-yellow-300'],
        'streak' => ['border-emerald-400/40 from-emerald-500/15', 'text-emerald-300'],
        'deaths' => ['border-rose-400/40 from-rose-500/15', 'text-rose-300'],
    ];
@endphp

<section class="mt-10" aria-labelledby="role-winrate">
    <h2 id="role-winrate" class="text-xl font-semibold tracking-tight text-white">Winrate per role</h2>
    <p class="mt-1 text-sm text-slate-400">Total menang dan kalah semua pemain grup di tiap lane.</p>

    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($roleWinrates as $role)
            <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-4">
                <x-role-icon :role="$role['position']" class="size-5" />
                <span class="sr-only">{{ $role['label'] }}</span>
                @if ($role['winrate'] === null)
                    <p class="mt-2 text-2xl font-extrabold text-slate-600">–</p>
                    <p class="text-xs text-slate-500">Belum ada game</p>
                @else
                    <p @class(['mt-2 text-2xl font-extrabold tabular-nums', 'text-emerald-400' => $role['winrate'] >= 50, 'text-rose-400' => $role['winrate'] < 50])>{{ \App\Support\Format::number($role['winrate']) }}%</p>
                    <p class="text-xs tabular-nums text-slate-500">{{ $role['wins'] }}W {{ $role['losses'] }}L</p>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-800" aria-hidden="true">
                        <div class="h-full rounded-full bg-sky-400" style="width: {{ $role['winrate'] }}%"></div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</section>

@if (count($records) > 0)
    <section class="mt-10" aria-labelledby="records-heading">
        <h2 id="records-heading" class="text-xl font-semibold tracking-tight text-white">Rekor grup</h2>
        <p class="mt-1 text-sm text-slate-400">Catatan terbaik (dan terparah) dari semua match tersimpan.</p>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($records as $record)
                @php
                    [$box, $text] = $recordTints[$record['key']];
                @endphp
                <a href="{{ route('players.show', $record['player']) }}"
                   class="flex items-center gap-3 rounded-xl border bg-gradient-to-br to-slate-900/60 p-4 transition hover:brightness-125 {{ $box }}">
                    <x-champion-icon :name="$record['champion_name']" :id="$record['champion_id']" size="size-12" />
                    <span class="min-w-0">
                        <span class="block text-xs font-bold uppercase tracking-wide {{ $text }}">{{ $record['title'] }}</span>
                        <span class="block text-xl font-extrabold tabular-nums {{ $text }}">{{ $record['value'] }}</span>
                        <span class="block truncate text-xs text-slate-400"><span class="font-semibold text-slate-200">{{ $record['player']->name }}</span> · {{ $record['date']->translatedFormat('j M Y') }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endif

<div class="mt-10 grid gap-4 lg:grid-cols-2">
    <section class="rounded-xl border border-slate-800 bg-slate-900/50 p-4" aria-labelledby="group-champions">
        <h2 id="group-champions" class="text-base font-semibold text-white">Top champion grup</h2>
        <p class="text-xs text-slate-500">Paling sering dimainkan, semua mode.</p>

        @forelse ($topChampions as $champion)
            <div class="mt-3 flex items-center gap-3">
                <x-champion-icon :name="$champion['champion_name']" :id="$champion['champion_id']" size="size-10" />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-white">{{ $champion['champion_name'] }}</p>
                    <p class="truncate text-xs text-slate-500">{{ collect($champion['players'])->map(fn ($p) => $p['player']->name)->implode(', ') }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm tabular-nums text-slate-300">{{ $champion['games'] }} game</p>
                    <p @class(['text-xs font-semibold tabular-nums', 'text-emerald-400' => $champion['winrate'] >= 50, 'text-rose-400' => $champion['winrate'] < 50])>{{ $champion['winrate'] }}%</p>
                </div>
            </div>
        @empty
            <p class="mt-3 text-sm text-slate-500">Belum ada data.</p>
        @endforelse
    </section>

    <section class="rounded-xl border border-slate-800 bg-slate-900/50 p-4" aria-labelledby="best-duos">
        <h2 id="best-duos" class="text-base font-semibold text-white">Duo terbaik</h2>
        <p class="text-xs text-slate-500">Winrate saat satu tim, minimal 3 game bersama.</p>

        @forelse ($duos as $duo)
            <div class="mt-3 flex items-center gap-3">
                <span class="flex -space-x-2">
                    <x-profile-icon :player="$duo['a']" size="size-10" class="ring-2 ring-slate-900" />
                    <x-profile-icon :player="$duo['b']" size="size-10" class="ring-2 ring-slate-900" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-white">{{ $duo['a']->name }} &amp; {{ $duo['b']->name }}</p>
                    <p class="text-xs text-slate-500">{{ $duo['record']['wins'] }}W {{ $duo['record']['losses'] }}L &middot; {{ $duo['record']['games'] }} game</p>
                </div>
                <span @class(['text-sm font-semibold tabular-nums', 'text-emerald-400' => $duo['record']['winrate'] >= 50, 'text-rose-400' => $duo['record']['winrate'] < 50])>{{ \App\Support\Format::number($duo['record']['winrate']) }}%</span>
            </div>
        @empty
            <p class="mt-3 text-sm text-slate-500">Belum ada duo dengan minimal 3 game bersama.</p>
        @endforelse
        <a href="{{ route('duos') }}" class="mt-4 inline-block text-xs font-medium text-sky-300 hover:underline">Lihat semua duo &rarr;</a>
    </section>
</div>
