{{-- Menu at the bottom of a phone screen: the four most used pages, the rest behind "Lainnya" in groups. --}}
@php
    $main = [
        ['leaderboard', 'Rank', '🏆', ['leaderboard']],
        ['live', 'Live', '🔴', ['live']],
        ['learn', 'Belajar', '📚', ['learn', 'learn.*', 'champions']],
        ['fun', 'Seru', '🎲', ['fun', 'fun.*']],
    ];
    $groups = [
        'Alat' => [
            ['draft', 'Tim Building', '🧩', ['draft']],
            ['builds', 'Build', '🛠️', ['builds', 'builds.show']],
            ['compare', 'Compare', '📊', ['compare']],
            ['duos', 'Synergy', '💞', ['duos']],
            ['summary', 'Kartu rangkuman', '🎴', ['summary']],
            ['duel', 'Duel 1 lawan 1', '⚔️', ['duel']],
            ['formation', 'Formasi 5 terbaik', '⭐', ['formation']],
        ],
        'Komunitas' => [
            ['matches.index', 'Matches', '📜', ['matches.index']],
            ['members.index', 'Anggota', '👥', ['members.*']],
            ['regions', 'Wilayah', '🗺️', ['regions', 'regions.*']],
            ['ranking', 'Peringkat', '🏆', ['ranking']],
            ['challenges', 'Tantangan', '🎯', ['challenges']],
            ['monthly', 'Rekap bulanan', '📅', ['monthly']],
        ],
    ];
    $inMore = request()->routeIs('matches.index', 'builds', 'builds.show', 'compare', 'summary', 'duel', 'duos', 'draft', 'formation', 'challenges', 'monthly', 'regions', 'regions.*', 'ranking', 'members.*', 'admin.*', 'member.*');
@endphp

<div class="sm:hidden" x-data="{ more: false }" @keydown.escape.window="more = false">
    <div x-show="more" x-cloak class="fixed inset-0 z-20 bg-slate-950/70" @click="more = false"></div>

    <div x-show="more" x-cloak class="fixed inset-x-3 bottom-20 z-30 max-h-[70vh] overflow-y-auto rounded-xl border border-slate-700 bg-slate-900 p-2 text-sm shadow-xl">
        @foreach ($groups as $title => $links)
            <p class="px-3 pb-0.5 pt-2 text-[10.5px] font-bold uppercase tracking-widest text-slate-500">{{ $title }}</p>
            <div class="grid grid-cols-2">
                @foreach ($links as [$route, $label, $icon, $active])
                    <a href="{{ route($route) }}" @class(['rounded-lg px-3 py-2 text-[13px] font-medium', 'bg-slate-800 text-white' => request()->routeIs(...$active), 'text-slate-300' => ! request()->routeIs(...$active)])><span aria-hidden="true">{{ $icon }}</span> {{ $label }}</a>
                @endforeach
            </div>
        @endforeach
        <p class="px-3 pb-0.5 pt-2 text-[10.5px] font-bold uppercase tracking-widest text-slate-500">Akun</p>
        <button type="button" x-data x-show="! $store.install.installed" @click="more = false; $store.install.start()" class="block w-full rounded-lg bg-sky-950/60 px-3 py-2.5 text-left font-semibold text-sky-300">📲 Pasang di HP</button>
        @auth('member')
            <div class="grid grid-cols-2">
                <a href="{{ route('member.wallet') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-[13px] font-bold text-amber-300"><x-poro-coin /> Dompet · {{ number_format(auth('member')->user()->coins, 0, ',', '.') }}</a>
                <a href="{{ route('member.shop') }}" class="rounded-lg px-3 py-2 text-[13px] font-medium text-pink-300">🛍️ Toko</a>
                <a href="{{ route('member.profile') }}" class="rounded-lg px-3 py-2 text-[13px] font-medium text-pink-300">👤 {{ auth('member')->user()->display_name }}</a>
                <form method="POST" action="{{ route('member.logout') }}">
                    @csrf
                    <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-[13px] font-medium text-rose-300">Keluar</button>
                </form>
            </div>
        @else
            <div class="grid grid-cols-2">
                <a href="{{ route('member.login') }}" class="rounded-lg px-3 py-2 text-[13px] font-medium text-pink-300">Masuk</a>
                <a href="{{ route('member.register') }}" class="rounded-lg px-3 py-2 text-[13px] font-medium text-pink-300">Daftar</a>
            </div>
        @endauth
        @auth('admin')
            <a href="{{ route('admin.dashboard') }}" class="block rounded-lg px-3 py-2.5 font-medium text-slate-300">Admin</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="block w-full rounded-lg px-3 py-2.5 text-left font-medium text-rose-300">Keluar</button>
            </form>
        @endauth
    </div>

    {{-- Steps for browsers without an install dialog of their own, such as Safari on iPhone. --}}
    <div x-show="$store.install.help" x-cloak class="fixed inset-0 z-40 flex items-end bg-slate-950/70" @click.self="$store.install.help = false" @keydown.escape.window="$store.install.help = false">
        <div class="w-full rounded-t-2xl border-t border-slate-700 bg-slate-900 p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] text-sm" role="dialog" aria-modal="true" aria-labelledby="install-title">
            <h2 id="install-title" class="text-base font-semibold text-white" x-text="$store.install.ios ? 'Pasang Achylstic di iPhone' : 'Pasang Achylstic di HP'"></h2>
            @foreach ([
                '$store.install.ios' => ['Buka halaman ini di Safari', 'Tekan tombol Bagikan (kotak dengan panah ke atas)', 'Pilih "Tambah ke Layar Utama"', 'Tekan "Tambah"'],
                '! $store.install.ios' => ['Buka menu browser (⋮)', 'Pilih "Instal aplikasi" atau "Tambahkan ke layar utama"', 'Tekan "Instal" atau "Tambah"'],
            ] as $condition => $steps)
                <ol x-show="{{ $condition }}" class="mt-3 space-y-3 text-slate-300">
                    @foreach ($steps as $step)
                        <li class="flex items-center gap-3">
                            <span class="grid size-6 flex-none place-items-center rounded-full bg-sky-600 text-xs font-bold text-white">{{ $loop->iteration }}</span>{{ $step }}
                        </li>
                    @endforeach
                </ol>
            @endforeach
            <button type="button" @click="$store.install.help = false" class="mt-4 w-full rounded-lg border border-slate-700 py-2.5 font-semibold text-white">Mengerti</button>
        </div>
    </div>

    <nav class="site-tabbar fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-slate-800 bg-slate-900/95 pb-[env(safe-area-inset-bottom)] text-center text-[11px] backdrop-blur" aria-label="Navigasi bawah">
        @foreach ($main as [$route, $label, $icon, $active])
            <a href="{{ route($route) }}" @class(['py-2 transition active:scale-90', 'text-sky-300' => request()->routeIs(...$active), 'text-slate-400' => ! request()->routeIs(...$active)])>
                <span class="block text-base leading-tight" aria-hidden="true">{{ $icon }}</span>{{ $label }}
            </a>
        @endforeach
        <button type="button" @click="more = ! more" :aria-expanded="more" @class(['py-2', 'text-sky-300' => $inMore, 'text-slate-400' => ! $inMore])>
            <span class="block text-base leading-tight" aria-hidden="true">☰</span>Lainnya
        </button>
    </nav>
</div>
