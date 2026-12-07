<?php

namespace App\Services\Fun;

use App\Models\GuessPlay;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use Carbon\CarbonImmutable;

/**
 * "Tebak champion": three riddles a day, the same for everyone. The answer is
 * picked from the date (and the app key, so it cannot be worked out in
 * advance) and is only ever compared on the server.
 */
final class DailyGuess
{
    public const MAX_TRIES = 6;

    /** Points by the number of the try that was right. */
    public const POINTS = [100, 80, 60, 40, 20, 10];

    /** Indonesian time: a new riddle starts at midnight there. */
    public const TIMEZONE = 'Asia/Jakarta';

    /** @var array<string, array{label: string, icon: string, text: string}> */
    public const MODES = [
        'skill' => ['label' => 'Ikon skill', 'icon' => '✨', 'text' => 'Tebak champion dari ikon satu skill-nya. Gambarnya makin jelas tiap salah.'],
        'splash' => ['label' => 'Splash zoom', 'icon' => '🔎', 'text' => 'Tebak champion dari potongan kecil gambarnya. Zoom turun tiap salah.'],
        'hints' => ['label' => 'Petunjuk bertahap', 'icon' => '🧩', 'text' => 'Tidak ada gambar. Petunjuk terbuka satu per satu tiap salah.'],
    ];

    /** Clues by mode: label and the number of wrong tries that opens it. */
    private const CLUES = [
        'skill' => [['Role', 3], ['Huruf pertama', 5]],
        'splash' => [['Role', 3], ['Huruf pertama', 5]],
        'hints' => [['Role', 0], ['Sumber tenaga', 1], ['Tingkat kesulitan', 2], ['Jumlah huruf', 3], ['Huruf pertama', 4], ['Gelar', 5]],
    ];

    public function __construct(private readonly DataDragonService $ddragon) {}

    /** The date of the riddles of today. */
    public function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }

    /** The champion to find, or null when Data Dragon cannot be reached. */
    public function answer(string $mode, string $date): ?array
    {
        $champions = array_values($this->ddragon->learnChampions());

        if ($champions === [] || ! isset(self::MODES[$mode])) {
            return null;
        }

        return $this->ddragon->learnChampion($champions[$this->seed('answer', $mode, $date) % count($champions)]['id']);
    }

    /** Which of the four skills the "skill" riddle shows (0 to 3). */
    public function skillIndex(string $date): int
    {
        return $this->seed('skill', 'skill', $date) % 4;
    }

    /** Where the "splash" riddle looks, as percentages of the picture: [x, y]. */
    public function splashSpot(string $date): array
    {
        return [20 + $this->seed('x', 'splash', $date) % 61, 15 + $this->seed('y', 'splash', $date) % 66];
    }

    public function play(Player $player, string $mode, string $date): ?GuessPlay
    {
        return GuessPlay::query()->where(['player_id' => $player->id, 'play_date' => $date, 'mode' => $mode])->first();
    }

    /** Modes the player may play now: the next one opens when the one before is finished. */
    public function unlocked(Player $player, string $date): array
    {
        $finished = GuessPlay::query()->where(['player_id' => $player->id, 'play_date' => $date, 'finished' => true])->pluck('mode')->all();
        $open = [];

        foreach (array_keys(self::MODES) as $mode) {
            $open[] = $mode;

            if (! in_array($mode, $finished, true)) {
                break;
            }
        }

        return $open;
    }

    /**
     * Store a guess. Null when the champion does not exist or the mode is closed.
     */
    public function guess(Player $player, string $mode, string $date, int $championId): ?GuessPlay
    {
        $answer = $this->answer($mode, $date);

        if ($answer === null || ! isset($this->ddragon->learnChampions()[$championId]) || ! in_array($mode, $this->unlocked($player, $date), true)) {
            return null;
        }

        $play = $this->play($player, $mode, $date) ?? new GuessPlay(['player_id' => $player->id, 'play_date' => $date, 'mode' => $mode, 'guesses' => []]);

        // A finished riddle, and a champion tried twice, change nothing.
        if ($play->finished || in_array($championId, $play->guesses, true)) {
            return $play;
        }

        $play->guesses = [...$play->guesses, $championId];
        $tries = count($play->guesses);

        if ($championId === $answer['id']) {
            $play->solved = true;
            $play->finished = true;
            $play->points = self::POINTS[$tries - 1];
        } elseif ($tries >= self::MAX_TRIES) {
            $play->finished = true;
            $play->points = 0;
        }

        $play->save();

        return $play;
    }

    /** Wrong tries so far. */
    public function wrong(?GuessPlay $play): int
    {
        return $play === null ? 0 : count($play->guesses) - ($play->solved ? 1 : 0);
    }

    /**
     * @return list<array{label: string, value: ?string}> value is null while the clue is closed
     */
    public function clues(array $answer, string $mode, int $wrong, bool $all = false): array
    {
        $values = [
            'Role' => implode(' / ', $answer['tags']),
            'Sumber tenaga' => $answer['resource'] !== '' ? $answer['resource'] : 'Tanpa sumber tenaga',
            'Tingkat kesulitan' => $answer['difficulty'].' dari 10',
            'Jumlah huruf' => (string) mb_strlen((string) preg_replace('/[^\p{L}]/u', '', $answer['name'])),
            'Huruf pertama' => mb_strtoupper(mb_substr($answer['name'], 0, 1)),
            'Gelar' => $answer['title'],
        ];

        return array_map(fn (array $clue) => [
            'label' => $clue[0],
            'value' => $all || $wrong >= $clue[1] ? $values[$clue[0]] : null,
        ], self::CLUES[$mode]);
    }

    private function seed(string $what, string $mode, string $date): int
    {
        return crc32(config('app.key').'|'.$what.'|'.$mode.'|'.$date);
    }
}
