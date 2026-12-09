<?php

namespace App\Services\Discord;

use App\Enums\MatchQueue;
use App\Enums\RankedQueue;
use App\Events\RankChanged;
use App\Models\Achievement;
use App\Models\BingoBoard;
use App\Models\BingoSquare;
use App\Models\ChallengeWin;
use App\Models\GameMatch;
use App\Models\LiveGame;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Models\Video;
use App\Services\Achievements\AchievementCatalog;
use App\Services\Betting\Bets;
use App\Services\Challenges\ChallengeCatalog;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\MatchScore;
use App\Services\Stats\RankScore;
use App\Services\Stats\WeeklyHighlights;
use App\Services\Stats\WinStreak;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Builds the Discord embeds. Pure formatting: nothing is sent from here.
 *
 * Names come from Riot and from the group, so they are escaped for Discord
 * markdown. The links only appear when APP_URL is reachable from the internet
 * (a localhost link would be useless in a Discord channel).
 */
final class DiscordMessages
{
    private const GREEN = 0x22C55E;

    private const RED = 0xEF4444;

    private const SLATE = 0x64748B;

    private const SKY = 0x38BDF8;

    private const AMBER = 0xF59E0B;

    private const PURPLE = 0xA855F7;

    /** A win or loss streak of this length gets its own kind of joke. */
    private const QUIP_STREAK = 3;

    private const POSITIONS = [
        'TOP' => 'Top',
        'JUNGLE' => 'Jungle',
        'MIDDLE' => 'Mid',
        'BOTTOM' => 'Bot',
        'UTILITY' => 'Support',
    ];

    public function __construct(
        private readonly MatchScore $scores,
        private readonly DataDragonService $ddragon,
        private readonly QuipPicker $quips,
        private readonly WinStreak $streaks,
    ) {}

    /**
     * A finished match as one card per tracked player, so players are clearly
     * separated: result, champion and lane opponent, a joke, and the numbers.
     * Empty when none of the participants is one of our players.
     *
     * @return list<array<string, mixed>>
     */
    public function matchCards(GameMatch $match): array
    {
        $tracked = $match->participants()->whereNotNull('player_id')->with('player')->orderBy('team_id')->orderBy('id')->get()
            ->sortBy(fn (MatchParticipant $p) => [$p->team_id, array_search($p->team_position, array_keys(self::POSITIONS), true), $p->id])
            ->values();

        if ($tracked->isEmpty()) {
            return [];
        }

        $everyone = $match->participants()->get();
        $scores = $this->scores->forMatch($everyone, $match->game_duration);
        $names = $this->championNames();
        $usedQuips = [];
        $cards = [];

        foreach ($tracked as $index => $p) {
            $card = $this->playerCard($p, $everyone, $match, $scores, $names, $usedQuips);

            // Discord merges embeds that share a URL, so every card after the first gets its own.
            $url = $this->siteUrl('matches.show', ['gameMatch' => $match->match_id] + ($index > 0 ? ['p' => $p->id] : []));
            $card['url'] = $url;

            if ($index === $tracked->count() - 1) {
                // The moment the game ended.
                $card['timestamp'] = $match->game_start_at->copy()->addSeconds($match->game_duration)->toIso8601String();
            }

            $cards[] = $this->embed($card);
        }

        return $cards;
    }

