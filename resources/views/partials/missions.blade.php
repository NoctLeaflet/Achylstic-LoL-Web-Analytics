{{-- Button and popup of the daily and weekly missions. Data comes from App\Services\Missions\Missions::panel(). --}}
@php
    $nf = fn (int $n) => number_format($n, 0, ',', '.');
    $startOpen = $errors->has('mission') || session('mission_status');
    $startTab = session('mission_tab', 'daily');
    $scopes = ['daily' => 'Harian', 'weekly' => 'Mingguan'];
    $event = $missions['event'];
    $left = \App\Support\Format::remaining((int) now()->diffInSeconds($event['ends'] ?? now()));
@endphp

<div x-data="{ open: {{ $startOpen ? 'true' : 'false' }}, tab: '{{ $startTab }}' }" @keydown.escape.window="open = false" class="mt-3">
    @if ($event)
        <button type="button" @click="open = true; tab = 'event'" class="mb-3 flex w-full items-center gap-3.5 rounded-2xl border border-pink-700/60 bg-gradient-to-r from-pink-950/80 to-slate-900 px-4 py-3 text-left text-white hover:border-pink-500">
            <span class="text-3xl" aria-hidden="true">{{ $event['icon'] }}</span>
            <span class="min-w-0 flex-1">
                <b class="block">Event minggu ini: {{ $event['title'] }} @if ($event['multiplier'] > 1) <span class="ml-1 rounded-full bg-pink-700 px-2 text-[11px] font-extrabold">Hadiah misi ×{{ $event['multiplier'] }}</span> @endif</b>
                <small class="text-pink-100/80">{{ $event['text'] }} Sisa {{ $left }}.</small>
            </span>
            <span class="whitespace-nowrap rounded-full bg-pink-800 px-3 py-1 text-xs font-bold">Lihat misi</span>
        </button>
    @endif

    <button type="button" @click="open = true"
            class="inline-flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm font-bold text-slate-200 hover:border-slate-500">
        📋 Misi hari ini
        @if ($missions['ready'] > 0)
            <span class="grid min-w-5 place-items-center rounded-full bg-rose-600 px-1.5 text-[11px] font-extrabold text-white">{{ $missions['ready'] }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="open = false">
        <div class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Misi">
            <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
                <h2 class="flex-1 text-lg font-bold text-white">📋 Misi</h2>
                <button type="button" @click="open = false" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
            </div>

            <div class="flex gap-1 px-4 pt-3" role="tablist">
                @foreach ($scopes as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                            class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-400 hover:text-white aria-selected:bg-sky-900 aria-selected:text-sky-200">
                        {{ $label }}
                        @if ($missions[$key]['ready'] > 0) <span class="size-2 rounded-full bg-rose-500"></span> @endif
                    </button>
                @endforeach
                @if ($event)
                    <button type="button" role="tab" @click="tab = 'event'" :aria-selected="tab === 'event'"
                            class="flex items-center gap-1.5 rounded-lg border border-pink-800/60 px-3 py-1.5 text-xs font-bold text-pink-200 hover:text-white aria-selected:border-pink-600 aria-selected:bg-pink-900 aria-selected:text-white">
                        {{ $event['icon'] }} Event
                        @if ($event['ready'] > 0) <span class="size-2 rounded-full bg-rose-500"></span> @endif
                    </button>
                @endif
            </div>

            <div class="overflow-y-auto px-4 pb-5 pt-3 text-sm">
                @if (session('mission_status'))
                    <p role="status" class="mb-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-emerald-200">{{ session('mission_status') }}</p>
                @endif
                @error('mission')
                    <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-rose-200">{{ $message }}</p>
                @enderror

                @foreach ($scopes as $scope => $label)
                    @php $data = $missions[$scope]; @endphp
                    <div x-show="tab === '{{ $scope }}'" @if ($scope !== $startTab) x-cloak @endif>
                        <p class="text-xs text-slate-400">
                            @if ($scope === 'daily') Berganti tiap pukul 00.00 WIB. @else Berganti tiap Senin pukul 00.00 WIB. @endif
                            Hadiah yang belum diklaim hangus saat {{ $scope === 'daily' ? 'hari' : 'minggu' }} berakhir (sisa {{ \App\Support\Format::remaining((int) now()->diffInSeconds($data['ends'])) }}).
                        </p>

                        @forelse ($data['missions'] as $mission)
                            <div class="mt-2.5 rounded-xl border {{ $mission['claimed'] ? 'border-slate-800 bg-slate-950/40' : ($mission['done'] ? 'border-emerald-700/60 bg-emerald-950/20' : 'border-slate-800 bg-slate-950/60') }} px-3 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-xl" aria-hidden="true">{{ $mission['icon'] }}</span>
                                    <div class="min-w-0 flex-1">
                                        <b class="block text-white">{{ $mission['title'] }}@if ($mission['boosted'] ?? false) <span class="ml-1 rounded-full bg-pink-700 px-1.5 text-[10px] font-extrabold">×{{ $event['multiplier'] ?? 2 }}</span>@endif</b>
                                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-800"><i class="block h-full {{ $mission['done'] ? 'bg-emerald-400' : 'bg-sky-400' }}" style="width: {{ round($mission['progress'] / $mission['target'] * 100) }}%"></i></div>
                                        <small class="text-[11.5px] text-slate-500">{{ $mission['progress'] }} / {{ $mission['target'] }}</small>
                                    </div>
                                    @if ($mission['claimed'])
                                        <span class="rounded-full bg-slate-800 px-2.5 py-1 text-[11px] font-bold text-slate-400">✓ diklaim</span>
                                    @elseif ($mission['done'])
                                        <form method="POST" action="{{ route('missions.claim') }}">
                                            @csrf
                                            <input type="hidden" name="scope" value="{{ $scope }}">
                                            <input type="hidden" name="mission" value="{{ $mission['key'] }}">
                                            <button type="submit" class="rounded-lg border border-amber-600 bg-amber-800 px-3 py-1.5 text-xs font-extrabold text-white hover:bg-amber-700">Klaim +{{ $nf($mission['reward']) }}</button>
                                        </form>
                                    @else
                                        <span class="rounded-full bg-amber-950 px-2.5 py-1 text-[11px] font-extrabold text-amber-300">+{{ $nf($mission['reward']) }} koin</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="mt-3 rounded-xl border border-dashed border-slate-700 px-4 py-4 text-center text-slate-400">Belum ada misi.</p>
                        @endforelse

                        @php $chest = $data['chest']; @endphp
                        <div class="mt-3 flex items-center gap-2.5 rounded-xl border border-amber-700/50 bg-gradient-to-br from-amber-950/50 to-slate-900 px-3 py-2.5">
                            <span class="text-2xl" aria-hidden="true">🎁</span>
                            <div class="min-w-0 flex-1">
                                <b class="block text-white">{{ $chest['title'] }}</b>
                                <small class="text-[11.5px] text-slate-400">Selesaikan semua misi ({{ $chest['finished'] }} / {{ $chest['total'] }}).</small>
                            </div>
                            @if ($chest['claimed'])
                                <span class="rounded-full bg-slate-800 px-2.5 py-1 text-[11px] font-bold text-slate-400">✓ diklaim</span>
                            @elseif ($chest['done'])
                                <form method="POST" action="{{ route('missions.claim') }}">
                                    @csrf
                                    <input type="hidden" name="scope" value="{{ $scope }}">
                                    <input type="hidden" name="mission" value="chest">
                                    <button type="submit" class="rounded-lg border border-amber-600 bg-amber-800 px-3 py-1.5 text-xs font-extrabold text-white hover:bg-amber-700">Klaim +{{ $nf($chest['reward']) }}</button>
                                </form>
                            @else
                                <span class="rounded-full bg-amber-950 px-2.5 py-1 text-[11px] font-extrabold text-amber-300">+{{ $nf($chest['reward']) }} koin</span>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if ($event)
                    <div x-show="tab === 'event'" x-cloak>
                        <div class="flex items-center gap-3 rounded-2xl border border-pink-700/60 bg-gradient-to-r from-pink-950/80 to-slate-900 px-3.5 py-3">
                            <span class="text-4xl" aria-hidden="true">{{ $event['icon'] }}</span>
                            <div><b class="block text-base text-white">{{ $event['title'] }}</b><small class="text-pink-100/80">Senin {{ $event['ends']->subDays(6)->translatedFormat('j M') }} sampai Minggu {{ $event['ends']->translatedFormat('j M') }} · sisa {{ $left }}</small></div>
                        </div>
                        <p class="mt-2.5 text-xs text-slate-400">@if ($event['multiplier'] > 1) Selama event, hadiah semua misi harian dan mingguan <b class="text-pink-300">dikali {{ $event['multiplier'] }}</b>. @endif Misi champion dan role ada tiap minggu, misi lainnya ikut tema minggu ini.</p>

                        @forelse ($event['missions'] as $mission)
                            <div class="mt-2.5 rounded-xl border {{ $mission['claimed'] ? 'border-slate-800 bg-slate-950/40' : ($mission['done'] ? 'border-emerald-700/60 bg-emerald-950/20' : 'border-pink-900/60 bg-slate-950/60') }} px-3 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    @if ($mission['image'] ?? null)
                                        <img src="{{ $mission['image'] }}" alt="" class="size-9 shrink-0 rounded-lg border border-pink-800">
                                    @else
                                        <span class="text-xl" aria-hidden="true">{{ $mission['icon'] }}</span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <b class="block text-white">{{ $mission['title'] }}</b>
                                        @if (isset($mission['champion_id']) || isset($mission['lane']))
                                            <small class="block text-[11.5px] text-slate-400">Khusus untukmu · Solo/Duo, Flex, atau Normal Draft</small>
                                        @endif
                                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-800"><i class="block h-full {{ $mission['done'] ? 'bg-emerald-400' : 'bg-pink-400' }}" style="width: {{ round($mission['progress'] / $mission['target'] * 100) }}%"></i></div>
                                        <small class="text-[11.5px] text-slate-500">{{ $mission['progress'] }} / {{ $mission['target'] }}</small>
                                    </div>
                                    @if ($mission['claimed'])
                                        <span class="rounded-full bg-slate-800 px-2.5 py-1 text-[11px] font-bold text-slate-400">✓ diklaim</span>
                                    @elseif ($mission['done'])
                                        <form method="POST" action="{{ route('missions.claim') }}">
                                            @csrf
                                            <input type="hidden" name="scope" value="event">
                                            <input type="hidden" name="mission" value="{{ $mission['key'] }}">
                                            <button type="submit" class="rounded-lg border border-amber-600 bg-amber-800 px-3 py-1.5 text-xs font-extrabold text-white hover:bg-amber-700">Klaim +{{ $nf($mission['reward']) }}</button>
                                        </form>
                                    @else
                                        <span class="rounded-full bg-amber-950 px-2.5 py-1 text-[11px] font-extrabold text-amber-300">+{{ $nf($mission['reward']) }} koin</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="mt-3 rounded-xl border border-dashed border-slate-700 px-4 py-4 text-center text-slate-400">{{ $event['needs_link'] ? 'Misi event ini memakai game pemain yang tertaut. Minta admin menautkan akunmu.' : 'Belum ada misi event.' }}</p>
                        @endforelse

                        @if ($event['next'])
                            <p class="mt-3.5 rounded-xl border border-dashed border-slate-700 px-3 py-2 text-xs text-slate-400">Event berikutnya (mulai Senin {{ $event['ends']->addDay()->translatedFormat('j M') }}): <b class="text-slate-200">{{ $event['next'] }}</b></p>
                        @endif
                        <p class="mt-2.5 text-[11.5px] text-slate-500">Hadiah misi khusus tidak ikut dikali. Seperti misi lain, hangus jika tidak diklaim sebelum Minggu berakhir.</p>
                    </div>
                @endif

                @unless ($member->player_id)
                    <p class="mt-3 text-[11.5px] text-slate-500">Misi game (main, menang, Tebak, Kuis) muncul setelah akunmu ditautkan ke pemain.</p>
                @endunless
            </div>
        </div>
    </div>
</div>
