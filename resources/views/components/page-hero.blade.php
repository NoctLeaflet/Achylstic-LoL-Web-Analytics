{{--
    The banner at the top of a page: a coloured label, the title, a short line, and optional numbers (the slot) over a champion splash.
    Props: accent (any CSS colour), eyebrow, title, subtitle, splash (champion file name such as "Garen").
--}}
@props(['accent' => '#38bdf8', 'eyebrow' => null, 'title', 'subtitle' => null, 'splash' => null, 'lead' => null])
@php $art = $splash ? app(\App\Services\Riot\DataDragonService::class)->championSplash($splash) : null; @endphp
<section {{ $attributes->class(['relative overflow-hidden rounded-3xl border bg-[#0a1030] p-4 sm:p-6']) }} style="border-color: color-mix(in srgb, {{ $accent }} 55%, transparent)">
    @if ($art)
        <img src="{{ $art }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-[center_22%] opacity-50">
    @endif
    <span class="absolute inset-0" aria-hidden="true" style="background:linear-gradient(90deg,#020617f2 28%,#02061799 68%,#02061744)"></span>

    <div class="relative">
        @if ($eyebrow)
            <p class="text-[11px] font-black uppercase tracking-[0.14em]" style="color: {{ $accent }}">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-white sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle || $lead)
            <p class="mt-1 max-w-xl text-sm text-slate-300">{{ $lead ?? $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
