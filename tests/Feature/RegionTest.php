<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Player;
use App\Models\RegionDuel;
use App\Models\RegionHolding;
use App\Services\Regions\Duels;
use App\Services\Regions\Regions;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class RegionTest extends TestCase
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

    private function member(string $name, ?Player $linked = null, int $coins = 100000): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED, 'player_id' => $linked?->id])->save();
        app(Wallet::class)->ensureStart($member);
        $member->forceFill(['coins' => $coins])->save();

        return $member;
    }

    private function owner(string $key = 'demacia'): array
    {
        $player = $this->makePlayer('Owner');
        $member = $this->member('owner', $player);
        app(Regions::class)->buy($member, $key);

        return [$member->fresh(), $player];
    }

    private function games(Player $player, int $count, bool $win): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->addGame($player, ['win' => $win], 1800, 420, now()->addHours($i + 1));
        }
    }

    public function test_the_next_region_costs_more_for_every_region_owned(): void
    {
        $member = $this->member('raka', $this->makePlayer('Raka'));
        $regions = app(Regions::class);
        $first = $regions->price('demacia', $member);

        $regions->buy($member, 'demacia');

        $this->assertSame((int) (round(config('regions.regions.noxus.price') * 1.25 / 10) * 10), $regions->price('noxus', $member));
        $this->assertSame($first, (int) config('regions.regions.demacia.price'));
        $this->assertSame($member->fresh()->coins, 100000 - $first);
    }

    public function test_a_region_has_one_owner_and_needs_a_linked_player(): void
    {
        $this->owner();
        $other = $this->member('dewi', $this->makePlayer('Dewi'));
        $unlinked = $this->member('tamu');

        $this->actingAs($other, 'member')->post('/wilayah/demacia/beli')->assertSessionHasErrors('region');
        $this->actingAs($unlinked, 'member')->post('/wilayah/noxus/beli')->assertSessionHasErrors('region');
        $this->assertSame(1, RegionHolding::count());
    }

    public function test_buying_with_too_little_coins_fails(): void
    {
        $member = $this->member('miskin', $this->makePlayer('Miskin'), 10);

        $this->actingAs($member, 'member')->post('/wilayah/demacia/beli')->assertSessionHasErrors('region');
        $this->assertSame(0, RegionHolding::count());
        $this->assertSame(10, $member->fresh()->coins);
    }

    public function test_upgrade_and_fortress_cost_coins_and_stop_at_the_maximum(): void
    {
        [$member] = $this->owner();
        $regions = app(Regions::class);

        $regions->upgrade($member, 'demacia');
        $regions->fortress($member, 'demacia');

        $holding = RegionHolding::first();
        $this->assertSame(2, $holding->level);
        $this->assertSame(1, $holding->fortress);

        for ($i = 0; $i < 10; $i++) {
            try {
                $regions->upgrade($member->fresh(), 'demacia');
            } catch (ValidationException) {
            }
        }

        $this->assertSame(5, $holding->fresh()->level);
        $this->assertSame(2, $regions->fortressPoints(1));
    }

    public function test_income_accrues_per_week_is_capped_and_can_be_claimed(): void
    {
        [$member] = $this->owner();
        $regions = app(Regions::class);
        $weekly = $regions->weeklyIncome('demacia', 1);
        $before = $member->fresh()->coins;

        $this->travel(7)->days();
        $this->assertSame($weekly, $regions->accrued(RegionHolding::first()));

        $this->travel(60)->days();
        $this->assertSame((int) floor($weekly * 14 / 7), $regions->accrued(RegionHolding::first()));

        $this->actingAs($member, 'member')->post('/wilayah/klaim')->assertSessionHas('status');
        $this->assertSame($before + $weekly * 2, $member->fresh()->coins);
        $this->assertSame(0, $regions->accrued(RegionHolding::first()->fresh()));
    }

    public function test_attacking_holds_fee_and_deposit_and_follows_the_rules(): void
    {
        [, $ownerPlayer] = $this->owner();
        $challenger = $this->member('dewi', $this->makePlayer('Dewi'));
        $cost = app(Regions::class)->duelCost('demacia');

        $this->actingAs($challenger, 'member')->post('/wilayah/demacia/serang')->assertRedirect(route('regions.duel', 'demacia'));

        $this->assertSame(100000 - $cost['fee'] - $cost['deposit'], $challenger->fresh()->coins);
        $this->assertSame(1, RegionDuel::where('status', 'active')->count());

        // The region is busy, and the challenger has used the week's attack.
        $this->actingAs($challenger->fresh(), 'member')->post('/wilayah/demacia/serang')->assertSessionHasErrors('region');
        $other = $this->member('joko', $this->makePlayer('Joko'));
        $this->actingAs($other, 'member')->post('/wilayah/demacia/serang')->assertSessionHasErrors('region');
        $this->assertSame($ownerPlayer->id, RegionDuel::first()->owner_player_id);
    }

    public function test_you_cannot_attack_your_own_or_an_empty_region_or_without_a_link(): void
    {
        [$owner] = $this->owner();
        $unlinked = $this->member('tamu');

        $this->actingAs($owner, 'member')->post('/wilayah/demacia/serang')->assertSessionHasErrors('region');
        $this->actingAs($this->member('dewi', $this->makePlayer('Dewi')), 'member')->post('/wilayah/noxus/serang')->assertSessionHasErrors('region');
        $this->actingAs($unlinked, 'member')->post('/wilayah/demacia/serang')->assertSessionHasErrors('region');
        $this->assertSame(0, RegionDuel::count());
    }

    public function test_challenger_with_a_higher_score_takes_the_region(): void
    {
        [$owner, $ownerPlayer] = $this->owner();
        $challengerPlayer = $this->makePlayer('Dewi');
        $challenger = $this->member('dewi', $challengerPlayer);
        $cost = app(Regions::class)->duelCost('demacia');
        $ownerBefore = $owner->fresh()->coins;

        $duel = app(Duels::class)->start($challenger, 'demacia');
        $this->travel(1)->minutes();
        $this->games($challengerPlayer, 5, true);
        $this->games($ownerPlayer, 5, false);
        $this->travel(8)->days();

        $this->assertSame(1, app(Duels::class)->settleDue());

        $duel->refresh();
        $this->assertSame('challenger', $duel->winner);
        $this->assertSame($challenger->id, RegionHolding::first()->member_id);
        $this->assertSame(0, RegionHolding::first()->fortress);
        // The old owner gets the deposit as compensation plus the income earned so far (about 8 days).
        $gain = $owner->fresh()->coins - $ownerBefore - $cost['deposit'];
        $weekly = app(Regions::class)->weeklyIncome('demacia', 1);
        $this->assertEqualsWithDelta($weekly * 8 / 7, $gain, $weekly / 100);
        // Settling twice changes nothing.
        $this->assertSame(0, app(Duels::class)->settleDue());
    }

    public function test_the_owner_wins_on_a_tie_or_when_the_challenger_has_too_few_games(): void
    {
        [$owner, $ownerPlayer] = $this->owner();
        $challengerPlayer = $this->makePlayer('Dewi');
        $challenger = $this->member('dewi', $challengerPlayer);
        $cost = app(Regions::class)->duelCost('demacia');
        $ownerBefore = $owner->fresh()->coins;

        $duel = app(Duels::class)->start($challenger, 'demacia');
        $this->travel(1)->minutes();
        // The challenger plays better but only 4 games: not enough.
        $this->games($challengerPlayer, 4, true);
        $this->games($ownerPlayer, 5, false);
        $this->travel(8)->days();
        app(Duels::class)->settleDue();

        $this->assertSame('owner', $duel->fresh()->winner);
        $this->assertSame($owner->id, RegionHolding::first()->member_id);
        $this->assertTrue(RegionHolding::first()->shielded());
        $this->assertSame(100000 - $cost['fee'], $challenger->fresh()->coins);
        $this->assertSame($ownerBefore + intdiv($cost['fee'], 2), $owner->fresh()->coins);
    }

    public function test_a_shielded_region_cannot_be_attacked(): void
    {
        [, $ownerPlayer] = $this->owner();
        RegionHolding::first()->forceFill(['shield_until' => now()->addDays(2)])->save();
        $challenger = $this->member('dewi', $this->makePlayer('Dewi'));

        $this->actingAs($challenger, 'member')->post('/wilayah/demacia/serang')->assertSessionHasErrors('region');
        $this->assertSame(0, RegionDuel::count());
    }

    public function test_the_fortress_adds_points_to_the_owner_score(): void
    {
        [$owner, $ownerPlayer] = $this->owner();
        app(Regions::class)->fortress($owner, 'demacia');
        $challenger = $this->member('dewi', $this->makePlayer('Dewi'));

        $duel = app(Duels::class)->start($challenger, 'demacia');
        $this->games($ownerPlayer, 5, true);
        $standing = app(Duels::class)->standing($duel);

        $this->assertSame(2, $standing['owner']['defense']);
        $this->assertEqualsWithDelta($standing['owner']['score'] + 2, $standing['owner']['total'], 0.001);
    }

    public function test_pages_render_for_guests_and_members_and_actions_need_a_login(): void
    {
        [, $ownerPlayer] = $this->owner();
        $challenger = $this->member('dewi', $this->makePlayer('Dewi'));

        $this->get('/wilayah')->assertOk()->assertSee('Wilayah Runeterra')->assertSee('Masuk untuk membeli');
        $this->actingAs($challenger, 'member')->get('/wilayah')->assertOk()->assertSee('Serang');

        app(Duels::class)->start($challenger, 'demacia');
        $this->get('/wilayah/demacia/duel')->assertOk()->assertSee('Duel Performa');
        $this->get('/wilayah/tidak-ada/duel')->assertNotFound();

        auth('member')->logout();
        $this->post('/wilayah/noxus/beli')->assertRedirect(route('member.login'));
        $this->post('/wilayah/klaim')->assertRedirect(route('member.login'));
    }
}
