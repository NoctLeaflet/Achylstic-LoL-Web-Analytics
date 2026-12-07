<?php

namespace App\Services\Regions;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Member;
use App\Models\RegionDuel;
use App\Models\RegionHolding;
use App\Services\Fun\DailyGuess;
use App\Services\Stats\MatchScore;
use App\Services\Wallet\InsufficientCoins;
use App\Services\Wallet\Wallet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Duel Performa: a member challenges the owner of a region. For a week the average match score
 * of both players is compared (games of Solo/Duo, Flex and Normal only). The owner cannot refuse.
 * A tie, or too few games for the challenger, is a win for the owner; the fortress adds points to the owner.
 */
final class Duels
{
    public function __construct(
        private readonly Wallet $wallet,
        private readonly Regions $regions,
        private readonly MatchScore $scores,
    ) {}

    /** @throws ValidationException */
    public function start(Member $challenger, string $key): RegionDuel
    {
        $this->regions->requireLinked($challenger);
        $this->wallet->ensureStart($challenger);
        $holding = RegionHolding::with('member')->where('region', $key)->first();

        if ($holding === null) {
            $this->fail('Wilayah ini belum ada pemiliknya. Belilah saja.');
        }

        if ($holding->member_id === $challenger->id) {
            $this->fail('Kamu tidak bisa menyerang wilayahmu sendiri.');
        }

        if ($holding->member->player_id === null) {
            $this->fail('Pemilik wilayah ini belum tertaut ke pemain, jadi tidak bisa diduel.');
        }

        if ($holding->shielded()) {
            $this->fail('Wilayah ini sedang dilindungi perisai sampai '.$holding->shield_until->setTimezone(DailyGuess::TIMEZONE)->translatedFormat('j M H.i').'.');
        }

        if (RegionDuel::where('region', $key)->where('status', RegionDuel::ACTIVE)->exists()) {
            $this->fail('Wilayah ini sedang diduel.');
        }

        $cooldown = (int) config('regions.duel.cooldown_days');

        if (RegionDuel::where('challenger_id', $challenger->id)->where('starts_at', '>=', now()->subDays($cooldown))->exists()) {
            $this->fail('Satu serangan per minggu. Tunggu sampai serangan terakhirmu lewat '.$cooldown.' hari.');
        }

        $cost = $this->regions->duelCost($key);

        try {
            return DB::transaction(function () use ($challenger, $holding, $key, $cost) {
                $duel = RegionDuel::create([
                    'region' => $key, 'challenger_id' => $challenger->id, 'owner_id' => $holding->member_id,
                    'challenger_player_id' => $challenger->player_id, 'owner_player_id' => $holding->member->player_id,
                    'fee' => $cost['fee'], 'deposit' => $cost['deposit'],
                    'starts_at' => now(), 'ends_at' => now()->addDays((int) config('regions.duel.days')), 'status' => RegionDuel::ACTIVE,
                ]);

                $name = $this->regions->name($key);
                $this->wallet->add($challenger, -$cost['fee'], 'region_fee', 'Biaya serang '.$name, 'duel-fee:'.$duel->id);
                $this->wallet->add($challenger, -$cost['deposit'], 'region_hold', 'Jaminan serang '.$name, 'duel-hold:'.$duel->id);

                return $duel;
            });
        } catch (InsufficientCoins) {
            $this->fail('Saldo tidak cukup. Butuh '.number_format($cost['fee'] + $cost['deposit'], 0, ',', '.').' Poro Coin (biaya + jaminan).');
        }
    }

    /**
     * Finishes duels whose week is over.
     *
     * @return int duels finished
     */
    public function settleDue(): int
    {
        $count = 0;

        foreach (RegionDuel::where('status', RegionDuel::ACTIVE)->where('ends_at', '<=', now())->get() as $duel) {
            $this->settle($duel);
            $count++;
        }

        return $count;
    }

    /**
     * Average score and number of counted games of a player between two moments.
     *
     * @return array{games: int, score: float}
     */
    public function performance(int $playerId, Carbon $from, Carbon $to): array
    {
        $rows = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $playerId)
            ->whereBetween('matches.game_start_at', [$from, $to])
            ->whereIn('matches.queue_id', config('regions.duel.queues'))
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->select('match_participants.id', 'match_participants.match_id')
            ->get();

