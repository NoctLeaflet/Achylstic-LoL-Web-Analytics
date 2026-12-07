<?php

namespace App\Http\Controllers;

use App\Enums\MatchQueue;
use App\Models\LiveGame;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Betting\Bets;
use App\Services\Discord\QuipPicker;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Who of the group is in a game right now, with the running game, and what the
 * others did last. Reads only the database (riot:sync-live fills it every 2 minutes).
 *
 * Riot's API has no "online" status, so a player is either in a game, just
 * finished one (RECENT_MINUTES), or not playing as far as we can tell.
 */
class LiveController extends Controller
{
    /** A game that ended this recently still counts as "just played". */
    public const RECENT_MINUTES = 30;

    /** Players whose last game ended within this many hours "played today". */
    public const TODAY_HOURS = 24;

    /** The page reloads itself after this many seconds. */
    public const REFRESH_SECONDS = 30;

    public function __invoke(DataDragonService $ddragon, QuipPicker $quips, Bets $bets): View
    {
        $players = Player::active()->orderBy('id')->get();
        $liveByPlayer = LiveGame::current()->get()->keyBy('player_id');
        $names = $ddragon->championNames();
        $tracked = $players->pluck('name', 'puuid');

        $rows = $players->map(function (Player $player) use ($liveByPlayer) {
            $live = $liveByPlayer->get($player->id);
            $last = MatchParticipant::query()
                ->join('matches', 'matches.id', '=', 'match_participants.match_id')
                ->where('match_participants.player_id', $player->id)
                ->orderByDesc('matches.game_start_at')
                ->select('match_participants.*')
                ->with('gameMatch')
                ->first();

            $endedAt = $last?->gameMatch->game_start_at->copy()->addSeconds($last->gameMatch->game_duration);
            $recent = $endedAt !== null && $endedAt->gte(now()->subMinutes(self::RECENT_MINUTES));

            return [
                'player' => $player,
                'status' => $live ? 'in_game' : ($recent ? 'recent' : 'idle'),
                'live' => $live,
                'last' => $last === null ? null : [
                    'champion_id' => $last->champion_id,
                    'champion_name' => $last->champion_name,
                    'win' => $last->win,
                    'ended_at' => $endedAt,
                    'queue' => MatchQueue::fromQueueId($last->gameMatch->queue_id)?->label(),
                    'match_id' => $last->gameMatch->match_id,
                ],
            ];
        });

        // One panel per running game, even when several friends are in it.
        $games = $rows->filter(fn (array $row) => $row['live'] !== null)
            ->groupBy(fn (array $row) => $row['live']->game_id)
            ->map(function ($group) use ($names, $tracked) {
                $live = $group->first()['live'];
                $participants = collect($live->participants ?? []);

                return [
                    'live' => $live,
                    'queue' => MatchQueue::fromQueueId($live->queue_id)?->label() ?? 'Game',
                    'friends' => $group->pluck('player')->all(),
                    'elapsed' => max((int) $live->started_at->diffInSeconds(now(), true), 0),
                    'teams' => [
                        'Tim Biru' => $participants->where('team_id', 100)->values()->all(),
                        'Tim Merah' => $participants->where('team_id', 200)->values()->all(),
                    ],
                    'bans' => collect($live->bans ?? [])->groupBy('team_id')->map(fn ($b) => $b->pluck('champion_id')->all())->all(),
                    'names' => $names,
                    'tracked' => $tracked,
                ];
            })
            ->values();

        // In game first, then whoever played most recently; players without any stored game come last.
        $order = ['in_game' => 0, 'recent' => 1, 'idle' => 2];
        $rows = $rows->sortBy(fn (array $row) => [$order[$row['status']], -($row['last']['ended_at']->timestamp ?? 0), $row['player']->id])->values();
        $busy = $games->isNotEmpty();

        return view('live', [
            'rows' => $rows->all(),
            'games' => $games,
            'groups' => $this->groups($rows),
            'counts' => array_merge(['in_game' => 0, 'recent' => 0, 'idle' => 0], $rows->countBy('status')->all()),
            // The page reloads often, so the line only changes every half hour.
            'joke' => Cache::remember('live.quip.'.($busy ? 'busy' : 'quiet'), now()->addMinutes(30), fn () => $quips->pick([$busy ? 'live_busy' : 'live_quiet'], [])),
            'recentMinutes' => self::RECENT_MINUTES,
            'refreshSeconds' => self::REFRESH_SECONDS,
            'championNames' => $names,
            'betting' => $bets->panel(auth('member')->user()),
        ]);
    }

    /**
     * The players who are not in a game, by how long ago they last played.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{recent: list<array<string, mixed>>, today: list<array<string, mixed>>, away: list<array<string, mixed>>}
     */
    private function groups(Collection $rows): array
    {
        $since = now()->subHours(self::TODAY_HOURS);
        $idle = $rows->where('status', 'idle');
        $today = fn (array $row) => $row['last'] !== null && $row['last']['ended_at']->gte($since);

        return [
            'recent' => $rows->where('status', 'recent')->values()->all(),
            'today' => $idle->filter($today)->values()->all(),
            'away' => $idle->reject($today)->values()->all(),
        ];
    }
}
