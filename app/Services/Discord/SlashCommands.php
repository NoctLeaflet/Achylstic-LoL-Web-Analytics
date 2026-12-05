<?php

namespace App\Services\Discord;

use App\Enums\MatchQueue;
use App\Enums\RankedQueue;
use App\Models\GameMatch;
use App\Models\LiveGame;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\ClimberOfTheWeek;
use App\Services\Stats\GameRows;
use App\Services\Stats\LeaderboardBuilder;
use App\Services\Stats\LeaderboardExtras;
use App\Services\Stats\LeaderboardPeriod;
use App\Services\Stats\PairStats;
use App\Services\Stats\RankGoal;
use App\Services\Stats\RankScore;
use App\Support\Format;
use Illuminate\Support\Collection;
use Throwable;

/**
 * The slash commands of the Discord bot: what they are called (definitions) and
 * what they answer. Everything comes from the database, never from the Riot API.
 *
 * Responses use Discord's interaction format: type 4 is a message, type 8 the
 * suggestions while typing a player name.
 */
final class SlashCommands
{
    private const MESSAGE = 4;

    private const SUGGESTIONS = 8;

    /** Flag for a reply only the person who asked can see (used for mistakes). */
    private const EPHEMERAL = 64;

    private const STRING_OPTION = 3;

    private const SKY = 0x38BDF8;

    private const GREEN = 0x22C55E;

    private const RED = 0xEF4444;

    private const AMBER = 0xF59E0B;

    private const LEADERBOARD_ROWS = 25;

    private const SUGGESTION_LIMIT = 25;

    public function __construct(
        private readonly LeaderboardBuilder $leaderboard,
        private readonly GameRows $games,
        private readonly PairStats $pairs,
        private readonly ClimberOfTheWeek $climbers,
        private readonly LeaderboardExtras $extras,
        private readonly RankGoal $goals,
        private readonly DataDragonService $ddragon,
        private readonly PlayerCheck $checks,
        private readonly QuipPicker $quips,
    ) {}

    /**
     * What gets registered at Discord (php artisan discord:register-commands).
     *
     * @return list<array<string, mixed>>
     */
    public function definitions(): array
    {
        $player = fn (string $name, string $description) => [
            'type' => self::STRING_OPTION, 'name' => $name, 'description' => $description, 'required' => true, 'autocomplete' => true,
        ];
        $queue = [
            'type' => self::STRING_OPTION, 'name' => 'antrian', 'description' => 'Solo/Duo (bawaan) atau Flex', 'required' => false,
            'choices' => array_map(fn (RankedQueue $q) => ['name' => $q->label(), 'value' => $q->slug()], RankedQueue::cases()),
        ];
        $period = [
            'type' => self::STRING_OPTION, 'name' => 'periode', 'description' => 'Rentang waktu (bawaan: minggu)', 'required' => false,
            'choices' => array_map(fn (LeaderboardPeriod $p) => ['name' => $p->label(), 'value' => $p->value], LeaderboardPeriod::cases()),
        ];

        return [
            ['name' => 'leaderboard', 'description' => 'Peringkat teman satu grup', 'options' => [$queue]],
            ['name' => 'rank', 'description' => 'Rank, LP, dan winrate seorang pemain', 'options' => [$player('pemain', 'Nama pemain')]],
            ['name' => 'cek', 'description' => 'Cek performa seorang pemain (siap-siap dikomentari)', 'options' => [$player('pemain', 'Nama pemain')]],
            ['name' => 'last', 'description' => 'Hasil match terakhir seorang pemain', 'options' => [$player('pemain', 'Nama pemain')]],
            ['name' => 'live', 'description' => 'Siapa yang sedang main sekarang'],
            ['name' => 'duo', 'description' => 'Rekor dua pemain: satu tim dan saling melawan', 'options' => [$player('pemain1', 'Pemain pertama'), $player('pemain2', 'Pemain kedua')]],
            ['name' => 'climber', 'description' => 'Siapa yang paling banyak naik LP', 'options' => [$period, $queue]],
        ];
    }

