<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Services\Stats\BestFive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class BestFiveTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private const LANES = ['TOP', 'JUNGLE', 'MIDDLE', 'BOTTOM', 'UTILITY'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake();
    }

    /** @return list<Player> */
    private function friends(string ...$names): array
    {
        return array_map(fn (string $name) => $this->makePlayer($name), $names);
    }

    /**
     * Games of the friends on one team, each in the lane of their place in the list.
     *
     * @param  list<Player>  $five
     * @param  list<string>  $lanes
     */
    private function together(array $five, int $games, int $wins, array $lanes = self::LANES, int $queueId = 420, int $duration = 1800): void
    {
        foreach (range(1, $games) as $i) {
            $match = $this->addTeamGame($five, [], blueWins: $i <= $wins, duration: $duration, queueId: $queueId);

            foreach ($match->participants()->orderBy('id')->get() as $index => $participant) {
                $participant->update(['team_position' => $lanes[$index]]);
            }
        }
    }

    public function test_the_best_five_is_the_group_with_the_best_record(): void
    {
        $first = $this->friends('A', 'B', 'C', 'D', 'E');
        $second = [...array_slice($first, 0, 4), $this->makePlayer('F')];
        $this->together($first, 6, 5);
        $this->together($second, 6, 2);

        $formation = app(BestFive::class)->build();
        $best = $formation['best'];

        $this->assertSame([6, 5, 1, 83], [$best['games'], $best['wins'], $best['losses'], $best['winrate']]);
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_map(fn (array $m) => $m['player']->name, $best['members']));
        $this->assertSame(self::LANES, array_column($best['members'], 'position'));
        $this->assertSame([6, 6], [$best['members'][0]['lane_games'], $best['members'][0]['champions'][0]['games']]);
        $this->assertGreaterThan(0, $best['members'][0]['score']);
        $this->assertCount(1, $formation['groups']);
        $this->assertSame(33, $formation['groups'][0]['winrate']);
        $this->assertNotNull($formation['joke']);
    }

    public function test_every_lane_is_named_once_even_when_two_prefer_the_same_one(): void
    {
        $five = $this->friends('A', 'B', 'C', 'D', 'E');
        // A and B both play top most of the time; B also jungles, A never does.
        $this->together($five, 4, 4, ['TOP', 'TOP', 'MIDDLE', 'BOTTOM', 'UTILITY']);
        $this->together($five, 2, 2, ['TOP', 'JUNGLE', 'MIDDLE', 'BOTTOM', 'UTILITY']);

        $members = app(BestFive::class)->build()['best']['members'];

        $this->assertSame(self::LANES, array_column($members, 'position'));
        $this->assertSame(['A', 'B'], [$members[0]['player']->name, $members[1]['player']->name]);
        $this->assertSame(2, $members[1]['lane_games']);
    }

    public function test_aram_remakes_and_short_histories_do_not_count(): void
    {
        $five = $this->friends('A', 'B', 'C', 'D', 'E');
        $this->together($five, 4, 4);
        $this->together($five, 3, 3, queueId: 450);
        $this->together($five, 3, 3, duration: 200);
        $this->together(array_slice($five, 0, 4), 9, 9);

        $formation = app(BestFive::class)->build();

        $this->assertNull($formation['best']);
        $this->assertSame([], $formation['groups']);
    }

    public function test_the_page_shows_the_best_five_and_is_linked(): void
    {
        $this->get('/formasi')->assertOk()->assertSee('Belum ada kelompok lima orang')->assertDontSee('Salin susunan');

        $this->together($this->friends('Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo'), 5, 4);

        $this->get('/formasi')
            ->assertOk()
            ->assertSee('Lima terbaik')
            ->assertSee('4 menang, 1 kalah')
            ->assertSee('Alpha')
            ->assertSee('Salin susunan')
            ->assertDontSee('Cadangan')
            ->assertDontSee('Perkiraan');
        $this->get('/duos')->assertSee('href="'.route('formation').'"', false);
    }

    public function test_every_shipped_formation_joke_needs_no_names(): void
    {
        $this->assertNotEmpty(config('quips.formation'));

        foreach (config('quips.formation') as $line) {
            $this->assertStringNotContainsString('{', $line);
        }
    }
}
