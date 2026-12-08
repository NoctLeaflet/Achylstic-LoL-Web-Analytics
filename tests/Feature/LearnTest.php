<?php

namespace Tests\Feature;

use App\Services\Learn\ItemText;
use App\Services\Learn\ItemUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class LearnTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private const DRAGON = 'ddragon.leagueoflegends.com/cdn/16.1.1/data/';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
    }

    /** Data Dragon with Indonesian files for everything except the runes (English fallback). */
    private function fakeDragon(): void
    {
        $champion = fn (string $id, string $key, string $name) => [
            'id' => $id, 'key' => $key, 'name' => $name, 'title' => 'si Contoh', 'tags' => ['Mage', 'Assassin'],
            'blurb' => 'Cerita singkat '.$name.'.', 'info' => ['difficulty' => 5],
        ];

        Http::fake([
            self::DRAGON.'id_ID/champion.json' => Http::response(['data' => [
                'Ahri' => $champion('Ahri', '103', 'Ahri'),
                'Garen' => $champion('Garen', '86', 'Garen'),
            ]]),
            self::DRAGON.'id_ID/champion/Ahri.json' => Http::response(['data' => ['Ahri' => $champion('Ahri', '103', 'Ahri') + [
                'stats' => ['hp' => 590, 'mp' => 418, 'armor' => 21, 'spellblock' => 30, 'attackdamage' => 53, 'attackrange' => 550, 'movespeed' => 330, 'hpregen' => 2.5],
                'passive' => ['name' => 'Esensi Pencuri', 'description' => 'Heal <b>sedikit</b>.', 'image' => ['full' => 'Ahri_P.png']],
                'spells' => [
                    ['name' => 'Bola Tipuan', 'description' => 'Lempar bola.<br>Kembali lagi.', 'cooldownBurn' => '7', 'rangeBurn' => '880', 'image' => ['full' => 'AhriQ.png']],
                    ['name' => 'Api Rubah', 'description' => 'Api.', 'cooldownBurn' => '9', 'rangeBurn' => '700', 'image' => ['full' => 'AhriW.png']],
                    ['name' => 'Pesona', 'description' => 'Pikat.', 'cooldownBurn' => '14', 'rangeBurn' => '975', 'image' => ['full' => 'AhriE.png']],
                    ['name' => 'Lari Roh', 'description' => 'Lompat.', 'cooldownBurn' => '110', 'rangeBurn' => '450', 'image' => ['full' => 'AhriR.png']],
                ],
                'allytips' => ['Pakai Pesona dulu.'],
                'enemytips' => ['Hindari garis lurus.'],
            ]]]),
            self::DRAGON.'id_ID/item.json' => Http::response(['data' => [
                '3302' => [
                    'name' => 'Terminus', 'plaintext' => 'Efek bergantian', 'depth' => 3,
                    'description' => '<mainText><stats><attention>40</attention> Attack Damage</stats><br><br><passive>Shadow</passive> deals 0 magic damage.</mainText>',
                    'gold' => ['base' => 800, 'total' => 3000, 'sell' => 2100, 'purchasable' => true],
                    'from' => [1038, 1038], 'into' => [], 'tags' => ['Damage', 'OnHit'], 'maps' => ['11' => true],
                ],
                // Data Dragon repeats some items under a higher id with another price; the list must show it once.
                '323302' => [
                    'name' => 'Terminus', 'plaintext' => '', 'depth' => 3, 'description' => '',
                    'gold' => ['base' => 800, 'total' => 3200, 'sell' => 2240, 'purchasable' => true],
                    'from' => [1038, 1038], 'into' => [], 'tags' => ['Damage', 'OnHit'], 'maps' => ['11' => true],
                ],
                // Not sold in the shop: Terminus turns into it, like Manamune into Muramana.
                '3399' => [
                    'name' => 'Terminus Awakened', 'description' => '', 'specialRecipe' => 3302,
                    'gold' => ['base' => 3000, 'total' => 3000, 'sell' => 2100, 'purchasable' => false],
                    'tags' => ['Damage'], 'maps' => ['11' => true],
                ],
                '1038' => [
                    'name' => 'B. F. Sword', 'depth' => 1, 'description' => '', 'gold' => ['base' => 1300, 'total' => 1300, 'sell' => 910, 'purchasable' => true],
                    'from' => [], 'into' => [3302], 'tags' => ['Damage'], 'maps' => ['11' => true],
                ],
                '3340' => [
                    'name' => 'Stealth Ward', 'depth' => 1, 'description' => '', 'gold' => ['base' => 0, 'total' => 0, 'sell' => 0, 'purchasable' => true],
                    'from' => [], 'into' => [], 'tags' => ['Trinket'], 'maps' => ['11' => true],
                ],
            ]]),
            self::DRAGON.'id_ID/runesReforged.json' => Http::response([], 404),
            self::DRAGON.'en_US/runesReforged.json' => Http::response([
                ['id' => 8000, 'name' => 'Precision', 'icon' => 'perk-images/Styles/7201_Precision.png', 'slots' => [
                    ['runes' => [['id' => 8005, 'name' => 'Press the Attack', 'icon' => 'perk-images/Styles/Precision/PressTheAttack/PressTheAttack.png', 'shortDesc' => 'Hit <b>3</b> times.<br>Deal bonus damage.']]],
                ]],
                ['id' => 8100, 'name' => 'Domination', 'icon' => 'perk-images/Styles/7200_Domination.png', 'slots' => [
                    ['runes' => [['id' => 8112, 'name' => 'Electrocute', 'icon' => 'perk-images/Styles/Domination/Electrocute/Electrocute.png', 'shortDesc' => 'Zap.']]],
                ]],
            ]),
            '*' => Http::response([], 404),
        ]);
    }

    public function test_hub_shows_the_three_sections(): void
    {
        $this->fakeDragon();

        $this->get('/belajar')->assertOk()
            ->assertSee('Belajar LoL')
            ->assertSee('Istilah hari ini')
            ->assertSee(route('learn.champions'), false)
            ->assertSee(route('learn.items'), false)
            ->assertSee(route('learn.guide'), false);
    }

    public function test_pages_stay_up_when_data_dragon_is_down(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        foreach (['/belajar', '/belajar/champion', '/belajar/item', '/belajar/rune'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/belajar/champion')->assertSee('belum bisa diambil');
        $this->get('/belajar/champion/103')->assertNotFound();
    }

    public function test_champion_list_is_sorted_and_searchable_by_role(): void
    {
        $this->fakeDragon();

        $response = $this->get('/belajar/champion')->assertOk()->assertSeeInOrder(['Ahri', 'Garen']);

        // Every role with the number of champions that have it.
        $this->assertSame(['Assassin' => 2, 'Mage' => 2], $response->viewData('roles'));
    }

    public function test_champion_page_shows_skills_tips_and_stats_in_plain_text(): void
    {
        $this->fakeDragon();

        $this->get('/belajar/champion/103')->assertOk()
            ->assertSee('Kembali')
            ->assertSee('href="'.route('learn.champions').'"', false)
            ->assertSee('Esensi Pencuri')
            ->assertSee('Bola Tipuan')
            ->assertSee('Lempar bola. Kembali lagi.')
            ->assertSee('Heal sedikit.')
            ->assertSee('Pakai Pesona dulu.')
            ->assertSee('Hindari garis lurus.')
            ->assertSee('Kesulitan 5/10')
            ->assertSee('Belum ada yang memainkan Ahri');
    }

    public function test_champion_page_has_a_video_for_the_passive_and_every_skill(): void
    {
        $this->fakeDragon();

        $response = $this->get('/belajar/champion/103')->assertOk();

        foreach (['P', 'Q', 'W', 'E', 'R'] as $key) {
            $file = "https://d28xe8vt774jo5.cloudfront.net/champion-abilities/0103/ability_0103_{$key}1";

            $response->assertSee("{$file}.webm", false)->assertSee("{$file}.mp4", false)->assertSee("{$file}.jpg", false);
        }
    }

    public function test_champion_page_has_a_skin_menu_without_chromas(): void
    {
        // Registered first: the catch-all of fakeDragon() would answer these otherwise.
        Http::fake([
            self::DRAGON.'en_US/champion.json' => Http::response(['data' => ['Ahri' => ['id' => 'Ahri', 'key' => '103', 'name' => 'Ahri']]]),
            self::DRAGON.'en_US/champion/Ahri.json' => Http::response(['data' => ['Ahri' => ['skins' => [
                ['num' => 0, 'name' => 'default'],
                ['num' => 1, 'name' => 'Dynasty Ahri'],
                ['num' => 8, 'name' => 'Dynasty Ahri (Ruby)', 'parentSkin' => 1],
            ]]]]),
        ]);
        $this->fakeDragon();

        $response = $this->get('/belajar/champion/103')->assertOk()
            ->assertSee('Skin (2)')
            ->assertSee('Ahri klasik')
            ->assertSee('Dynasty Ahri')
            ->assertDontSee('Ruby');

        $this->assertSame(['Ahri_0.jpg', 'Ahri_1.jpg'], array_map(fn (array $skin) => basename($skin['splash']), $response->viewData('skins')));
    }

    public function test_champion_page_lists_friends_who_play_it(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');
        $this->addGame($alpha, ['win' => true, 'kills' => 4, 'deaths' => 2, 'assists' => 4]);
        $this->addGame($alpha, ['win' => false, 'kills' => 4, 'deaths' => 2, 'assists' => 4]);
        $this->addGame($alpha, ['win' => true], duration: 200);   // a remake

        $this->get('/belajar/champion/103')->assertOk()
            ->assertSee('Alpha')
            ->assertSee('2 game · 50% menang · KDA 4.0');
    }

    public function test_unknown_champion_is_not_found(): void
    {
        $this->fakeDragon();

        $this->get('/belajar/champion/999999')->assertNotFound();
    }

    public function test_item_page_explains_the_hard_items_and_marks_missing_numbers(): void
    {
        $this->fakeDragon();

        $this->get('/belajar/item/3302')->assertOk()
            ->assertSee('Terminus')
            ->assertSee('Cara kerjanya')
            ->assertSee('Light')
            ->assertSee('40 Attack Damage')
            ->assertSee(ItemText::MISSING)
            ->assertSee('3.000 gold')
            ->assertSee('×2', false)
            ->assertSee('Belum cukup data');
    }

    public function test_item_page_opens_no_item_until_one_is_picked_and_hides_trinkets(): void
    {
        $this->fakeDragon();

        $response = $this->get('/belajar/item')->assertOk()->assertSee('Belum ada item yang dipilih')->assertDontSee('Cara kerjanya');

        $this->assertNull($response->viewData('selected'));
        // The repeated Terminus (id 323302) is dropped; the base one stays.
        $this->assertSame(['Terminus', 'Terminus Awakened'], array_column($response->viewData('list'), 'name'));
        $this->assertSame([3302, 3399], array_column($response->viewData('list'), 'id'));
    }

    public function test_a_stage_shares_the_explanation_and_boots_have_their_own_filter(): void
    {
        $this->fakeDragon();
        config(['belajar.item_aliases' => [3399 => 3302]]);

        $this->get('/belajar/item/3399')->assertOk()->assertSee('Cara kerjanya')->assertSee('Light');

        $response = $this->get('/belajar/item')->assertOk()->assertSee('Shoes');
        $this->assertSame([true, true], array_column($response->viewData('list'), 'explained'));
    }

    public function test_every_alias_points_at_an_explanation(): void
    {
        foreach (config('belajar.item_aliases') as $id => $target) {
            $this->assertArrayHasKey($target, config('belajar.items'), "Alias $id has no explanation");
        }
    }

    public function test_unknown_item_is_not_found(): void
    {
        $this->fakeDragon();

        $this->get('/belajar/item/1')->assertNotFound();
    }

    public function test_item_usage_needs_enough_games_and_ignores_remakes(): void
    {
        $this->fakeDragon();
        $alpha = $this->makePlayer('Alpha');

        foreach (range(1, 4) as $i) {
            $this->addGame($alpha, ['champion_id' => 222, 'champion_name' => 'Jinx', 'items' => [3302, 0, 0, 0, 0, 0, 3340]]);
        }
        $this->addGame($alpha, ['champion_id' => 222, 'champion_name' => 'Jinx', 'items' => [3302]], duration: 200);

        $usage = app(ItemUsage::class)->forItem(3302);
        $this->assertSame(4, $usage['uses']);
        $this->assertFalse($usage['enough']);
        $this->assertSame([], $usage['champions']);

        $this->addGame($alpha, ['champion_id' => 222, 'champion_name' => 'Jinx', 'items' => [3302]]);

        $usage = app(ItemUsage::class)->forItem(3302);
        $this->assertSame(5, $usage['uses']);
        $this->assertTrue($usage['enough']);
        $this->assertSame(222, $usage['champions'][0]['champion_id']);
        $this->assertSame(5, $usage['champions'][0]['games']);
        $this->assertSame(100, $usage['champions'][0]['winrate']);
        $this->assertSame(5, $usage['friends'][0]['count']);
        $this->assertSame(5, app(ItemUsage::class)->games());

        $this->get('/belajar/item/3302')->assertOk()->assertSee('Champion yang sering memakainya')->assertSee('Jinx')->assertSee('Alpha 5x');
    }

    public function test_rune_page_falls_back_to_english_and_picks_a_tree(): void
    {
        $this->fakeDragon();

        $this->get('/belajar/rune')->assertOk()
            ->assertSee('Press the Attack')
            ->assertSee('Hit 3 times. Deal bonus damage.')
            ->assertDontSee('Electrocute');

        $this->get('/belajar/rune?tree=8100')->assertOk()->assertSee('Electrocute')->assertDontSee('Press the Attack');
    }

    public function test_guide_lists_terms_and_roles(): void
    {
        $this->fakeDragon();

        $this->get('/belajar/panduan')->assertOk()
            ->assertSee('creep score')
            ->assertSee('Farming')
            ->assertSee('Kill participation')
            // Every term has an example sentence, and the common mistakes are listed.
            ->assertSee('Fokus last hit dulu')
            ->assertSee('Kesalahan yang sering dilakukan')
            ->assertSee('Tidak melirik minimap')
            ->assertSee('Mengenal tiap role')
            ->assertSee('Support')
            // The pop-up of a role.
            ->assertSee('Panduan Jungle')
            ->assertSee('Champion untuk pemula')
            ->assertSee('Kesalahan yang sering terjadi')
            ->assertSee('Belum ada jagoan');
    }

    public function test_the_menu_has_no_champion_link_and_keeps_synergy_and_compare_under_lainnya(): void
    {
        $this->fakeDragon();

        $this->get('/belajar')->assertSee('Belajar')->assertSee(route('duos'), false)->assertSee(route('compare'), false)
            ->assertDontSee('href="'.route('champions').'"', false)
            ->assertSee('Login Admin');
    }

    public function test_the_champion_pages_share_a_switch_between_the_encyclopedia_and_the_group(): void
    {
        $this->fakeDragon();

        $this->get('/belajar/champion')->assertOk()
            ->assertSee('Champion acak hari ini')
            ->assertSee('Champion grup')
            ->assertSee('href="'.route('champions').'"', false);

        $this->get('/champions')->assertOk()->assertSee('Ensiklopedia')->assertSee('href="'.route('learn.champions').'"', false);
    }

    public function test_item_text_splits_stats_and_effects(): void
    {
        $text = (new ItemText)->parse('<mainText><stats><attention>60</attention> Ability Power<br><attention>300</attention> Health</stats><br><br><active>Stasis</active> Kebal.<br><br><passive>Aura</passive> Memberi 0 true damage.</mainText>');

        $this->assertSame(['60 Ability Power', '300 Health'], $text['stats']);
        $this->assertSame('Aktif', $text['effects'][0]['kind']);
        $this->assertSame('Stasis', $text['effects'][0]['name']);
        $this->assertSame('Kebal.', $text['effects'][0]['text']);
        $this->assertSame('Memberi '.ItemText::MISSING.'.', $text['effects'][1]['text']);
    }

    public function test_item_text_keeps_plain_text_without_named_effects(): void
    {
        $text = (new ItemText)->parse('<mainText>Tambah gold dari minion.</mainText>');

        $this->assertSame([], $text['stats']);
        $this->assertSame([['kind' => 'Efek', 'name' => '', 'text' => 'Tambah gold dari minion.']], $text['effects']);
    }
}
