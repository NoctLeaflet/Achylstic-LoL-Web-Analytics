{{-- Weekly challenge badges: mission key => times won. --}}
@props(['badges'])

<span {{ $attributes->class(['flex flex-wrap gap-1']) }}>
    @foreach ($badges as $key => $times)
        @php $mission = \App\Services\Challenges\ChallengeCatalog::MISSIONS[$key]; @endphp
        <span class="rounded-full border border-slate-800 bg-slate-950 px-2 py-0.5 text-xs font-bold text-slate-200" title="{{ $mission['name'] }}">
            <span aria-hidden="true">{{ $mission['icon'] }}</span> <span class="sr-only">{{ $mission['name'] }}</span>{{ $times }}
        </span>
    @endforeach
</span>
