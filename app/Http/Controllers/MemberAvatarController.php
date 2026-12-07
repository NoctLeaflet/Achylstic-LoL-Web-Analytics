<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\Member\Avatars;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Choosing the profile icon and the profile banner among what the member owns. */
class MemberAvatarController extends Controller
{
    public function update(Request $request, Avatars $avatars): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:icon,none'],
            'ref' => ['nullable', 'string', 'max:40'],
        ]);

        /** @var Member $member */
        $member = $request->user('member');

        if (! $avatars->choose($member, $data['type'], $data['ref'] ?? null)) {
            return redirect()->route('member.profile')->withErrors(['avatar' => 'Ikon itu belum kamu miliki. Dapatkan di Gacha.']);
        }

        return redirect()->route('member.profile')->with('status', $data['type'] === 'none' ? 'Ikon dikembalikan ke huruf.' : 'Ikon profil disimpan.');
    }

    public function banner(Request $request, Avatars $avatars): RedirectResponse
    {
        $data = $request->validate(['ref' => ['nullable', 'string', 'max:40']]);

        /** @var Member $member */
        $member = $request->user('member');

        if (! $avatars->chooseBanner($member, $data['ref'] ?? null)) {
            return redirect()->route('member.profile')->withErrors(['banner' => 'Banner itu belum kamu miliki. Dapatkan di Gacha.']);
        }

        return redirect()->route('member.profile')->with('status', ($data['ref'] ?? '') === '' ? 'Banner dikembalikan ke gradien.' : 'Banner profil disimpan.');
    }
}
