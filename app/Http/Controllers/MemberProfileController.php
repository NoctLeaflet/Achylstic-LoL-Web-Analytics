<?php

namespace App\Http\Controllers;

use App\Models\GameMatch;
use App\Models\Member;
use App\Models\Player;
use App\Services\Admin\AdminOverview;
use App\Services\Gacha\Gacha;
use App\Services\Member\Avatars;
use App\Services\Member\Badges;
use App\Services\Member\Dashboard;
use App\Services\Missions\Missions;
use App\Services\Shop\Shop;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** The page of a logged-in member: the linked player, and changing the profile name or password. */
class MemberProfileController extends Controller
{
    public function show(Request $request, AdminOverview $overview, Dashboard $dashboard, Missions $missions, Badges $badges, Gacha $gacha, Avatars $avatars, Shop $shop): View
    {
        /** @var Member $member */
        $member = $request->user('member');
        $player = $member->player;

        return view('member.profile', $dashboard->for($member) + [
            'member' => $member,
            'missions' => $missions->panel($member),
            'badges' => $badges->sync($member),
            'shop' => $shop->overview($member),
            'collection' => $gacha->collection($member),
            'bannerUrl' => $avatars->bannerUrl($member),
            'bannerName' => $avatars->bannerName($member),
            'player' => $player,
            'rank' => $player ? $overview->profiles(new EloquentCollection([$player]))[$player->id]['rank'] : null,
            'stats' => $player ? $this->stats($player) : null,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:30'],
        ]);

        $request->user('member')->update(['display_name' => trim($data['display_name'])]);

        return redirect()->route('member.profile')->with('status', 'Nama profil disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', Password::min(8)->max(100), 'confirmed'],
        ], [
            'password.confirmed' => 'Kedua password harus sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $member = $request->user('member');

        if (! Hash::check($data['current_password'], $member->password)) {
            return back()->withErrors(['current_password' => 'Password lama salah.']);
        }

        $member->update(['password' => $data['password']]);

        return redirect()->route('member.profile')->with('status', 'Password diganti.');
    }

    /**
     * @return array{games: int, winrate: int|null, kda: float|null}
     */
    private function stats(Player $player): array
    {
        $row = DB::table('match_participants')
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $player->id)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->selectRaw('COUNT(*) as games, SUM(CASE WHEN match_participants.win THEN 1 ELSE 0 END) as wins, SUM(kills) as kills, SUM(deaths) as deaths, SUM(assists) as assists')
            ->first();

        $games = (int) $row->games;

        return [
            'games' => $games,
            'winrate' => $games > 0 ? (int) round($row->wins / $games * 100) : null,
            'kda' => $games > 0 ? round(($row->kills + $row->assists) / max((int) $row->deaths, 1), 1) : null,
        ];
    }
}