    /**
     * The Monday summary: climber, standout games and awards of the last 7 days.
     * Null when nobody played, so there is nothing to say.
     *
     * @param  array{best: list<array<string, mixed>>, awards: list<array<string, mixed>>, games: int}  $weekly  WeeklyHighlights::build()
     * @param  array{player: Player, gain: int, from: string, to: string}|null  $climber  ClimberOfTheWeek::climber()
     * @param  iterable<ChallengeWin>  $winners  of the week that just ended
     * @param  list<string>  $missions  keys of the missions that start now
     * @return array<string, mixed>|null
     */
    public function weekly(array $weekly, ?array $climber, RankedQueue $queue, iterable $winners = [], array $missions = []): ?array
    {
        if ($weekly['games'] === 0) {
            return null;
        }

        $fields = [];

        if ($climber !== null) {
            $fields[] = [
                'name' => '🧗 Top climber',
                'value' => sprintf('**%s** +%d LP di %s (%s → %s)', $this->escape($climber['player']->name), $climber['gain'], $queue->label(), $climber['from'], $climber['to']),
            ];
        }

        if ($weekly['best'] !== []) {
            $fields[] = [
                'name' => '⭐ Game menonjol',
                'value' => collect($weekly['best'])->map(function (array $item) {
                    $g = $item['game'];

                    return sprintf(
                        '**%s** · %s · %s (%s) %d/%d/%d · skor %d%s',
                        $item['label'],
                        $this->escape($g['player']->name),
                        $this->escape($g['champion_name']),
                        $g['win'] ? 'win' : 'lose',
                        $g['kills'], $g['deaths'], $g['assists'],
                        $g['score'],
                        $g['badge'] ? " ({$g['badge']})" : '',
                    );
                })->implode("\n"),
            ];
        }

        if ($weekly['awards'] !== []) {
            $fields[] = [
                'name' => '🏆 Penghargaan',
                'value' => collect($weekly['awards'])
                    ->map(fn (array $award) => sprintf('**%s**: %s (%s)', $award['title'], $this->escape($award['player']->name), $award['value']))
                    ->implode("\n"),
            ];
        }

        $badges = collect($winners)->map(function (ChallengeWin $win) {
            $mission = ChallengeCatalog::MISSIONS[$win->challenge];

            return sprintf('%s %s: **%s** (%s %s)', $mission['icon'], $mission['name'], $this->escape($win->player->name), ChallengeCatalog::value($win->challenge, $win->value), $mission['unit']);
        });

        if ($badges->isNotEmpty()) {
            $fields[] = ['name' => '🏅 Pemenang tantangan minggu lalu', 'value' => $badges->implode("\n")];
        }

        if ($missions !== []) {
            $fields[] = [
                'name' => '🎯 Misi minggu ini',
                'value' => collect($missions)->map(fn (string $key) => ChallengeCatalog::MISSIONS[$key]['icon'].' '.ChallengeCatalog::MISSIONS[$key]['name'])->implode(' · '),
            ];
        }

        return $this->embed([
            'title' => '📅 Rangkuman minggu ini',
            'description' => "{$weekly['games']} game dimainkan dalam ".WeeklyHighlights::DAYS.' hari terakhir.',
            'color' => self::AMBER,
            'url' => $this->siteUrl('leaderboard', []),
            'fields' => $fields,
        ]);
    }

    /**
     * The short note on the 1st of the month. Null when the month had no games.
     *
     * @param  array{month: CarbonImmutable, cards: list<array<string, mixed>>}  $recap  MonthlyRecap::build()
     * @return array<string, mixed>|null
     */
    public function monthly(array $recap, string $month): ?array
    {
        $cards = collect($recap['cards'])->keyBy('key');

        if (! $cards->has('cover')) {
            return null;
        }

        $cover = $cards['cover'];
        $lines = ["{$cover['matches']} match · {$cover['hours']} jam · winrate grup {$cover['winrate']}%"];
        $stars = [];

        if ($cards->has('mvp')) {
            $stars[] = "👑 MVP: **{$this->escape($cards['mvp']['player']->name)}**";
        }

        if ($cards->has('climber')) {
            $stars[] = "🧗 Pendaki: **{$this->escape($cards['climber']['player']->name)}** (+{$cards['climber']['gain']} LP)";
        }

        if ($stars !== []) {
            $lines[] = implode(' · ', $stars);
        }

        return $this->embed([
            'title' => '📖 Rekap '.$recap['month']->translatedFormat('F').' sudah terbit!',
            'description' => implode("\n", $lines),
            'color' => self::SKY,
            'url' => $this->siteUrl('monthly', ['bulan' => $month]),
        ]);
    }

    /**
     * A new guide video, with its thumbnail and the link to Belajar > Video.
     *
     * @return array<string, mixed>
     */
    public function video(Video $video): array
    {
        $line = $this->quips->pick(['video_new'], []) ?? 'Guide baru sudah tayang.';
        $site = $this->siteUrl('learn.videos', []);
        $links = ($site === null ? '' : "\n\n▶️ **Tonton di Achylstic:** {$site}")."\n📺 [Buka di YouTube]({$video->watchUrl()})";

        return $this->embed([
            'title' => '🎬 Video guide baru!',
            'description' => "**{$this->escape($video->title)}**\n{$line}".($video->topicLabel() === null ? '' : "\n🏷️ {$video->topicLabel()}").$links,
            'color' => self::PURPLE,
            'url' => $site ?? $video->watchUrl(),
            'image' => ['url' => $video->thumbnail()],
        ]);
    }

