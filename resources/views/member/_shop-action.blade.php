{{-- The button under a shop item: Terpasang, Pakai, Beli, Saldo kurang or Terkunci. --}}
@php
    $btn = 'mt-2.5 block w-full rounded-lg border px-3 py-1.5 text-center text-[13px] font-extrabold transition';
@endphp
@if ($item['equipped'])
    <span class="{{ $btn }} border-amber-700 bg-amber-950 text-amber-300">Terpasang</span>
@elseif ($item['owned'])
    <form method="POST" action="{{ route('member.shop.equip') }}">@csrf <input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="item" value="{{ $key }}"><button class="{{ $btn }} border-emerald-600 bg-emerald-900 text-white hover:bg-emerald-800">Pakai</button></form>
@elseif ($item['lock'])
    <span class="{{ $btn }} cursor-not-allowed border-slate-700 bg-slate-950 text-slate-500">Terkunci</span>
@elseif (! $item['affordable'])
    <span class="{{ $btn }} cursor-not-allowed border-slate-700 bg-slate-950 text-slate-500">Saldo kurang</span>
@else
    <form method="POST" action="{{ route('member.shop.buy') }}">@csrf <input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="item" value="{{ $key }}"><button class="{{ $btn }} border-amber-600 bg-amber-800 text-white hover:bg-amber-700">Beli {{ number_format($item['price'], 0, ',', '.') }}</button></form>
@endif