    /**
     * @param  array<string, mixed>  $interaction
     * @return array<string, mixed>
     */
    public function respond(array $interaction): array
    {
        if (! $this->fromOurServer($interaction)) {
            return $this->mistake('Bot ini hanya untuk server grup kami.');
        }

        $options = $this->options($interaction);

        return match ($interaction['data']['name'] ?? null) {
            'leaderboard' => $this->leaderboard(RankedQueue::fromSlug($options['antrian'] ?? null)),
            'rank' => $this->withPlayer($options['pemain'] ?? '', fn (Player $p) => $this->rank($p)),
            'last' => $this->withPlayer($options['pemain'] ?? '', fn (Player $p) => $this->last($p)),
            'cek' => $this->withPlayer($options['pemain'] ?? '', fn (Player $p) => $this->check($p)),
            'live' => $this->live(),
            'duo' => $this->withPlayer($options['pemain1'] ?? '', fn (Player $a) => $this->withPlayer($options['pemain2'] ?? '', fn (Player $b) => $this->duo($a, $b))),
            'climber' => $this->climber(LeaderboardPeriod::fromSlug($options['periode'] ?? null), RankedQueue::fromSlug($options['antrian'] ?? null)),
            default => $this->mistake('Perintah itu tidak dikenal.'),
        };
    }

    /**
     * Player names that match what is being typed.
     *
     * @param  array<string, mixed>  $interaction
     * @return array<string, mixed>
     */
    public function autocomplete(array $interaction): array
    {
        $typed = '';

        foreach ($interaction['data']['options'] ?? [] as $option) {
            if ($option['focused'] ?? false) {
                $typed = mb_strtolower((string) ($option['value'] ?? ''));
            }
        }

        $choices = ! $this->fromOurServer($interaction) ? [] : $this->players()
            ->filter(fn (Player $p) => $typed === '' || str_contains(mb_strtolower($p->name.' '.$p->riot_id), $typed))
            ->take(self::SUGGESTION_LIMIT)
            ->map(fn (Player $p) => ['name' => mb_substr($p->name, 0, 100), 'value' => (string) $p->id])
            ->values()
            ->all();

        return ['type' => self::SUGGESTIONS, 'data' => ['choices' => $choices]];
    }

    /** @return array<string, mixed> */
    public function failure(): array
    {
        return $this->mistake('Maaf, perintah gagal dijalankan. Coba lagi sebentar.');
    }

    /** @return array<string, mixed> */
    private function leaderboard(RankedQueue $queue): array
    {
        $rows = array_slice($this->leaderboard->rows($queue), 0, self::LEADERBOARD_ROWS);

        if ($rows === []) {
            return $this->mistake('Belum ada pemain.');
        }

        $lines = array_map(function (array $row) {
            $snapshot = $row['snapshot'];
            $name = DiscordText::escape($row['player']->name);

            if ($snapshot === null) {
                return "`–` **{$name}** · Unranked";
            }

            $winrate = $row['winrate'] !== null ? ' · '.Format::number($row['winrate']).'% ('.$row['games'].' game)' : '';

            return "`{$row['position']}.` **{$name}** · ".RankScore::label($snapshot->tier, $snapshot->rank, $snapshot->league_points).$winrate;
        }, $rows);

        $jokes = $this->leaderboardJokes($rows, $queue);

        return $this->message([
            'title' => "🏆 Leaderboard {$queue->label()}",
            'description' => implode("\n", $lines).($jokes === [] ? '' : "\n\n".implode("\n", $jokes)),
            'color' => self::AMBER,
            'url' => DiscordText::siteUrl('leaderboard', ['queue' => $queue->slug()]),
        ]);
    }

