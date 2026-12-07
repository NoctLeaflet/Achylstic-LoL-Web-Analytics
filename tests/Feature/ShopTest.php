<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\ChallengeWin;
use App\Models\Member;
use App\Models\MemberItem;
use App\Models\Player;
use App\Models\RegionHolding;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class ShopTest extends TestCase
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

    private function member(string $name = 'dewi', ?Player $linked = null, int $coins = 5000): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $linked?->id])->save();
        app(Wallet::class)->ensureStart($member);
        $member->forceFill(['coins' => $coins])->save();

        return $member->fresh();
    }

    private function buy(Member $member, string $kind, string $item)
    {
        return $this->actingAs($member, 'member')->post('/toko/beli', ['kind' => $kind, 'item' => $item]);
    }

    private function equip(Member $member, string $kind, string $item)
    {
        return $this->actingAs($member, 'member')->post('/toko/pasang', ['kind' => $kind, 'item' => $item]);
    }

    public function test_buying_takes_the_coins_once_and_records_the_item(): void
    {
        $member = $this->member();

        $this->buy($member, 'title', 'raja-lane')->assertSessionHas('status');
        $this->assertSame(2600, $member->fresh()->coins);
        $this->assertTrue(MemberItem::where(['member_id' => $member->id, 'kind' => 'title', 'item' => 'raja-lane'])->exists());

        // Buying again does nothing and costs nothing.
        $this->buy($member->fresh(), 'title', 'raja-lane')->assertSessionHasErrors('shop');
        $this->assertSame(2600, $member->fresh()->coins);
        $this->assertSame(1, MemberItem::count());
    }

    public function test_too_little_coins_or_an_unknown_item_is_refused(): void
    {
        $poor = $this->member('miskin', null, 100);

        $this->buy($poor, 'title', 'raja-lane')->assertSessionHasErrors('shop');
        $this->buy($this->member('kaya'), 'title', 'tidak-ada')->assertSessionHasErrors('shop');
        $this->buy($this->member('lain'), 'frame', 'raja-lane')->assertSessionHasErrors('shop');
        $this->actingAs($poor, 'member')->post('/toko/beli', ['kind' => 'badge', 'item' => 'x'])->assertSessionHasErrors('kind');
        $this->assertSame(100, $poor->fresh()->coins);
        $this->assertSame(0, MemberItem::count());
    }

    public function test_conditions_must_be_met_before_buying(): void
    {
        $member = $this->member('dewi', $this->makePlayer('Dewi'), 20000);

        $this->buy($member, 'title', 'tuan-tanah')->assertSessionHasErrors('shop');
        $this->buy($member, 'title', 'dewa-taruhan')->assertSessionHasErrors('shop');
        $this->buy($member, 'frame', 'void')->assertSessionHasErrors('shop');

        foreach (['demacia', 'noxus', 'ionia'] as $region) {
            RegionHolding::create(['region' => $region, 'member_id' => $member->id, 'level' => 1, 'fortress' => 0, 'claimed_at' => now()]);
        }

        $this->buy($member, 'title', 'tuan-tanah')->assertSessionHasNoErrors();
        $this->assertSame(14000, $member->fresh()->coins);

        $friend = $this->makePlayer('Budi');
        for ($i = 1; $i <= 10; $i++) {
            Bet::create([
                'member_id' => $member->id, 'player_id' => $friend->id, 'game_id' => $i, 'match_id' => 'SG2_'.$i, 'side' => 'win', 'stake' => 100, 'matched' => 100,
                'status' => Bet::SETTLED, 'outcome' => 'won', 'payout' => 200, 'game_started_at' => now(), 'closes_at' => now(),
            ]);
        }
        $this->buy($member->fresh(), 'title', 'dewa-taruhan')->assertSessionHasNoErrors();
    }

    public function test_only_owned_items_can_be_equipped_and_the_default_clears_the_slot(): void
    {
        $member = $this->member();

        $this->equip($member, 'title', 'raja-lane')->assertSessionHasErrors('shop');

        $this->buy($member, 'title', 'raja-lane');
        $this->equip($member->fresh(), 'title', 'raja-lane')->assertSessionHas('status');
        $this->assertSame('raja-lane', $member->fresh()->title_key);

        $this->equip($member->fresh(), 'title', 'pendatang');
        $this->assertNull($member->fresh()->title_key);

        $this->buy($member->fresh(), 'frame', 'mint');
        $this->equip($member->fresh(), 'frame', 'mint');
        $this->assertSame('mint', $member->fresh()->frame_key);
    }

    public function test_a_weekly_title_needs_a_win_of_the_linked_player(): void
    {
        $player = $this->makePlayer('Dewi');
        $member = $this->member('dewi', $player);

        $this->equip($member, 'title', 'weekly:vision')->assertSessionHasErrors('shop');

        ChallengeWin::create(['week_start' => '2026-11-30', 'challenge' => 'vision', 'player_id' => $player->id, 'value' => 41]);

        $this->equip($member, 'title', 'weekly:vision')->assertSessionHasNoErrors();
        $this->assertSame('weekly:vision', $member->fresh()->title_key);
        // A win of another mission does not unlock this one.
        $this->equip($member->fresh(), 'title', 'weekly:bomber')->assertSessionHasErrors('shop');
        // An unlinked member can never earn one.
        $this->equip($this->member('tamu'), 'title', 'weekly:vision')->assertSessionHasErrors('shop');
    }

    public function test_the_shop_page_and_the_titles_show_up(): void
    {
        $player = $this->makePlayer('Dewi');
        $member = $this->member('dewi', $player);
        ChallengeWin::create(['week_start' => '2026-11-30', 'challenge' => 'vision', 'player_id' => $player->id, 'value' => 41]);
        $member->forceFill(['title_key' => 'weekly:vision', 'frame_key' => 'mint'])->save();

        $this->actingAs($member->fresh(), 'member')->get('/toko')->assertOk()->assertSee('Gelar Mingguan')->assertSee('Mata Dewa')->assertSee('Juara 1×');
        $this->actingAs($member->fresh(), 'member')->get('/toko?tab=bingkai')->assertOk()->assertSee('Es Freljord');
        // The title is shown on the dashboard.
        $this->actingAs($member->fresh(), 'member')->get('/akun')->assertOk()->assertSee('Mata Dewa');

        auth('member')->logout();
        $this->get('/toko')->assertRedirect(route('member.login'));
        $this->post('/toko/beli', ['kind' => 'title', 'item' => 'raja-lane'])->assertRedirect(route('member.login'));
    }

    public function test_the_shop_only_sells_and_wearing_is_done_in_the_profile_settings(): void
    {
        $member = $this->member();
        $this->buy($member, 'title', 'raja-lane');

        // No "Pakai" button in the shop any more: an owned item is just marked as owned.
        $this->actingAs($member->fresh(), 'member')->get('/toko')->assertOk()
            ->assertDontSee('Pakai')->assertSee('Dimiliki')->assertSee('Pengaturan profil');

        // The profile settings list what the member owns, with a button to wear it.
        $this->actingAs($member->fresh(), 'member')->get('/akun')->assertOk()
            ->assertSee('Gelar dan bingkai')->assertSee('Raja Lane')->assertSee('Beli gelar dan bingkai lain di Toko');

        // Equipping goes back to the profile with the settings open on that tab.
        $this->equip($member->fresh(), 'title', 'raja-lane')->assertRedirect(route('member.profile', ['tampilan' => 1]));
        $this->assertSame('raja-lane', $member->fresh()->title_key);
        $this->actingAs($member->fresh(), 'member')->get('/akun?tampilan=1')->assertOk()->assertSee("stab: 'look'", false);
    }
}
