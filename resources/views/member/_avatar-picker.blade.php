{{-- Profile pop-up: pick one of the icons and banners the member owns. Everything is rendered by the server. --}}
<div x-show="picker" x-cloak x-transition.opacity.duration.150ms
     class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="picker = false">
    <div x-data="{ tab: '{{ $errors->has('banner') ? 'banner' : 'icon' }}' }"
         class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Ikon dan banner profil">
        <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
            <h2 class="flex-1 text-lg font-bold text-white">🖼️ Ikon dan banner</h2>
            <button type="button" @click="picker = false" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
        </div>

        <div class="overflow-y-auto px-4 pb-4 pt-3">
            @error('avatar') <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">{{ $message }}</p> @enderror
            @error('banner') <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">{{ $message }}</p> @enderror

            <div class="flex gap-1.5" role="tablist">
                <button type="button" role="tab" @click="tab = 'icon'" :aria-selected="tab === 'icon'" class="rounded-lg border border-slate-800 px-3 py-1.5 text-[13px] font-bold text-slate-400 hover:text-slate-200 aria-selected:border-sky-700 aria-selected:bg-sky-900 aria-selected:text-sky-100">Ikon · {{ count($collection['icons']) }}</button>
                <button type="button" role="tab" @click="tab = 'banner'" :aria-selected="tab === 'banner'" class="rounded-lg border border-slate-800 px-3 py-1.5 text-[13px] font-bold text-slate-400 hover:text-slate-200 aria-selected:border-sky-700 aria-selected:bg-sky-900 aria-selected:text-sky-100">Banner · {{ count($collection['banners']) }}</button>
            </div>

            {{-- Icons --}}
            <div x-show="tab === 'icon'">
                <div class="mt-3 grid grid-cols-5 gap-2 sm:grid-cols-6">
                    @foreach ($collection['icons'] as $item)
                        <form method="POST" action="{{ route('member.avatar.update') }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="type" value="icon">
                            <input type="hidden" name="ref" value="{{ $item['ref'] }}">
                            <button type="submit" title="{{ $item['label'] }} · {{ $item['name'] }}" aria-label="Pakai {{ $item['name'] }}"
                                    @class(['block aspect-square w-full overflow-hidden rounded-xl border-2 bg-slate-800', 'ring-2 ring-white ring-offset-2 ring-offset-slate-900' => $member->avatar_type === 'icon' && $member->avatar_ref === $item['ref']]) style="border-color: {{ $item['color'] }}">
                                <img src="{{ $item['url'] }}" alt="" loading="lazy" class="size-full object-cover">
                            </button>
                        </form>
                    @endforeach
                </div>
                @if ($member->avatar_type)
                    <form method="POST" action="{{ route('member.avatar.update') }}" class="mt-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="type" value="none">
                        <button type="submit" class="text-xs font-bold text-slate-400 underline hover:text-white">Kembali ke huruf</button>
                    </form>
                @endif
                <p class="mt-3 text-xs text-slate-400">Mau ikon lain? <a href="{{ route('fun.gacha') }}" class="font-bold text-slate-200 underline">Tarik di Gacha</a>.</p>
            </div>

            {{-- Banners --}}
            <div x-show="tab === 'banner'" x-cloak>
                @if ($collection['banners'] === [])
                    <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-4 text-center text-sm text-slate-400">Belum punya banner. <a href="{{ route('fun.gacha') }}" class="font-bold text-slate-200 underline">Tarik di Gacha</a> untuk mendapatkannya.</p>
                @else
                    <div class="mt-3 grid grid-cols-2 gap-2.5">
                        @foreach ($collection['banners'] as $item)
                            <form method="POST" action="{{ route('member.banner.update') }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="ref" value="{{ $item['ref'] }}">
                                <button type="submit" aria-label="Pakai banner {{ $item['name'] }}"
                                        @class(['relative block w-full overflow-hidden rounded-xl border-2 text-left', 'ring-2 ring-white ring-offset-2 ring-offset-slate-900' => $member->banner_ref === $item['ref']]) style="border-color: {{ $item['color'] }}">
                                    <img src="{{ $item['url'] }}" alt="" loading="lazy" class="h-20 w-full object-cover object-[center_20%]">
                                    <span class="absolute inset-x-0 bottom-0 truncate bg-slate-950/80 px-2 py-0.5 text-[11px] font-bold text-white">{{ $item['name'] }}</span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
                @if ($member->banner_ref)
                    <form method="POST" action="{{ route('member.banner.update') }}" class="mt-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="ref" value="">
                        <button type="submit" class="text-xs font-bold text-slate-400 underline hover:text-white">Kembali ke gradien</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
