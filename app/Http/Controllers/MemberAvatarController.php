<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\Member\Avatars;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The profile picture picker: JSON lists for the pop-up and the save action. */
class MemberAvatarController extends Controller
{
    public function icons(Request $request, Avatars $avatars): JsonResponse
    {
        return response()->json($avatars->icons((string) $request->query('q', ''), (int) $request->query('offset', 0)));
    }

    public function champions(Request $request, Avatars $avatars): JsonResponse
    {
        return response()->json(['items' => $avatars->champions((string) $request->query('q', ''))]);
    }

    public function skins(string $file, Avatars $avatars): JsonResponse
    {
        return response()->json(['items' => $avatars->skins($file)]);
    }

    public function update(Request $request, Avatars $avatars): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:icon,champion,none'],
            'ref' => ['nullable', 'string', 'max:40'],
        ]);

        /** @var Member $member */
        $member = $request->user('member');

        if (! $avatars->choose($member, $data['type'], $data['ref'] ?? null)) {
            return redirect()->route('member.profile')->withErrors(['avatar' => 'Ikon itu tidak ditemukan di Data Dragon. Coba pilih yang lain.']);
        }

        return redirect()->route('member.profile')->with('status', $data['type'] === 'none' ? 'Ikon dikembalikan ke huruf.' : 'Ikon profil disimpan.');
    }
}