    /**
     * A bingo square that was just taken.
     *
     * @return array<string, mixed>
     */
    public function bingoClaim(BingoSquare $square, string $name, int $filled): array
    {
        $info = $square->challengeInfo();
        $reward = (array) config('bingo.reward');
        $line = $this->quips->pick(['bingo_claim'], ['name' => $name, 'square' => $info['title']]) ?? 'Satu kotak lagi berpindah tangan.';
        $coins = (int) $reward['square'] + $square->lines * (int) $reward['line'] + ($square->final ? (int) $reward['last'] : 0);

        $extra = ($square->lines > 0 ? "\n🎉 **Garis penuh!**".($square->lines > 1 ? " ×{$square->lines}" : '') : '').($square->final ? "\n🏁 **Kotak pamungkas!**" : '');

        return $this->embed([
            'title' => '🍀 Kotak Bingo direbut!',
            'description' => "**{$this->escape($name)}** merebut {$info['icon']} **{$this->escape($info['title'])}**"
                ."\nPakai {$this->escape((string) $square->champion_name)} ({$square->score})\n{$line}{$extra}"
                ."\n\n🪙 +{$coins} Poro Coin · papan {$filled}/16",
            'color' => $square->lines > 0 || $square->final ? self::AMBER : self::GREEN,
            'url' => $this->siteUrl('fun.bingo', []),
        ]);
    }

