{{-- The three sections of the admin area. Pass $active: player | member | bank | video. --}}
@php
    $waitingMembers = \App\Models\Member::where('status', \App\Models\Member::WAITING)->count();
    $waitingLoans = \App\Models\Loan::where('status', \App\Models\Loan::PENDING)->count();
    $waitingVideos = \App\Models\Video::where('hidden', false)->where(fn ($query) => $query->whereNull('topic')->orWhere('topic_guessed', true))->count();
    $sections = [
        'player' => ['👥 Player', route('admin.dashboard'), 0],
        'member' => ['🙋 Member', route('admin.members'), $waitingMembers],
        'bank' => ['🏦 Bank', route('admin.bank'), $waitingLoans],
        'video' => ['🎬 Video', route('admin.videos'), $waitingVideos],
    ];
@endphp
<nav class="mt-3.5 flex gap-1 overflow-x-auto border-b border-slate-800 no-scrollbar" aria-label="Bagian admin">
    @foreach ($sections as $key => [$label, $url, $badge])
        <a href="{{ $url }}" @if ($active === $key) aria-current="page" @endif
           @class(['-mb-px flex items-center gap-1.5 whitespace-nowrap border-b-[3px] px-4 py-2.5 text-sm font-extrabold transition', 'border-sky-400 text-white' => $active === $key, 'border-transparent text-slate-400 hover:text-white' => $active !== $key])>
            {{ $label }}
            @if ($badge > 0)<span class="rounded-full bg-rose-600 px-1.5 text-[11px] font-extrabold text-white">{{ $badge }}</span>@endif
        </a>
    @endforeach
</nav>
