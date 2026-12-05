<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Services\Draft\DraftBoard;
use App\Services\Draft\DraftSelection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class TimBuildingTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    /** id => [image name, tags, attack, magic, range] */
    private const CHAMPIONS = [
        54 => ['Malphite', ['Tank'], 3, 7, 125],
        222 => ['Jinx', ['Marksman'], 9, 2, 525],
        777 => ['Yone', ['Assassin', 'Fighter'], 8, 4, 175],
        157 => ['Yasuo', ['Fighter'], 8, 4, 175],
        117 => ['Lulu', ['Support', 'Mage'], 4, 7, 550],
        103 => ['Ahri', ['Mage'], 3, 8, 550],
        86 => ['Garen', ['Fighter'], 7, 1, 175],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Cache::put('ddragon.champion-traits.16.1.1', collect(self::CHAMPIONS)->map(fn (array $c) => [
            'file' => $c[0], 'name' => $c[0], 'tags' => $c[1], 'attack' => $c[2], 'magic' => $c[3], 'range' => $c[4],
        ])->all());
        Http::fake();
    }

    /** @return array<string, mixed> */
    private function game(int $champion, string $lane): array
    {
        return ['champion_id' => $champion, 'champion_name' => self::CHAMPIONS[$champion][0], 'team_position' => $lane];
    }

    /**
     * Three friends: Top on Malphite, Mid on Yone (sometimes Ahri) and ADC on Jinx,
     * who lose whenever Yasuo is on the other side.
     *
     * @return array{0: Player, 1: Player, 2: Player}
     */
    private function friends(): array
    {
        [$top, $mid, $adc] = [$this->makePlayer('Fruer'), $this->makePlayer('VieRa'), $this->makePlayer('Yomu')];

        foreach (range(1, 8) as $i) {
            $match = $this->addTeamGame([$top, $mid, $adc], [], blueWins: $i > 3);

            foreach ([[$top, 54, 'TOP'], [$mid, $i === 8 ? 103 : 777, 'MIDDLE'], [$adc, 222, 'BOTTOM']] as [$player, $champion, $lane]) {
                $match->participants()->where('player_id', $player->id)->update($this->game($champion, $lane));
            }

            if ($i <= 3) {
                $someoneElse = ['player_id' => null, 'puuid' => "enemy{$i}", 'team_id' => 200, 'win' => true];
                $match->participants()->create($someoneElse + $this->game(157, 'MIDDLE') + $match->participants()->first()->only([
                    'riot_id_name', 'riot_id_tag', 'kills', 'deaths', 'assists', 'total_minions_killed', 'neutral_minions_killed', 'gold_earned',
                    'total_damage_dealt_to_champions', 'damage_taken', 'vision_score', 'wards_placed', 'items', 'summoner_spells',
                ]));
            }
        }

        return [$top, $mid, $adc];
    }

    /** @param  array<string, string>  $query */
    private function draft(array $players, array $query = []): ?array
    {
        $active = Player::active()->get()->keyBy('id');
        $request = new Request(['players' => implode(',', array_map(fn (Player $p) => $p->id, $players))] + $query);

        return app(DraftBoard::class)->build(DraftSelection::fromRequest($request, $active->keys()->all()), $active);
    }

    public function test_lanes_follow_what_the_friends_play(): void
    {
        $draft = $this->draft($this->friends());
        $slots = $draft['slots'];

        $this->assertSame(['Fruer', null, 'VieRa', 'Yomu', null], array_values(array_map(fn (array $s) => $s['player']?->name, $slots)));
        $this->assertSame([8, 63], [$slots['TOP']['record']['games'], $slots['TOP']['record']['winrate']]);
        $this->assertSame(['Yone', 'Ahri'], array_column($slots['MIDDLE']['pool'], 'name'));
        $this->assertNull($draft['damage']);
        $this->assertSame([], $draft['gaps']);
        $this->assertNull($this->draft(array_slice(Player::all()->all(), 0, 2)));
    }

    public function test_a_lane_set_by_the_visitor_is_kept_and_the_others_make_room(): void
    {
        [$top, $mid, $adc] = $this->friends();

        $slots = $this->draft([$top, $mid, $adc], ['roles' => "{$top->id}.MIDDLE,{$mid->id}.TOP"])['slots'];

        $this->assertSame(['VieRa', 'Fruer', 'Yomu'], [$slots['TOP']['player']->name, $slots['MIDDLE']['player']->name, $slots['BOTTOM']['player']->name]);
        $this->assertTrue($slots['TOP']['locked']);
        $this->assertFalse($slots['BOTTOM']['locked']);
        $this->assertTrue($slots['TOP']['otherLanes']);
    }

    public function test_the_picks_show_what_is_missing_and_how_to_fill_it(): void
    {
        [$top, $mid, $adc] = $this->friends();

        $draft = $this->draft([$top, $mid, $adc], ['picks' => "{$top->id}.86,{$mid->id}.777,{$adc->id}.222,UTILITY.54"]);
        $gaps = collect($draft['gaps'])->keyBy('key');

        // Garen top, Yone mid, Jinx and an outsider's Malphite: nobody peels for Jinx and the damage is mostly physical.
        $this->assertSame(['protector', 'magic'], $gaps->keys()->all());
        $this->assertSame('Belum ada pelindung untuk Jinx', $gaps['protector']['title']);
        $this->assertSame(['MIDDLE', true, ['Ahri']], [$gaps['magic']['fix']['lane'], $gaps['magic']['fix']['swap'], array_column($gaps['magic']['fix']['champions'], 'name')]);
        $this->assertContains('tank (Malphite)', $draft['covered']);
        $this->assertSame(100, $draft['damage']['physical'] + $draft['damage']['magic']);
    }

    public function test_bans_and_combos_come_from_the_stored_games(): void
    {
        [$top, $mid, $adc] = $this->friends();

        $draft = $this->draft([$top, $mid, $adc], ['picks' => "{$top->id}.54,{$mid->id}.777"]);

        $this->assertSame(['Yasuo'], array_column($draft['bans'], 'name'));
        $this->assertSame('Mengalahkan Malphite kalian 3 dari 3 game', $draft['bans'][0]['reason']);
        $this->assertTrue($draft['bans'][0]['few']);
        $this->assertSame([4, 3], [$draft['combos'][0]['wins'], $draft['combos'][0]['losses']]);
        $this->assertSame('Menang 3 dari 3 game lawan kalian', $this->draft([$top, $mid, $adc])['bans'][0]['reason']);
    }

    public function test_an_outside_lane_gets_champions_that_fill_a_need(): void
    {
        [$top, $mid, $adc] = $this->friends();
        $this->addGame($this->makePlayer('Other'), $this->game(117, 'UTILITY'));

        $draft = $this->draft([$top, $mid, $adc], ['picks' => "{$adc->id}.222"]);

        $this->assertSame(['Lulu'], array_column($draft['suggestions']['UTILITY']['champions'], 'name'));
        $this->assertContains('pelindung ADC', $draft['suggestions']['UTILITY']['needs']);
    }

    public function test_the_address_keeps_the_draft(): void
    {
        $selection = new DraftSelection([1, 2, 3]);

        $picked = $selection->togglePick(1, 54)->togglePick('JUNGLE', 113)->withRoles([2 => 'TOP']);
        $this->assertStringEndsWith('/tim-building?players=1,2,3&roles=2.TOP&picks=1.54,JUNGLE.113', $picked->url());
        $this->assertEquals([2 => 54, 'JUNGLE' => 113], $picked->togglePick(2, 54)->picks);   // a champion has one owner
        $this->assertSame(['JUNGLE' => 113], $picked->togglePick(1, 54)->picks);
        $this->assertSame([], $picked->withoutRoles()->roles);
        $this->assertSame([[2, 3], ['JUNGLE' => 113]], [$picked->togglePlayer(1)->players, $picked->togglePlayer(1)->picks]);
    }

    public function test_the_page_leads_from_choosing_players_to_a_draft(): void
    {
        [$top, $mid, $adc] = $this->friends();
        $list = "{$top->id},{$mid->id},{$adc->id}";

        $this->get('/tim-building')->assertOk()->assertSee('Pilih minimal 3 pemain')->assertDontSee('Saran ban');
        $this->get("/tim-building?players={$list}")
            ->assertOk()
            ->assertSee('Draft kalian')
            ->assertSee('Kekurangan tim')
            ->assertSee('Saran ban')
            ->assertSee('Champion lain')
            ->assertSee('Kosong (orang luar)')
            ->assertDontSee('Reset role');
        $this->get("/tim-building?players={$list}&roles={$top->id}.JUNGLE&picks=nonsense,{$mid->id}.777,999.1")->assertOk()->assertSee('Reset role')->assertSee('1 sudah pick');
        $this->get('/duos')->assertSee('href="'.route('draft').'"', false);
    }
}
