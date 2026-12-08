<?php

namespace App\Http\Controllers;

use App\Enums\MatchQueue;
use App\Enums\RankedQueue;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Achievements\AchievementCatalog;
use App\Services\Achievements\AchievementTracker;
use App\Services\Challenges\WeeklyChallenges;
use App\Services\Riot\DataDragonService;
use App\Services\Riot\MasteryService;
use App\Services\Stats\ChampionFinder;
use App\Services\Stats\ChampionForm;
use App\Services\Stats\GameRows;
use App\Services\Stats\LaneRivals;
use App\Services\Stats\LpHistory;
use App\Services\Stats\PairStats;
use App\Services\Stats\PerformanceStats;
use App\Services\Stats\PerformanceTrend;
use App\Services\Stats\PlayerCoach;
use App\Services\Stats\PlayerQuips;
use App\Services\Stats\PlayerTags;
use App\Services\Stats\RankGoal;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PlayerController extends Controller
{
    private const RECENT_MATCHES = 20;

    private const TOP_CHAMPIONS = 5;

    private const LAST_GAMES = 10;

    public function __invoke(Request $request, Player $player, PerformanceStats $stats, LpHistory $lpHistory, PairStats $pairStats, PerformanceTrend $trend, AchievementTracker $achievementTracker, RankGoal $rankGoal): View
    {
        // Null = every tracked game mode together.
        $queue = MatchQueue::fromSlug($request->query('queue'));

        // Only Solo/Duo and Flex have LP. Other views still show the Solo/Duo rank in the header.
        $rankQueue = $queue?->ranked();
        $headerQueue = $rankQueue ?? RankedQueue::Solo;

        $partners = $pairStats->forPlayer($player->id, $queue);
        $recentMatches = $stats->recentMatches($player->id, $queue, self::RECENT_MATCHES);
        $recentGames = $this->recentGames($player, array_column($recentMatches, 'id'));
        // The latest games that count, for the result tiles and the running streak.
        $form = $recentGames->reject(fn (array $game) => $game['is_remake'])->take(self::LAST_GAMES)->values();

        return view('players.show', [
            'recentGames' => $recentGames,
            'form' => $form,
            'streak' => $this->streak($form),
            'groupAverage' => $stats->groupAverage(Player::active()->pluck('id')->all(), $queue),
            'partners' => $partners,
            'partnerPlayers' => Player::query()->whereIn('id', array_column($partners, 'player_id'))->get()->keyBy('id'),
            'player' => $player,
            'queue' => $queue,
            'queueLabel' => $queue?->label() ?? 'Semua mode',
            'queueParam' => $queue?->slug() ?? 'all',
            'queueOptions' => MatchQueue::tracked(),
            'rankQueue' => $rankQueue,
            'headerQueue' => $headerQueue,
            'current' => $player->rankSnapshots()
                ->where('queue_type', $headerQueue->value)
                ->orderByDesc('captured_at')
                ->orderByDesc('id')
                ->first(),
            'stats' => $stats->forPlayer($player->id, $queue),
            'trend' => $trend->forPlayer($player->id, $queue),
            'achievements' => $this->achievements($player, $achievementTracker),
            'goal' => $rankGoal->progress($player),
            'masteries' => $masteries = $player->masteries()->orderByDesc('points')->limit(MasteryService::TOP)->get(),
            // Only needed (and only fetched from Data Dragon) when there is something to name.
            'championNames' => $masteries->isEmpty() ? [] : app(DataDragonService::class)->championNames(),
            'liveGame' => $player->liveGame()->current()->first(),
            // Jokes about the player (all modes).
            'quips' => app(PlayerQuips::class)->for($player),
            // "Saran Pelatih" pop-up; follows the mode filter.
            'coach' => app(PlayerCoach::class)->for($player, $queue),
            'challengeBadges' => app(WeeklyChallenges::class)->badges($player),
            // Header tags; always from the latest Summoner's Rift games, whatever the mode filter says.
            'tags' => app(PlayerTags::class)->for($player),
            // "Champion vs level sendiri" pop-up; has its own mode choice, so it ignores the page filter.
            'championForm' => app(ChampionForm::class)->forPlayer($player),
            // "Cari Champion" pop-up; follows the mode filter.
            'finder' => app(ChampionFinder::class)->for($player, $queue, $masteries),
            'topChampions' => $stats->topChampions($player->id, $queue, self::TOP_CHAMPIONS),
            'roles' => $stats->roles($player->id, $queue),
            'recentMatches' => $recentMatches,
            'rivals' => in_array($queue, [MatchQueue::Aram, MatchQueue::AramMayhem], true) ? null : app(LaneRivals::class)->of($player, $queue),
            'lpChart' => $rankQueue ? $lpHistory->chartData(collect([$player]), $rankQueue) : null,
        ]);
    }

    /**
     * The same matches as full game rows (spells, runes, items and line-ups), newest first.
     *
     * @param  list<int>  $matchIds  newest first
     * @return Collection<int, array<string, mixed>>
     */
    private function recentGames(Player $player, array $matchIds): Collection
    {
        $order = array_flip($matchIds);

        $participations = MatchParticipant::query()
            ->where('player_id', $player->id)
            ->whereIn('match_id', $matchIds)
            ->with(['gameMatch', 'player'])
            ->get()
            ->sortBy(fn (MatchParticipant $p) => $order[$p->match_id])
            ->values();

        return app(GameRows::class)->build($participations, detailed: true);
    }

    /**
     * How many of the latest games in a row ended the same way.
     *
     * @param  Collection<int, array<string, mixed>>  $form  newest first
     * @return array{win: bool, length: int}|null
     */
    private function streak(Collection $form): ?array
    {
        if ($form->isEmpty()) {
            return null;
        }

        $win = $form->first()['win'];

        return ['win' => $win, 'length' => $form->takeWhile(fn (array $game) => $game['win'] === $win)->count()];
    }

    /**
     * Every achievement with the moment it was earned (null = still locked), earned ones first.
     *
     * @return list<array{code: string, name: string, description: string, icon: string, earned_at: CarbonInterface|null}>
     */
    private function achievements(Player $player, AchievementTracker $tracker): array
    {
        $earned = $tracker->evaluate($player);

        return collect(AchievementCatalog::all())
            ->map(fn (array $achievement, string $code) => ['code' => $code, 'earned_at' => $earned[$code] ?? null] + $achievement)
            ->sortBy(fn (array $a) => $a['earned_at']?->getTimestamp() === null ? PHP_INT_MAX : -$a['earned_at']->getTimestamp())
            ->values()
            ->all();
    }
}
