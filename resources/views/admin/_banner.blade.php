@php
    $ddragon = app(\App\Services\Riot\DataDragonService::class);
@endphp
    {{-- Banner with the health of the background work, shown on every admin page. $health comes from the page or from the view composer. --}}
    <section class="relative overflow-hidden rounded-3xl border border-blue-900 bg-[#0a1030] p-5 sm:p-6">
        <img src="{{ $ddragon->championSplash('Ryze') }}" alt="" class="absolute inset-0 size-full object-cover object-[center_22%] opacity-55">
        <span class="absolute inset-0" aria-hidden="true" style="background:linear-gradient(90deg,#0a1030f5 30%,#0a103099 70%,#02061755)"></span>

        <div class="relative">
            <p class="text-[11px] font-black uppercase tracking-[0.14em] text-blue-300"><span aria-hidden="true">⚙️</span> Ruang kendali</p>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-white sm:text-3xl">Halo, {{ auth('admin')->user()->username }}</h1>
            <p class="mt-1 text-sm text-slate-300">Kelola siapa saja yang tampil di leaderboard dan pantau kesehatan sinkronisasi.</p>

            <dl class="mt-4 grid grid-cols-2 gap-2.5 lg:grid-cols-4">
                @foreach ($health as $card)
                    <div class="fx-lift flex flex-col rounded-2xl border bg-slate-950/75 px-3.5 py-3"
                         style="--fx:{{ $card['color'] }};border-color:{{ $card['color'] }};box-shadow:inset 0 -20px 30px -22px {{ $card['color'] }}">
                        <dt class="flex items-center gap-2 text-[10px] uppercase tracking-wider text-slate-300">
                            <span class="size-2 shrink-0 rounded-full" style="background:{{ $card['color'] }};box-shadow:0 0 0 4px {{ $card['color'] }}40" aria-hidden="true"></span>
                            {{ $card['label'] }}
                        </dt>
                        <dd class="mt-1 text-lg font-bold leading-tight" style="color:{{ $card['color'] }}">{{ $card['value'] }}</dd>
                        <dd class="text-[11px] text-slate-400">{{ $card['detail'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
