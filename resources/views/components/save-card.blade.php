{{--
    "Simpan kartu" buttons. Must sit inside an element with x-data="recapExport('file-name')"; every card to save
    carries data-save-card (see resources/js/recap-export.js). $all = "Simpan semua" wording for pages with many cards.
--}}
@props(['all' => false])

<div {{ $attributes->class('flex flex-wrap items-center justify-center gap-2') }} role="group" aria-label="Simpan kartu">
    <span class="text-xs font-bold text-slate-400">{{ $all ? 'Semua kartu jadi 1 file:' : 'Simpan kartu:' }}</span>
    @foreach (['png' => 'PNG', 'jpg' => 'JPG'] as $format => $label)
        <button type="button" @click="save('{{ $format }}')" :disabled="busy !== null"
                class="rounded-md border border-slate-600 bg-slate-800 px-3 py-1.5 text-sm font-bold text-white transition hover:border-indigo-400 disabled:opacity-50">
            <span x-show="busy !== '{{ $format }}'">{{ $label }}</span>
            <span x-show="busy === '{{ $format }}'" x-cloak>Membuat...</span>
        </button>
    @endforeach
    <button type="button" x-show="videoType" x-cloak @click="save('webm')" :disabled="busy !== null"
            class="rounded-md border border-slate-600 bg-slate-800 px-3 py-1.5 text-sm font-bold text-white transition hover:border-indigo-400 disabled:opacity-50">
        <span x-show="busy !== 'webm'">WebM (video 4 detik)</span>
        <span x-show="busy === 'webm'" x-cloak>Merekam...</span>
    </button>
</div>
<p x-show="error" x-cloak x-text="error" role="alert" class="mt-2 text-center text-xs text-rose-300"></p>
