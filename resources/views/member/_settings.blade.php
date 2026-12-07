{{-- Account settings pop-up, opened from the gear on the profile. Uses the Alpine state (settings, stab, picker) of member/profile.blade.php. --}}
<div x-show="settings" x-cloak x-transition.opacity.duration.150ms
     class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="settings = false">
    <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Pengaturan akun">
        <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
            <h2 class="flex-1 text-lg font-bold text-white">⚙️ Pengaturan akun</h2>
            <button type="button" @click="settings = false" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
        </div>

        <div class="overflow-y-auto px-4 pb-5 pt-3">
            <div class="flex gap-1.5" role="tablist">
                <button type="button" role="tab" @click="stab = 'profile'" :aria-selected="stab === 'profile'" class="rounded-lg border border-slate-800 px-3 py-1.5 text-[13px] font-bold text-slate-400 hover:text-slate-200 aria-selected:border-sky-700 aria-selected:bg-sky-900 aria-selected:text-sky-100">Profil</button>
                <button type="button" role="tab" @click="stab = 'password'" :aria-selected="stab === 'password'" class="rounded-lg border border-slate-800 px-3 py-1.5 text-[13px] font-bold text-slate-400 hover:text-slate-200 aria-selected:border-sky-700 aria-selected:bg-sky-900 aria-selected:text-sky-100">Password</button>
            </div>

            <div x-show="stab === 'profile'">
                <form method="POST" action="{{ route('member.profile.update') }}" class="mt-3">
                    @csrf
                    @method('PATCH')
                    <label for="display_name" class="block text-xs font-bold text-slate-300">Nama profil</label>
                    <input id="display_name" name="display_name" type="text" value="{{ old('display_name', $member->display_name) }}" required maxlength="30" class="{{ $field }}">
                    @error('display_name') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                    <button type="submit" class="{{ $button }} mt-2">Simpan nama</button>
                </form>

                <div class="mt-4 flex items-center gap-3 rounded-2xl border border-dashed border-slate-700 p-3">
                    <x-member-avatar :member="$member" size="size-12 rounded-2xl text-xl" />
                    <div class="min-w-0 flex-1"><b class="block text-sm text-white">Ikon profil</b><small class="text-xs text-slate-400">Ikon Data Dragon atau champion dengan skin.</small></div>
                    <button type="button" @click="settings = false; picker = true" class="{{ $button }} px-3! py-1.5!">Ganti</button>
                </div>
            </div>

            <form x-show="stab === 'password'" method="POST" action="{{ route('member.password.update') }}" class="mt-3 space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label for="current_password" class="block text-xs font-bold text-slate-300">Password lama</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="{{ $field }}">
                    @error('current_password') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-300">Password baru</label>
                    <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="{{ $field }}">
                    @error('password') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-300">Ulangi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $field }}">
                </div>
                <button type="submit" class="{{ $button }}">Ganti password</button>
            </form>

            <form method="POST" action="{{ route('member.logout') }}" class="mt-5 border-t border-slate-800 pt-4">
                @csrf
                <button type="submit" class="{{ $button }} border-rose-800! bg-rose-950/50! text-rose-300!">Keluar</button>
            </form>
        </div>
    </div>
</div>
