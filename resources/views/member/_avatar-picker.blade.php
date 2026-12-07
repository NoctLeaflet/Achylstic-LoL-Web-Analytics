{{-- Profile picture pop-up. Lists load as JSON (see resources/js/avatar.js); saving is a plain PATCH form. --}}
<div x-show="picker" x-cloak x-transition.opacity.duration.150ms
     class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="picker = false">
    <div x-data="avatarPicker(@js(['icons' => route('member.avatar.icons'), 'champions' => route('member.avatar.champions'), 'skins' => url('/akun/ikon/champion')]))"
         class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Pilih ikon profil">
        <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
            <h2 class="flex-1 text-lg font-bold text-white">🖼️ Pilih ikon profil</h2>
            <button type="button" @click="picker = false" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
        </div>

        <div class="overflow-y-auto px-4 pb-4 pt-3">
            @error('avatar') <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">{{ $message }}</p> @enderror

            <div class="flex gap-1.5" role="tablist">
                <button type="button" role="tab" @click="switchTab('icon')" :aria-selected="tab === 'icon'" class="rounded-lg border border-slate-800 px-3 py-1.5 text-[13px] font-bold text-slate-400 hover:text-slate-200 aria-selected:border-sky-700 aria-selected:bg-sky-900 aria-selected:text-sky-100">Ikon</button>
                <button type="button" role="tab" @click="switchTab('champion')" :aria-selected="tab === 'champion'" class="rounded-lg border border-slate-800 px-3 py-1.5 text-[13px] font-bold text-slate-400 hover:text-slate-200 aria-selected:border-sky-700 aria-selected:bg-sky-900 aria-selected:text-sky-100">Champion dan skin</button>
            </div>

            <input type="search" x-model="query" @input="search()" :placeholder="tab === 'icon' ? 'Cari nomor ikon' : 'Cari champion'" class="{{ $field }}" aria-label="Cari">

            <div class="mt-3 grid grid-cols-5 gap-2 sm:grid-cols-6">
                <template x-for="item in items" :key="item.ref || item.file">
                    <button type="button" @click="tab === 'icon' ? pickIcon(item) : pickChampion(item)" :title="item.name || ('Ikon #' + item.ref)"
                            :class="(tab === 'icon' ? chosen?.ref === item.ref : champion?.file === item.file) ? 'border-pink-400 ring-2 ring-pink-400/30' : 'border-slate-800 hover:border-slate-600'"
                            class="aspect-square overflow-hidden rounded-xl border-2 bg-slate-800">
                        <img :src="item.url" :alt="item.name || ''" loading="lazy" class="size-full object-cover">
                    </button>
                </template>
            </div>
            <p x-show="loading" class="mt-3 text-center text-xs text-slate-500">Memuat...</p>
            <p x-show="!loading && items.length === 0" class="mt-3 rounded-xl border border-dashed border-slate-700 p-4 text-center text-xs text-slate-400">Tidak ada hasil. Data Dragon mungkin belum terjangkau, coba lagi nanti.</p>
            <button type="button" x-show="more && !loading" @click="load(false)" class="{{ $button }} mt-3">Lebih banyak</button>

            <div x-show="tab === 'champion' && champion" class="mt-4">
                <p class="text-xs font-bold text-slate-300">Skin <span x-text="champion?.name"></span></p>
                <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-4">
                    <template x-for="skin in skins" :key="skin.num">
                        <button type="button" @click="pickSkin(skin)" :class="chosen?.url === skin.url ? 'border-pink-400' : 'border-slate-800 hover:border-slate-600'" class="overflow-hidden rounded-xl border-2 bg-slate-950 text-left">
                            <img :src="skin.url" alt="" loading="lazy" class="aspect-square w-full object-cover">
                            <span class="block truncate px-2 py-1 text-[11px] text-slate-400" x-text="skin.name"></span>
                        </button>
                    </template>
                </div>
            </div>

            <form method="POST" action="{{ route('member.avatar.update') }}" class="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-800 pt-3">
                @csrf
                @method('PATCH')
                <input type="hidden" name="type" :value="chosen ? chosen.type : 'none'">
                <input type="hidden" name="ref" :value="chosen ? chosen.ref : ''">
                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                    <template x-if="chosen"><img :src="chosen.url" alt="" class="size-11 rounded-xl border-2 border-pink-400 object-cover"></template>
                    <span class="min-w-0 truncate text-xs text-slate-400" x-text="chosen ? chosen.label : 'Pilih ikon di atas, atau kembali ke huruf.'"></span>
                </div>
                <button type="submit" :disabled="!chosen" class="rounded-xl border border-sky-500 bg-sky-700 px-4 py-2 text-sm font-bold text-white enabled:hover:bg-sky-600 disabled:cursor-not-allowed disabled:border-slate-700 disabled:bg-slate-800 disabled:text-slate-500">Pakai ikon ini</button>
            </form>
            @if ($member->avatar_type)
                <form method="POST" action="{{ route('member.avatar.update') }}" class="mt-2">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="type" value="none">
                    <button type="submit" class="text-xs font-bold text-slate-400 underline hover:text-white">Kembali ke huruf</button>
                </form>
            @endif
        </div>
    </div>
</div>
