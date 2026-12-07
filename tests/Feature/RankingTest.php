<?php

namespace Tests\Feature;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Models\MemberBadge;
use App\Services\Member\MemberRanking;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
        // Wednesday 9 Dec 2026, so Monday the 7th starts the week.
        $this->travelTo(Carbon::parse('2026-12-09 10:00', 'Asia/Jakarta'));
    }

    private function member(string $name, int $coins, string $status = Member::APPROVED): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => $status, 'coins' => $coins])->save();

        return $member->fresh();
    }

    private function tx(Member $member, int $amount, string $type, string $when): void
    {
        CoinTransaction::create(['member_id' => $member->id, 'amount' => $amount, 'balance_after' => max($member->coins, 0), 'type' => $type, 'label' => 'x', 'ref' => $type.$when.$amount, 'created_at' => Carbon::parse($when, 'Asia/Jakarta')->utc()]);
    }

    /** @return list<string> display names in ranking order */
    private function order(string $mode): array
    {
        return app(MemberRanking::class)->rows($mode)->map(fn (array $row) => $row['member']->display_name)->all();
    }

    public function test_the_ranking_is_public_and_lists_only_approved_members(): void
    {
        $this->member('rani', 500);
        $this->member('tunggu', 9000, Member::WAITING);

        $this->get('/peringkat')->assertOk()->assertSee('Peringkat member')->assertSee('Rani')->assertDontSee('Tunggu');
    }

    public function test_wealth_orders_by_coins(): void
    {
        $this->member('aldo', 300);
        $this->member('rani', 900);
        $this->member('budi', 600);

        $this->assertSame(['Rani', 'Budi', 'Aldo'], $this->order('kekayaan'));
    }

    public function test_the_week_counts_net_coins_since_monday_without_the_start_gift(): void
    {
        $rani = $this->member('rani', 900);
        $budi = $this->member('budi', 700);

        $this->tx($rani, 1000, 'start', '2026-12-08 09:00');
        $this->tx($rani, 100, 'bet_win', '2026-12-08 12:00');
        $this->tx($rani, -400, 'shop', '2026-12-08 13:00');
        $this->tx($rani, 5000, 'bet_win', '2026-12-06 23:00'); // last week
        $this->tx($budi, 250, 'daily', '2026-12-07 08:00');

        $rows = app(MemberRanking::class)->rows('mingguan');

        $this->assertSame(['Budi', 'Rani'], $rows->map(fn ($r) => $r['member']->display_name)->all());
        $this->assertSame([250, -300], $rows->pluck('week')->all());
    }

    public function test_badges_order_with_coins_as_the_tie_break(): void
    {
        $a = $this->member('aldo', 100);
        $b = $this->member('budi', 800);
        $c = $this->member('rani', 400);

        foreach ([[$a, 'x1'], [$a, 'x2'], [$b, 'x1'], [$c, 'x1'], [$c, 'x2']] as [$member, $badge]) {
            MemberBadge::create(['member_id' => $member->id, 'badge' => $badge, 'awarded_at' => now()]);
        }

        $this->assertSame(['Rani', 'Aldo', 'Budi'], $this->order('lencana'));
    }

    public function test_the_page_follows_the_chosen_tab_and_marks_the_logged_in_member(): void
    {
        $rani = $this->member('rani', 900);
        $this->member('budi', 300);

        $this->actingAs($rani, 'member')->get('/peringkat?urut=mingguan')->assertOk()->assertSee('Selisih saldo sejak Senin')->assertSee('(kamu)');
        $this->get('/peringkat?urut=lencana')->assertOk()->assertSee('jumlah lencana');
        $this->get('/peringkat?urut=ngawur')->assertOk()->assertSee('saldo koin sekarang');
    }

    public function test_it_renders_without_members(): void
    {
        $this->get('/peringkat')->assertOk()->assertSee('Belum ada member');
    }

    public function test_the_streak_and_regions_show_in_the_rows(): void
    {
        $rani = $this->member('rani', 500);
        app(Wallet::class)->claimDaily($rani);

        $row = app(MemberRanking::class)->rows('kekayaan')->first();

        $this->assertSame(1, $row['streak']);
        $this->assertSame(0, $row['regions']);
    }
}
