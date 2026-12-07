<?php

namespace Tests\Feature;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Services\Fun\PrizeWheel;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PrizeWheelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'Asia/Jakarta'));
    }

    private function member(string $name = 'dewi'): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED])->save();
        app(Wallet::class)->ensureStart($member);

        return $member->fresh();
    }

    private function spin(Member $member)
    {
        return $this->actingAs($member, 'member')->postJson('/seru/roda/putar');
    }

    public function test_the_prize_table_is_sound_and_cheaper_than_the_daily_bonus(): void
    {
        $prizes = app(PrizeWheel::class)->prizes();

        $this->assertEqualsWithDelta(100.0, array_sum(array_column($prizes, 'chance')), 0.2);
        $this->assertSame(count($prizes), count(array_unique(array_column($prizes, 'amount'))));

        $average = array_sum(array_map(fn ($p) => $p['amount'] * $p['weight'], $prizes)) / array_sum(array_column($prizes, 'weight'));
        $this->assertLessThan(config('wallet.daily.base'), $average);
        $this->assertTrue(collect($prizes)->contains('jackpot', true));
    }

    public function test_a_spin_pays_one_prize_from_the_table_into_the_wallet(): void
    {
        $member = $this->member();
        $before = $member->coins;

        $response = $this->spin($member)->assertOk();
        $prize = $response->json('prize');

        $this->assertContains($prize['amount'], array_column(config('prize_wheel.prizes'), 0));
        $this->assertSame($before + $prize['amount'], $member->fresh()->coins);
        $this->assertSame($before + $prize['amount'], $response->json('balance'));

        $row = CoinTransaction::where('type', 'wheel')->sole();
        $this->assertSame($prize['amount'], $row->amount);
        $this->assertSame('wheel:2026-12-07', $row->ref);
        $this->assertGreaterThan(0, $response->json('seconds'));
    }

    public function test_only_one_spin_per_day_and_a_new_day_opens_another(): void
    {
        $member = $this->member();

        $this->spin($member)->assertOk();
        $coins = $member->fresh()->coins;

        $this->spin($member->fresh())->assertStatus(422)->assertJsonPath('message', 'Kamu sudah memutar roda hari ini. Coba lagi besok.');
        $this->assertSame($coins, $member->fresh()->coins);
        $this->assertSame(1, CoinTransaction::where('type', 'wheel')->count());

        $this->travelTo(Carbon::parse('2026-12-08 00:05', 'Asia/Jakarta'));

        $this->spin($member->fresh())->assertOk();
        $this->assertSame(2, CoinTransaction::where('type', 'wheel')->count());
    }

    public function test_every_member_spins_for_themselves(): void
    {
        $a = $this->member('anna');
        $b = $this->member('budi');

        $this->spin($a)->assertOk();
        $this->spin($b)->assertOk();

        $this->assertSame(2, CoinTransaction::where('type', 'wheel')->count());
    }

    public function test_a_guest_cannot_spin_but_can_see_the_wheel(): void
    {
        $this->postJson('/seru/roda/putar')->assertUnauthorized();
        $this->assertSame(0, CoinTransaction::where('type', 'wheel')->count());

        $this->get('/seru/roda')->assertOk()
            ->assertSee('Roda hadiah')
            ->assertSee('Masuk dulu untuk memutar')
            ->assertSee('Hadiah dan peluangnya')
            ->assertSee('Jackpot');
    }

    public function test_the_page_shows_the_result_of_today_and_the_latest_wins(): void
    {
        $member = $this->member();

        $ready = $this->actingAs($member, 'member')->get('/seru/roda')->assertOk();
        $this->assertTrue($ready->viewData('config')['canSpin']);
        $this->assertNull($ready->viewData('config')['won']);
        $ready->assertSee('Belum ada yang memutar');

        $amount = $this->spin($member)->json('prize.amount');

        $done = $this->actingAs($member->fresh(), 'member')->get('/seru/roda')->assertOk()->assertSee('Dewi');
        $this->assertFalse($done->viewData('config')['canSpin']);
        $this->assertSame($amount, $done->viewData('config')['won']['amount']);
        $this->assertSame(1, $done->viewData('recent')->count());
    }

    public function test_the_seru_card_says_when_a_spin_is_free(): void
    {
        $member = $this->member();

        $this->get('/seru')->assertOk()->assertSee('Roda hadiah')->assertDontSee('1 putaran gratis');
        $this->actingAs($member, 'member')->get('/seru')->assertSee('1 putaran gratis');

        $this->spin($member);
        $this->actingAs($member->fresh(), 'member')->get('/seru')->assertDontSee('1 putaran gratis');
    }
}