        if ($rows->isEmpty()) {
            return ['games' => 0, 'score' => 0.0];
        }

        $scores = $this->scores->forMatches($rows->pluck('match_id')->unique()->values()->all());
        $values = $rows->map(fn ($row) => $scores[$row->id]['score'] ?? null)->filter(fn ($v) => $v !== null);

        return ['games' => $values->count(), 'score' => $values->isEmpty() ? 0.0 : round($values->avg(), 1)];
    }

    /**
     * The standing of a duel right now (or its end result).
     *
     * @return array{challenger: array{games: int, score: float}, owner: array{games: int, score: float, defense: int, total: float}, leader: string}
     */
    public function standing(RegionDuel $duel): array
    {
        $to = $duel->status === RegionDuel::ACTIVE && now()->lt($duel->ends_at) ? now() : $duel->ends_at;
        $fortress = RegionHolding::where('region', $duel->region)->value('fortress') ?? 0;
        $fortress = $duel->owner_fortress ?? $fortress;
        $challenger = $this->performance($duel->challenger_player_id, $duel->starts_at, $to);
        $owner = $this->performance($duel->owner_player_id, $duel->starts_at, $to);
        $defense = $this->regions->fortressPoints($fortress);
        $ownerTotal = $owner['games'] > 0 ? round($owner['score'] + $defense, 1) : (float) $defense;

        return [
            'challenger' => $challenger,
            'owner' => $owner + ['defense' => $defense, 'total' => $ownerTotal],
            'leader' => $this->winner($challenger, $owner, $ownerTotal),
        ];
    }

    private function settle(RegionDuel $duel): void
    {
        DB::transaction(function () use ($duel) {
            $duel = RegionDuel::whereKey($duel->id)->lockForUpdate()->first();

            if ($duel->status !== RegionDuel::ACTIVE) {
                return;
            }

            $holding = RegionHolding::where('region', $duel->region)->first();
            $standing = $this->standing($duel);
            $winner = $standing['leader'];
            $name = $this->regions->name($duel->region);
            $challenger = Member::find($duel->challenger_id);
            $owner = Member::find($duel->owner_id);

            if ($holding === null || $holding->member_id !== $duel->owner_id) {
                // The region changed hands in the meantime (it should not): give the challenger everything back.
                $this->wallet->add($challenger, $duel->fee + $duel->deposit, 'region_refund', 'Duel '.$name.' dibatalkan', 'duel-cancel:'.$duel->id);
                $winner = 'owner';
            } elseif ($winner === 'challenger') {
                // The deposit pays the old owner for the loss; the region moves over.
                $this->wallet->add($owner, $duel->deposit, 'region_comp', 'Kompensasi kehilangan '.$name, 'duel-comp:'.$duel->id);
                $this->regions->transfer($holding, $challenger);
            } else {
                $this->wallet->add($challenger, $duel->deposit, 'region_refund', 'Jaminan serang '.$name.' kembali', 'duel-back:'.$duel->id);
                $this->wallet->add($owner, intdiv($duel->fee, 2), 'region_comp', 'Bagian biaya serang '.$name, 'duel-share:'.$duel->id);
                $holding->forceFill(['shield_until' => now()->addDays((int) config('regions.duel.shield_days'))])->save();
            }

            $duel->forceFill([
                'status' => RegionDuel::FINISHED, 'winner' => $winner, 'finished_at' => now(),
                'challenger_score' => $standing['challenger']['score'], 'challenger_games' => $standing['challenger']['games'],
                'owner_score' => $standing['owner']['total'], 'owner_games' => $standing['owner']['games'],
                'owner_fortress' => $holding?->fortress ?? 0,
            ])->save();
        });
    }

    /**
     * @param  array{games: int, score: float}  $challenger
     * @param  array{games: int, score: float}  $owner
     */
    private function winner(array $challenger, array $owner, float $ownerTotal): string
    {
        $min = (int) config('regions.duel.min_games');

        if ($challenger['games'] < $min) {
            return 'owner';
        }

        if ($owner['games'] < $min) {
            return 'challenger';
        }

        return $challenger['score'] > $ownerTotal ? 'challenger' : 'owner';
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['region' => $message]);
    }
}
