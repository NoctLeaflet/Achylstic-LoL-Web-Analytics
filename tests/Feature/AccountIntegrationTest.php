<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\GuessPlay;
use App\Models\Member;
use App\Models\Player;
use App\Models\RegionHolding;
use App\Services\Fun\DailyGuess;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class AccountIntegrationTest extends TestCase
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

    private function member(string $name, ?Player $linked = null): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $linked?->id])->save();
        app(Wallet::class)->ensureStart($member);

        return $member->fresh();
    }

    public function test_a_linked_member_plays_as_their_player_without_picking_a_name(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $beta = $this->makePlayer('Beta');
        $member = $this->member('dewi', $alpha);

        $this->actingAs($member, 'member')->get('/seru/tebak')->assertOk()->assertSee('lewat akun')->assertSee('otomatis')->assertDontSee('Pilih namamu');
        $this->actingAs($member, 'member')->get('/seru/kuis')->assertOk()->assertSee('lewat akun');

        // The account wins over a cookie that names somebody else.
        $response = $this->actingAs($member, 'member')->withCookie('seru_player', (string) $beta->id)->get('/seru/tebak')->assertOk();
        $this->assertSame($alpha->id, $response->viewData('player')->id);
        $this->assertTrue($response->viewData('viaAccount'));
    }

    public function test_guests_and_unlinked_members_still_pick_a_name(): void
    {
        $this->makePlayer('Alpha');

        $this->get('/seru/tebak')->assertOk()->assertSee('Pilih namamu')->assertSee('Masuk');
        $this->actingAs($this->member('tamu'), 'member')->get('/seru/kuis')->assertOk()->assertSee('Pilih namamu');
    }

    public function test_an_inactive_linked_player_falls_back_to_the_picker(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $member = $this->member('dewi', $alpha);
        $alpha->forceFill(['is_active' => false])->save();

        $response = $this->actingAs($member->fresh(), 'member')->get('/seru/tebak')->assertOk();
        $this->assertFalse($response->viewData('viaAccount'));
    }

    public function test_the_dashboard_shows_play_bets_regions_and_history(): void
    {
        $alpha = $this->makePlayer('Alpha');
        $friend = $this->makePlayer('Budi');
        $member = $this->member('dewi', $alpha);
        $today = app(DailyGuess::class)->today();

        GuessPlay::create(['player_id' => $alpha->id, 'play_date' => $today, 'mode' => 'skill', 'guesses' => [1], 'finished' => true, 'solved' => true, 'points' => 30]);
        Bet::create([
            'member_id' => $member->id, 'player_id' => $friend->id, 'game_id' => 1, 'match_id' => 'SG2_1', 'queue_id' => 420, 'champion_id' => 1,
            'side' => 'win', 'stake' => 300, 'matched' => 300, 'status' => Bet::SETTLED, 'outcome' => 'won', 'payout' => 600,
            'game_started_at' => now()->subHour(), 'closes_at' => now()->subHour(), 'settled_at' => now(),
        ]);
        RegionHolding::create(['region' => 'demacia', 'member_id' => $member->id, 'level' => 2, 'fortress' => 1, 'claimed_at' => now()]);

        $this->actingAs($member, 'member')->get('/akun')->assertOk()
            ->assertSee('Dewi')
            ->assertSee('bergabung')
            ->assertSee('+30 poin')
            ->assertSee('Budi menang?')
            ->assertSee('+300')
            ->assertSee('Demacia')
            // The region tile: level stars, income and what is ready to claim.
            ->assertSee('1 wilayah')
            ->assertSee('siap klaim')
            ->assertSee('/ minggu')
            ->assertSee('Koin awal');
    }

    public function test_the_dashboard_works_for_a_member_without_a_link(): void
    {
        $this->actingAs($this->member('tamu'), 'member')->get('/akun')->assertOk()->assertSee('belum ditautkan')->assertSee('Tidak ada taruhan aktif')->assertSee('Belum punya wilayah');
    }
}
