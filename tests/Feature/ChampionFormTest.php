<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Services\Stats\ChampionForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class ChampionFormTest extends TestCase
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

    /** Plays $wins wins and $losses losses on a champion in one queue. */
    private function play(Player $player, int $champion, string $name, int $wins, int $losses, int $queueId = 420, int $duration = 1800): void
    {
        for ($i = 0; $i < $wins + $losses; $i++) {
            $this->addGame($player, ['champion_id' => $champion, 'champion_name' => $name, 'win' => $i < $wins], $duration, $queueId);
        }
    }

    private function champion(array $form, string $mode, string $name): ?array
    {
        return collect($form['modes'][$mode]['champions'])->firstWhere('name', $name);
    }

    public function test_a_champion_is_compared_with_the_rest_of_the_players_games(): void
    {
        $player = $this->makePlayer('Raka');
        $this->play($player, 103, 'Ahri', 7, 3);     // 70%
        $this->play($player, 238, 'Zed', 2, 8);       // 20%: the others are 9 wins out of 20

        $form = app(ChampionForm::class)->forPlayer($player);
        $ahri = $this->champion($form, 'all', 'Ahri');

        $this->assertSame(10, $ahri['games']);
        $this->assertSame(70.0, $ahri['winrate']);
        $this->assertSame(20.0, $ahri['other']);
        $this->assertSame(50.0, $ahri['delta']);
        $this->assertSame(-50.0, $this->champion($form, 'all', 'Zed')['delta']);
    }

    public function test_champions_below_the_minimum_games_and_without_other_games_are_left_out(): void
    {
        $player = $this->makePlayer('Raka');
        $this->play($player, 103, 'Ahri', 3, 1);
        $this->play($player, 238, 'Zed', 1, 1); // 2 games, below the minimum

        $form = app(ChampionForm::class)->forPlayer($player);

        $this->assertSame(['Ahri'], array_column($form['modes']['all']['champions'], 'name'));

        $solo = $this->makePlayer('Solo');
        $this->play($solo, 103, 'Ahri', 3, 2); // only one champion: nothing to compare with

        $this->assertSame([], app(ChampionForm::class)->forPlayer($solo)['modes']['all']['champions']);
    }

    public function test_remakes_do_not_count(): void
    {
        $player = $this->makePlayer('Raka');
        $this->play($player, 103, 'Ahri', 3, 0);
        $this->play($player, 238, 'Zed', 0, 3);
        $this->play($player, 238, 'Zed', 5, 0, duration: 200);

        $form = app(ChampionForm::class)->forPlayer($player);

        $this->assertSame(6, $form['modes']['all']['games']);
        $this->assertSame(50.0, $form['modes']['all']['winrate']);
        $this->assertSame(0.0, $this->champion($form, 'all', 'Zed')['winrate']);
    }

    public function test_modes_split_ranked_normal_from_aram_and_only_modes_with_games_appear(): void
    {
        $player = $this->makePlayer('Raka');
        $this->play($player, 103, 'Ahri', 3, 0, 420);
        $this->play($player, 238, 'Zed', 0, 3, 420);

        $this->assertSame(['all', 'normal'], array_keys(app(ChampionForm::class)->forPlayer($player)['modes']));

        $this->play($player, 103, 'Ahri', 2, 1, 450);
        $this->play($player, 238, 'Zed', 1, 2, 2400); // ARAM Mayhem counts with ARAM

        $form = app(ChampionForm::class)->forPlayer($player);

        $this->assertSame(['all', 'normal', 'aram'], array_keys($form['modes']));
        $this->assertSame(6, $form['modes']['aram']['games']);
        $this->assertSame(66.7, $this->champion($form, 'aram', 'Ahri')['winrate']);
        $this->assertSame(33.3, $this->champion($form, 'aram', 'Ahri')['other']);
    }

    public function test_a_player_without_games_has_no_modes(): void
    {
        $this->assertSame([], app(ChampionForm::class)->forPlayer($this->makePlayer('Raka'))['modes']);
    }

    public function test_the_player_page_has_the_button_and_the_popup(): void
    {
        $player = $this->makePlayer('Raka');
        $this->play($player, 103, 'Ahri', 4, 1);
        $this->play($player, 238, 'Zed', 1, 4);

        $this->get('/players/'.$player->id)->assertOk()->assertSee('Champion vs level')->assertSee('champLevel', false)->assertSee('Ahri');
        $this->get('/players/'.$this->makePlayer('Baru')->id)->assertOk()->assertSee('Belum ada game yang bisa dibandingkan');
    }
}
