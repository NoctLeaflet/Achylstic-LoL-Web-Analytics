<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Member;
use App\Services\Wallet\Loans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class DiscordBankTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://discord.com/api/webhooks/123456789012345678/abc-DEF_ghi123';

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        Cache::flush();
        config(['services.discord.webhook_url' => self::URL]);
    }

    protected function tearDown(): void
    {
        Sleep::fake(false);

        parent::tearDown();
    }

    private function member(string $name, int $coins): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'coins' => $coins])->save();

        return $member;
    }

    private function loan(Member $member, int $amount): Loan
    {
        $interest = (int) ceil($amount * 0.05);

        return Loan::create([
            'member_id' => $member->id, 'amount' => $amount, 'interest' => $interest, 'total' => $amount + $interest,
            'term_days' => 3, 'status' => Loan::ACTIVE, 'approved_at' => now(), 'due_at' => now()->addDays(2),
        ]);
    }

    /** @return array<string, mixed> */
    private function sentEmbed(): array
    {
        $embed = null;

        Http::assertSent(function (Request $request) use (&$embed) {
            $embed = $request['embeds'][0];

            return true;
        });

        return $embed;
    }

    public function test_it_refuses_without_a_webhook(): void
    {
        Http::fake();
        config(['services.discord.webhook_url' => '']);

        $this->artisan('discord:bank')->expectsOutputToContain('DISCORD_WEBHOOK_URL belum diisi')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_it_stays_quiet_when_nobody_has_coins(): void
    {
        Http::fake();
        $this->member('anna', 0);

        $this->artisan('discord:bank')->expectsOutputToContain('tidak ada yang dikirim')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_it_lists_the_richest_the_penghoetang_and_the_negative_balances_with_jokes(): void
    {
        Http::fake([self::URL => Http::response('', 204)]);
        $this->member('raka', 195420);
        $this->member('anna', 88300);
        $this->member('budi', 41950);
        $this->member('doni', 10);
        $this->loan($this->member('sari', 500), 2500);
        $this->loan($this->member('tono', 800), 1000);
        $this->member('lia', -320);

        $this->artisan('discord:bank')->expectsOutputToContain('Kabar Bank Poro terkirim')->assertSuccessful();

        $embed = $this->sentEmbed();
        $fields = collect($embed['fields'])->keyBy('name');

        $this->assertSame('🏦 Kabar Bank Poro minggu ini', $embed['title']);
        $rich = $fields['👑 Member terkaya']['value'];
        $this->assertStringContainsString('🥇 **Raka**: 195.420 koin', $rich);
        $this->assertStringContainsString('🥉 Budi: 41.950 koin', $rich);
        $this->assertStringNotContainsString('Doni', $rich);
        $this->assertTrue(collect(config('quips.bank_rich'))->contains(fn ($line) => str_contains($rich, $line)));

        $debt = $fields['💸 Penghoetang']['value'];
        $this->assertStringContainsString('**Sari** berutang paling banyak: 2.625 koin (pinjaman aktif', $debt);
        $this->assertStringContainsString('Satu pinjaman lain masih berjalan, total utang grup 3.995 koin.', $debt);
        $this->assertTrue(collect(config('quips.bank_debtor'))->contains(fn ($line) => str_contains($debt, $line)));

        $negative = $fields['⚠️ Saldo minus']['value'];
        $this->assertStringContainsString('Lia (−320)', $negative);
        $this->assertTrue(collect(config('quips.bank_negative'))->contains(fn ($line) => str_contains($negative, $line)));
    }

    public function test_a_week_without_debt_gets_the_short_version(): void
    {
        Http::fake([self::URL => Http::response('', 204)]);
        $this->member('raka', 1000);

        $this->artisan('discord:bank')->assertSuccessful();

        $embed = $this->sentEmbed();
        $this->assertStringContainsString('Aman semua', $embed['description']);
        $this->assertTrue(collect(config('quips.bank_quiet'))->contains(fn ($line) => str_contains($embed['description'], $line)));
        $this->assertSame(['👑 Member terkaya'], array_column($embed['fields'], 'name'));
    }

    public function test_a_negative_balance_without_a_loan_still_makes_a_penghoetang(): void
    {
        Http::fake([self::URL => Http::response('', 204)]);
        $this->member('raka', 1000);
        $lia = $this->member('lia', -320);

        $this->artisan('discord:bank')->assertSuccessful();

        $debt = collect($this->sentEmbed()['fields'])->firstWhere('name', '💸 Penghoetang')['value'];
        $this->assertStringContainsString('**Lia** berutang paling banyak: 320 koin (saldo minus).', $debt);
        $this->assertSame($lia->id, app(Loans::class)->penghoetangId());
    }

    public function test_names_cannot_break_the_discord_markdown(): void
    {
        Http::fake([self::URL => Http::response('', 204)]);
        $member = $this->member('raka', 1000);
        $member->forceFill(['display_name' => '*Raka* @everyone'])->save();

        $this->artisan('discord:bank')->assertSuccessful();

        $this->assertStringContainsString('**\*Raka\* @everyone**', $this->sentEmbed()['fields'][0]['value']);
        Http::assertSent(fn (Request $request) => $request['allowed_mentions'] === ['parse' => []]);
    }

    public function test_the_note_goes_out_on_monday_morning(): void
    {
        $event = collect(Schedule::events())->first(fn ($e) => str_contains((string) $e->command, 'discord:bank'));

        $this->assertNotNull($event);
        $this->assertSame('5 9 * * 1', $event->expression);
        $this->assertSame('Asia/Jakarta', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
    }
}
