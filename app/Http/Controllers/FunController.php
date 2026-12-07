<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Player;
use App\Services\Fun\DailyGuess;
use App\Services\Fun\GroupQuiz;
use App\Services\Fun\GuessImage;
use App\Services\Fun\GuessScoreboard;
use App\Services\Fun\PrizeWheel;
use App\Services\Riot\DataDragonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

/**
 * "Seru": games for the group. There is no login, so a friend picks their own
 * name once (kept in a cookie) and the scores are on the honor system.
 */
class FunController extends Controller
{
    private const PLAYER_COOKIE = 'seru_player';

    public function __construct(private readonly DailyGuess $guess, private readonly DataDragonService $ddragon) {}

    public function hub(Request $request, GuessScoreboard $board, PrizeWheel $wheel): View
    {
        $member = $request->user('member');

        return view('fun.hub', [
            'leader' => $board->ranking('minggu', $this->guess->today())[0] ?? null,
            // A member who has not spun yet today sees a badge on the wheel card.
            'wheelReady' => $member !== null && $wheel->today($member) === null,
        ]);
    }

    public function guessing(Request $request, GuessScoreboard $board): View
    {
        $date = $this->guess->today();
        $players = Player::query()->active()->orderBy('display_name')->orderBy('game_name')->get();
        $player = $this->player($request, $players);

        $unlocked = $player ? $this->guess->unlocked($player, $date) : [];
        $plays = [];

        foreach (array_keys(DailyGuess::MODES) as $key) {
            $plays[$key] = $player ? $this->guess->play($player, $key, $date) : null;
        }

        // The riddle asked for when it is open, else the first one not finished yet.
        $mode = (string) $request->query('mode');
        $mode = in_array($mode, $unlocked, true) ? $mode : (collect($unlocked)->first(fn ($key) => ! ($plays[$key]?->finished)) ?? end($unlocked) ?: null);

        $play = $mode ? $plays[$mode] : null;
        $answer = $mode ? $this->guess->answer($mode, $date) : null;
        $wrong = $this->guess->wrong($play);
        $champions = $this->ddragon->learnChampions();

        return view('fun.guess', [
            'players' => $players,
            'player' => $player,
            'viaAccount' => $this->accountPlayer($request) !== null,
            'date' => $date,
            'modes' => DailyGuess::MODES,
            'plays' => $plays,
            'unlocked' => $unlocked,
            'mode' => $mode,
            'play' => $play,
            'wrong' => $wrong,
            'maxTries' => DailyGuess::MAX_TRIES,
            'ready' => $answer !== null,
            // The answer only goes to the page when the riddle is over.
            'reveal' => $play?->finished ? $answer : null,
            'clues' => $answer ? $this->guess->clues($answer, $mode, $wrong, (bool) $play?->finished) : [],
            // The last try of a solved riddle is the right one.
            'tried' => collect($play?->guesses ?? [])
                ->map(fn (int $id, int $index) => isset($champions[$id]) ? $champions[$id] + ['right' => $play->solved && $index === count($play->guesses) - 1] : null)
                ->filter()
                ->values()
                ->all(),
            'triedIds' => $play?->guesses ?? [],
            'champions' => array_values($champions),
            'today' => $board->today($date),
            'pointsList' => DailyGuess::POINTS,
        ]);
    }

    public function choose(Request $request): RedirectResponse
    {
        $data = $request->validate(['player' => ['required', 'integer'], 'next' => ['nullable', 'in:fun.guess,fun.quiz']]);
        $player = Player::query()->active()->find($data['player']);

        abort_if($player === null, 422);

        return redirect()->route($data['next'] ?? 'fun.guess')->withCookie(Cookie::make(self::PLAYER_COOKIE, (string) $player->id, 60 * 24 * 365));
    }

    public function submit(Request $request, string $mode): RedirectResponse
    {
        abort_unless(isset(DailyGuess::MODES[$mode]), 404);

        $data = $request->validate(['champion' => ['required', 'integer']]);
        $player = $this->player($request, Player::query()->active()->get());

        abort_if($player === null, 403, 'Pilih namamu dulu.');

        $this->guess->guess($player, $mode, $this->guess->today(), (int) $data['champion']);

        return redirect()->route('fun.guess', ['mode' => $mode]);
    }

    public function image(Request $request, string $mode): Response
    {
        $player = $this->player($request, Player::query()->active()->get());
        $date = $this->guess->today();

        // Only a friend who may play this riddle gets its picture, and only the one for their step.
        abort_if($player === null || ! in_array($mode, $this->guess->unlocked($player, $date), true), 404);

        $image = app(GuessImage::class)->render($mode, $date, $this->guess->wrong($this->guess->play($player, $mode, $date)));

        abort_if($image === null, 404);

        return response($image['body'], 200, ['Content-Type' => $image['type'], 'Cache-Control' => 'private, no-store']);
    }

