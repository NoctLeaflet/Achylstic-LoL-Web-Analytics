<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class MemberExtraAccountsTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function member(string $username): Member
    {
        $member = Member::create(['username' => $username, 'display_name' => ucfirst($username), 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED])->save();

        return $member->fresh();
    }

    private function admin(): Admin
    {
        return Admin::create(['username' => 'boss', 'password' => 'throwaway-pass-123']);
    }

    public function test_an_admin_adds_a_second_account_to_a_member(): void
    {
        $member = $this->member('dewi');
        $main = $this->makePlayer('DewiMain');
        $smurf = $this->makePlayer('DewiSmurf');
        $member->forceFill(['player_id' => $main->id])->save();

        $this->actingAs($this->admin(), 'admin')->post(route('admin.members.alts.add', $member), ['player_id' => $smurf->id])->assertSessionHasNoErrors();

        $this->assertSame($member->id, $smurf->fresh()->owner_member_id);
        $this->assertSame([$smurf->id], $member->extraPlayers()->pluck('id')->all());
    }

    public function test_a_linked_or_already_added_player_cannot_be_added_again(): void
    {
        $dewi = $this->member('dewi');
        $budi = $this->member('budi');
        $main = $this->makePlayer('Main');
        $smurf = $this->makePlayer('Smurf');
        $dewi->forceFill(['player_id' => $main->id])->save();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post(route('admin.members.alts.add', $budi), ['player_id' => $main->id])->assertSessionHasErrors('player_id');

        $this->actingAs($admin, 'admin')->post(route('admin.members.alts.add', $dewi), ['player_id' => $smurf->id]);
        $this->actingAs($admin, 'admin')->post(route('admin.members.alts.add', $budi), ['player_id' => $smurf->id])->assertSessionHasErrors('player_id');
        $this->assertSame($dewi->id, $smurf->fresh()->owner_member_id);
    }

    public function test_an_extra_account_cannot_become_a_main_link_and_can_be_removed(): void
    {
        $dewi = $this->member('dewi');
        $budi = $this->member('budi');
        $smurf = $this->makePlayer('Smurf');
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->post(route('admin.members.alts.add', $dewi), ['player_id' => $smurf->id]);

        $this->actingAs($admin, 'admin')->patch(route('admin.members.link', $budi), ['player_id' => $smurf->id])->assertSessionHasErrors('player_id');

        // Only the owner can release it.
        $this->actingAs($admin, 'admin')->delete(route('admin.members.alts.remove', [$budi, $smurf]));
        $this->assertSame($dewi->id, $smurf->fresh()->owner_member_id);

        $this->actingAs($admin, 'admin')->delete(route('admin.members.alts.remove', [$dewi, $smurf]));
        $this->assertNull($smurf->fresh()->owner_member_id);
    }

    public function test_the_admin_page_and_the_profile_list_the_extra_accounts(): void
    {
        $member = $this->member('dewi');
        $smurf = Player::create(['game_name' => 'DewiSmurf', 'tag_line' => 'SG2', 'puuid' => 'puuid-smurf', 'platform' => 'sg2', 'is_active' => true, 'owner_member_id' => $member->id]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.members', ['tab' => 'aktif']))->assertOk()->assertSee('akun tambahan')->assertSee('DewiSmurf#SG2');
        $this->actingAs($member, 'member')->get('/akun')->assertOk()->assertSee('Akun lain')->assertSee('DewiSmurf#SG2');
    }
}
