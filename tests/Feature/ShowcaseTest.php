<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\Member;
use App\Models\MemberBadge;
use App\Models\MemberCollectible;
use App\Models\RegionHolding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class ShowcaseTest extends TestCase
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

    private function member(string $name, string $status = Member::APPROVED): Member
    {
        $member = Member::create(['username' => $name, 'display_name' => ucfirst($name), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => $status])->save();

        return $member->fresh();
    }

    private function collect(Member $member, string $kind, string $ref, string $name): void
    {
        MemberCollectible::create(['member_id' => $member->id, 'kind' => $kind, 'ref' => $ref, 'name' => $name, 'obtained_at' => now()]);
    }

    public function test_guests_are_sent_to_the_member_login(): void
    {
        $this->member('budi');

        $this->get('/anggota')->assertRedirect('/masuk');
        $this->get('/anggota/budi')->assertRedirect('/masuk');
    }

    public function test_the_list_shows_approved_members_only(): void
    {
        $dewi = $this->member('dewi');
        $this->member('budi');
        $this->member('calon', Member::WAITING);

        $this->actingAs($dewi, 'member')->get('/anggota')->assertOk()
            ->assertSee('/anggota/budi')->assertSee('/anggota/dewi')->assertDontSee('/anggota/calon');
        $this->actingAs($dewi, 'member')->get('/anggota/calon')->assertNotFound();
        $this->actingAs($dewi, 'member')->get('/anggota/tidakada')->assertNotFound();
    }

    public function test_a_profile_shows_the_banner_collection_badges_regions_and_bet_record(): void
    {
        $dewi = $this->member('dewi');
        $budi = $this->member('budi');
        $this->collect($budi, MemberCollectible::BANNER, 'Ahri:1', 'Dynasty Ahri');
        $this->collect($budi, MemberCollectible::ICON, '777', 'Ikon Langka');
        $budi->forceFill(['banner_ref' => 'Ahri:1', 'coins' => 98765])->save();
        MemberBadge::create(['member_id' => $budi->id, 'badge' => array_key_first(config('badges')), 'awarded_at' => now()]);
        $region = array_key_first(config('regions.regions'));
        RegionHolding::create(['member_id' => $budi->id, 'region' => $region, 'level' => 1, 'fortress' => 0, 'bought_at' => now(), 'claimed_at' => now()]);
        $player = $this->makePlayer('Target');
        $bet = ['member_id' => $budi->id, 'player_id' => $player->id, 'side' => 'win', 'stake' => 100, 'matched' => 100, 'game_started_at' => now(), 'closes_at' => now()];
        Bet::create($bet + ['game_id' => 1, 'match_id' => 'SG2_1', 'status' => Bet::SETTLED, 'outcome' => 'won', 'payout' => 300, 'settled_at' => now()]);
        Bet::create($bet + ['game_id' => 2, 'match_id' => 'SG2_2', 'status' => Bet::SETTLED, 'outcome' => 'lost', 'payout' => 0, 'settled_at' => now()]);

        $response = $this->actingAs($dewi, 'member')->get('/anggota/budi')->assertOk()
            ->assertSee('Dynasty Ahri')->assertSee('Ahri_1.jpg')->assertSee('Ikon Langka')
            ->assertSee(config('regions.regions.'.$region.'.name'))->assertSee('Target menang?')
            ->assertSee('+200')->assertSee('50%')
            // Coins stay private.
            ->assertDontSee('98.765');

        $this->assertSame(1, $response->viewData('badges')['earned']);
        $this->assertSame(['won' => 1, 'lost' => 1, 'net' => 100, 'best' => 200], array_intersect_key($response->viewData('bets'), array_flip(['won', 'lost', 'net', 'best'])));
        // The starter icons everybody has are not part of the collection.
        $this->assertCount(1, $response->viewData('collection')['icons']);
    }

    public function test_looking_at_a_profile_awards_nothing(): void
    {
        config(['badges' => ['easy' => ['icon' => '🏅', 'title' => 'Mudah', 'text' => 'Punya wilayah', 'metric' => 'regions', 'target' => 1]]]);
        $dewi = $this->member('dewi');
        $budi = $this->member('budi');
        RegionHolding::create(['member_id' => $budi->id, 'region' => array_key_first(config('regions.regions')), 'level' => 1, 'fortress' => 0, 'bought_at' => now(), 'claimed_at' => now()]);

        $this->actingAs($dewi, 'member')->get('/anggota/budi')->assertOk()->assertSee('Belum diraih');

        $this->assertSame(0, MemberBadge::count());
    }

    public function test_the_ranking_links_names_to_profiles_only_for_members(): void
    {
        $dewi = $this->member('dewi');

        $this->get('/peringkat')->assertOk()->assertDontSee('/anggota/dewi');
        $this->actingAs($dewi, 'member')->get('/peringkat')->assertOk()->assertSee('/anggota/dewi');
    }
}
