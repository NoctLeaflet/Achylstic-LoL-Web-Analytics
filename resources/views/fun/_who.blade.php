{{-- Who plays: the linked player of a logged-in member, else a name picked on this browser. --}}
@if ($viaAccount)
    <div class="mt-3 flex flex-wrap items-center gap-3 rounded-2xl border border-sky-800/60 bg-gradient-to-br from-sky-950/70 to-slate-900 px-4 py-3 text-sm">
        <x-profile-icon :player="$player" size="size-10" />
        <p class="min-w-0 flex-1 text-slate-300">
            Bermain sebagai <b class="text-white">{{ $player->name }}</b> lewat akun <b class="text-white">{{ auth('member')->user()->display_name }}</b>
            <span class="ml-1 rounded-full bg-emerald-950 px-2 py-0.5 text-[11px] font-extrabold text-emerald-300">otomatis</span>
            <span class="block text-xs text-slate-400">Skormu langsung masuk papan peringkat dan bisa ditukar jadi koin di dompet.</span>
        </p>
    </div>
@else
    <form method="POST" action="{{ route('fun.choose') }}" class="mt-3 flex flex-wrap items-center gap-2 text-sm text-slate-400">
        @csrf
        @isset($next) <input type="hidden" name="next" value="{{ $next }}"> @endisset
        <label for="who">Bermain sebagai:</label>
        <select id="who" name="player" onchange="this.form.submit()"
                class="rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
            @unless ($player) <option value="">Pilih namamu...</option> @endunless
            @foreach ($players as $item)
                <option value="{{ $item->id }}" @selected($player && $player->id === $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="rounded-md border border-slate-700 px-3 py-1.5 text-slate-200">Pilih</button></noscript>
        <span class="text-xs text-slate-500">(cukup sekali per browser)</span>
    </form>
    @guest('member')
        <p class="mt-1.5 text-xs text-slate-500">Punya akun member yang sudah ditautkan? <a href="{{ route('member.login') }}" class="font-bold text-pink-300 underline">Masuk</a> dan skormu otomatis ikut akun, tanpa pilih nama.</p>
    @endguest
@endif
