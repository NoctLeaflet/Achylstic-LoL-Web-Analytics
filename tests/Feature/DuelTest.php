<?php

namespace Tests\Feature;

use App\Enums\MatchQueue;
use App\Models\Player;
use App\Services\Stats\Duel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class DuelTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake();
    }

    /** @param  array<string, mixed>  $stats */
    private function play(Player $player, int $games, array $stats = [], int $queueId = 420, int $daysAgo = 1, int $duration = 1800): void
    {
        foreach (range(1, $games) as $i) {
            $this->addGame($player, $stats, duration: $duration, queueId: $queueId, startedAt: now()->subDays($daysAgo)->subMinutes($i));
        }
    }

    /** @return array{0: Player, 1: Player} a strong and a weak player with five games each */
    private function pair(): array
    {
        [$strong, $weak] = [$this->makePlayer('Strong'), $this->makePlayer('Weak')];
        $this->play($strong, 5, ['win' => true, 'kills' => 10, 'deaths' => 2, 'assists' => 10, 'total_damage_dealt_to_champions' => 30000, 'vision_score' => 40, 'total_minions_killed' => 250]);
        $this->play($weak, 5, ['win' => false, 'kills' => 2, 'deaths' => 8, 'assists' => 2, 'total_damage_dealt_to_champions' => 10000, 'vision_score' => 10, 'total_minions_killed' => 100]);

        return [$strong, $weak];
    }

    public function test_the_better_player_wins_every_round_and_gets_a_clear_verdict(): void
    {
        config(['quips.duel_telak' => ['{name} hajar {enemy}']]);
        [$strong, $weak] = $this->pair();

        $duel = app(Duel::class)->between($strong, $weak);

        $this->assertTrue($duel['ready']);
        $this->assertSame(['score', 'kda', 'damage', 'cs', 'vision', 'winrate'], array_column($duel['rounds'], 'key'));   // never met
        $this->assertSame(['a' => 6, 'b' => 0, 'draws' => 0], $duel['points']);
        $this->assertSame(['a', 'telak', 'Strong hajar Weak'], [$duel['winner'], $duel['verdict'], $duel['joke']]);
        $this->assertSame(['10.00', '0.50'], [$duel['rounds'][1]['a'], $duel['rounds'][1]['b']]);

        // The other way round the same duel gives the same joke, with the sides swapped.
        $reversed = app(Duel::class)->between($weak, $strong);
        $this->assertSame(['b', 'Strong hajar Weak'], [$reversed['winner'], $reversed['joke']]);
    }

    public function test_equal_players_draw_and_meetings_add_a_round(): void
    {
        config(['quips.duel_seri' => ['seri {name} {enemy}'], 'quips.duel_tipis' => ['tipis {name}']]);
        [$a, $b] = [$this->makePlayer('Alpha'), $this->makePlayer('Beta')];
        $this->play($a, 5);
        $this->play($b, 5);

        $draw = app(Duel::class)->between($a, $b);
        $this->assertSame(['seri', null, 'seri Alpha Beta'], [$draw['verdict'], $draw['winner'], $draw['joke']]);
        $this->assertSame(['seri'], array_values(array_unique(array_column($draw['rounds'], 'note'))));

        // Alpha beats Beta when they meet.
        $this->addTeamGame([$a], [$b], blueWins: true, startedAt: now()->subDay());
        $versus = collect(app(Duel::class)->between($a, $b)['rounds'])->firstWhere('key', 'versus');
        $this->assertSame(['1 menang', '0 menang', 'a', '1 pertemuan'], [$versus['a'], $versus['b'], $versus['winner'], $versus['note']]);
    }

    public function test_it_needs_five_recent_games_and_leaves_aram_and_remakes_out(): void
    {
        [$a, $b] = [$this->makePlayer('Alpha'), $this->makePlayer('Beta')];
        $this->play($a, 5);
        $this->play($b, 3);
        $this->play($b, 4, daysAgo: 60);                 // too old for the 30 days
        $this->play($b, 4, queueId: 450);                // ARAM
        $this->play($b, 4, duration: 200);               // remakes

        $recent = app(Duel::class)->between($a, $b);
        $this->assertFalse($recent['ready']);
        $this->assertSame(['a' => 5, 'b' => 3], $recent['games']);
        $this->assertTrue(app(Duel::class)->between($a, $b, days: null)['ready']);
        $this->assertSame(['a' => 0, 'b' => 0], app(Duel::class)->between($a, $b, queue: MatchQueue::Flex)['games']);
    }

    public function test_the_page_keeps_the_choice_in_its_address_and_is_linked(): void
    {
        [$strong, $weak] = $this->pair();

        $this->get('/duel')->assertOk()->assertSee('Pilih dua pemain');
        $this->get("/duel?a={$strong->id}&b={$strong->id}")->assertOk()->assertSee('Pilih dua pemain');
        $this->get("/duel?a={$strong->id}&b={$weak->id}")
            ->assertOk()
            ->assertSee('Vonis · Menang telak')
            ->assertSee('belum pernah berhadapan')
            ->assertSee("duel?a={$weak->id}&amp;b={$strong->id}", false)
            ->assertSee('Salin link duel');
        $this->get("/duel?a={$strong->id}&b={$weak->id}&mode=flex")->assertOk()->assertSee('butuh minimal 5');

        // The profile no longer has a challenge button; the page is reached from the menu.
        $this->get("/players/{$strong->id}")->assertDontSee('href="'.route('duel', ['a' => $strong->id]).'"', false);
        $this->get('/compare')->assertSee('href="'.route('duel').'"', false);
    }

    public function test_every_shipped_duel_joke_only_uses_the_two_names(): void
    {
        foreach (['duel_telak', 'duel_tipis', 'duel_seri'] as $category) {
            $this->assertNotEmpty(config("quips.{$category}"));

            foreach (config("quips.{$category}") as $line) {
                preg_match_all('/\{(\w+)\}/', $line, $matches);
                $this->assertSame([], array_diff($matches[1], ['name', 'enemy']), $line);
            }
        }
    }
}
