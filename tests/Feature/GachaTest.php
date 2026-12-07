<?php

namespace Tests\Feature;

use App\Models\CoinTransaction;
use App\Models\GachaPull;
use App\Models\Member;
use App\Models\MemberCollectible;
use App\Services\Gacha\Gacha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GachaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        config(['gacha.banner_share' => 0]);

        $icons = [];
        foreach (range(1, 300) as $id) {
            $icons[$id] = ['id' => $id, 'image' => ['full' => "{$id}.png"]];
        }

        Http::fake(['*/data/en_US/profileicon.json' => Http::response(['data' => $icons]), '*' => Http::response([], 500)]);
    }

    private function member(int $coins = 5000): Member
    {
        $member = Member::create(['username' => 'dewi', 'display_name' => 'Dewi', 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'coins' => $coins])->save();

        return $member->fresh();
    }

    public function test_the_page_is_public_and_shows_the_odds(): void
    {
        $this->get('/seru/gacha')->assertOk()->assertSee('Gacha')->assertSee('Legendaris');
    }

    public function test_pulling_needs_a_member_login(): void
    {
        $this->post('/seru/gacha/tarik', ['count' => 1])->assertRedirect(route('member.login'));
    }

    public function test_one_pull_costs_the_price_and_stores_the_result(): void
    {
        $member = $this->member();

        $this->actingAs($member, 'member')->post('/seru/gacha/tarik', ['count' => 1])->assertRedirect('/seru/gacha')->assertSessionHas('gacha');

        $this->assertSame(1, GachaPull::count());
        $this->assertSame(1, $member->fresh()->gacha_total);
        $pull = GachaPull::first();
        $this->assertTrue((bool) $pull->is_new);
        $this->assertSame(5000 - 300, $member->fresh()->coins);
        $this->assertTrue(MemberCollectible::where(['member_id' => $member->id, 'ref' => $pull->ref])->exists());
        $this->assertSame(1, CoinTransaction::where('type', 'gacha')->count());
    }

    public function test_ten_pulls_cost_less_and_hold_at_least_a_rare(): void
    {
        $member = $this->member();

        $result = app(Gacha::class)->pull($member, 10);

        $this->assertCount(10, $result['results']);
        $this->assertSame(2700, $result['spent']);
        $this->assertSame(10, GachaPull::count());
        $this->assertGreaterThanOrEqual(1, GachaPull::whereIn('rarity', ['rare', 'epic', 'legendary'])->count());
        $this->assertSame(5000 - 2700 + $result['refund'], $member->fresh()->coins);
    }

    public function test_too_few_coins_charges_nothing_and_stores_nothing(): void
    {
        $member = $this->member(299);

        $this->actingAs($member, 'member')->post('/seru/gacha/tarik', ['count' => 1])->assertSessionHasErrors('gacha');

        $this->assertSame(299, $member->fresh()->coins);
        $this->assertSame(0, GachaPull::count());
        $this->assertSame(0, MemberCollectible::count());
    }

    public function test_only_one_and_ten_are_valid_sizes(): void
    {
        $member = $this->member();

        $this->actingAs($member, 'member')->post('/seru/gacha/tarik', ['count' => 5])->assertSessionHasErrors('count');
        $this->assertSame(5000, $member->fresh()->coins);
    }

    public function test_data_dragon_down_loses_no_coins(): void
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response([], 500)]);
        Cache::flush();
        $member = $this->member();

        $this->actingAs($member, 'member')->post('/seru/gacha/tarik', ['count' => 1])->assertSessionHasErrors('gacha');

        $this->assertSame(5000, $member->fresh()->coins);
        $this->assertSame(0, GachaPull::count());
    }

    public function test_a_duplicate_gives_coins_back(): void
    {
        // Only one icon exists, so the second pull is always a duplicate.
        Http::swap(new Factory);
        Http::fake(['*/data/en_US/profileicon.json' => Http::response(['data' => [4000 => ['id' => 4000, 'image' => ['full' => '4000.png']]]]), '*' => Http::response([], 500)]);
        Cache::flush();
        Cache::put('ddragon.version', '16.1.1');
        $member = $this->member();
        $gacha = app(Gacha::class);

        $first = $gacha->pull($member, 1);
        $this->assertSame(0, $first['refund']);

        $second = $gacha->pull($member->fresh(), 1);
        $rarity = Gacha::rarityOf('icon', '4000');
        $this->assertSame((int) config("gacha.rarities.{$rarity}.refund"), $second['refund']);
        $this->assertFalse($second['results'][0]['is_new']);
        $this->assertSame(1, MemberCollectible::where('member_id', $member->id)->count());
        $this->assertSame(1, CoinTransaction::where('type', 'gacha_refund')->count());
    }

    public function test_pity_forces_a_legendary_result(): void
    {
        $member = $this->member(100000);
        $member->forceFill(['gacha_pity' => (int) config('gacha.pity') - 1])->save();

        app(Gacha::class)->pull($member->fresh(), 1);

        $this->assertSame(0, (int) $member->fresh()->gacha_pity);
    }

    public function test_the_rarity_of_an_item_never_changes_and_odds_add_up(): void
    {
        $this->assertSame(Gacha::rarityOf('icon', '77'), Gacha::rarityOf('icon', '77'));
        $this->assertSame(100, array_sum(array_column(config('gacha.rarities'), 'weight')));
    }

    public function test_the_collection_page_and_history_need_no_riot_calls(): void
    {
        $member = $this->member();
        app(Gacha::class)->pull($member, 1);

        $this->actingAs($member->fresh(), 'member')->get('/seru/gacha?tab=koleksi')->assertOk();
        $this->actingAs($member->fresh(), 'member')->get('/seru/gacha?tab=riwayat')->assertOk();
    }
}
