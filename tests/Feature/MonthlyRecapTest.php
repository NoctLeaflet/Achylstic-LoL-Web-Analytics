<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use App\Models\ChallengeWin;
use App\Models\Player;
use App\Services\Stats\MonthlyRecap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class MonthlyRecapTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private const URL = 'https://discord.com/api/webhooks/123456789012345678/abc-DEF_ghi123';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake();
        Carbon::setTestNow($this->at('2026-12-01 09:00'));
    }

    private function at(string $local): Carbon
    {
        return Carbon::parse($local, 'Asia/Jakarta')->utc();
    }

    /** @return array{0: Player, 1: Player} ten games together in November, all won */
    private function november(): array
    {
        [$a, $b] = [$this->makePlayer('Alpha'), $this->makePlayer('Beta')];

        foreach (range(1, 10) as $day) {
            $this->addTeamGame([$a, $b], [], blueWins: true, duration: 3600, startedAt: $this->at("2026-11-{$day} 20:00"));
        }

        return [$a, $b];
    }

    /** @return array<string, array<string, mixed>> */
    private function cards(string $month = '2026-11'): array
    {
        return collect(app(MonthlyRecap::class)->build($month)['cards'])->keyBy('key')->all();
    }

    public function test_the_month_follows_indonesian_time(): void
    {
        [$a] = $this->november();
        $this->addGame($a, startedAt: $this->at('2026-12-01 00:30'));   // still November in UTC
        $this->addGame($a, startedAt: $this->at('2026-11-01 00:30'));   // October in UTC

        $recap = app(MonthlyRecap::class);

        $this->assertSame(['2026-12', '2026-11'], $recap->months());
        $this->assertSame('2026-11', $recap->defaultMonth($recap->months()));
        $this->assertSame(11, $this->cards()['cover']['matches']);
        $this->assertSame(1, $this->cards('2026-12')['cover']['matches']);
        $this->assertTrue($recap->build('2026-12')['running']);
    }

    public function test_the_cards_describe_the_month(): void
    {
        [$a, $b] = $this->november();
        $this->addGame($b, ['deaths' => 19, 'champion_name' => 'Teemo', 'champion_id' => 17, 'win' => false], startedAt: $this->at('2026-11-12 01:00'));
        foreach ([13, 14] as $day) {
            $this->addGame($b, ['win' => false], startedAt: $this->at("2026-11-{$day} 02:00"));
        }
        // ARAM counts as a game, but not for judging.
        $this->addGame($a, ['deaths' => 40], queueId: 450, startedAt: $this->at('2026-11-15 12:00'));
        $this->addSnapshot($a, RankedQueue::Solo, 'GOLD', 'IV', 10, capturedAt: $this->at('2026-11-19 10:00'));
        $this->addSnapshot($a, RankedQueue::Solo, 'GOLD', 'III', 30, capturedAt: $this->at('2026-11-29 10:00'));
        $this->addSnapshot($a, RankedQueue::Solo, 'PLATINUM', 'IV', 0, capturedAt: $this->at('2026-12-01 08:00'));
        ChallengeWin::create(['week_start' => '2026-11-09', 'challenge' => 'vision', 'player_id' => $b->id, 'value' => 40]);

        $cards = $this->cards();

        $this->assertSame(['cover', 'mvp', 'climber', 'champions', 'duo', 'game', 'unlucky', 'habits', 'collector'], array_keys($cards));
        $this->assertSame([14, 12, 79, 2], [$cards['cover']['matches'], $cards['cover']['hours'], $cards['cover']['winrate'], $cards['cover']['players']]);
        $this->assertTrue($cards['mvp']['player']->is($a));
        $this->assertSame(120, $cards['climber']['gain']);                        // December's snapshot is not counted
        $this->assertSame('19 Nov', $cards['climber']['since']->format('j M'));
        $this->assertSame([10, 10, 100], [$cards['duo']['games'], $cards['duo']['wins'], $cards['duo']['winrate']]);
        $this->assertSame(['Ahri', 'Ahri'], [$cards['champions']['popular']['name'], $cards['champions']['strong']['name']]);
        $this->assertSame([19, 'Teemo', 3], [$cards['unlucky']['deaths']['count'], $cards['unlucky']['deaths']['champion'], $cards['unlucky']['streak']['length']]);
        $this->assertSame([13, 3], [$cards['habits']['busy']['count'], $cards['habits']['night']['count']]);
        $this->assertSame(['vision' => 1], $cards['collector']['badges']);
    }

    public function test_cards_without_enough_data_are_left_out(): void
    {
        $this->addGame($this->makePlayer('Alpha'), startedAt: $this->at('2026-11-05 20:00'));

        $this->assertSame(['cover', 'champions', 'game', 'unlucky', 'habits'], array_keys($this->cards()));
        $this->assertNull($this->cards()['champions']['strong']);
    }

    public function test_the_page_shows_the_last_finished_month(): void
    {
        $this->get('/bulanan')->assertOk()->assertSee('Belum ada game pada bulan ini');

        $this->november();

        $this->get('/bulanan')->assertOk()->assertSee('November 2026')->assertSee('Kembali')->assertSee('Semua kartu jadi 1 file:')->assertSee('data-save-card', false)->assertSee('MVP bulan ini')->assertSee('Alpha &amp; Beta', false);
        $this->get('/bulanan?bulan=nonsense')->assertOk()->assertSee('MVP bulan ini');
        $this->get('/leaderboard')->assertSee('href="'.route('monthly').'"', false);
    }

    public function test_discord_hears_about_last_month(): void
    {
        config(['services.discord.webhook_url' => self::URL]);
        $this->november();

        $this->artisan('discord:monthly')->expectsOutputToContain('Rekap bulanan terkirim')->assertSuccessful();

        Http::assertSent(function (Request $request) {
            $embed = $request['embeds'][0] ?? [];

            return str_contains($embed['title'] ?? '', 'Rekap November') && str_contains($embed['description'] ?? '', '10 match · 10 jam');
        });
    }

    public function test_discord_stays_quiet_after_an_empty_month(): void
    {
        config(['services.discord.webhook_url' => self::URL]);

        $this->artisan('discord:monthly')->expectsOutputToContain('Tidak ada game bulan lalu')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_every_card_has_jokes_that_only_use_the_name(): void
    {
        foreach (['cover', 'mvp', 'climber', 'champions', 'duo', 'game', 'unlucky', 'habits', 'collector'] as $key) {
            $this->assertNotEmpty(config("quips.month_{$key}"));

            foreach (config("quips.month_{$key}") as $line) {
                preg_match_all('/\{(\w+)\}/', $line, $matches);
                $this->assertSame([], array_diff($matches[1], ['name']), $line);
            }
        }
    }
}
