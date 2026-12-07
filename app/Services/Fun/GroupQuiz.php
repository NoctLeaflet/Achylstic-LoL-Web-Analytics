<?php

namespace App\Services\Fun;

use App\Models\GameMatch;
use App\Models\GuessPlay;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Facades\Cache;

/**
 * "Kuis grup": ten questions a day about the group, worked out from the stored
 * games. The questions of a day are made once and kept, so an answer does not
 * change when a new match is stored during the day. Answers are only compared
 * on the server.
 */
final class GroupQuiz
{
    public const QUESTIONS = 10;

    /** With fewer questions than this there is not enough data for a quiz. */
    public const MIN_QUESTIONS = 5;

    public const POINTS_PER_ANSWER = 10;

    /** The mode name under which a finished quiz is stored in guess_plays. */
    public const MODE = 'quiz';

    private const OPTIONS = 4;

    /**
     * Questions about "who": key => [text, days, games needed, value, fact].
     * The value is worked out from the sums of a friend over the days.
     */
    private const WHO = [
        'deaths' => ['Siapa yang paling sering mati dalam 7 hari terakhir?', 7, 3, 'deaths', '%s mati %d kali dalam %d game.'],
        'losses' => ['Siapa yang paling sering kalah dalam 7 hari terakhir?', 7, 3, 'losses', '%s kalah %d dari %d game.'],
        'games' => ['Siapa yang paling banyak bermain dalam 7 hari terakhir?', 7, 1, 'games', '%s bermain %d game.'],
        'kda' => ['Siapa yang punya KDA tertinggi dalam 30 hari terakhir?', 30, 5, 'kda', '%s punya KDA %.1f dalam %3$d game.'],
        'winrate' => ['Siapa yang winrate-nya tertinggi dalam 30 hari terakhir?', 30, 5, 'winrate', '%s menang %d%% dari %d game.'],
        'vision' => ['Siapa yang rata-rata vision score-nya tertinggi dalam 30 hari terakhir?', 30, 5, 'vision', '%s rata-rata %.1f vision score per game.'],
        'cs' => ['Siapa yang CS per menitnya tertinggi dalam 30 hari terakhir?', 30, 5, 'cs', '%s rata-rata %.1f CS per menit.'],
        'damage' => ['Siapa yang damage per menitnya tertinggi dalam 30 hari terakhir?', 30, 5, 'damage', '%s rata-rata %d damage ke champion per menit.'],
        'kills' => ['Siapa yang pernah membunuh paling banyak dalam satu game (30 hari terakhir)?', 30, 3, 'max_kills', '%s pernah membunuh %d kali dalam satu game.'],
        'pentas' => ['Siapa yang paling banyak membuat pentakill dalam 30 hari terakhir?', 30, 1, 'pentas', '%s membuat %d pentakill.'],
    ];

    /** @var array<int, array<int, object>> sums by days, then by friend */
    private array $sums = [];

    public function __construct(private readonly DataDragonService $ddragon) {}

    /**
     * The questions of a day, each with its options and the index of the right one.
     *
     * @return list<array{key: string, text: string, options: list<array{label: string, champion: ?int}>, answer: int, fact: string}>
     */
    public function questions(string $date): array
    {
        $key = "fun.quiz.{$date}";
        $stored = Cache::get($key);

        if (is_array($stored)) {
            return $stored;
        }

        $questions = $this->build($date);

        // Too little data now may be enough later today, so only a real quiz is kept.
        if (count($questions) >= self::MIN_QUESTIONS) {
            Cache::put($key, $questions, now()->addDay()->addHours(6));
        }

        return $questions;
    }

    /** The quiz of a friend today, or null before they start. */
    public function play(Player $player, string $date): ?GuessPlay
    {
        return GuessPlay::query()->where(['player_id' => $player->id, 'play_date' => $date, 'mode' => self::MODE])->first();
    }

    /**
     * Store the answer to the next question. Null when there is no quiz or the option does not exist.
     */
    public function answer(Player $player, string $date, int $option): ?GuessPlay
    {
        $questions = $this->questions($date);
        $play = $this->play($player, $date) ?? new GuessPlay(['player_id' => $player->id, 'play_date' => $date, 'mode' => self::MODE, 'guesses' => []]);

        if ($questions === [] || $play->finished) {
            return $questions === [] ? null : $play;
        }

        $question = $questions[count($play->guesses)];

        if (! isset($question['options'][$option])) {
            return null;
        }

        $play->guesses = [...$play->guesses, $option];

        if (count($play->guesses) >= count($questions)) {
            $right = $this->correct($questions, $play->guesses);
            $play->finished = true;
            $play->solved = $right * 2 >= count($questions);
            $play->points = $right * self::POINTS_PER_ANSWER;
        }

        $play->save();

        return $play;
    }

    /** How many of the answers given are right. */
    public function correct(array $questions, array $answers): int
    {
        return collect($answers)->filter(fn (int $option, int $index) => isset($questions[$index]) && $questions[$index]['answer'] === $option)->count();
    }

