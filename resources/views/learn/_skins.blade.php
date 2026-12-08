{{--
    The skin menu of a champion: the splash arts stand on a cylinder, the chosen one in front and its neighbours
    turned away on both sides (arrows, swipe, keyboard, or click a neighbour). Only the few near the front are
    downloaded. Needs $skins (name, splash) and the "view" state of the champion page.
--}}
<section x-show="view === 'skin'" x-cloak class="mt-4" aria-roledescription="carousel" aria-label="Skin champion"
         x-data="{
             at: 0,
             from: null,
             skins: {{ \Illuminate\Support\Js::from($skins) }},
             go(i) { this.at = (i + this.skins.length) % this.skins.length },
             // Steps from the front, the short way round: -2, -1, 0, 1, 2, ...
             off(i) {
                 const n = this.skins.length, half = Math.floor(n / 2);
                 return ((i - this.at + n + half) % n) - half;
             },
             swipe(x) {
                 if (this.from !== null && Math.abs(x - this.from) > 40) this.go(this.at + (x < this.from ? 1 : -1));
                 this.from = null;
             },
         }"
         @keydown.arrow-left.window="view === 'skin' && go(at - 1)"
         @keydown.arrow-right.window="view === 'skin' && go(at + 1)">
    {{--
        Wider than the page column. --w is the width of the front card (also capped by the screen height); the radius
        of the cylinder and the perspective follow from it.
    --}}
    <div class="relative left-1/2 w-[min(1500px,calc(100vw-2rem))] -translate-x-1/2 overflow-hidden [--w:84cqw] [container-type:inline-size] sm:[--w:min(66cqw,118vh)]"
         @touchstart.passive="from = $event.touches[0].clientX" @touchend.passive="swipe($event.changedTouches[0].clientX)">
        <div class="relative h-[calc(var(--w)*0.59+3.5rem)] [perspective:calc(var(--w)*3.5)]">
            @foreach ($skins as $i => $skin)
                <button type="button" @click="go({{ $i }})" aria-label="{{ $skin['name'] }}"
                        :tabindex="off({{ $i }}) === 0 ? 0 : -1" :aria-hidden="Math.abs(off({{ $i }})) > 2"
                        :style="{
                            transform: `translateX(-50%) translateZ(calc(var(--w) * -1.2)) rotateY(${off({{ $i }}) * 35}deg) translateZ(calc(var(--w) * 1.2)) scale(${off({{ $i }}) === 0 ? 1 : 0.74})`,
                            opacity: Math.abs(off({{ $i }})) > 2 ? 0 : 1,
                            filter: off({{ $i }}) === 0 ? 'none' : 'brightness(0.25) saturate(0.7)',
                            zIndex: 10 - Math.abs(off({{ $i }})),
                            pointerEvents: Math.abs(off({{ $i }})) > 2 ? 'none' : 'auto',
                        }"
                        :class="off({{ $i }}) === 0 ? 'border-amber-400 shadow-[0_0_48px_-6px_rgba(251,191,36,0.55)]' : 'border-slate-800'"
                        class="absolute left-1/2 top-7 block w-(--w) overflow-hidden rounded-2xl border-2 bg-slate-900 outline-none transition-[transform,opacity,filter,box-shadow,border-color] duration-500 focus-visible:ring-2 focus-visible:ring-sky-400 motion-reduce:transition-none">
                    <img :src="Math.abs(off({{ $i }})) <= 2 ? skins[{{ $i }}].splash : null" alt="" loading="lazy" draggable="false" class="aspect-[1215/717] w-full object-cover">
                </button>
            @endforeach
        </div>

        @if (count($skins) > 1)
            <button type="button" @click="go(at - 1)" aria-label="Skin sebelumnya"
                    class="absolute left-1 top-1/2 z-20 flex size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-slate-950/80 text-2xl leading-none text-white hover:bg-slate-950 sm:size-12">‹</button>
            <button type="button" @click="go(at + 1)" aria-label="Skin berikutnya"
                    class="absolute right-1 top-1/2 z-20 flex size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-slate-950/80 text-2xl leading-none text-white hover:bg-slate-950 sm:size-12">›</button>
        @endif
    </div>

    <div class="mt-2 text-center">
        <h2 class="text-lg font-semibold text-white" aria-live="polite" x-text="skins[at].name">{{ $skins[0]['name'] }}</h2>
        <p class="text-xs text-slate-400" x-text="(at + 1) + ' / ' + skins.length">1 / {{ count($skins) }}</p>
    </div>
</section>
