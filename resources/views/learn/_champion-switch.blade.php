{{-- Switch between the champion encyclopedia and the group's own champion statistics. $on is 'wiki' or 'group'. --}}
<div class="inline-flex overflow-hidden rounded-xl border border-slate-700" role="group" aria-label="Jenis halaman champion">
    @foreach (['wiki' => ['Ensiklopedia', route('learn.champions')], 'group' => ['Champion grup', route('champions')]] as $key => [$label, $href])
        <a href="{{ $href }}" @if ($on === $key) aria-current="page" @endif
           @class(['px-3.5 py-1.5 text-[13px] font-bold', 'bg-sky-900 text-sky-100' => $on === $key, 'text-slate-400 hover:text-slate-200' => $on !== $key])>{{ $label }}</a>
    @endforeach
</div>