    /**
     * A random challenge: champion, role and rules. The first roll happens here;
     * the buttons on the page roll again in the browser. A link carries the roll in
     * its query (c = champion id, r = role, a = rule numbers, l = level).
     */
    public function roulette(Request $request): View
    {
        $champions = array_values($this->ddragon->learnChampions());
        $levels = config('fun.roulette.levels');
        $roles = config('fun.roulette.roles');
        $rules = config('fun.roulette.rules');

        $level = array_key_exists((string) $request->query('l'), $levels) ? (string) $request->query('l') : 'gila';
        $count = $levels[$level]['rules'];

        $championId = (int) $request->query('c');
        $role = (string) $request->query('r');
        $picked = collect(explode(',', (string) $request->query('a')))->filter(fn ($n) => ctype_digit($n) && isset($rules[(int) $n]))->map(fn ($n) => (int) $n)->unique()->take($count)->values();

        // A link only counts when every part of it is valid; otherwise the page rolls by itself.
        $shared = collect($champions)->contains('id', $championId) && isset($roles[$role]) && $picked->count() === $count;

        if (! $shared) {
            $championId = $champions === [] ? 0 : $champions[array_rand($champions)]['id'];
            $role = array_rand($roles);
            $picked = collect((array) array_rand($rules, $count))->shuffle()->values();
        }

        return view('fun.roulette', [
            'ready' => $champions !== [],
            'shared' => $shared,
            'config' => [
                'champions' => array_map(fn (array $c) => ['id' => $c['id'], 'name' => $c['name'], 'title' => $c['title'], 'icon' => $this->ddragon->championIcon($c['file'], $c['id'])], $champions),
                'roles' => $roles,
                'rules' => $rules,
                'levels' => $levels,
                'start' => ['champion' => $championId, 'role' => $role, 'rules' => $picked->all(), 'level' => $level],
                'url' => route('fun.roulette'),
            ],
        ]);
    }

    /** The daily prize wheel. Anyone can look; spinning needs a member login. */
    public function wheel(Request $request, PrizeWheel $wheel): View
    {
        $member = $request->user('member');
        $won = $member ? $wheel->today($member) : null;

        return view('fun.wheel', [
            'member' => $member,
            'recent' => $wheel->recent(),
            'config' => [
                'prizes' => $wheel->prizes(),
                // The slice the member already won today: the wheel opens stopped on it.
                'won' => $won,
                'canSpin' => $member !== null && $won === null,
                'seconds' => $wheel->secondsToNext(),
                'url' => route('fun.wheel.spin'),
            ],
        ]);
    }

    /** Draws today's prize for the logged-in member. The page only animates what this returns. */
    public function spin(Request $request, PrizeWheel $wheel): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user('member');
        $prize = $wheel->spin($member);

        if ($prize === null) {
            return response()->json(['message' => 'Kamu sudah memutar roda hari ini. Coba lagi besok.'], 422);
        }

        return response()->json(['prize' => $prize, 'balance' => $member->coins, 'seconds' => $wheel->secondsToNext()]);
    }

    public function quiz(Request $request, GroupQuiz $quiz): View
    {
        $date = $this->guess->today();
        $players = Player::query()->active()->orderBy('display_name')->orderBy('game_name')->get();
        $player = $this->player($request, $players);

        $questions = $quiz->questions($date);
        $play = $player ? $quiz->play($player, $date) : null;
        $answers = $play?->guesses ?? [];
        $finished = (bool) $play?->finished;

        // Only questions already answered are shown with their right answer.
        $done = collect($answers)->map(fn (int $option, int $index) => $questions[$index] + ['chosen' => $option, 'right' => $questions[$index]['answer'] === $option])->all();
        $current = $finished ? null : ($questions[count($answers)] ?? null);

        return view('fun.quiz', [
            'players' => $players,
            'player' => $player,
            'viaAccount' => $this->accountPlayer($request) !== null,
            'total' => count($questions),
            'ready' => count($questions) >= GroupQuiz::MIN_QUESTIONS,
            'done' => $done,
            'current' => $current ? ['text' => $current['text'], 'options' => $current['options']] : null,
            'number' => count($answers) + 1,
            'correct' => count(array_filter($done, fn (array $q) => $q['right'])),
            'finished' => $finished,
            'points' => $play?->points ?? 0,
            'today' => $quiz->today($date),
            'perAnswer' => GroupQuiz::POINTS_PER_ANSWER,
        ]);
    }

    public function answer(Request $request, GroupQuiz $quiz): RedirectResponse
    {
        $data = $request->validate(['option' => ['required', 'integer', 'min:0', 'max:9']]);
        $player = $this->player($request, Player::query()->active()->get());

        abort_if($player === null, 403, 'Pilih namamu dulu.');

        $quiz->answer($player, $this->guess->today(), (int) $data['option']);

        return redirect()->route('fun.quiz');
    }

    public function board(Request $request, GuessScoreboard $board): View
    {
        $period = array_key_exists((string) $request->query('periode'), GuessScoreboard::PERIODS) ? (string) $request->query('periode') : 'minggu';

        return view('fun.board', [
            'period' => $period,
            'periods' => GuessScoreboard::PERIODS,
            'rows' => $board->ranking($period, $this->guess->today()),
            'pointsList' => DailyGuess::POINTS,
        ]);
    }

    /** The player of a logged-in member whose account is linked to an active player. */
    private function accountPlayer(Request $request): ?Player
    {
        $player = $request->user('member')?->player;

        return $player !== null && $player->is_active ? $player : null;
    }

    /**
     * Who plays: the player linked to the logged-in member's account, else the friend who picked
     * a name on this browser (if that name still exists).
     */
    private function player(Request $request, $players): ?Player
    {
        $linked = $this->accountPlayer($request);

        if ($linked !== null) {
            return $linked;
        }

        $id = (int) $request->cookie(self::PLAYER_COOKIE);

        return $id > 0 ? $players->firstWhere('id', $id) : null;
    }
}
