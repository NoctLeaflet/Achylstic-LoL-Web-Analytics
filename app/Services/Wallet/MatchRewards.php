<?php

namespace App\Services\Wallet;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Member;

/**
 * Pays Poro Coin for the games a linked account plays: a bonus for playing, plus one for the result.
 * Every game pays once per account (the ledger `ref` is unique), remakes pay nothing and only recent
 * games count, so linking an account never pays for its old history.
 */
final class MatchRewards
{
    public function __construct(private readonly Wallet $wallet) {}

    /** Pays every approved member for the recent games of their accounts. Returns the number of games paid. */
    public function settle(): int
    {
        $paid = 0;
        $since = now()->subHours((int) config('wallet.match.max_age_hours'));

        Member::where('status', Member::APPROVED)
            ->with('extraPlayers:id,owner_member_id')
            ->get()
            ->each(function (Member $member) use (&$paid, $since) {
                $playerIds = $member->extraPlayers->pluck('id')->when($member->player_id, fn ($ids) => $ids->push($member->player_id))->unique()->values();

                if ($playerIds->isEmpty()) {
                    return;
                }

                $games = MatchParticipant::whereIn('player_id', $playerIds)
                    ->whereHas('gameMatch', fn ($query) => $query->where('game_start_at', '>=', $since)->where('game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS))
                    ->with('gameMatch:id,match_id')
                    ->get();

                foreach ($games as $game) {
                    if ($this->pay($member, $game)) {
                        $paid++;
                    }
                }
            });

        return $paid;
    }

    private function pay(Member $member, MatchParticipant $game): bool
    {
        $config = config('wallet.match');
        $amount = (int) $config['play'] + (int) ($game->win ? $config['win'] : $config['loss']);
        $label = ($game->win ? 'Menang' : 'Kalah').' · '.$game->gameMatch->match_id;

        return $this->wallet->add($member, $amount, 'match', $label, 'match:'.$game->gameMatch->match_id.':'.$game->player_id) !== null;
    }
}
