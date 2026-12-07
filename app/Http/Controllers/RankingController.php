<?php

namespace App\Http\Controllers;

use App\Services\Member\MemberRanking;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The public ranking of members (coins, coins gained this week, badges). */
class RankingController extends Controller
{
    public function __invoke(Request $request, MemberRanking $ranking): View
    {
        $mode = in_array($request->query('urut'), MemberRanking::MODES, true) ? $request->query('urut') : 'kekayaan';

        return view('ranking', [
            'mode' => $mode,
            'rows' => $ranking->rows($mode),
            'meId' => $request->user('member')?->id,
        ]);
    }
}
