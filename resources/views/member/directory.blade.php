@extends('layouts.app')

@section('title', 'Anggota · '.config('app.name'))

@section('content')
    <x-page-hero accent="#f472b6" eyebrow="👥 Anggota" title="Lihat koleksi teman" subtitle="Banner, lencana, wilayah, dan taruhan tiap anggota. Hanya terlihat oleh anggota yang sudah masuk." splash="Ahri" />

    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($rows as $row)
            <a href="{{ route('members.show', $row['member']->username) }}" class="fx-lift overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 hover:border-pink-500/60">
                <div class="relative h-24 bg-gradient-to-br from-indigo-950 via-sky-900 to-pink-950">
                    @if ($row['banner'])
                        <img src="{{ $row['banner'] }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-[center_20%]">
                    @endif
                    <span class="absolute inset-0 bg-linear-to-t from-slate-900 to-transparent" aria-hidden="true"></span>
                </div>
                <div class="relative -mt-8 px-3 pb-3">
                    <x-member-avatar :member="$row['member']" size="size-14 rounded-2xl text-2xl" />
                    <p class="mt-1.5 truncate font-bold text-white">{{ $row['member']->display_name }}<x-member-title :item="$row['member']->title_key" />@if ($row['member']->id === auth('member')->id()) <span class="ml-1 text-[11px] font-bold text-sky-300">(kamu)</span> @endif</p>
                    <div class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-bold text-slate-300">
                        <span class="rounded-full bg-slate-800 px-2">🖼️ {{ $row['banners'] }} banner</span>
                        <span class="rounded-full bg-slate-800 px-2">🙂 {{ $row['icons'] }} ikon</span>
                        <span class="rounded-full bg-slate-800 px-2">🏅 {{ $row['badges'] }}</span>
                        <span class="rounded-full bg-slate-800 px-2">🗺️ {{ $row['regions'] }}</span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
@endsection
