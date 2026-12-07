<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FunRouletteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
    }

    private function fakeDragon(): void
    {
        $champion = fn (string $id, string $key) => ['id' => $id, 'key' => $key, 'name' => $id, 'title' => 'si Contoh', 'tags' => ['Mage'], 'blurb' => '', 'info' => ['difficulty' => 1], 'partype' => 'Mana'];

        Http::fake([
            'ddragon.leagueoflegends.com/cdn/16.1.1/data/id_ID/champion.json' => Http::response(['data' => ['Ahri' => $champion('Ahri', '103'), 'Garen' => $champion('Garen', '86')]]),
            '*' => Http::response([], 404),
        ]);
    }

    public function test_the_page_rolls_a_challenge_by_itself(): void
    {
        $this->fakeDragon();

        $response = $this->get('/seru/roulette')->assertOk()->assertSee('Roulette tantangan');
        $start = $response->viewData('config')['start'];

        $this->assertFalse($response->viewData('shared'));
        $this->assertContains($start['champion'], [103, 86]);
        $this->assertArrayHasKey($start['role'], config('fun.roulette.roles'));
        $this->assertSame('gila', $start['level']);
        $this->assertCount(2, array_unique($start['rules']));
    }

    public function test_a_shared_link_keeps_the_challenge(): void
    {
        $this->fakeDragon();

        $response = $this->get('/seru/roulette?c=86&r=support&a=2,5,7&l=chaos')->assertOk()->assertSee('Tantangan dari temanmu');

        $this->assertTrue($response->viewData('shared'));
        $this->assertSame(['champion' => 86, 'role' => 'support', 'rules' => [2, 5, 7], 'level' => 'chaos'], $response->viewData('config')['start']);
    }

    public function test_a_broken_link_falls_back_to_a_fresh_roll(): void
    {
        $this->fakeDragon();

        foreach (['c=999&r=mid&a=1,2&l=gila', 'c=103&r=jungler&a=1,2&l=gila', 'c=103&r=mid&a=1&l=gila', 'c=103&r=mid&a=1,99&l=gila', 'c=103&r=mid&a=x,y&l=gila'] as $query) {
            $response = $this->get('/seru/roulette?'.$query)->assertOk();

            $this->assertFalse($response->viewData('shared'), $query);
            $this->assertCount(2, $response->viewData('config')['start']['rules']);
        }
    }

    public function test_the_level_sets_the_number_of_rules(): void
    {
        $this->fakeDragon();

        $this->assertCount(1, $this->get('/seru/roulette?l=santai')->viewData('config')['start']['rules']);
        $this->assertCount(3, $this->get('/seru/roulette?l=chaos')->viewData('config')['start']['rules']);
        $this->assertSame('gila', $this->get('/seru/roulette?l=asal')->viewData('config')['start']['level']);
    }

    public function test_the_page_stays_up_when_data_dragon_is_down(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->get('/seru/roulette')->assertOk()->assertSee('belum bisa diambil');
    }

    public function test_the_rules_list_has_enough_distinct_rules_for_the_biggest_level(): void
    {
        $rules = config('fun.roulette.rules');
        $most = max(array_column(config('fun.roulette.levels'), 'rules'));

        $this->assertGreaterThan($most, count($rules));
        $this->assertSame(count($rules), count(array_unique(array_column($rules, 1))));
    }
}
