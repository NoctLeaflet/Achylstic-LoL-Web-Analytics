<?php

namespace Tests\Feature;

use App\Enums\MatchQueue;
use App\Models\GameMatch;
use App\Services\Stats\GroupBuilds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class GroupBuildsTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::fake();
        Cache::put('ddragon.version', '16.1.1');
        Cache::put('ddragon.items.16.1.1', [
            3020 => ['name' => "Sorcerer's Shoes", 'skip' => false],
            6655 => ['name' => "Luden's Echo", 'skip' => false],
            3340 => ['name' => 'Stealth Ward', 'skip' => true],
            1056 => ['name' => "Doran's Ring", 'skip' => false],
            2003 => ['name' => 'Health Potion', 'skip' => true],
            1058 => ['name' => 'Needlessly Large Rod', 'skip' => false],
            3089 => ['name' => "Rabadon's Deathcap", 'skip' => false],
        ]);
        Cache::put('ddragon.item-tiers.16.1.1', [
            1056 => ['gold' => 400, 'boots' => false, 'finished' => false],
            2003 => ['gold' => 50, 'boots' => false, 'finished' => false],
            1058 => ['gold' => 1200, 'boots' => false, 'finished' => false],
            3020 => ['gold' => 1100, 'boots' => true, 'finished' => false],
            6655 => ['gold' => 2800, 'boots' => false, 'finished' => true],
            3089 => ['gold' => 3500, 'boots' => false, 'finished' => true],
        ]);
        Cache::put('ddragon.runes.16.1.1', [
            8100 => ['id' => 8100, 'name' => 'Domination', 'icon' => 'perk-images/Styles/7200_Domination.png',
                'slots' => [[['id' => 8112, 'name' => 'Electrocute', 'icon' => 'perk-images/Styles/Domination/Electrocute/Electrocute.png'], ['id' => 8128, 'name' => 'Dark Harvest', 'icon' => 'x.png']], [['id' => 8126, 'name' => 'Cheap Shot', 'icon' => 'y.png']]]],
            8200 => ['id' => 8200, 'name' => 'Sorcery', 'icon' => 'perk-images/Styles/7202_Sorcery.png',
                'slots' => [[['id' => 8214, 'name' => 'Summon Aery', 'icon' => 'z.png']], [['id' => 8226, 'name' => 'Manaflow Band', 'icon' => 'w.png']]]],
        ]);
    }

    private function perks(int $keystone = 8112, int $first = 8126): array
    {
        return [
            'statPerks' => ['offense' => 5008, 'flex' => 5008, 'defense' => 5001],
            'styles' => [
                ['style' => 8100, 'selections' => [['perk' => $keystone], ['perk' => $first]]],
                ['style' => 8200, 'selections' => [['perk' => 8226]]],
            ],
        ];
    }

    private function play($player, int $games, int $wins, array $stats = []): void
    {
        foreach (range(1, $games) as $i) {
            $this->addGame($player, ['champion_id' => 103, 'champion_name' => 'Ahri', 'win' => $i <= $wins] + $stats);
        }
    }

    public function test_it_lists_the_champions_members_played_most_played_first(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $this->play($alpha, 3, 2);
        $this->addGame($alpha, ['champion_id' => 222, 'champion_name' => 'Jinx']);

        $champions = app(GroupBuilds::class)->champions();

        $this->assertSame(['Ahri', 'Jinx'], array_column($champions, 'name'));
        $this->assertSame([3, 67], [$champions[0]['games'], $champions[0]['winrate']]);
    }

    public function test_rune_pages_are_grouped_by_the_full_page_with_games_and_winrate(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $this->play($alpha, 3, 3, ['perks' => $this->perks()]);                   // Electrocute page: 3 wins
        $this->play($alpha, 1, 0, ['perks' => $this->perks(keystone: 8128)]);     // Dark Harvest page: 1 loss

        $pages = app(GroupBuilds::class)->forChampion(103)['rune_pages'];

        $this->assertCount(2, $pages);
        $this->assertSame([3, 100], [$pages[0]['games'], $pages[0]['winrate']]);
        $this->assertSame('Domination', $pages[0]['primary']['name']);
        $this->assertSame(['Electrocute', 'Cheap Shot'], array_column($pages[0]['primary']['runes'], 'name'));
        $this->assertSame('Sorcery', $pages[0]['secondary']['name']);
        $this->assertSame(['Adaptive Force', 'Adaptive Force', 'Health Scaling'], array_column($pages[0]['shards'], 'name'));
        $this->assertSame('Dark Harvest', $pages[1]['primary']['runes'][0]['name']);
    }

    public function test_the_item_path_follows_the_buying_order_and_leaves_components_out(): void
    {
        $alpha = $this->makePlayer('Alpha');
        // Doran's Ring and a potion at the start, a component, shoes, Luden's, then a second finished item.
        $order = [[5, 1056], [6, 2003], [300, 1058], [400, 3020], [700, 6655], [1300, 3089]];
        $this->play($alpha, 2, 2, ['item_purchases' => $order]);
        $this->play($alpha, 1, 0, ['item_purchases' => [[4, 1056], [650, 3089]]]);
        $this->addGame($alpha, ['champion_id' => 103, 'champion_name' => 'Ahri', 'item_purchases' => [[3, 3089]]], queueId: 450);   // ARAM

        $path = app(GroupBuilds::class)->forChampion(103)['path'];

        $this->assertSame(3, $path['games']);
        $this->assertSame([["Doran's Ring", 3, 67]], array_map(fn (array $i) => [$i['name'], $i['games'], $i['winrate']], $path['start']));
        $this->assertSame(["Sorcerer's Shoes"], array_column($path['boots'], 'name'));
        $this->assertSame([["Luden's Echo", 12], ["Rabadon's Deathcap", 11]], array_map(fn (array $i) => [$i['name'], $i['minute']], $path['first']));
        $this->assertSame(["Rabadon's Deathcap"], array_column($path['later'], 'name'));
        $this->assertSame(["Doran's Ring", "Sorcerer's Shoes", "Luden's Echo", "Rabadon's Deathcap"], array_column($path['steps'], 'name'));
        $this->assertSame(1, app(GroupBuilds::class)->forChampion(103, MatchQueue::Aram)['path']['games']);
    }

    public function test_the_support_quest_counts_as_the_starting_item(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $this->play($alpha, 2, 1, ['item_purchases' => [[8, 2003], [600, 6655]], 'items' => [3869, 6655, 0, 0, 0, 0, 3340]]);

        $path = app(GroupBuilds::class)->forChampion(103)['path'];

        $this->assertSame([[3865, 2]], array_map(fn (array $i) => [$i['id'], $i['games']], $path['start']));
    }

    public function test_lane_opponents_need_a_few_meetings(): void
    {
        $alpha = $this->makePlayer('Alpha');

        foreach ([[238, 'Zed', 4, 3], [157, 'Yasuo', 3, 0], [99, 'Lux', 2, 0]] as [$id, $name, $games, $wins]) {
            foreach (range(1, $games) as $i) {
                $match = $this->addGame($alpha, ['champion_id' => 103, 'champion_name' => 'Ahri', 'win' => $i <= $wins]);
                $this->addOpponent($match, $id, $name);
            }
        }

        $matchups = app(GroupBuilds::class)->forChampion(103)['matchups'];

        $this->assertSame([['Zed', 4, 3]], array_map(fn (array $m) => [$m['name'], $m['games'], $m['wins']], $matchups['prey']));
        $this->assertSame(['Yasuo'], array_column($matchups['nemesis'], 'name'));
    }

    public function test_members_are_compared_even_when_one_is_chosen(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $this->play($alpha, 4, 1, ['kills' => 10]);
        $this->play($beta, 3, 3, ['kills' => 1]);

        $members = app(GroupBuilds::class)->forChampion(103, player: $beta)['members'];

        $this->assertSame(['Alpha', 'Beta'], array_map(fn (array $m) => $m['player']->name, $members));
        $this->assertContains('kda', $members[0]['best']);
        $this->assertSame(['winrate'], array_values(array_intersect($members[1]['best'], ['games', 'winrate', 'kda'])));
        $this->get('/builds/103?player='.$beta->id)->assertOk()->assertSee('Siapa paling jago')->assertSee('Build andalan Beta')->assertSee('Salin untuk Discord');
    }

    private function addOpponent(GameMatch $match, int $champion, string $name): void
    {
        $match->participants()->create(
            ['player_id' => null, 'puuid' => "enemy-{$match->id}", 'team_id' => 200, 'champion_id' => $champion, 'champion_name' => $name, 'win' => false]
            + $match->participants()->first()->only([
                'riot_id_name', 'riot_id_tag', 'team_position', 'kills', 'deaths', 'assists', 'total_minions_killed', 'neutral_minions_killed',
                'gold_earned', 'total_damage_dealt_to_champions', 'damage_taken', 'vision_score', 'wards_placed', 'items', 'summoner_spells',
            ]),
        );
    }

    public function test_the_skill_order_is_the_most_common_priority(): void
    {
        $alpha = $this->makePlayer('Alpha');
        // Q maxed first: levels 1,4,5,7,9 are Q; W/E fill the rest.
        $order = [1, 2, 3, 1, 1, 4, 1, 2, 1, 4, 2, 4, 2, 2, 3, 4, 3, 3];
        $this->play($alpha, 2, 1, ['skill_order' => $order]);

        $skills = app(GroupBuilds::class)->forChampion(103)['skills'];

        $this->assertSame(2, $skills['games']);
        $this->assertStringStartsWith('Q', $skills['priority']);
    }

    public function test_only_active_members_remakes_and_the_chosen_filters_count(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $ghost = $this->makePlayer('Ghost', ['is_active' => false]);
        $this->play($alpha, 2, 1);
        $this->play($beta, 1, 1);
        $this->play($ghost, 5, 5);
        $this->addGame($alpha, ['champion_id' => 103, 'champion_name' => 'Ahri'], duration: 200);
        $this->addGame($alpha, ['champion_id' => 103, 'champion_name' => 'Ahri'], queueId: 400);

        $this->assertSame(4, app(GroupBuilds::class)->forChampion(103)['games']);
        $this->assertSame(2, app(GroupBuilds::class)->forChampion(103, player: $alpha)['games'] - 1);   // Alpha: 2 solo + 1 normal - 1
        $this->assertSame(1, app(GroupBuilds::class)->forChampion(103, MatchQueue::Normal)['games']);
        $this->assertNull(app(GroupBuilds::class)->forChampion(999));
    }

    public function test_the_start_page_shows_each_build_the_recipes_and_the_favourites(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $build = ['perks' => $this->perks(), 'items' => [3020, 6655, 0, 0, 0, 0, 3340], 'item_purchases' => [[5, 1056], [400, 3020], [700, 6655]]];
        $this->play($alpha, 4, 1, $build);
        $this->play($beta, 5, 5, $build);
        $this->addGame($alpha, ['champion_id' => 222, 'champion_name' => 'Jinx', 'team_position' => 'BOTTOM']);

        $overview = app(GroupBuilds::class)->overview();
        $ahri = $overview['champions'][0];

        $this->assertSame(['Ahri', 'MIDDLE', 9, 67], [$ahri['name'], $ahri['lane'], $ahri['games'], $ahri['winrate']]);
        $this->assertSame('Electrocute', $ahri['keystone']['name']);
        $this->assertSame(["Doran's Ring", "Sorcerer's Shoes", "Luden's Echo"], array_column($ahri['steps'], 'name'));
        $this->assertSame('Beta', $ahri['expert']->name);
        $this->assertSame(['Ahri'], array_column($overview['recipes'], 'name'));   // Jinx has one game
        $this->assertSame([["Luden's Echo", 9, 67]], array_map(fn (array $i) => [$i['name'], $i['games'], $i['winrate']], $overview['items']));
        $this->assertSame([['Electrocute', 9]], array_map(fn (array $k) => [$k['name'], $k['games']], $overview['keystones']));

        $this->get('/builds')->assertOk()->assertSee('Mau main apa hari ini?')->assertSee('Resep paling manjur')->assertSee('Item favorit grup');
        $this->assertSame(['Jinx'], array_column($this->get('/builds?lane=adc')->viewData('champions'), 'name'));
        $this->assertSame(['Ahri'], array_column($this->get('/builds?sort=winrate')->viewData('champions'), 'name'));
        $this->assertSame(['Jinx', 'Ahri'], array_column($this->get('/builds?sort=recent')->viewData('champions'), 'name'));
        $this->get('/builds?player='.$beta->id)->assertOk()->assertSee('Item favorit Beta');
    }

    public function test_the_pages(): void
    {
        $alpha = $this->makePlayer('Alpha', ['display_name' => 'Ayam']);
        $this->play($alpha, 2, 2, ['perks' => $this->perks(), 'items' => [3020, 6655, 0, 0, 0, 0, 3340]]);

        $this->get('/builds')->assertOk()->assertSee('Build member')->assertSee('Ahri')->assertSee('href="'.route('builds.show', 103).'"', false);

        $this->get('/builds/103')
            ->assertOk()
            ->assertSee('Rune paling sering')
            ->assertSee('Electrocute')
            ->assertSee('Build andalan grup')
            ->assertSee('Baru 2 game')
            ->assertSee('Ayam');

        $this->get('/builds/103?player='.$alpha->id.'&mode=solo')->assertOk()->assertSee('Ayam · Solo/Duo');
        $this->get('/builds/999')->assertRedirect(route('builds'));
        $this->get('/builds/abc')->assertNotFound();
    }

    public function test_a_member_who_never_played_the_champion_gets_a_friendly_page_not_a_404(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta', ['display_name' => 'Bebek']);
        $this->play($alpha, 2, 1);

        $this->get('/builds/103?player='.$beta->id)
            ->assertOk()
            ->assertSee('Bebek belum pernah memainkan Ahri')
            ->assertSee('Lihat semua member')
            ->assertSee('Ahri')                       // the header and the filters stay
            ->assertDontSee('Rune paling sering');

        $this->get('/builds/103?mode=aram')->assertOk()->assertSee('belum pernah memainkan Ahri di ARAM');
    }

    public function test_the_champion_list_can_be_searched_by_either_name(): void
    {
        Cache::put('ddragon.champion-names.16.1.1', [62 => 'Wukong', 64 => 'Lee Sin']);
        $alpha = $this->makePlayer('Alpha');
        $this->addGame($alpha, ['champion_id' => 62, 'champion_name' => 'MonkeyKing']);
        $this->addGame($alpha, ['champion_id' => 64, 'champion_name' => 'LeeSin']);

        $this->get('/builds')
            ->assertOk()
            ->assertSee('placeholder="Cari champion..."', false)
            ->assertSee('data-search="monkeyking wukong"', false)
            ->assertSee('data-search="leesin leesin"', false)
            ->assertSee('Tidak ada champion bernama');
    }

    public function test_an_unknown_champion_goes_back_to_the_list_with_a_notice(): void
    {
        $this->followingRedirects()->get('/builds/999')->assertOk()->assertSee('Champion itu belum pernah dimainkan member.');
    }

    public function test_the_index_explains_an_empty_selection_and_the_nav_links_to_it(): void
    {
        $this->get('/builds')->assertOk()->assertSee('Belum ada game untuk pilihan ini')->assertSee('href="'.route('builds').'"', false);
    }

    public function test_the_skill_table_follows_the_most_common_pattern_per_level(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $common = [1, 2, 3, 1, 1, 4, 1, 2, 1, 4, 2, 4, 2, 2, 3, 4, 3, 3];
        $odd = [3, 2, 1, 3, 3, 4, 3, 2, 3, 4, 2, 4, 2, 2, 1, 4, 1, 1];
        $this->play($alpha, 2, 1, ['skill_order' => $common]);
        $this->play($alpha, 1, 1, ['skill_order' => $odd]);

        $table = app(GroupBuilds::class)->forChampion(103)['skill_table'];

        $this->assertSame(3, $table['games']);
        $this->assertSame(18, $table['levels']);
        // The two identical games win over the odd one: Q is taken at level 1.
        $this->assertSame([1, 4, 5, 7, 9], $table['grid']['Q']);
        $this->assertSame([6, 10, 12, 16], $table['grid']['R']);
    }

    public function test_the_skill_table_is_empty_without_timeline_data(): void
    {
        $this->play($this->makePlayer('Alpha'), 2, 1);

        $this->assertNull(app(GroupBuilds::class)->forChampion(103)['skill_table']);
        $this->get('/builds/103')->assertOk()->assertSee('Belum ada data urutan skill');
    }

    public function test_summoner_spell_pairs_are_counted_whatever_their_order(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $this->play($alpha, 1, 1, ['summoner_spells' => [4, 14]]);
        $this->play($alpha, 1, 0, ['summoner_spells' => [14, 4]]);
        $this->play($alpha, 1, 1, ['summoner_spells' => [4, 12]]);

        $spells = app(GroupBuilds::class)->forChampion(103)['spells'];

        $this->assertCount(2, $spells);
        $this->assertSame([2, 50], [$spells[0]['games'], $spells[0]['winrate']]);
        $this->get('/builds/103')->assertOk()->assertSee('Spell yang sering dipakai');
    }

    public function test_top_players_need_more_than_five_games_and_are_sorted_by_winrate_then_games(): void
    {
        [$a, $b, $c, $d] = array_map(fn ($n) => $this->makePlayer("T{$n}"), range(1, 4));
        $this->play($a, 8, 4);   // 50%, 8 games
        $this->play($b, 6, 6);   // 100%, 6 games
        $this->play($c, 10, 10); // 100%, 10 games
        $this->play($d, 5, 5);   // exactly 5 games: not enough

        $players = app(GroupBuilds::class)->forChampion(103)['players'];

        $this->assertSame(['T3', 'T2', 'T1'], array_map(fn ($p) => $p['player']->name, $players));
        $this->get('/builds/103')->assertOk()->assertSee('Top Players')->assertDontSee('Belum ada member dengan lebih dari');
    }

    public function test_top_players_explains_when_nobody_has_enough_games(): void
    {
        $this->play($this->makePlayer('Alpha'), 5, 5);

        $this->assertSame([], app(GroupBuilds::class)->forChampion(103)['players']);
        $this->get('/builds/103')->assertOk()->assertSee('Belum ada member dengan lebih dari 5 game');
    }
}
