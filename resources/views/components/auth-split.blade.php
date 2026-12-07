{{-- Login and sign-up layout: champion art with a greeting next to the form (a band above it on a phone). --}}
@props(['heading', 'text', 'splash' => 'Ryze'])
@php $art = app(\App\Services\Riot\DataDragonService::class)->championSplash($splash); @endphp
<div class="mx-auto mt-2 w-full max-w-3xl sm:mt-8">
    <div class="grid overflow-hidden rounded-3xl border border-indigo-900/70 bg-slate-900 sm:grid-cols-2">
        <div class="relative min-h-28 bg-[#0f0b2e] sm:min-h-96">
            @if ($art)
                <img src="{{ $art }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-[center_20%]">
            @endif
            <span class="absolute inset-0 bg-linear-to-t from-slate-950/90 to-slate-950/10" aria-hidden="true"></span>
            <div class="absolute inset-x-5 bottom-4">
                <p class="text-lg font-bold text-white sm:text-xl">{{ $heading }}</p>
                <p class="mt-0.5 hidden text-sm text-slate-300 sm:block">{{ $text }}</p>
            </div>
        </div>
        <div class="p-5 sm:p-7">{{ $slot }}</div>
    </div>
</div>
