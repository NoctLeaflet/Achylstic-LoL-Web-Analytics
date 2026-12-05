<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use App\Models\Admin;
use App\Models\RankSnapshot;
use App\Services\Riot\DataDragonService;
use App\Services\Sync\SchedulerHeartbeat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');

        $this->actingAs(Admin::create(['username' => 'boss', 'password' => 'throwaway-pass-123']), 'admin');
    }

    public function test_the_banner_shows_the_health_of_the_background_work(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Ruang kendali')
            ->assertSeeInOrder(['Penjadwal', 'Berhenti', 'API key Riot', 'Aman', 'Sinkron manual', 'Belum ada', 'Backup database'])
            ->assertSee('Salin');
    }

    public function test_a_running_scheduler_removes_the_warning(): void
    {
        Cache::put(SchedulerHeartbeat::KEY, now()->toIso8601String(), now()->addDay());

        $this->get('/admin')
            ->assertSee('tugas otomatis aktif')
            ->assertDontSee('Penjadwal (scheduler) tidak berjalan.');
    }

    public function test_a_player_card_shows_the_solo_rank_and_the_most_played_champion(): void
    {
        $player = $this->makePlayer('Alpha');
        $this->rank($player->id, RankedQueue::Flex, 'IRON', 'IV', 5);
        $this->rank($player->id, RankedQueue::Solo, 'GOLD', 'II', 54);
        $game = $this->addGame($player)->participants()->firstOrFail();

        $splash = app(DataDragonService::class)->championSplash($game->champion_name, $game->champion_id);

        $this->get('/admin')
            ->assertSee('Gold II · 54 LP')
            ->assertDontSee('Iron IV · 5 LP')
            ->assertSee($splash, false);
    }

    public function test_a_player_card_falls_back_to_flex_and_then_to_unranked(): void
    {
        $flex = $this->makePlayer('Flexer');
        $this->rank($flex->id, RankedQueue::Flex, 'SILVER', 'I', 12);
        $this->makePlayer('Newcomer');

        $this->get('/admin')->assertSeeInOrder(['Flexer', 'Silver I · 12 LP · Flex', 'Newcomer', 'Unranked']);
    }

    private function rank(int $playerId, RankedQueue $queue, string $tier, string $division, int $lp): void
    {
        RankSnapshot::create([
            'player_id' => $playerId,
            'queue_type' => $queue->value,
            'tier' => $tier,
            'rank' => $division,
            'league_points' => $lp,
            'wins' => 10,
            'losses' => 8,
            'captured_at' => now(),
        ]);
    }
}
