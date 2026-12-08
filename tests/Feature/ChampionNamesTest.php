<?php

namespace Tests\Feature;

use App\Models\MatchParticipant;
use App\Services\Riot\MatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class ChampionNamesTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private function fakeChampionList(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'ddragon.leagueoflegends.com/api/versions.json' => Http::response(['15.1.1']),
            'ddragon.leagueoflegends.com/cdn/15.1.1/data/en_US/champion.json' => Http::response(['data' => [
                'MonkeyKing' => ['key' => '62', 'id' => 'MonkeyKing', 'name' => 'Wukong'],
                'Khazix' => ['key' => '121', 'id' => 'Khazix', 'name' => "Kha'Zix"],
                'Ahri' => ['key' => '103', 'id' => 'Ahri', 'name' => 'Ahri'],
            ]]),
        ]);
    }

    public function test_stored_internal_names_become_the_official_ones(): void
    {
        $this->fakeChampionList();
        $player = $this->makePlayer('Alpha');
        $this->addGame($player, ['champion_id' => 62, 'champion_name' => 'MonkeyKing']);
        $this->addGame($player, ['champion_id' => 62, 'champion_name' => 'MonkeyKing']);
        $this->addGame($player, ['champion_id' => 121, 'champion_name' => 'Khazix']);
        $this->addGame($player, ['champion_id' => 103, 'champion_name' => 'Ahri']);

        $this->artisan('champions:fix-names')->expectsOutputToContain('3 baris')->assertSuccessful();

        $this->assertSame(
            ['Ahri' => 1, "Kha'Zix" => 1, 'Wukong' => 2],
            MatchParticipant::query()->pluck('champion_name')->countBy()->sortKeys()->all(),
        );

        $this->artisan('champions:fix-names')->expectsOutputToContain('0 baris')->assertSuccessful();
    }

    public function test_a_new_match_is_stored_with_the_official_name(): void
    {
        $this->fakeChampionList();

        app(MatchService::class)->store(['metadata' => ['matchId' => 'SG2_1'], 'info' => [
            'queueId' => 420, 'gameDuration' => 1800, 'gameStartTimestamp' => 1_800_000_000_000,
            'participants' => [['puuid' => 'puuid-a', 'championId' => 62, 'championName' => 'MonkeyKing']],
        ]]);

        $this->assertSame('Wukong', MatchParticipant::query()->value('champion_name'));
    }

    public function test_nothing_changes_when_data_dragon_is_unreachable(): void
    {
        Http::fake(['ddragon.leagueoflegends.com/*' => Http::response(null, 500)]);
        $this->addGame($this->makePlayer('Alpha'), ['champion_id' => 62, 'champion_name' => 'MonkeyKing']);

        $this->artisan('champions:fix-names')->assertFailed();

        $this->assertSame('MonkeyKing', MatchParticipant::query()->value('champion_name'));
    }
}