    /**
     * One joke about the leader and one about whoever had the worst week (the LP
     * lost most), or about the bottom of the table when nobody lost any.
     *
     * @param  list<array<string, mixed>>  $rows  leaderboard rows
     * @return list<string>
     */
    private function leaderboardJokes(array $rows, RankedQueue $queue): array
    {
        $ranked = array_values(array_filter($rows, fn (array $row) => $row['snapshot'] !== null));

        if ($ranked === []) {
            return [];
        }

        $label = fn (array $row) => RankScore::tierLabel($row['snapshot']->tier, $row['snapshot']->rank);
        $targets = [['leaderboard_top', ['name' => DiscordText::escape($ranked[0]['player']->name), 'rank' => $label($ranked[0])]]];
        $worst = collect($this->climbers->ranking($queue))->sortBy('gain')->first();

        if ($worst !== null && $worst['gain'] < 0) {
            $targets[] = ['leaderboard_drop', ['name' => DiscordText::escape($worst['player']->name), 'lp' => abs($worst['gain'])]];
        } elseif (count($ranked) > 1) {
            $last = $ranked[count($ranked) - 1];
            $targets[] = ['leaderboard_bottom', ['name' => DiscordText::escape($last['player']->name), 'rank' => $label($last)]];
        }

        $used = [];
        $jokes = [];

        foreach ($targets as [$category, $values]) {
            $line = $this->quips->pick([$category], $values, $used);

            if ($line !== null) {
                $jokes[] = "💬 *{$line}*";
            }
        }

        return $jokes;
    }

    /** @return array<string, mixed> */
    private function check(Player $player): array
    {
        return $this->message($this->checks->embed($player) + [
            'thumbnail' => $this->image(fn () => $this->ddragon->profileIcon($player->profile_icon_id)),
            'url' => DiscordText::siteUrl('players.show', ['player' => $player->id]),
        ]);
    }

    /** @return array<string, mixed> */
    private function rank(Player $player): array
    {
        $fields = [];

        foreach (RankedQueue::cases() as $queue) {
            $snapshot = RankSnapshot::query()
                ->where('player_id', $player->id)
                ->where('queue_type', $queue->value)
                ->orderByDesc('captured_at')
                ->orderByDesc('id')
                ->first();

            $value = 'Belum ada rank';

            if ($snapshot !== null) {
                $games = $snapshot->wins + $snapshot->losses;
                $value = '**'.RankScore::label($snapshot->tier, $snapshot->rank, $snapshot->league_points)."**\n"
                    ."{$snapshot->wins}W {$snapshot->losses}L".($games > 0 ? ' ('.Format::number($snapshot->wins / $games * 100).'%)' : '');
            }

            $fields[] = ['name' => $queue->label(), 'value' => $value, 'inline' => true];
        }

        $goal = $this->goals->progress($player);

        if ($goal !== null) {
            $fields[] = ['name' => '🎯 Target', 'value' => "{$goal['label']} · {$goal['percent']}%", 'inline' => false];
        }

        return $this->message([
            'title' => DiscordText::escape($player->name),
            'description' => DiscordText::escape($player->riot_id),
            'color' => self::SKY,
            'fields' => $fields,
            'thumbnail' => $this->image(fn () => $this->ddragon->profileIcon($player->profile_icon_id)),
            'url' => DiscordText::siteUrl('players.show', ['player' => $player->id]),
        ]);
    }

