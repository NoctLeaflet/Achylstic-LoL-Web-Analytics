<?php

namespace Tests\Feature;

use App\Services\Stats\GuideCallouts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class GuideCalloutsTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function byMetric(): array
    {
        $out = [];

        foreach (app(GuideCallouts::class)->attach(config('belajar.mistakes')) as $mistake) {
            $out[$mistake['metric'] ?? $mistake['title']] = $mistake;
        }

        return $out;
    }

    public function test_the_player_who_dies_most_is_named_under_the_minimap_mistake(): void
    {
        $raka = $this->makePlayer('Raka', ['display_name' => 'Raka']);
        $dewi = $this->makePlayer('Dewi', ['display_name' => 'Dewi']);

        foreach (range(1, 5) as $i) {
            $this->addGame($raka, ['deaths' => 9]);
            $this->addGame($dewi, ['deaths' => 2]);
        }

        $minimap = $this->byMetric()['avg_deaths'];

        $this->assertSame('Raka', $minimap['callout_player']);
        $this->assertStringContainsString('Raka', $minimap['callout']);
        $this->assertStringContainsString('9', $minimap['callout']);
        $this->assertStringNotContainsString('{', $minimap['callout']);
    }

    public function test_nobody_is_named_before_a_player_has_enough_games(): void
    {
        $raka = $this->makePlayer('Raka', ['display_name' => 'Raka']);

        foreach (range(1, GuideCallouts::MIN_GAMES - 1) as $i) {
            $this->addGame($raka, ['deaths' => 12]);
        }

        $minimap = $this->byMetric()['avg_deaths'];

        $this->assertNull($minimap['callout_player']);
        $this->assertNotEmpty($minimap['callout']);
    }

    public function test_old_games_and_remakes_do_not_count(): void
    {
        $raka = $this->makePlayer('Raka', ['display_name' => 'Raka']);

        foreach (range(1, 6) as $i) {
            $this->addGame($raka, ['deaths' => 12], startedAt: now()->subDays(GuideCallouts::DAYS + 5));
            $this->addGame($raka, ['deaths' => 12], duration: 200);
        }

        $this->assertNull($this->byMetric()['avg_deaths']['callout_player']);
    }

    public function test_a_losing_streak_and_a_record_of_deaths_are_named_only_when_big_enough(): void
    {
        $raka = $this->makePlayer('Raka', ['display_name' => 'Raka']);

        foreach (range(1, 4) as $i) {
            $this->addGame($raka, ['win' => true, 'deaths' => 3]);
        }
        foreach (range(1, 4) as $i) {
            $this->addGame($raka, ['win' => false, 'deaths' => 3]);
        }

        $mistakes = $this->byMetric();

        $this->assertSame('Raka', $mistakes['loss_streak']['callout_player']);
        $this->assertStringContainsString('4', $mistakes['loss_streak']['callout']);
        // The record of deaths is only 3, too low to tease anybody.
        $this->assertNull($mistakes['max_deaths']['callout_player']);
    }

    public function test_mistakes_without_a_metric_always_get_a_plain_line(): void
    {
        $mistakes = $this->byMetric();

        $this->assertNull($mistakes['Mengejar kill, lupa objective']['callout_player']);
        $this->assertNotEmpty($mistakes['Mengejar kill, lupa objective']['callout']);
    }

    /**
     * @return array<string, mixed>
     */
    private function role(string $name): array
    {
        return collect(app(GuideCallouts::class)->attachToRoles(config('belajar.roles')))->firstWhere('name', $name);
    }

    public function test_every_role_names_its_best_most_active_and_deadliest_player(): void
    {
        $raka = $this->makePlayer('Raka', ['display_name' => 'Raka']);
        $dewi = $this->makePlayer('Dewi', ['display_name' => 'Dewi']);

        // Raka: 10 Mid games, 5 won, 8 deaths each. Dewi: 6 Mid games, 5 won, 2 deaths each.
        foreach (range(1, 10) as $i) {
            $this->addGame($raka, ['team_position' => 'MIDDLE', 'win' => $i <= 5, 'deaths' => 8]);
        }
        foreach (range(1, 6) as $i) {
            $this->addGame($dewi, ['team_position' => 'MIDDLE', 'win' => $i <= 5, 'deaths' => 2]);
        }

        $group = $this->role('Mid')['group'];

        $this->assertSame('Dewi', $group['king']['name']);
        $this->assertSame('83', $group['king']['value']);
        $this->assertSame('Raka', $group['most']['name']);
        $this->assertSame('10', $group['most']['value']);
        $this->assertSame('Raka', $group['deaths']['name']);
        $this->assertStringContainsString('Raka', $group['deaths']['text']);
        $this->assertStringContainsString('Mid', $group['deaths']['text']);
        $this->assertStringNotContainsString('{', $group['deaths']['text']);
    }

    public function test_a_role_with_too_few_games_names_nobody(): void
    {
        $raka = $this->makePlayer('Raka', ['display_name' => 'Raka']);

        foreach (range(1, GuideCallouts::MIN_ROLE_GAMES - 1) as $i) {
            $this->addGame($raka, ['team_position' => 'TOP']);
        }

        $this->assertSame(['king' => null, 'most' => null, 'deaths' => null], $this->role('Top')['group']);
        $this->assertSame(['king' => null, 'most' => null, 'deaths' => null], $this->role('Support')['group']);
    }
}
