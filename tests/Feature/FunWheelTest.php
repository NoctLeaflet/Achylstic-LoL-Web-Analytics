<?php

namespace Tests\Feature;

use App\Services\Fun\VictimPicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class FunWheelTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function games($player, int $count, array $stats, int $startHoursAgo = 1, int $duration = 1800): void
    {
        foreach (range(1, $count) as $i) {
            $this->addGame($player, $stats, duration: $duration, startedAt: now()->subHours($startHoursAgo + $i));
        }
    }

    public function test_the_page_lists_the_friends_and_the_punishments(): void
    {
        $this->makePlayer('Alpha');

        $response = $this->get('/seru/roda')->assertOk()->assertSee('Roda hukuman dan nasib')->assertSee('Putar roda!');
        $config = $response->viewData('config');

        $this->assertSame(['Alpha'], array_column($config['players'], 'name'));
        $this->assertCount(count(config('fun.wheel')), $config['punishments']);
        $this->assertNull($config['start']);
        $this->assertFalse($response->viewData('shared'));
    }

    public function test_a_shared_link_keeps_the_result(): void
    {
        $alpha = $this->makePlayer('Alpha');

        $response = $this->get("/seru/roda?p=3&v={$alpha->id}")->assertOk();

        $this->assertTrue($response->viewData('shared'));
        $this->assertSame(['punishment' => 3, 'victim' => $alpha->id], $response->viewData('config')['start']);
    }

    public function test_a_broken_link_is_ignored(): void
    {
        $alpha = $this->makePlayer('Alpha');

        foreach (['p=99&v='.$alpha->id, 'p=x&v='.$alpha->id, 'p=1&v=999', 'p=1', ''] as $query) {
            $this->assertFalse($this->get('/seru/roda?'.$query)->assertOk()->viewData('shared'), $query);
        }
    }

    public function test_a_page_without_friends_says_so(): void
    {
        $this->get('/seru/roda')->assertOk()->assertSee('Belum ada teman');
    }

    public function test_it_suggests_the_losing_streak_the_most_deaths_and_the_least_vision(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $gamma = $this->makePlayer('Gamma');

        $this->games($alpha, 1, ['win' => true], startHoursAgo: 10);
        $this->games($alpha, 4, ['win' => false, 'deaths' => 2, 'vision_score' => 30]);
        $this->games($beta, 3, ['win' => true, 'deaths' => 9, 'vision_score' => 30]);
        $this->games($gamma, 3, ['win' => true, 'deaths' => 1, 'vision_score' => 4]);

        $suggestions = app(VictimPicker::class)->suggestions();

        $this->assertSame(['Alpha', 'Beta', 'Gamma'], array_map(fn ($s) => $s['player']->name, $suggestions));
        $this->assertSame('paling sering kalah beruntun', $suggestions[0]['reason']);
        $this->assertSame('Kalah 4 game berturut-turut (sekarang)', $suggestions[0]['detail']);
        $this->assertStringContainsString('27 death', $suggestions[1]['detail']);
        $this->assertStringContainsString('rata-rata 9.0 per game', $suggestions[1]['detail']);
        $this->assertStringContainsString('rata-rata 4 ', $suggestions[2]['detail']);

        $this->get('/seru/roda')->assertOk()->assertSee('paling sering mati');
    }

    public function test_a_friend_is_suggested_once_and_a_short_streak_does_not_count(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');

        $this->games($alpha, 5, ['win' => false, 'deaths' => 12, 'vision_score' => 1]);
        $this->games($beta, 2, ['win' => false]);

        $suggestions = app(VictimPicker::class)->suggestions();

        $this->assertCount(1, $suggestions);
        $this->assertSame('Alpha', $suggestions[0]['player']->name);
    }

    public function test_remakes_and_old_games_do_not_count(): void
    {
        $alpha = $this->makePlayer('Alpha');

        $this->games($alpha, 5, ['win' => false], duration: 200);     // remakes
        $this->games($alpha, 5, ['win' => false], startHoursAgo: 24 * 40);   // too old

        $this->assertSame([], app(VictimPicker::class)->suggestions());
    }

    public function test_an_inactive_friend_is_never_suggested(): void
    {
        $alpha = $this->makePlayer('Alpha', ['is_active' => false]);
        $this->games($alpha, 5, ['win' => false]);

        $this->assertSame([], app(VictimPicker::class)->suggestions());
    }

    public function test_the_wheel_has_enough_punishments(): void
    {
        $wheel = config('fun.wheel');

        $this->assertGreaterThanOrEqual(6, count($wheel));
        $this->assertSame(count($wheel), count(array_unique(array_column($wheel, 1))));

        foreach ($wheel as $punishment) {
            $this->assertCount(3, $punishment);
        }
    }
}