    /**
     * The result of a settled bingo week.
     *
     * @param  list<array{name: string, squares: int, lines: int, points: int}>  $rows  ranked, best first
     * @return array<string, mixed>
     */
    public function bingoResult(BingoBoard $board, array $rows): array
    {
        $ranks = (array) config('bingo.reward.ranks');
        $medals = ['🥇', '🥈', '🥉'];
        $lines = [];

        foreach (array_slice($rows, 0, 5) as $i => $row) {
            $prize = isset($ranks[$i + 1]) ? " · 🪙 +{$ranks[$i + 1]}" : '';
            $lines[] = ($medals[$i] ?? '▫️')." **{$this->escape($row['name'])}** — {$row['squares']} kotak".($row['lines'] > 0 ? ", {$row['lines']} garis" : '').$prize;
        }

        $title = config('bingo.title.icon').' '.config('bingo.title.label');

        return $this->embed([
            'title' => '🍀 Bingo minggu ini selesai!',
            'description' => "{$title}: **{$this->escape($rows[0]['name'])}**\n\n".implode("\n", $lines),
            'color' => self::AMBER,
            'url' => $this->siteUrl('fun.bingo', []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function winStreak(Player $player, int $streak): array
    {
        return $this->embed([
            'title' => "🔥 Win streak {$streak}!",
            'description' => "**{$this->escape($player->name)}** menang {$streak} game berturut-turut.",
            'color' => self::AMBER,
            'url' => $this->siteUrl('players.show', ['player' => $player->id]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rankChange(RankChanged $event): array
    {
        $promoted = $event->promoted();
        $from = RankScore::tierLabel($event->previous->tier, $event->previous->rank);
        $to = RankScore::tierLabel($event->current->tier, $event->current->rank);

        $quip = $this->quips->pick(
            [$promoted ? 'promoted' : 'demoted'],
            ['name' => $this->escape($event->player->name), 'tier' => $to],
        );

        return $this->embed([
            'title' => $promoted ? '⬆️ Naik rank!' : '⬇️ Turun rank',
            'description' => sprintf(
                '**%s** %s dari **%s** ke **%s** di Ranked %s (%d LP).',
                $this->escape($event->player->name),
                $promoted ? 'naik' : 'turun',
                $from,
                $to,
                $event->queue->label(),
                $event->current->league_points,
            ).($quip ? "\n💬 *{$quip}*" : ''),
            'color' => $promoted ? self::GREEN : self::RED,
            'url' => $this->siteUrl('players.show', ['player' => $event->player->id, 'queue' => $event->queue->slug()]),
        ]);
    }

    /**
     * Friends who just started the same game. The title, the joke and the call to bet are
     * dealt from config/quips.php, so the messages do not all read the same.
     *
     * @param  Collection<int, LiveGame>  $rows  live games of one game id, with their player loaded
     * @return array<string, mixed>
     */
    public function liveGame(Collection $rows): array
    {
        $names = $this->championNames();
        $first = $rows->first();
        $mode = MatchQueue::fromQueueId($first->queue_id);
        $sides = $this->liveSides($rows);
        $versus = count($sides) === 2;
        $kind = $versus ? 'versus' : [1 => 'solo', 2 => 'duo', 3 => 'trio', 4 => 'quad'][$rows->count()] ?? 'full';
        $solo = $kind === 'solo';

        $values = [
            'name' => $solo ? $this->escape($first->player->name) : null,
            'champ' => $solo && $first->champion_id && isset($names[$first->champion_id]) ? $this->escape($names[$first->champion_id]) : null,
            'left' => $versus ? $sides[0] : null,
            'right' => $versus ? $sides[1] : null,
        ];

        $title = $this->quips->pick(["live_title_{$kind}"], $values) ?? '🎮 Sedang bermain';
        $lines = $rows->map(fn (LiveGame $row) => '**'.$this->escape($row->player->name).'**'
            .($row->champion_id && isset($names[$row->champion_id]) ? ' · '.$this->escape($names[$row->champion_id]) : ''))->implode("\n");
        $quip = $this->quips->pick(["live_start_{$kind}"], $values);

        return $this->embed([
            'title' => $title.($mode ? " · {$mode->label()}" : ''),
            'description' => $lines.($quip ? "\n💬 *{$quip}*" : '').$this->betInvite($first, $values),
            'color' => match ($mode) {
                MatchQueue::Solo => self::SKY,
                MatchQueue::Flex => self::PURPLE,
                MatchQueue::Normal => self::GREEN,
                default => self::AMBER,
            },
            'url' => $this->siteUrl('live', []),
            'thumbnail' => $this->championThumbnail($first->champion_id),
        ]);
    }

    /**
     * The friends of one game by team, each as "A & B". Two entries mean they play against
     * each other; teams that are unknown count as one side.
     *
     * @param  Collection<int, LiveGame>  $rows
     * @return list<string>
     */
    private function liveSides(Collection $rows): array
    {
        return $rows
            ->groupBy(fn (LiveGame $row) => collect($row->participants ?? [])->firstWhere('puuid', $row->player->puuid)['team_id'] ?? 0)
            ->reject(fn (Collection $side, int $team) => $team === 0)
            ->sortKeys()
            ->map(fn (Collection $side) => $side->map(fn (LiveGame $row) => $this->escape($row->player->name))->implode(' & '))
            ->values()->all();
    }

    /**
     * "Place your bet" with the link and a countdown, only while this game still takes bets.
     *
     * @param  array<string, string|int|null>  $values
     */
    private function betInvite(LiveGame $live, array $values): string
    {
        $url = $this->siteUrl('live', []);
        $closes = app(Bets::class)->closesAt($live);

        if ($url === null || ! Bets::allowsQueue($live->queue_id) || now()->gte($closes)) {
            return '';
        }

        $line = $this->quips->pick(['live_bet'], $values) ?? 'Jangan lupa pasang taruhan!';

        // <t:...:R> is shown by Discord as a live "in 5 minutes".
        return "\n\n🎯 **{$line}**\n{$url}\n⏳ Taruhan ditutup <t:{$closes->getTimestamp()}:R>";
    }

    /** @return array{url: string}|null */
    private function championThumbnail(?int $championId): ?array
    {
        try {
            $file = $championId ? ($this->ddragon->championFiles()[$championId] ?? null) : null;
            $url = $file === null ? null : $this->ddragon->championIcon($file);
        } catch (Throwable) {
            return null;
        }

        return $url === null ? null : ['url' => $url];
    }

    /**
     * New achievements of one player.
     *
     * @param  list<Achievement>  $achievements
     * @return array<string, mixed>
     */
    public function achievements(Player $player, array $achievements): array
    {
        $catalog = AchievementCatalog::all();

        return $this->embed([
            'title' => '🏅 Pencapaian baru!',
            'description' => "**{$this->escape($player->name)}** meraih:\n".collect($achievements)
                ->map(fn (Achievement $a) => "{$catalog[$a->code]['icon']} **{$catalog[$a->code]['name']}**: {$catalog[$a->code]['description']}")
                ->implode("\n"),
            'color' => self::AMBER,
            'url' => $this->siteUrl('players.show', ['player' => $player->id]),
        ]);
    }

    /**
     * The nightly database backup failed.
     *
     * @return array<string, mixed>
     */
    public function backupFailed(string $reason): array
    {
        return $this->embed([
            'title' => '⚠️ Backup database gagal',
            'description' => "{$reason}\nJalankan `php artisan db:backup` dari terminal untuk melihat detailnya.",
            'color' => self::RED,
        ]);
    }

    /**
     * The Riot API key was rejected (expired or invalid). Sent once per episode.
     *
     * @return array<string, mixed>
     */
    public function keyRejected(int $status): array
    {
        return $this->embed([
            'title' => '⚠️ API key Riot ditolak',
            'description' => "Riot menjawab HTTP {$status}: key kedaluwarsa atau tidak valid. Sinkronisasi rank dan match berhenti sampai key diganti.\n"
                .'Ambil key baru di developer.riotgames.com, isi `RIOT_API_KEY` di file `.env`, lalu jalankan sinkron lagi dari halaman admin.',
            'color' => self::RED,
            'url' => $this->siteUrl('admin.dashboard', []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function test(): array
    {
        return $this->embed([
            'title' => '✅ Webhook terhubung',
            'description' => config('app.name').' akan mengirim notifikasi match, naik atau turun rank, dan win streak ke channel ini.',
            'color' => self::SKY,
        ]);
    }

    /**
     * The card of one tracked player: result, champion and lane opponent as the
     * title, a joke, and K/D/A, CS, damage, score (with MVP/ACE or the place in
     * the match) and the current rank as fields.
     *
     * @param  Collection<int, MatchParticipant>  $everyone  all participants of the match
     * @param  array<int, array{score: int, badge: string|null, rank: int}>  $scores
     * @param  array<int, string>  $names  champion display names by champion id
     * @param  list<string>  $usedQuips
     * @return array<string, mixed>
     */
    private function playerCard(MatchParticipant $p, Collection $everyone, GameMatch $match, array $scores, array $names, array &$usedQuips): array
    {
        $minutes = max($match->game_duration, 1) / 60;
        $cs = $p->total_minions_killed + $p->neutral_minions_killed;
        $takedowns = $p->kills + $p->assists;
        $kda = round($takedowns / max($p->deaths, 1), 2);
        $teamKills = max((int) $everyone->where('team_id', $p->team_id)->sum('kills'), 1);
        $topDamage = max((int) $everyone->max('total_damage_dealt_to_champions'), 1);
        $position = self::POSITIONS[$p->team_position] ?? null;
        $opponent = $p->team_position
            ? $everyone->first(fn (MatchParticipant $o) => $o->team_id !== $p->team_id && $o->team_position === $p->team_position)
            : null;
        $champion = $this->escape($names[$p->champion_id] ?? $p->champion_name);
        $enemy = $opponent ? $this->escape($names[$opponent->champion_id] ?? $opponent->champion_name) : null;
        $score = $scores[$p->id] ?? null;

        $quip = $this->quip($p, $match, $score['badge'] ?? null, $kda, $cs / $minutes, $champion, $enemy, $usedQuips);

        $fields = [
            $this->field("{$p->kills}/{$p->deaths}/{$p->assists}", '*'.Format::number($kda, 2).' KDA*'),
            $this->field(Format::number($cs / $minutes, 1).' CS/min', '*'.min(100, round($takedowns / $teamKills * 100)).'% kill participation*'),
            $this->field($this->compact($p->total_damage_dealt_to_champions).' damage', $this->bar($p->total_damage_dealt_to_champions / $topDamage)),
        ];

        if ($score !== null) {
            // MVP and ACE say it all; everybody else gets their place among all players.
            $fields[] = $this->field("🏅 Skor {$score['score']}", $score['badge'] ? "**{$score['badge']}**" : "#{$score['rank']} dari {$everyone->count()}");
        }

        $rank = $this->currentRank($p->player_id, $match->queue_id);

        if ($rank !== null) {
            $fields[] = $this->field('Rank', $rank);
        }

        $queue = MatchQueue::fromQueueId($match->queue_id)?->label() ?? "Queue {$match->queue_id}";
        $profileIcon = $this->image(fn () => $this->ddragon->profileIcon($p->player->profile_icon_id));
        $championIcon = $this->image(fn () => $this->ddragon->championIcon($p->champion_name, $p->champion_id));

        return [
            // Discord does not read markdown in the author name, so it is not escaped.
            'author' => array_filter(['name' => $p->player->name, 'icon_url' => $profileIcon]),
            'title' => ($p->win ? '✅ Win' : '❌ Lose').' · '.$champion.($position ? " ({$position})" : '').($enemy ? " vs {$enemy}" : ''),
            'description' => $quip ? "💬 *{$quip}*" : null,
            'color' => $p->win ? self::GREEN : self::RED,
            'thumbnail' => $championIcon ? ['url' => $championIcon] : null,
            'fields' => $fields,
            'footer' => ['text' => $queue.' · '.Format::duration($match->game_duration).$this->patch($match->game_version)],
        ];
    }

    /**
     * The joke of a card, from the most notable thing about the performance down
     * to a plain win or loss.
     *
     * @param  list<string>  $used
     */
    private function quip(MatchParticipant $p, GameMatch $match, ?string $badge, float $kda, float $csPerMinute, string $champion, ?string $enemy, array &$used): ?string
    {
        $winStreak = $p->win ? $this->streaks->endingAt($p->player_id, $match) : 0;
        $lossStreak = $p->win ? 0 : $this->streaks->lossesEndingAt($p->player_id, $match);

        $categories = array_keys(array_filter([
            'pentakill' => $p->penta_kills > 0,
            'feeding' => $p->deaths >= 10 && $kda < 1,
            'carry_loss' => ! $p->win && $badge === MatchScore::ACE,
            'stomp_win' => $p->win && $kda >= 5,
            'win_streak' => $winStreak >= self::QUIP_STREAK,
            'loss_streak' => $lossStreak >= self::QUIP_STREAK,
            'long_game' => $match->game_duration > 40 * 60,
            'short_game' => $match->game_duration < 20 * 60,
            // Supports are not meant to farm, and modes without lanes have no meaningful CS.
            'low_cs' => $p->team_position && $p->team_position !== 'UTILITY' && $csPerMinute < 4.5,
            ($p->win ? 'win' : 'loss') => true,
        ]));

        return $this->quips->pick($categories, [
            'name' => $this->escape($p->player->name),
            'champ' => $champion,
            'enemy' => $enemy,
            'kills' => $p->kills,
            'deaths' => $p->deaths,
            'assists' => $p->assists,
            'kda' => Format::number($kda, 2),
            'cs' => Format::number($csPerMinute, 1),
            'streak' => max($winStreak, $lossStreak) ?: null,
            'minutes' => (int) floor($match->game_duration / 60),
            // The LP change of a single game is unknown (ranks are synced separately),
            // so lines that need {lp} are skipped rather than made up.
            'lp' => null,
        ], $used);
    }

    /** "Gold II · 54 LP" from the latest snapshot, for ranked games only. */
    private function currentRank(int $playerId, int $queueId): ?string
    {
        $queue = RankedQueue::fromQueueId($queueId);

        if ($queue === null) {
            return null;
        }

        $snapshot = RankSnapshot::query()
            ->where('player_id', $playerId)
            ->where('queue_type', $queue->value)
            ->orderByDesc('captured_at')
            ->orderByDesc('id')
            ->first();

        return $snapshot ? RankScore::label($snapshot->tier, $snapshot->rank, $snapshot->league_points) : null;
    }

    /** @return array{name: string, value: string, inline: bool} */
    private function field(string $name, string $value): array
    {
        return ['name' => $name, 'value' => $value, 'inline' => true];
    }

    /** A text bar of 8 blocks for a share between 0 and 1. */
    private function bar(float $share): string
    {
        $filled = (int) round(max(0, min(1, $share)) * 8);

        return str_repeat('▰', $filled).str_repeat('▱', 8 - $filled);
    }

    /** A Data Dragon image URL, or null when it cannot be had (the card then goes without it). */
    private function image(callable $url): ?string
    {
        try {
            return $url();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Champion display names from Data Dragon (cached); empty when it cannot be reached.
     *
     * @return array<int, string>
     */
    private function championNames(): array
    {
        try {
            return $this->ddragon->championNames();
        } catch (Throwable) {
            return [];
        }
    }

    /** 48623 -> "48.6k" */
    private function compact(int $value): string
    {
        return $value >= 1000 ? Format::number($value / 1000, 1).'k' : (string) $value;
    }

    private function patch(?string $version): string
    {
        return $version ? ' · Patch '.implode('.', array_slice(explode('.', $version), 0, 2)) : '';
    }

    private function escape(string $text): string
    {
        return DiscordText::escape($text);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function siteUrl(string $route, array $parameters): ?string
    {
        return DiscordText::siteUrl($route, $parameters);
    }

    /**
     * @param  array<string, mixed>  $embed
     * @return array<string, mixed>
     */
    private function embed(array $embed): array
    {
        return array_filter($embed, fn ($value) => $value !== null);
    }
}
