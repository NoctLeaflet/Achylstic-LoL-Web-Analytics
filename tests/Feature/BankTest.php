<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CoinTransaction;
use App\Models\Loan;
use App\Models\Member;
use App\Models\RegionHolding;
use App\Services\Wallet\InsufficientCoins;
use App\Services\Wallet\Loans;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BankTest extends TestCase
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

    private function member(string $name = 'dewi', int $coins = 100): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED])->save();
        app(Wallet::class)->ensureStart($member);
        $member->forceFill(['coins' => $coins])->save();

        return $member->fresh();
    }

    private function admin(): Admin
    {
        return Admin::where('username', 'boss')->first() ?? Admin::create(['username' => 'boss', 'password' => 'a-long-test-password-1']);
    }

    private function borrow(Member $member, int $amount = 1000, int $days = 3)
    {
        return $this->actingAs($member, 'member')->post('/dompet/pinjam', ['amount' => $amount, 'days' => $days]);
    }

    private function activeLoan(Member $member, int $amount = 1000, ?Carbon $due = null): Loan
    {
        $interest = (int) ceil($amount * 0.05);

        return Loan::create([
            'member_id' => $member->id, 'amount' => $amount, 'interest' => $interest, 'total' => $amount + $interest, 'term_days' => 3,
            'status' => Loan::ACTIVE, 'approved_at' => now()->subDays(3), 'due_at' => $due ?? now()->subMinute(),
        ]);
    }

    public function test_the_loan_form_stays_closed_behind_a_button_until_the_member_opens_it(): void
    {
        $member = $this->member();

        $html = $this->actingAs($member, 'member')->get('/dompet')->assertOk()->assertSee('Pinjam koin')->getContent();

        // The form is in the page but hidden (x-show) until the button is pressed.
        $this->assertStringContainsString('x-data="{ open: false }"', $html);
        $this->assertStringContainsString('x-show="! open"', $html);
    }

    public function test_a_request_waits_for_the_admin_and_pays_nothing_yet(): void
    {
        $member = $this->member();

        $this->borrow($member)->assertRedirect('/dompet')->assertSessionHasNoErrors();

        $loan = Loan::sole();
        $this->assertSame(Loan::PENDING, $loan->status);
        $this->assertSame([1000, 50, 1050, 3], [$loan->amount, $loan->interest, $loan->total, $loan->term_days]);
        $this->assertSame(100, $member->fresh()->coins);
    }

    public function test_the_amount_and_the_term_are_limited(): void
    {
        $member = $this->member();

        $this->borrow($member, 2501)->assertSessionHasErrors('loan');
        $this->borrow($member, 50)->assertSessionHasErrors('loan');
        $this->borrow($member, 1000, 8)->assertSessionHasErrors('loan');
        $this->borrow($member, 1000, 0)->assertSessionHasErrors('loan');
        $this->borrow($member, 2500, 7)->assertSessionHasNoErrors();

        $this->assertSame(1, Loan::count());
        $this->assertSame(125, Loan::sole()->interest);
    }

    public function test_only_one_request_or_loan_at_a_time(): void
    {
        $member = $this->member();

        $this->borrow($member)->assertSessionHasNoErrors();
        $this->borrow($member)->assertSessionHasErrors('loan');

        $this->actingAs($this->admin(), 'admin')->post('/admin/bank/'.Loan::sole()->id.'/setujui')->assertRedirect('/admin/bank');

        $this->borrow($member->fresh())->assertSessionHasErrors('loan');
        $this->assertSame(1, Loan::count());
    }

    public function test_approving_pays_out_and_starts_the_deadline(): void
    {
        $member = $this->member();
        $this->borrow($member, 1000, 3);
        $loan = Loan::sole();

        $this->travelTo(now()->addHours(5));
        $this->actingAs($this->admin(), 'admin')->post('/admin/bank/'.$loan->id.'/setujui')->assertSessionHasNoErrors();

        $loan->refresh();
        $this->assertSame(Loan::ACTIVE, $loan->status);
        $this->assertTrue($loan->due_at->equalTo(now()->addDays(3)));
        $this->assertSame(1100, $member->fresh()->coins);
        $this->assertSame(1000, CoinTransaction::where('type', 'loan')->sole()->amount);

        // A second click on the same request pays nothing again.
        $this->actingAs($this->admin(), 'admin')->post('/admin/bank/'.$loan->id.'/setujui')->assertSessionHasErrors('loan');
        $this->assertSame(1100, $member->fresh()->coins);
    }

    public function test_the_admin_can_reject_and_the_member_can_cancel(): void
    {
        $a = $this->member('anna');
        $b = $this->member('budi');
        $this->borrow($a);
        $this->borrow($b);

        $this->actingAs($this->admin(), 'admin')->post('/admin/bank/'.Loan::where('member_id', $a->id)->value('id').'/tolak')->assertSessionHasNoErrors();
        $this->assertSame(Loan::REJECTED, Loan::where('member_id', $a->id)->value('status'));

        $this->actingAs($b, 'member')->delete('/dompet/pinjam')->assertRedirect('/dompet');
        $this->assertSame(Loan::CANCELLED, Loan::where('member_id', $b->id)->value('status'));
        $this->assertSame(100, $a->fresh()->coins);

        // After a rejection the member may ask again.
        $this->borrow($a->fresh())->assertSessionHasNoErrors();
    }

    public function test_sending_coins_is_locked_while_a_loan_is_active(): void
    {
        $a = $this->member('anna', 5000);
        $b = $this->member('budi');

        $this->actingAs($a, 'member')->post('/dompet/kirim', ['to' => $b->id, 'amount' => 100])->assertSessionHasNoErrors();

        $this->activeLoan($a, 1000, now()->addDay());
        $this->actingAs($a->fresh(), 'member')->post('/dompet/kirim', ['to' => $b->id, 'amount' => 100])->assertSessionHasErrors('transfer');

        $this->assertSame(1, CoinTransaction::where('type', 'transfer_out')->count());
    }

    public function test_a_loan_is_collected_in_full_at_the_deadline(): void
    {
        $member = $this->member('anna', 1500);
        $loan = $this->activeLoan($member, 1000);

        $this->assertSame(1, app(Loans::class)->settleDue());

        $loan->refresh();
        $this->assertSame(Loan::REPAID, $loan->status);
        $this->assertSame([0, 0], [$loan->shortfall, $loan->seized]);
        $this->assertSame(450, $member->fresh()->coins);
        $this->assertSame(-1050, CoinTransaction::where('type', 'loan_repay')->sole()->amount);

        // Nothing is collected twice.
        $this->assertSame(0, app(Loans::class)->settleDue());
        $this->assertSame(450, $member->fresh()->coins);
    }

    public function test_a_loan_that_is_not_due_yet_is_left_alone(): void
    {
        $member = $this->member('anna', 1500);
        $this->activeLoan($member, 1000, now()->addHour());

        $this->assertSame(0, app(Loans::class)->settleDue());
        $this->assertSame(1500, $member->fresh()->coins);
    }

    public function test_only_as_many_regions_as_needed_are_seized(): void
    {
        $member = $this->member('anna', 100);
        $loan = $this->activeLoan($member, 1000);

        foreach (['bandle-city', 'demacia', 'shadow-isles'] as $region) {
            RegionHolding::create(['region' => $region, 'member_id' => $member->id, 'level' => 1, 'fortress' => 0, 'claimed_at' => now()]);
        }

        // Short by 950: the cheapest region that covers it is Bandle City (2250); the others stay.
        app(Loans::class)->settleDue();

        $this->assertSame(['demacia', 'shadow-isles'], RegionHolding::orderBy('region')->pluck('region')->all());
        $this->assertSame(100 - 1050 + 2250, $member->fresh()->coins);
        $loan->refresh();
        $this->assertSame([950, 1], [$loan->shortfall, $loan->seized]);
        $this->assertSame(2250, CoinTransaction::where('type', 'loan_seize')->sole()->amount);
    }

    public function test_several_regions_go_when_one_is_not_enough_and_the_balance_may_stay_negative(): void
    {
        $member = $this->member('anna', 0);
        $this->activeLoan($member, 2500);
        $this->activeLoan($member, 2500);

        foreach (['bandle-city', 'shadow-isles'] as $region) {
            RegionHolding::create(['region' => $region, 'member_id' => $member->id, 'level' => 1, 'fortress' => 0, 'claimed_at' => now()]);
        }

        app(Loans::class)->settleDue();

        $this->assertSame(0, RegionHolding::count());
        $this->assertSame(-5250 + 2250 + 2500, $member->fresh()->coins);
    }

    public function test_the_balance_goes_negative_without_regions_and_spending_is_blocked_but_earning_is_not(): void
    {
        $member = $this->member('anna', 100);
        $friend = $this->member('budi');
        $this->activeLoan($member, 1000);

        app(Loans::class)->settleDue();

        $member = $member->fresh();
        $this->assertSame(-950, $member->coins);
        $this->assertSame(-950, CoinTransaction::where('member_id', $member->id)->latest('id')->value('balance_after'));

        // Any spend is refused, even one coin.
        $refused = false;

        try {
            app(Wallet::class)->add($member, -1, 'shop', 'test', null);
        } catch (InsufficientCoins) {
            $refused = true;
        }

        $this->assertTrue($refused);
        $this->actingAs($member, 'member')->post('/dompet/kirim', ['to' => $friend->id, 'amount' => 100])->assertSessionHasErrors('transfer');

        // Earning still works, even when it does not reach zero yet.
        $this->assertNotNull(app(Wallet::class)->claimDaily($member));
        $this->assertSame(-950 + 50, $member->fresh()->coins);
    }

    public function test_a_member_with_a_negative_balance_cannot_borrow_again(): void
    {
        $member = $this->member('anna', -200);

        $this->borrow($member)->assertSessionHasErrors('loan');
        $this->assertSame(0, Loan::count());
    }

    public function test_penghoetang_is_the_member_with_the_biggest_debt(): void
    {
        $a = $this->member('anna', 500);
        $b = $this->member('budi', -1500);
        $this->member('citra', 900);
        $this->activeLoan($a, 1000, now()->addDay());

        $loans = app(Loans::class);
        $this->assertSame($b->id, $loans->penghoetangId());
        $this->assertSame([$b->id => 1500, $a->id => 1050], $loans->debtors()->all());

        $b->forceFill(['coins' => 0])->save();
        $loans->forget();
        $this->assertSame($a->id, $loans->penghoetangId());

        Loan::query()->update(['status' => Loan::REPAID]);
        $loans->forget();
        $this->assertNull($loans->penghoetangId());
    }

    public function test_the_wallet_page_shows_every_state(): void
    {
        $member = $this->member('anna', 500);

        $this->actingAs($member, 'member')->get('/dompet')->assertOk()
            ->assertSee('Bank Poro')->assertSee('Ajukan pinjaman')->assertDontSee('Utang terbesar ke Bank Poro');

        $this->borrow($member);
        $this->actingAs($member->fresh(), 'member')->get('/dompet')->assertSee('menunggu persetujuan admin')->assertSee('Batalkan permintaan');

        Loan::query()->delete();
        $this->activeLoan($member->fresh(), 1000, now()->addDays(2));
        // The test app lives longer than one request, so the remembered "Penghoetang" is dropped by hand.
        app(Loans::class)->forget();
        $this->actingAs($member->fresh(), 'member')->get('/dompet')->assertSee('pinjaman aktif')->assertSee('Kirim koin dikunci')->assertSee('Utang terbesar ke Bank Poro');

        $member->forceFill(['coins' => -300])->save();
        $this->actingAs($member->fresh(), 'member')->get('/dompet')->assertSee('Saldomu minus 300')->assertSee('Cara pulih');
    }

    public function test_the_admin_gives_coins_with_a_note_in_the_ledger(): void
    {
        $member = $this->member('anna', 100);
        $admin = $this->admin();

        $this->post('/admin/bank/beri-koin', ['member' => $member->id, 'amount' => 250])->assertRedirect('/admin/login');

        $this->actingAs($admin, 'admin')->post('/admin/bank/beri-koin', ['member' => $member->id, 'amount' => 250, 'note' => 'Hadiah turnamen'])
            ->assertRedirect('/admin/bank')->assertSessionHasNoErrors();

        $row = CoinTransaction::where('type', 'admin_grant')->sole();
        $this->assertSame(250, $row->amount);
        $this->assertSame('Hadiah admin: Hadiah turnamen', $row->label);
        $this->assertSame(350, $member->fresh()->coins);

        $this->post('/admin/bank/beri-koin', ['member' => $member->id, 'amount' => 0])->assertSessionHasErrors('amount');
        $this->post('/admin/bank/beri-koin', ['member' => 9999, 'amount' => 5])->assertSessionHasErrors('grant');
    }

    public function test_the_bank_page_is_for_admins_and_lists_requests(): void
    {
        $member = $this->member('anna');
        $this->borrow($member, 1500, 5);

        $this->get('/admin/bank')->assertRedirect('/admin/login');
        auth('member')->logout();

        $this->actingAs($this->admin(), 'admin')->get('/admin/bank')->assertOk()
            ->assertSee('Permintaan pinjaman')->assertSee('Anna')->assertSee('1.575')->assertSee('Setujui dan cairkan')->assertSee('Beri koin ke member');

        $this->get('/admin')->assertOk()->assertSee('Bank')->assertSee('Player')->assertSee('Member');
        $this->get('/admin/anggota')->assertOk()->assertSee('Bank');
    }

    public function test_the_settle_command_collects_due_loans(): void
    {
        $member = $this->member('anna', 1500);
        $this->activeLoan($member, 1000);

        $this->artisan('loans:settle')->expectsOutput('Pinjaman ditagih: 1.')->assertSuccessful();

        $this->assertSame(450, $member->fresh()->coins);
    }
}
