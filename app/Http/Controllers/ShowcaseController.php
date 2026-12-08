<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\Admin\AdminOverview;
use App\Services\Member\Avatars;
use App\Services\Member\Badges;
use App\Services\Member\Dashboard;
use App\Services\Member\Showcase;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\View\View;

/** The member list and the profile of a member as the other members see it. */
class ShowcaseController extends Controller
{
    public function index(Showcase $showcase): View
    {
        return view('member.directory', ['rows' => $showcase->directory()]);
    }

    public function show(Member $member, Showcase $showcase, Badges $badges, Dashboard $dashboard, Avatars $avatars, AdminOverview $overview): View
    {
        abort_unless($member->isApproved(), 404);

        $player = $member->player;

        return view('member.showcase', [
            'member' => $member,
            'bannerUrl' => $avatars->bannerUrl($member),
            'bannerName' => $avatars->bannerName($member),
            'player' => $player,
            'rank' => $player ? $overview->profiles(new EloquentCollection([$player]))[$player->id]['rank'] : null,
            'collection' => $showcase->collection($member),
            'badges' => $badges->overview($member),
            'regions' => $dashboard->regionsOf($member),
            'bets' => $showcase->bets($member),
        ]);
    }
}
