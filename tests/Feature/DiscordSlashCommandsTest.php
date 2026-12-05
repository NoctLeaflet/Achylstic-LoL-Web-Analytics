<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use App\Models\LiveGame;
use App\Services\Discord\SlashCommands;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class DiscordSlashCommandsTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private string $secretKey;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('sodium_crypto_sign_keypair')) {
            $this->markTestSkipped('Needs the PHP sodium extension (php -d extension=sodium).');
        }

        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        config([
            'services.discord.public_key' => bin2hex(sodium_crypto_sign_publickey($pair)),
            'services.discord.guild_id' => null,
        ]);
        Cache::put('ddragon.version', '16.1.1');
        Cache::put('ddragon.champions.16.1.1', []);
        // No Http::fake() here: commands answer from the database and the cache, and TestCase
        // refuses any request that is not faked by the test itself.
        Cache::put('ddragon.champion-names.16.1.1', [103 => 'Ahri']);
    }

    /** @param  array<string, mixed>  $payload */
    private function interact(array $payload, ?string $signature = null, ?string $timestamp = null): TestResponse
    {
        $body = json_encode($payload);
        $timestamp ??= (string) now()->getTimestamp();
        $signature ??= bin2hex(sodium_crypto_sign_detached($timestamp.$body, $this->secretKey));

        return $this->call('POST', '/discord/interactions', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE_ED25519' => $signature,
            'HTTP_X_SIGNATURE_TIMESTAMP' => $timestamp,
        ], $body);
    }

    /**
     * @param  array<string, string>  $options
     * @return array<string, mixed> the message data of the reply
     */
    private function command(string $name, array $options = [], array $extra = []): array
    {
        $response = $this->interact(['type' => 2, 'data' => [
            'name' => $name,
            'options' => array_map(fn ($key, $value) => ['name' => $key, 'value' => $value], array_keys($options), $options),
        ]] + $extra)->assertOk();

        $this->assertSame(4, $response->json('type'));
        $this->assertSame([], $response->json('data.allowed_mentions.parse'));

        return $response->json('data');
    }

    public function test_discord_ping_is_answered_without_a_session(): void
    {
        $response = $this->interact(['type' => 1])->assertOk()->assertExactJson(['type' => 1]);

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_requests_that_are_not_signed_by_discord_are_refused(): void
    {
        $this->interact(['type' => 1], signature: str_repeat('a', 128))->assertUnauthorized();
        $this->interact(['type' => 1], signature: 'not-hex')->assertUnauthorized();
        $this->postJson('/discord/interactions', ['type' => 1])->assertUnauthorized();

        // A valid signature for another timestamp does not fit either.
        $body = json_encode(['type' => 1]);
        $old = bin2hex(sodium_crypto_sign_detached('100'.$body, $this->secretKey));
        $this->interact(['type' => 1], signature: $old, timestamp: '200')->assertUnauthorized();

        config(['services.discord.public_key' => null]);
        $this->interact(['type' => 1])->assertUnauthorized();
    }

    public function test_leaderboard_lists_players_by_rank_for_the_chosen_queue(): void
    {
        $low = $this->makePlayer('Low');
        $high = $this->makePlayer('High', ['display_name' => '*Boss*']);
        $this->addSnapshot($low, RankedQueue::Solo, 'SILVER', 'II', 10);
        $this->addSnapshot($high, RankedQueue::Solo, 'GOLD', 'I', 40, wins: 30, losses: 10);
        $this->addSnapshot($low, RankedQueue::Flex, 'DIAMOND', 'IV', 1);

        $solo = $this->command('leaderboard')['embeds'][0];

        $this->assertSame('🏆 Leaderboard Solo/Duo', $solo['title']);
        $this->assertStringContainsString('`1.` **\*Boss\*** · Gold I · 40 LP · 75.0% (40 game)', $solo['description']);
        $this->assertStringContainsString('`2.` **Low** · Silver II · 10 LP', $solo['description']);
        $this->assertStringContainsString('Diamond IV', $this->command('leaderboard', ['antrian' => 'flex'])['embeds'][0]['description']);
    }

    public function test_rank_accepts_a_suggested_id_or_a_typed_name(): void
    {
        $player = $this->makePlayer('Alpha', ['display_name' => 'Ayam', 'goal_tier' => 'PLATINUM', 'goal_division' => 'IV']);
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'I', 50, wins: 3, losses: 1);

        foreach ([(string) $player->id, 'ayam', 'aya', 'Alpha#SG2'] as $typed) {
            $embed = $this->command('rank', ['pemain' => $typed])['embeds'][0];

            $this->assertSame('Ayam', $embed['title'], $typed);
            $this->assertSame("**Gold I · 50 LP**\n3W 1L (75.0%)", $embed['fields'][0]['value']);
            $this->assertSame('Belum ada rank', $embed['fields'][1]['value']);
            $this->assertStringContainsString('Platinum IV', $embed['fields'][2]['value']);
        }

        $unknown = $this->command('rank', ['pemain' => 'siapa']);
        $this->assertStringContainsString('tidak ditemukan', $unknown['content']);
        $this->assertSame(64, $unknown['flags']);
    }

    public function test_the_leaderboard_jokes_about_the_leader_and_the_worst_week(): void
    {
        config([
            'quips.leaderboard_top' => ['atas {name} {rank}'],
            'quips.leaderboard_bottom' => ['bawah {name} {rank}'],
            'quips.leaderboard_drop' => ['turun {name} {lp}'],
        ]);
        [$top, $bottom] = [$this->makePlayer('Top'), $this->makePlayer('Bottom')];
        $this->addSnapshot($top, RankedQueue::Solo, 'GOLD', 'I', 80, capturedAt: now()->subDays(10));
        $this->addSnapshot($bottom, RankedQueue::Solo, 'SILVER', 'IV', 5);

        $quiet = $this->command('leaderboard')['embeds'][0]['description'];
        $this->assertStringContainsString('💬 *atas Top Gold I*', $quiet);
        $this->assertStringContainsString('💬 *bawah Bottom Silver IV*', $quiet);

        $this->addSnapshot($top, RankedQueue::Solo, 'GOLD', 'I', 30);   // 50 LP lost this week

        $this->assertStringContainsString('💬 *turun Top 50*', $this->command('leaderboard')['embeds'][0]['description']);
    }

    public function test_cek_points_out_what_got_worse(): void
    {
        config(['quips.cek_kda_down' => ['kda {name} {before} {now} {percent}'], 'quips.cek_winrate_down' => ['wr {now} {before}'], 'quips.cek_loss_streak' => ['streak {streak}']]);
        $player = $this->makePlayer('Alpha');
        // 20 older games: won, 10/2/10. The last 10: lost, 2/5/3.
        foreach (range(30, 11) as $i) {
            $this->addGame($player, ['win' => true, 'kills' => 10, 'deaths' => 2, 'assists' => 10], startedAt: now()->subHours($i));
        }
        foreach (range(10, 1) as $i) {
            $this->addGame($player, ['win' => false, 'kills' => 2, 'deaths' => 5, 'assists' => 3], startedAt: now()->subHours($i));
        }

        $embed = $this->command('cek', ['pemain' => 'Alpha'])['embeds'][0];

        $this->assertSame('🔎 Cek Alpha', $embed['title']);
        $this->assertSame("💬 *streak 10*\n💬 *kda Alpha 10.00 1.00 90*", $embed['description']);   // at most two jokes
        $this->assertSame(0xEF4444, $embed['color']);
        $fields = array_column($embed['fields'], 'value', 'name');
        $this->assertSame("**1.00** ▼ 90%\nsebelumnya 10.00", $fields['KDA']);
        $this->assertSame("**0%** ▼ 100 poin\nsebelumnya 100%", $fields['Winrate']);
        $this->assertSame('10 kalah beruntun', $fields['Streak']);
    }

    public function test_cek_praises_progress_and_handles_new_players_and_lp(): void
    {
        config(['quips.cek_up' => ['naik {stat} {percent}'], 'quips.cek_lp_down' => ['lp {lp}'], 'quips.cek_new' => ['baru {name}']]);
        $better = $this->makePlayer('Better');
        foreach (range(15, 1) as $i) {
            $this->addGame($better, ['win' => $i % 2 === 0, 'kills' => $i > 10 ? 2 : 6, 'deaths' => 4, 'assists' => 2], startedAt: now()->subHours($i));
        }

        $embed = $this->command('cek', ['pemain' => 'Better'])['embeds'][0];
        $this->assertSame('💬 *naik KDA 100*', $embed['description']);
        $this->assertSame(0x22C55E, $embed['color']);

        $new = $this->makePlayer('Newbie');
        $this->assertSame('💬 *baru Newbie*', $this->command('cek', ['pemain' => 'Newbie'])['embeds'][0]['description']);

        // Losing LP this week is worth a joke even without enough games for a trend.
        $this->addSnapshot($new, RankedQueue::Solo, 'GOLD', 'II', 60, capturedAt: now()->subDays(9));
        $this->addSnapshot($new, RankedQueue::Solo, 'GOLD', 'II', 10);
        $this->assertSame('💬 *lp 50*', $this->command('cek', ['pemain' => 'Newbie'])['embeds'][0]['description']);
    }

    public function test_every_shipped_command_joke_only_uses_values_that_are_given(): void
    {
        $known = [
            'leaderboard_top' => ['name', 'rank'], 'leaderboard_bottom' => ['name', 'rank'], 'leaderboard_drop' => ['name', 'lp'],
            'cek_kda_down' => ['name', 'now', 'before', 'percent'], 'cek_cs_down' => ['name', 'now', 'before', 'percent'],
            'cek_damage_down' => ['name', 'now', 'before', 'percent'], 'cek_vision_down' => ['name', 'now', 'before', 'percent'],
            'cek_winrate_down' => ['name', 'now', 'before', 'percent'], 'cek_lp_down' => ['name', 'lp'], 'cek_lp_up' => ['name', 'lp'],
            'cek_loss_streak' => ['name', 'streak'], 'cek_win_streak' => ['name', 'streak'], 'cek_up' => ['name', 'stat', 'percent'],
            'cek_stable' => ['name'], 'cek_new' => ['name'],
        ];

        foreach ($known as $category => $values) {
            $this->assertNotEmpty(config("quips.{$category}"), $category);

            foreach (config("quips.{$category}") as $line) {
                preg_match_all('/\{(\w+)\}/', $line, $matches);
                $this->assertSame([], array_diff($matches[1], $values), "{$category}: {$line}");
            }
        }
    }

    public function test_last_shows_the_newest_real_match(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->assertStringContainsString('Belum ada match', $this->command('last', ['pemain' => 'Alpha'])['content']);

        $this->addGame($player, ['champion_name' => 'Garen', 'win' => false], startedAt: now()->subDays(2));
        $this->addGame($player, ['champion_name' => 'Ahri', 'kills' => 8, 'deaths' => 2, 'assists' => 10], startedAt: now()->subHours(3));
        $this->addGame($player, ['champion_name' => 'Zed'], duration: 200, startedAt: now()->subHour());   // remake

        $embed = $this->command('last', ['pemain' => 'Alpha'])['embeds'][0];

        $this->assertSame('✅ Win · Ahri (Mid)', $embed['title']);
        $this->assertStringContainsString('**8/2/10** · 9.00 KDA', $embed['description']);
        $this->assertStringContainsString('**MVP**', $embed['description']);
    }

    public function test_live_lists_friends_per_running_game(): void
    {
        $this->assertStringContainsString('Tidak ada yang sedang main', $this->command('live')['embeds'][0]['description']);

        foreach (['Alpha', 'Beta'] as $name) {
            LiveGame::create(['player_id' => $this->makePlayer($name)->id, 'game_id' => 7, 'queue_id' => 440, 'champion_id' => 103, 'started_at' => now()->subMinutes(5), 'last_seen_at' => now()]);
        }
        LiveGame::create(['player_id' => $this->makePlayer('Stale')->id, 'game_id' => 8, 'queue_id' => 420, 'champion_id' => 103, 'started_at' => now()->subHours(2), 'last_seen_at' => now()->subHour()]);

        $description = $this->command('live')['embeds'][0]['description'];

        $this->assertStringContainsString('**Alpha** (Ahri), **Beta** (Ahri)', $description);
        $this->assertStringContainsString('Flex · mulai <t:', $description);
        $this->assertStringNotContainsString('Stale', $description);
    }

    public function test_duo_shows_the_record_together_and_against_each_other(): void
    {
        [$a, $b] = [$this->makePlayer('Alpha'), $this->makePlayer('Beta')];
        $this->addTeamGame([$a, $b], [], blueWins: true);
        $this->addTeamGame([$a, $b], [], blueWins: false);
        $this->addTeamGame([$a], [$b], blueWins: true);

        $fields = $this->command('duo', ['pemain1' => 'Beta', 'pemain2' => 'Alpha'])['embeds'][0]['fields'];

        $this->assertSame('2 game · 1W 1L (50.0%)', $fields[0]['value']);
        $this->assertSame('Saling melawan (dilihat dari Alpha)', $fields[1]['name']);
        $this->assertSame('1 game · 1W 0L (100.0%)', $fields[1]['value']);
        $this->assertStringContainsString('berbeda', $this->command('duo', ['pemain1' => 'Alpha', 'pemain2' => 'Alpha'])['content']);
    }

    public function test_climber_uses_the_chosen_period(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'IV', 0, capturedAt: now()->subDays(20));
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'IV', 30, capturedAt: now()->subDays(10));
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'IV', 50, capturedAt: now()->subHour());

        $this->assertStringContainsString('+20 LP', $this->command('climber')['embeds'][0]['description']);
        $this->assertStringContainsString('+50 LP', $this->command('climber', ['periode' => 'month'])['embeds'][0]['description']);
        $this->assertStringContainsString('Belum ada yang naik', $this->command('climber', ['antrian' => 'flex'])['embeds'][0]['description']);
    }

    public function test_names_are_suggested_while_typing_and_hidden_players_are_not(): void
    {
        $this->makePlayer('Alpha', ['display_name' => 'Ayam']);
        $this->makePlayer('Beta');
        $this->makePlayer('Ayunda', ['is_active' => false]);

        $response = $this->interact(['type' => 4, 'data' => ['name' => 'rank', 'options' => [['name' => 'pemain', 'value' => 'ay', 'focused' => true]]]])->assertOk();

        $this->assertSame(8, $response->json('type'));
        $this->assertSame(['Ayam'], array_column($response->json('data.choices'), 'name'));
    }

    public function test_other_discord_servers_get_no_data(): void
    {
        config(['services.discord.guild_id' => '111']);
        $this->makePlayer('Alpha');

        $reply = $this->command('leaderboard', extra: ['guild_id' => '222']);
        $this->assertStringContainsString('hanya untuk server grup', $reply['content']);

        $this->assertArrayHasKey('embeds', $this->command('leaderboard', extra: ['guild_id' => '111']));
    }

    public function test_registering_sends_every_command_to_the_server_with_the_token(): void
    {
        Http::fake(['discord.com/*' => Http::response([], 200)]);
        config(['services.discord.application_id' => '123', 'services.discord.bot_token' => 'test-token', 'services.discord.guild_id' => '456']);

        $this->artisan('discord:register-commands')->expectsOutputToContain('/leaderboard')->assertSuccessful();

        Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
            && $request->url() === 'https://discord.com/api/v10/applications/123/guilds/456/commands'
            && $request->hasHeader('Authorization', 'Bot test-token')
            && array_column($request->data(), 'name') === array_column(app(SlashCommands::class)->definitions(), 'name'));
    }

    public function test_registering_needs_the_settings_and_never_prints_the_token(): void
    {
        config(['services.discord.application_id' => null, 'services.discord.bot_token' => null]);
        $this->artisan('discord:register-commands')->assertFailed();

        Http::fake(['discord.com/*' => Http::response(['message' => '401: Unauthorized'], 401)]);
        config(['services.discord.application_id' => '123', 'services.discord.bot_token' => 'very-secret-token']);

        $this->artisan('discord:register-commands')
            ->expectsOutputToContain('HTTP 401')
            ->doesntExpectOutputToContain('very-secret-token')
            ->assertFailed();
    }
}