    /** @return array<string, mixed> */
    private function last(Player $player): array
    {
        $participant = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('match_participants.player_id', $player->id)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->orderByDesc('matches.game_start_at')
            ->orderByDesc('matches.id')
            ->select('match_participants.*')
            ->with(['gameMatch', 'player'])
            ->first();

        if ($participant === null) {
            return $this->mistake('Belum ada match tersimpan untuk '.DiscordText::escape($player->name).'.');
        }

        $game = $this->games->build(collect([$participant]))->first();
        $endedAt = $game['started_at']->copy()->addSeconds($game['duration'])->getTimestamp();
        $place = $game['badge'] ?? ($game['rank'] ? "#{$game['rank']}" : '');

        return $this->message([
            'title' => ($game['win'] ? '✅ Win' : '❌ Lose').' · '.DiscordText::escape($game['champion_name']).($game['role'] ? " ({$game['role']})" : ''),
            'description' => '**'.DiscordText::escape($player->name)."** · {$game['queue']} · ".Format::duration($game['duration'])." · <t:{$endedAt}:R>\n"
                ."**{$game['kills']}/{$game['deaths']}/{$game['assists']}** · ".Format::number($game['kda'], 2).' KDA · '
                .Format::number($game['cs_per_min']).' CS/min · '.$game['kp']."% KP\n"
                ."🏅 Skor {$game['score']}".($place !== '' ? " · **{$place}**" : ''),
            'color' => $game['win'] ? self::GREEN : self::RED,
            'thumbnail' => $this->image(fn () => $this->ddragon->championIcon($game['champion_name'], $game['champion_id'])),
            'url' => DiscordText::siteUrl('matches.show', ['gameMatch' => $game['match_id']]),
        ]);
    }

    /** @return array<string, mixed> */
    private function live(): array
    {
        $rows = LiveGame::current()
            ->whereHas('player', fn ($q) => $q->where('is_active', true))
            ->with('player')
            ->get();

        if ($rows->isEmpty()) {
            return $this->message(['title' => '🎮 Live', 'description' => 'Tidak ada yang sedang main.', 'color' => self::SKY, 'url' => DiscordText::siteUrl('live')]);
        }

        $names = $this->championNames();
        $games = $rows->groupBy('game_id')->map(function (Collection $friends) use ($names) {
            $first = $friends->first();
            $who = $friends->map(fn (LiveGame $row) => '**'.DiscordText::escape($row->player->name).'**'
                .(isset($names[$row->champion_id]) ? ' ('.DiscordText::escape($names[$row->champion_id]).')' : ''))->implode(', ');
            $queue = MatchQueue::fromQueueId($first->queue_id)?->label() ?? 'Game';
            $since = $first->started_at ? " · mulai <t:{$first->started_at->getTimestamp()}:R>" : '';

            return "{$who}\n{$queue}{$since}";
        });

        return $this->message([
            'title' => '🎮 Sedang bermain',
            'description' => $games->implode("\n\n"),
            'color' => self::GREEN,
            'url' => DiscordText::siteUrl('live'),
        ]);
    }

    /** @return array<string, mixed> */
    private function duo(Player $a, Player $b): array
    {
        if ($a->is($b)) {
            return $this->mistake('Pilih dua pemain yang berbeda.');
        }

        // Records are seen from the player with the lower id.
        [$first, $second] = $a->id < $b->id ? [$a, $b] : [$b, $a];
        $pair = $this->pairs->among([$first->id, $second->id])[0];
        $line = fn (array $record) => $record['games'] === 0
            ? 'Belum pernah'
            : "{$record['games']} game · {$record['wins']}W {$record['losses']}L (".Format::number($record['winrate']).'%)';

        return $this->message([
            'title' => '🤝 '.DiscordText::escape($first->name).' & '.DiscordText::escape($second->name),
            'color' => self::SKY,
            'fields' => [
                ['name' => 'Satu tim', 'value' => $line($pair['together']), 'inline' => false],
                ['name' => 'Saling melawan (dilihat dari '.$first->name.')', 'value' => $line($pair['versus']), 'inline' => false],
            ],
            'url' => DiscordText::siteUrl('duos'),
        ]);
    }

