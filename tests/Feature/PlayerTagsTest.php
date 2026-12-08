<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Services\Riot\MatchService;
use App\Services\Stats\PlayerTags;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\Support\RiotFixtures;
use Tests\TestCase;

class PlayerTagsTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake();
        config(['player-tags.baseline_min_samples' => 10]);
    }

    /** @return list<string> */
    private function keys(Player $player): array
    {
        Cache::forget('player-tags.baseline');

        return array_column(app(PlayerTags::class)->for($player), 'key');
    }

    /** $count games of a support, plus four times as many games of other supports to compare with. */
    private function support(array $mine, int $count = 12): Player
    {
        $player = $this->makePlayer('Mine');
        $others = $this->makePlayer('Others');
        $base = ['team_position' => 'UTILITY', 'vision_score' => 30, 'deaths' => 6, 'kills' => 2, 'assists' => 3, 'damage_to_objectives' => 3000];

        for ($i = 0; $i < $count * 4; $i++) {
            $this->addGame($others, $base);
        }

        for ($i = 0; $i < $count; $i++) {
            $this->addGame($player, array_merge($base, ['champion_name' => 'Thresh'], $mine));
        }

        return $player;
    }

    public function test_a_player_with_too_few_games_has_no_tags(): void
    {
        $player = $this->support(['vision_score' => 90], count: 5);

        $this->assertSame([], $this->keys($player));
    }

    public function test_numbers_far_above_or_below_the_role_give_green_and_red_tags(): void
    {
        $player = $this->support(['vision_score' => 90, 'deaths' => 1, 'kills' => 6, 'assists' => 12, 'damage_to_objectives' => 100]);

        $keys = $this->keys($player);

        $this->assertContains('vision', $keys);
        $this->assertContains('survivor', $keys);
        $this->assertContains('no_objective', $keys);
        $this->assertContains('kda', $keys);
        $this->assertContains('one_trick', $keys);
        $this->assertNotContains('low_vision', $keys);
        $this->assertNotContains('dies', $keys);
        // A support is never judged on farm.
        $this->assertNotContains('farm', $keys);
        $this->assertNotContains('low_farm', $keys);
    }

    public function test_every_earned_tag_is_listed_strengths_first(): void
    {
        $player = $this->support(['vision_score' => 90, 'deaths' => 20, 'damage_to_objectives' => 0]);
        Cache::forget('player-tags.baseline');

        $colors = array_column(app(PlayerTags::class)->for($player), 'color');

        $this->assertSame('green', $colors[0]);
        $this->assertSame('red', $colors[count($colors) - 1]);
        $this->assertContains('amber', $colors);
    }

    public function test_the_profile_shows_the_tags_with_their_reason(): void
    {
        $player = $this->support(['vision_score' => 90]);

        $this->get(route('players.show', $player))->assertOk()
            ->assertSee('Tag pemain')
            ->assertSee('Vision Focused')
            ->assertSee('25% teratas Support');
    }

    public function test_the_season_recap_shows_the_tags_instead_of_new_achievements(): void
    {
        $player = $this->support(['vision_score' => 90]);

        $this->get(route('players.recap', $player))->assertOk()
            ->assertSee('Tag pemain')
            ->assertSee('Vision Focused')
            ->assertDontSee('Pencapaian baru');
    }

    public function test_objective_damage_is_stored_with_a_match(): void
    {
        $payload = RiotFixtures::match('SG2_2002');
        $payload['info']['participants'][0]['damageDealtToObjectives'] = 4321;

        $match = app(MatchService::class)->store($payload);

        $this->assertSame(4321, $match->participants()->where('puuid', 'puuid-SG2_2002-0')->sole()->damage_to_objectives);
    }
}
