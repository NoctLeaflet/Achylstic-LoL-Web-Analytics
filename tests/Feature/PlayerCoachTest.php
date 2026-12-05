<?php

namespace Tests\Feature;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Models\Player;
use App\Services\Stats\PlayerCoach;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class PlayerCoachTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private int $foeCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['ddragon.leagueoflegends.com/*' => Http::response([], 500)]);
    }

    /**
     * A game against a lane opponent. Both teams have a second player, so kill
     * participation means something.
     *
     * @param  array<string, mixed>  $mine
     * @param  array<string, mixed>  $foe
     */
    private function duelGame(Player $player, array $mine = [], array $foe = [], int $queueId = 420, int $duration = 1800): GameMatch
    {
        $match = $this->addGame($player, $mine, $duration, $queueId);
        $me = $match->participants()->firstOrFail();
        $base = $me->only([
            'champion_id', 'champion_name', 'win', 'kills', 'deaths', 'assists', 'total_minions_killed', 'neutral_minions_killed',
            'gold_earned', 'total_damage_dealt_to_champions', 'damage_taken', 'vision_score', 'wards_placed',
        ]);
        $defaults = [
            'kills' => 5, 'deaths' => 5, 'assists' => 5, 'total_minions_killed' => 200, 'neutral_minions_killed' => 10,
            'total_damage_dealt_to_champions' => 20000, 'vision_score' => 30,
        ];

        foreach ([
            [100, 'JUNGLE', ['kills' => 15]],
            [200, $me->team_position, $foe],
            [200, 'JUNGLE', ['kills' => 15]],
        ] as [$team, $position, $stats]) {
            $this->foeCounter++;
            $match->participants()->create(array_merge($base, $defaults, [
                'puuid' => 'other-'.$this->foeCounter,
                'riot_id_name' => 'Other'.$this->foeCounter,
                'riot_id_tag' => 'SG2',
                'team_id' => $team,
                'team_position' => $position,
            ], $stats));
        }

        return $match;
    }

    private function coach(Player $player, ?MatchQueue $queue = null): array
    {
        return app(PlayerCoach::class)->for($player, $queue);
    }

    public function test_numbers_behind_the_lane_opponent_become_weaknesses_worst_first(): void
    {
        $player = $this->makePlayer();

        for ($i = 0; $i < 10; $i++) {
            // Half the vision, twice the deaths, more CS than the opponent.
            $this->duelGame($player, ['deaths' => 8, 'vision_score' => 15, 'total_minions_killed' => 260], ['deaths' => 4]);
        }

        $coach = $this->coach($player);

        $this->assertTrue($coach['enough']);
        $this->assertSame(['deaths', 'vision'], array_column($coach['weaknesses'], 'key'));
        $this->assertNull($coach['sharpen']);
        $this->assertSame('Paling urgent', $coach['weaknesses'][0]['priority']);
        $this->assertSame('8.0', $coach['weaknesses'][0]['value']);
        $this->assertSame('0.50', $coach['weaknesses'][1]['value']);
        $this->assertSame('/menit · lawan 1.00', $coach['weaknesses'][1]['caption']);
        $this->assertCount(3, $coach['weaknesses'][1]['tips']);
        $this->assertStringContainsString('CS', $coach['praise']['title']);
        $this->assertStringNotContainsString('{', $coach['verdict'].$coach['weaknesses'][0]['joke'].$coach['praise']['title']);
    }

    public function test_at_most_three_weaknesses_are_shown_and_the_lines_stay_on_reload(): void
    {
        $player = $this->makePlayer();

        for ($i = 0; $i < 10; $i++) {
            $this->duelGame($player, [
                'kills' => 1, 'assists' => 1, 'deaths' => 10, 'vision_score' => 5,
                'total_minions_killed' => 50, 'total_damage_dealt_to_champions' => 5000,
            ]);
        }

        $first = $this->coach($player);

        $this->assertCount(PlayerCoach::MAX_WEAKNESSES, $first['weaknesses']);
        $this->assertNull($first['praise']);
        $this->assertSame($first, $this->coach($player));
    }

    public function test_without_a_weakness_the_closest_number_is_offered_to_sharpen(): void
    {
        $player = $this->makePlayer();

        for ($i = 0; $i < 10; $i++) {
            // Level or ahead everywhere, except vision which is a little behind.
            $this->duelGame($player, ['deaths' => 3, 'vision_score' => 28, 'total_minions_killed' => 260]);
        }

        $coach = $this->coach($player);

        $this->assertSame([], $coach['weaknesses']);
        $this->assertSame('vision', $coach['sharpen']['key']);
        $this->assertSame('Bisa diasah', $coach['sharpen']['priority']);
        $this->assertCount(3, $coach['sharpen']['tips']);
        $this->assertContains($coach['sharpen']['joke'], array_map(
            fn (string $line) => str_replace('{name}', $player->name, $line),
            config('coach.metrics.vision.close'),
        ));

        $this->get(route('players.show', $player))->assertOk()->assertSee('Bisa diasah')->assertSee('Coba ini');
    }

    public function test_a_player_ahead_everywhere_gets_the_smallest_lead_as_next_challenge(): void
    {
        $player = $this->makePlayer();

        for ($i = 0; $i < 10; $i++) {
            $this->duelGame($player, [
                'kills' => 10, 'assists' => 10, 'deaths' => 2, 'vision_score' => 60,
                'total_minions_killed' => 300, 'total_damage_dealt_to_champions' => 22000,
            ]);
        }

        $coach = $this->coach($player);

        $this->assertSame('damage', $coach['sharpen']['key']);
        $this->assertContains($coach['sharpen']['joke'], array_map(
            fn (string $line) => str_replace('{name}', $player->name, $line),
            config('coach.metrics.damage.ahead'),
        ));
        $this->assertStringNotContainsString('Damage', $coach['praise']['title']);
    }

    public function test_nothing_is_judged_with_too_few_games_but_the_role_is_known(): void
    {
        $player = $this->makePlayer();

        for ($i = 0; $i < PlayerCoach::MIN_GAMES - 1; $i++) {
            $this->duelGame($player, ['vision_score' => 5]);
        }

        // Remakes and ARAM never count.
        $this->duelGame($player, [], [], 420, 200);
        $this->duelGame($player, [], [], 450);

        $coach = $this->coach($player);

        $this->assertSame(PlayerCoach::MIN_GAMES - 1, $coach['games']);
        $this->assertFalse($coach['enough']);
        $this->assertSame([], $coach['weaknesses']);
        $this->assertSame('Mid', $coach['role']['label']);
        $this->assertSame(['Ahri'], $coach['role']['champions']);
    }

    public function test_supports_are_not_judged_on_cs_and_damage(): void
    {
        $player = $this->makePlayer();

        for ($i = 0; $i < 10; $i++) {
            $this->duelGame($player, ['team_position' => 'UTILITY', 'total_minions_killed' => 10, 'total_damage_dealt_to_champions' => 4000]);
        }

        $coach = $this->coach($player);

        $this->assertSame([], array_intersect(['cs', 'damage'], array_column($coach['weaknesses'], 'key')));
        $this->assertSame('Support', $coach['role']['label']);
    }

    public function test_only_the_latest_games_of_the_chosen_mode_count(): void
    {
        $player = $this->makePlayer();

        // Older games with poor vision fall outside the window.
        for ($i = 0; $i < 5; $i++) {
            $this->duelGame($player, ['vision_score' => 0]);
        }

        for ($i = 0; $i < PlayerCoach::GAMES; $i++) {
            $this->duelGame($player);
        }

        $coach = $this->coach($player);

        $this->assertSame(PlayerCoach::GAMES, $coach['games']);
        $this->assertNotContains('vision', array_column($coach['weaknesses'], 'key'));
        $this->assertSame(0, $this->coach($player, MatchQueue::Flex)['games']);
        $this->assertNull($this->coach($player, MatchQueue::Flex)['role']);
    }

    public function test_the_player_page_has_the_coach_pop_up(): void
    {
        $player = $this->makePlayer('Raka');

        for ($i = 0; $i < 10; $i++) {
            $this->duelGame($player, ['vision_score' => 10]);
        }

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertSee("panel = 'coach'", false)
            ->assertSee('Saran Pelatih untuk Raka')
            ->assertSee('Coba ini')
            ->assertSee('Tips role utama: Mid');
    }

    public function test_the_pop_up_explains_why_there_is_no_advice(): void
    {
        $player = $this->makePlayer();

        $this->get(route('players.show', $player))->assertOk()->assertSee('Pelatih butuh minimal 10 game');
        $this->get(route('players.show', ['player' => $player, 'queue' => 'aram']))->assertOk()->assertSee('ARAM tidak punya lane');
    }
}
