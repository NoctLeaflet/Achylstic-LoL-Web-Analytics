<?php

namespace Tests\Feature;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    private const TZ = 'Asia/Jakarta';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
        $this->travelTo(Carbon::parse('2026-12-07 10:00', self::TZ));
    }

    private function member(string $name, string $status = Member::APPROVED): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => $status])->save();
        app(Wallet::class)->ensureStart($member);

        return $member->fresh();
    }

    private function send(Member $from, ?Member $to, int $amount, string $note = '')
    {
        return $this->actingAs($from, 'member')->from('/dompet')->post('/dompet/kirim', ['to' => $to?->id ?? 9999, 'amount' => $amount, 'note' => $note]);
    }

    public function test_coins_move_from_one_member_to_another_and_both_ledgers_show_it(): void
    {
        [$dewi, $rani] = [$this->member('dewi'), $this->member('rani')];

        $this->send($dewi, $rani, 150, 'Traktir')->assertSessionHasNoErrors()->assertSessionHas('transfer_done');

        $this->assertSame(850, $dewi->fresh()->coins);
        $this->assertSame(1150, $rani->fresh()->coins);
        $this->assertSame('Kirim ke Rani · Traktir', CoinTransaction::where(['member_id' => $dewi->id, 'type' => 'transfer_out'])->value('label'));
        $this->assertSame('Kiriman dari Dewi · Traktir', CoinTransaction::where(['member_id' => $rani->id, 'type' => 'transfer_in'])->value('label'));
    }

    public function test_the_same_coins_can_be_sent_twice_as_two_transfers(): void
    {
        [$dewi, $rani] = [$this->member('dewi'), $this->member('rani')];

        $this->send($dewi, $rani, 100);
        $this->send($dewi, $rani, 100);

        $this->assertSame(800, $dewi->fresh()->coins);
        $this->assertSame(1200, $rani->fresh()->coins);
    }

    public function test_sending_to_yourself_an_unapproved_member_or_a_stranger_is_refused(): void
    {
        $dewi = $this->member('dewi');
        $waiting = $this->member('budi', Member::WAITING);

        $this->send($dewi, $dewi, 50)->assertSessionHasErrors('transfer');
        $this->send($dewi, $waiting, 50)->assertSessionHasErrors('transfer');
        $this->send($dewi, null, 50)->assertSessionHasErrors('transfer');
        $this->assertSame(1000, $dewi->fresh()->coins);
    }

    public function test_the_minimum_the_balance_and_the_daily_limit_are_enforced(): void
    {
        [$dewi, $rani] = [$this->member('dewi'), $this->member('rani')];
        config(['transfers.daily_limit' => 300]);

        $this->send($dewi, $rani, 5)->assertSessionHasErrors('transfer');
        $this->send($dewi, $rani, 200)->assertSessionHasNoErrors();
        $this->send($dewi, $rani, 150)->assertSessionHasErrors('transfer');
        $this->send($dewi, $rani, 100)->assertSessionHasNoErrors();
        $this->assertSame(700, $dewi->fresh()->coins);

        $poor = $this->member('poor');
        $poor->forceFill(['coins' => 40])->save();
        config(['transfers.daily_limit' => 500]);
        $this->send($poor->fresh(), $rani, 50)->assertSessionHasErrors('transfer');
        $this->assertSame(40, $poor->fresh()->coins);
    }

    public function test_the_limit_comes_back_the_next_day(): void
    {
        [$dewi, $rani] = [$this->member('dewi'), $this->member('rani')];
        config(['transfers.daily_limit' => 200]);

        $this->send($dewi, $rani, 200)->assertSessionHasNoErrors();
        $this->send($dewi, $rani, 10)->assertSessionHasErrors('transfer');

        $this->travelTo(Carbon::parse('2026-12-08 00:05', self::TZ));
        $this->send($dewi, $rani, 10)->assertSessionHasNoErrors();
    }

    public function test_the_popup_lists_the_other_members_and_the_history(): void
    {
        [$dewi, $rani] = [$this->member('dewi'), $this->member('rani')];
        $this->send($dewi, $rani, 100, 'Halo');

        $this->actingAs($dewi->fresh(), 'member')->get('/dompet')->assertOk()
            ->assertSee('Kirim koin')->assertSee('Rani')->assertSee('Kirim ke Rani · Halo')->assertSee('100 / 500', false);
        $this->actingAs($rani->fresh(), 'member')->get('/dompet')->assertOk()->assertSee('Kiriman dari Dewi · Halo');
    }

    public function test_guests_are_sent_to_the_member_login(): void
    {
        $this->post('/dompet/kirim', ['to' => 1, 'amount' => 50])->assertRedirect(route('member.login'));
    }
}