    /** @return array<string, mixed> */
    private function climber(LeaderboardPeriod $period, RankedQueue $queue): array
    {
        $climber = $this->climbers->climber($queue, null, $period->days());

        if ($climber === null) {
            return $this->message([
                'title' => "🧗 {$period->climberTitle()}",
                'description' => "Belum ada yang naik LP di {$queue->label()} pada periode ini.",
                'color' => self::SKY,
            ]);
        }

        $champions = array_map(
            fn (array $c) => DiscordText::escape($c['champion_name']).($c['role'] ? " ({$c['role']})" : '')." · {$c['games']} game",
            $this->extras->topChampions($climber['player'], $queue, $period),
        );

        return $this->message([
            'title' => "🧗 {$period->climberTitle()} · {$queue->label()}",
            'description' => '**'.DiscordText::escape($climber['player']->name)."** +{$climber['gain']} LP\n{$climber['from']} → {$climber['to']}"
                .($champions === [] ? '' : "\n\n".implode("\n", $champions)),
            'color' => self::GREEN,
            'thumbnail' => $this->image(fn () => $this->ddragon->profileIcon($climber['player']->profile_icon_id)),
            'url' => DiscordText::siteUrl('leaderboard', ['queue' => $queue->slug(), 'period' => $period->value]),
        ]);
    }

    /**
     * Run a command for the player named in an option: the id picked from the
     * suggestions, or a name typed by hand.
     *
     * @param  callable(Player): array<string, mixed>  $command
     * @return array<string, mixed>
     */
    private function withPlayer(string $value, callable $command): array
    {
        $players = $this->players();
        $wanted = mb_strtolower(trim($value));

        $player = ctype_digit($wanted) ? $players->firstWhere('id', (int) $wanted) : null;
        $player ??= $players->first(fn (Player $p) => in_array($wanted, [mb_strtolower($p->name), mb_strtolower($p->game_name), mb_strtolower($p->riot_id)], true));

        if ($player === null && $wanted !== '') {
            $similar = $players->filter(fn (Player $p) => str_contains(mb_strtolower($p->name), $wanted));
            $player = $similar->count() === 1 ? $similar->first() : null;
        }

        return $player === null
            ? $this->mistake('Pemain "'.DiscordText::escape(mb_substr($value, 0, 40)).'" tidak ditemukan. Pilih dari saran nama.')
            : $command($player);
    }

    /** @return Collection<int, Player> */
    private function players(): Collection
    {
        return Player::active()->get()->sortBy(fn (Player $p) => mb_strtolower($p->name))->values();
    }

    /** @param  array<string, mixed>  $interaction */
    private function fromOurServer(array $interaction): bool
    {
        $guild = (string) config('services.discord.guild_id');

        return $guild === '' || ($interaction['guild_id'] ?? null) === $guild;
    }

    /**
     * @param  array<string, mixed>  $interaction
     * @return array<string, string> option name => value
     */
    private function options(array $interaction): array
    {
        $options = [];

        foreach ($interaction['data']['options'] ?? [] as $option) {
            $options[(string) ($option['name'] ?? '')] = (string) ($option['value'] ?? '');
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $embed
     * @return array<string, mixed>
     */
    private function message(array $embed): array
    {
        return ['type' => self::MESSAGE, 'data' => [
            'embeds' => [array_filter($embed, fn ($value) => $value !== null)],
            // Names are user-controlled: never let them ping anyone.
            'allowed_mentions' => ['parse' => []],
        ]];
    }

    /** @return array<string, mixed> */
    private function mistake(string $text): array
    {
        return ['type' => self::MESSAGE, 'data' => [
            'content' => $text,
            'flags' => self::EPHEMERAL,
            'allowed_mentions' => ['parse' => []],
        ]];
    }

    /** @return array{url: string}|null */
    private function image(callable $url): ?array
    {
        try {
            $address = $url();
        } catch (Throwable) {
            return null;
        }

        return $address ? ['url' => $address] : null;
    }

    /** @return array<int, string> */
    private function championNames(): array
    {
        try {
            return $this->ddragon->championNames();
        } catch (Throwable) {
            return [];
        }
    }
}