    /**
     * Friends who finished the quiz today, best first.
     *
     * @return list<array{player: Player, points: int, correct: int}>
     */
    public function today(string $date): array
    {
        $plays = GuessPlay::query()->where(['play_date' => $date, 'mode' => self::MODE, 'finished' => true])->orderByDesc('points')->get();
        $players = Player::query()->whereIn('id', $plays->pluck('player_id'))->get()->keyBy('id');

        return $plays->filter(fn (GuessPlay $play) => $players->has($play->player_id))
            ->map(fn (GuessPlay $play) => ['player' => $players[$play->player_id], 'points' => $play->points, 'correct' => intdiv($play->points, self::POINTS_PER_ANSWER)])
            ->values()
            ->all();
    }

    private function build(string $date): array
    {
        $players = Player::query()->active()->get()->keyBy('id');

        if ($players->count() < 2) {
            return [];
        }

        $kinds = array_merge(array_keys(self::WHO), ['favourite', 'group_champion', 'group_games']);
        usort($kinds, fn (string $a, string $b) => $this->seed($date, $a) <=> $this->seed($date, $b));

        $questions = [];

        foreach ($kinds as $kind) {
            $question = isset(self::WHO[$kind]) ? $this->who($kind, $date, $players) : $this->{match ($kind) {
                'favourite' => 'favouriteChampion',
                'group_champion' => 'groupChampion',
                'group_games' => 'groupGames',
            }}($date, $players);

            if ($question !== null) {
                $questions[] = ['key' => $kind] + $question;
            }

            if (count($questions) >= self::QUESTIONS) {
                break;
            }
        }

        return $questions;
    }

    /** "Who ...": the friend with the highest value, among at least two friends with enough games. */
    private function who(string $kind, string $date, $players): ?array
    {
        [$text, $days, $needed, $metric, $fact] = self::WHO[$kind];

        $values = collect($this->sums($days))
            ->filter(fn ($row, $id) => $players->has($id) && (int) $row->games >= $needed)
            ->map(fn ($row) => $this->value($metric, $row));

        if ($values->count() < 2) {
            return null;
        }

        $sorted = $values->sortDesc();
        $winner = $sorted->keys()->first();

        // A tie (or nothing to count) makes a bad question.
        if ($sorted->first() <= 0 || $sorted->first() === $sorted->skip(1)->first()) {
            return null;
        }

        $row = $this->sums($days)[$winner];
        $others = $players->keys()->reject(fn ($id) => $id === $winner)->sortBy(fn ($id) => $this->seed($date, $kind.$id))->take(self::OPTIONS - 1);
        $ids = $others->push($winner)->sortBy(fn ($id) => $this->seed($date, $kind.'o'.$id))->values();

        return [
            'text' => $text,
            'options' => $ids->map(fn ($id) => ['label' => $players[$id]->name, 'champion' => null])->all(),
            'answer' => $ids->search($winner),
            'fact' => $this->fact($fact, $players[$winner]->name, $sorted->first(), (int) $row->games),
        ];
    }

    private function favouriteChampion(string $date, $players): ?array
    {
        $rows = $this->participations()
            ->whereIn('match_participants.player_id', $players->keys())
            ->groupBy('match_participants.player_id', 'match_participants.champion_id')
            ->selectRaw('match_participants.player_id as player_id, match_participants.champion_id as champion_id, MAX(match_participants.champion_name) as champion_name, COUNT(*) as games')
            ->get()
            ->groupBy('player_id');

        // Friends with a clear favourite and enough games to say so.
        $eligible = $rows->map(fn ($list) => $list->sortByDesc('games')->values())
            ->filter(fn ($list) => $list->sum('games') >= 5 && ($list->get(1)?->games ?? 0) < $list[0]->games)
            ->sortBy(fn ($list, $id) => $this->seed($date, 'fav'.$id));

        if ($eligible->isEmpty()) {
            return null;
        }

        $id = $eligible->keys()->first();
        $list = $eligible->first();
        $favourite = $list[0];

        $options = $this->championOptions((int) $favourite->champion_id, (string) $favourite->champion_name, $date, 'fav');

        return $options === null ? null : [
            'text' => "Champion apa yang paling sering dimainkan {$players[$id]->name}?",
            'options' => $options['options'],
            'answer' => $options['answer'],
            'fact' => "{$options['options'][$options['answer']]['label']} dimainkan {$players[$id]->name} {$favourite->games} kali dari {$list->sum('games')} game.",
        ];
    }

    private function groupChampion(string $date, $players): ?array
    {
        $rows = $this->participations()
            ->whereIn('match_participants.player_id', $players->keys())
            ->groupBy('match_participants.champion_id')
            ->selectRaw('match_participants.champion_id as champion_id, MAX(match_participants.champion_name) as champion_name, COUNT(*) as games')
            ->orderByDesc('games')
            ->get();

        if ($rows->count() < 2 || $rows[0]->games === $rows[1]->games) {
            return null;
        }

        $options = $this->championOptions((int) $rows[0]->champion_id, (string) $rows[0]->champion_name, $date, 'group');

        return $options === null ? null : [
            'text' => 'Champion apa yang paling sering dimainkan seluruh grup?',
            'options' => $options['options'],
            'answer' => $options['answer'],
            'fact' => "{$options['options'][$options['answer']]['label']} dimainkan {$rows[0]->games} kali oleh grup.",
        ];
    }

