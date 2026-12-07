<?php

namespace Tests\Feature;

use App\Models\GuessPlay;
use App\Services\Fun\DailyGuess;
use App\Services\Fun\GroupQuiz;
use App\Services\Fun\GuessScoreboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class FunQuizTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
    }

    /** Four friends with clearly different numbers, so every question has one right answer. */
    private function group(): array
    {
        $profiles = [
            'Alpha' => ['win' => false, 'deaths' => 8, 'kills' => 3, 'assists' => 3, 'vision_score' => 10, 'total_minions_killed' => 100, 'total_damage_dealt_to_champions' => 10000, 'champion_id' => 222, 'champion_name' => 'Jinx'],
            'Beta' => ['win' => true, 'deaths' => 3, 'kills' => 9, 'assists' => 6, 'vision_score' => 40, 'total_minions_killed' => 250, 'total_damage_dealt_to_champions' => 30000, 'champion_id' => 103, 'champion_name' => 'Ahri'],
            'Gamma' => ['win' => true, 'deaths' => 5, 'kills' => 5, 'assists' => 4, 'vision_score' => 20, 'total_minions_killed' => 180, 'total_damage_dealt_to_champions' => 20000, 'champion_id' => 99, 'champion_name' => 'Lux'],
            'Delta' => ['win' => true, 'deaths' => 6, 'kills' => 4, 'assists' => 4, 'vision_score' => 15, 'total_minions_killed' => 150, 'total_damage_dealt_to_champions' => 15000, 'champion_id' => 86, 'champion_name' => 'Garen'],
        ];

        // Wins out of 6 games, all different, so the winrate has one best friend too.
        $wins = ['Alpha' => 0, 'Beta' => 6, 'Gamma' => 4, 'Delta' => 2];
        $players = [];

        foreach ($profiles as $name => $stats) {
            $players[$name] = $this->makePlayer($name);

            foreach (range(1, 6) as $i) {
                $this->addGame($players[$name], ['win' => $i <= $wins[$name]] + $stats + ['neutral_minions_killed' => 0], startedAt: now()->subHours($i + 1));
            }
        }

        return $players;
    }

    private function today(): string
    {
        return app(DailyGuess::class)->today();
    }

    private function question(string $key): ?array
    {
        return collect(app(GroupQuiz::class)->questions($this->today()))->firstWhere('key', $key);
    }

    private function label(array $question): string
    {
        return $question['options'][$question['answer']]['label'];
    }

    public function test_a_day_has_ten_questions_with_one_right_option_each(): void
    {
        $this->group();

        $questions = app(GroupQuiz::class)->questions($this->today());

        $this->assertCount(10, $questions);

        foreach ($questions as $question) {
            $this->assertGreaterThanOrEqual(2, count($question['options']));
            $this->assertLessThanOrEqual(4, count($question['options']));
            $this->assertArrayHasKey($question['answer'], $question['options']);
            $this->assertCount(count($question['options']), array_unique(array_column($question['options'], 'label')));
            $this->assertNotSame('', $question['fact']);
        }
    }

    public function test_the_answers_come_from_the_stored_games(): void
    {
        $this->group();

        $this->assertSame('Alpha', $this->label($this->question('deaths')));
        $this->assertSame('Alpha', $this->label($this->question('losses')));
        $this->assertSame('Beta', $this->label($this->question('kda')));
        $this->assertSame('Beta', $this->label($this->question('vision')));
        $this->assertSame('Beta', $this->label($this->question('kills')));
        $this->assertSame('24', $this->label($this->question('group_games')));
        $this->assertStringContainsString('Alpha mati 48 kali dalam 6 game', $this->question('deaths')['fact']);
    }

    public function test_questions_with_a_tie_or_nothing_to_count_are_left_out(): void
    {
        $this->group();

        // Everyone played 6 games and nobody made a pentakill.
        $this->assertNull($this->question('games'));
        $this->assertNull($this->question('pentas'));
        $this->assertNull($this->question('group_champion'));
    }

    public function test_the_questions_of_a_day_do_not_change_when_more_games_arrive(): void
    {
        $players = $this->group();
        $before = app(GroupQuiz::class)->questions($this->today());

        foreach (range(1, 10) as $i) {
            $this->addGame($players['Delta'], ['deaths' => 30], startedAt: now()->subMinutes($i));
        }

        $this->assertSame($before, app(GroupQuiz::class)->questions($this->today()));
    }

    public function test_a_champion_question_has_the_favourite_champion_of_that_friend(): void
    {
        $players = $this->group();

        $question = $this->question('favourite');
        $name = collect($players)->keys()->first(fn ($name) => str_contains($question['text'], $name));
        $expected = ['Alpha' => 222, 'Beta' => 103, 'Gamma' => 99, 'Delta' => 86][$name];

        $this->assertSame($expected, $question['options'][$question['answer']]['champion']);
    }

    public function test_the_page_asks_for_a_name_and_never_sends_the_answers_of_open_questions(): void
    {
        $players = $this->group();

        $this->get('/seru/kuis')->assertOk()->assertSee('Pilih namamu di atas');

        $response = $this->withCookie('seru_player', (string) $players['Alpha']->id)->get('/seru/kuis')->assertOk()->assertSee('Soal 1 dari 10');

        $this->assertArrayNotHasKey('answer', $response->viewData('current'));
        $this->assertSame([], $response->viewData('done'));
    }

    public function test_answering_everything_right_scores_the_full_points_and_joins_the_scoreboard(): void
    {
        $players = $this->group();
        $questions = app(GroupQuiz::class)->questions($this->today());
        $this->withCookie('seru_player', (string) $players['Beta']->id);

        foreach ($questions as $index => $question) {
            $this->post('/seru/kuis', ['option' => $question['answer']])->assertRedirect(route('fun.quiz'));

            if ($index === 0) {
                // The first answer is shown with its right answer and a fact.
                $this->get('/seru/kuis')->assertSee('Jawabanmu')->assertSee($question['fact']);
            }
        }

        $play = GuessPlay::where('mode', 'quiz')->first();
        $this->assertTrue($play->finished);
        $this->assertTrue($play->solved);
        $this->assertSame(100, $play->points);

        $this->get('/seru/kuis')->assertOk()->assertSee('10 dari 10 benar')->assertSee('+100 poin');
        $this->assertSame(100, app(GuessScoreboard::class)->ranking('semua', $this->today())[0]['points']);
        $this->assertSame(10, app(GroupQuiz::class)->today($this->today())[0]['correct']);
    }

    public function test_wrong_answers_score_nothing_and_a_finished_quiz_cannot_be_replayed(): void
    {
        $players = $this->group();
        $questions = app(GroupQuiz::class)->questions($this->today());
        $this->withCookie('seru_player', (string) $players['Gamma']->id);

        foreach ($questions as $question) {
            $this->post('/seru/kuis', ['option' => ($question['answer'] + 1) % count($question['options'])]);
        }

        $play = GuessPlay::where('mode', 'quiz')->first();
        $this->assertTrue($play->finished);
        $this->assertFalse($play->solved);
        $this->assertSame(0, $play->points);

        $this->post('/seru/kuis', ['option' => 0]);
        $this->assertCount(10, $play->fresh()->guesses);
    }

    public function test_an_option_that_does_not_exist_is_ignored(): void
    {
        $players = $this->group();
        $this->withCookie('seru_player', (string) $players['Alpha']->id);

        $this->post('/seru/kuis', ['option' => 9])->assertRedirect(route('fun.quiz'));

        $this->assertSame(0, GuessPlay::count());
    }

    public function test_answering_needs_a_name(): void
    {
        $this->group();

        $this->post('/seru/kuis', ['option' => 0])->assertForbidden();
    }

    public function test_there_is_no_quiz_without_enough_data(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $this->addGame($alpha);

        $this->withCookie('seru_player', (string) $alpha->id)->get('/seru/kuis')->assertOk()->assertSee('Belum cukup data');
        $this->post('/seru/kuis', ['option' => 0]);

        $this->assertSame(0, GuessPlay::count());
    }

    public function test_choosing_a_name_on_the_quiz_page_returns_to_the_quiz(): void
    {
        $alpha = $this->makePlayer('Alpha');

        $this->post('/seru/tebak/pemain', ['player' => $alpha->id, 'next' => 'fun.quiz'])->assertRedirect(route('fun.quiz'));
        $this->post('/seru/tebak/pemain', ['player' => $alpha->id, 'next' => 'admin.dashboard'])->assertSessionHasErrors('next');
    }
}