    private function groupGames(string $date, $players): ?array
    {
        $count = $this->participations()
            ->whereIn('match_participants.player_id', $players->keys())
            ->where('matches.game_start_at', '>=', now()->subDays(7))
            ->distinct()
            ->count('matches.id');

        if ($count < 1) {
            return null;
        }

        // Three other numbers around the right one, none below 1.
        $others = collect([-3, -2, -1, 1, 2, 3, 4, 5])->map(fn ($step) => $count + $step * max(1, intdiv($count, 6)))->filter(fn ($n) => $n >= 1 && $n !== $count)->unique()
            ->sortBy(fn ($n) => $this->seed($date, 'games'.$n))->take(self::OPTIONS - 1);
        $numbers = $others->push($count)->sortBy(fn ($n) => $this->seed($date, 'gn'.$n))->values();

        return [
            'text' => 'Berapa game yang dimainkan grup dalam 7 hari terakhir (game yang sama dihitung sekali)?',
            'options' => $numbers->map(fn ($n) => ['label' => (string) $n, 'champion' => null])->all(),
            'answer' => $numbers->search($count),
            'fact' => "Ada {$count} game berbeda yang melibatkan teman-teman.",
        ];
    }

    /**
     * Options for a champion question: the right champion and three others the group has played.
     *
     * @return array{options: list<array{label: string, champion: ?int}>, answer: int}|null
     */
    private function championOptions(int $championId, string $name, string $date, string $salt): ?array
    {
        $names = $this->ddragon->championNames();

        $others = $this->participations()
            ->where('match_participants.champion_id', '!=', $championId)
            ->groupBy('match_participants.champion_id')
            ->selectRaw('match_participants.champion_id as champion_id, MAX(match_participants.champion_name) as champion_name, COUNT(*) as games')
            ->orderByDesc('games')
            ->limit(12)
            ->get()
            ->sortBy(fn ($row) => $this->seed($date, $salt.$row->champion_id))
            ->take(self::OPTIONS - 1);

        if ($others->count() < self::OPTIONS - 1) {
            return null;
        }

        $all = $others->map(fn ($row) => ['label' => $names[(int) $row->champion_id] ?? (string) $row->champion_name, 'champion' => (int) $row->champion_id])
            ->push(['label' => $names[$championId] ?? $name, 'champion' => $championId])
            ->sortBy(fn (array $option) => $this->seed($date, $salt.'o'.$option['champion']))
            ->values();

        return ['options' => $all->all(), 'answer' => $all->search(fn (array $option) => $option['champion'] === $championId)];
    }

    /** Participations in finished games (no remakes) of stored matches. */
    private function participations()
    {
        return MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS);
    }

    /** Sums of every friend over the last days: games, wins, kills, deaths and so on. */
    private function sums(int $days): array
    {
        return $this->sums[$days] ??= $this->participations()
            ->whereNotNull('match_participants.player_id')
            ->where('matches.game_start_at', '>=', now()->subDays($days))
            ->groupBy('match_participants.player_id')
            ->select('match_participants.player_id')
            ->selectRaw('COUNT(*) as games, SUM(match_participants.win) as wins, SUM(match_participants.kills) as kills, SUM(match_participants.deaths) as deaths, SUM(match_participants.assists) as assists')
            ->selectRaw('SUM(match_participants.vision_score) as vision, SUM(match_participants.total_minions_killed + match_participants.neutral_minions_killed) as cs, SUM(matches.game_duration) as seconds')
            ->selectRaw('SUM(match_participants.total_damage_dealt_to_champions) as damage, SUM(match_participants.penta_kills) as pentas, MAX(match_participants.kills) as max_kills')
            ->toBase()
            ->get()
            ->keyBy('player_id')
            ->all();
    }

    private function value(string $metric, object $row): float
    {
        $games = max((int) $row->games, 1);
        $minutes = max((int) $row->seconds / 60, 1);

        return round(match ($metric) {
            'losses' => $games - (int) $row->wins,
            'kda' => ((int) $row->kills + (int) $row->assists) / max((int) $row->deaths, 1),
            'winrate' => (int) $row->wins / $games * 100,
            'vision' => (int) $row->vision / $games,
            'cs' => (int) $row->cs / $minutes,
            'damage' => (int) $row->damage / $minutes,
            default => (int) $row->{$metric},
        }, 2);
    }

    private function fact(string $format, string $name, float $value, int $games): string
    {
        return sprintf($format, $name, $value, $games);
    }

    private function seed(string $date, string $what): int
    {
        return crc32(config('app.key').'|quiz|'.$date.'|'.$what);
    }
}
