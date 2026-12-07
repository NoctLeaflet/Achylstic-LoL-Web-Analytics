<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
        RateLimiter::clear('member-signup|127.0.0.1');
    }

    private function member(string $status = Member::APPROVED, string $username = 'raka_mid'): Member
    {
        $member = Member::create(['username' => $username, 'display_name' => 'Raka', 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => $status])->save();

        return $member;
    }

    private function admin(): Admin
    {
        return Admin::create(['username' => 'boss', 'password' => 'some-long-password']);
    }

    public function test_signing_up_creates_a_waiting_account_with_a_hashed_password(): void
    {
        $this->post('/daftar', [
            'username' => 'Raka_Mid', 'display_name' => 'Raka',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect(route('member.waiting'));

        $member = Member::first();
        $this->assertSame('raka_mid', $member->username);
        $this->assertSame(Member::WAITING, $member->status);
        $this->assertNotSame('secret-pass-1', $member->password);
        $this->assertGuest('member');

        $this->get(route('member.waiting'))->assertOk()->assertSee('menunggu persetujuan admin');
    }

    public function test_sign_up_rejects_bad_input(): void
    {
        $this->member(username: 'taken');

        $base = ['display_name' => 'X Y', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'];

        $this->post('/daftar', ['username' => 'taken'] + $base)->assertSessionHasErrors('username');
        $this->post('/daftar', ['username' => 'bad name!'] + $base)->assertSessionHasErrors('username');
        $this->post('/daftar', ['username' => 'okname', 'password' => 'short', 'password_confirmation' => 'short'] + $base)->assertSessionHasErrors('password');
        $this->post('/daftar', ['username' => 'okname', 'password_confirmation' => 'other-pass-123'] + $base)->assertSessionHasErrors('password');
        $this->assertSame(1, Member::count());
    }

    public function test_sign_ups_are_limited_per_ip(): void
    {
        foreach (range(1, 6) as $i) {
            $this->post('/daftar', [
                'username' => "user_$i", 'display_name' => 'Name',
                'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
            ]);
        }

        $this->assertSame(5, Member::count());
    }

    public function test_only_an_approved_member_can_log_in(): void
    {
        $member = $this->member(Member::WAITING);

        $this->post('/masuk', ['username' => 'raka_mid', 'password' => 'secret-pass-1'])
            ->assertSessionHasErrors('username');
        $this->assertGuest('member');

        foreach ([Member::REJECTED, Member::INACTIVE] as $status) {
            $member->forceFill(['status' => $status])->save();
            $this->post('/masuk', ['username' => 'raka_mid', 'password' => 'secret-pass-1'])->assertSessionHasErrors('username');
            $this->assertGuest('member');
        }

        $member->forceFill(['status' => Member::APPROVED])->save();
        $this->post('/masuk', ['username' => 'RAKA_MID', 'password' => 'secret-pass-1'])->assertRedirect(route('member.profile'));
        $this->assertAuthenticatedAs($member, 'member');
    }

    public function test_a_wrong_password_gives_the_same_message_as_an_unknown_user_and_is_throttled(): void
    {
        $this->member();

        $unknown = $this->post('/masuk', ['username' => 'nobody', 'password' => 'whatever-1'])->assertSessionHasErrors('username');
        $wrong = $this->post('/masuk', ['username' => 'raka_mid', 'password' => 'whatever-1'])->assertSessionHasErrors('username');
        $this->assertSame(
            session()->get('errors')->first('username'),
            'Username atau password salah.'
        );

        foreach (range(1, 6) as $i) {
            $this->post('/masuk', ['username' => 'raka_mid', 'password' => 'whatever-1']);
        }

        // Even the right password is refused while the throttle is active.
        $this->post('/masuk', ['username' => 'raka_mid', 'password' => 'secret-pass-1'])->assertSessionHasErrors('username');
        $this->assertGuest('member');
    }

    public function test_a_member_cannot_open_the_admin_area_and_guests_are_sent_to_the_right_login(): void
    {
        $this->actingAs($this->member(), 'member');

        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->post('/admin/anggota/1/setujui')->assertRedirect(route('admin.login'));
    }

    public function test_the_profile_needs_a_member_login(): void
    {
        $this->get('/akun')->assertRedirect(route('member.login'));
    }

    public function test_the_profile_shows_the_linked_player_or_a_hint(): void
    {
        $member = $this->member();
        $this->actingAs($member, 'member');

        $this->get('/akun')->assertOk()->assertSee('Akunmu belum ditautkan ke pemain');

        $player = $this->makePlayer('Dewi');
        $this->addGame($player);
        $member->forceFill(['player_id' => $player->id])->save();
        $member->unsetRelation('player');

        $this->get('/akun')->assertOk()->assertSee('Dewi')->assertSee('tertaut')->assertDontSee('belum ditautkan');
    }

    public function test_a_member_can_change_the_profile_name_and_password(): void
    {
        $member = $this->member();
        $this->actingAs($member, 'member');

        $this->patch('/akun/profil', ['display_name' => 'Raka Baru'])->assertRedirect(route('member.profile'));
        $this->assertSame('Raka Baru', $member->fresh()->display_name);

        $this->patch('/akun/password', ['current_password' => 'wrong-pass-1', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
            ->assertSessionHasErrors('current_password');

        $this->patch('/akun/password', ['current_password' => 'secret-pass-1', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('brand-new-pass', $member->fresh()->password));
    }

    public function test_logging_out_ends_the_member_session(): void
    {
        $this->actingAs($this->member(), 'member');

        $this->post('/keluar')->assertRedirect(route('home'));
        $this->assertGuest('member');
    }

    public function test_the_header_offers_login_and_sign_up_to_visitors_and_the_name_to_members(): void
    {
        $this->get('/leaderboard')->assertSee('Daftar')->assertSee(route('member.login'), false);

        $this->actingAs($this->member(), 'member');
        $this->get('/leaderboard')->assertSee('Raka')->assertDontSee(route('member.register'), false);
    }

    public function test_the_admin_approves_rejects_and_deactivates(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $waiting = $this->member(Member::WAITING);

        // The page opens on the active members; the tabs go Aktif, Menunggu, Nonaktif.
        $this->get('/admin/anggota')->assertOk()->assertSee('Anggota aktif')->assertDontSee('/setujui', false)
            ->assertSeeInOrder(['Aktif (0)', 'Menunggu (1)', 'Nonaktif (0)']);
        $this->get('/admin/anggota?tab=menunggu')->assertOk()->assertSee('Menunggu (1)')->assertSee('Setujui');
        // The control-room banner with the health cards is on the Member and Bank pages too.
        $this->get('/admin/anggota')->assertSee('Ruang kendali')->assertSee('Penjadwal');
        $this->get('/admin/bank')->assertOk()->assertSee('Ruang kendali')->assertSee('Penjadwal');

        $this->post("/admin/anggota/{$waiting->id}/setujui")->assertRedirect();
        $this->assertSame(Member::APPROVED, $waiting->fresh()->status);
        $this->assertNotNull($waiting->fresh()->approved_at);

        $this->post("/admin/anggota/{$waiting->id}/nonaktifkan");
        $this->assertSame(Member::INACTIVE, $waiting->fresh()->status);

        $this->post("/admin/anggota/{$waiting->id}/aktifkan");
        $this->assertSame(Member::APPROVED, $waiting->fresh()->status);

        $this->post("/admin/anggota/{$waiting->id}/tolak");
        $this->assertSame(Member::REJECTED, $waiting->fresh()->status);
    }

    public function test_a_rejected_account_can_be_deleted_but_no_other_status(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $rejected = $this->member(Member::REJECTED, 'nope');
        $inactive = $this->member(Member::INACTIVE, 'sleepy');

        $this->get('/admin/anggota?tab=nonaktif')->assertOk()->assertSee('Hapus')->assertSee('Aktifkan lagi');

        $this->delete("/admin/anggota/{$inactive->id}")->assertRedirect();
        $this->assertNotNull(Member::find($inactive->id));

        $this->delete("/admin/anggota/{$rejected->id}")->assertRedirect();
        $this->assertNull(Member::find($rejected->id));
    }

    public function test_a_player_belongs_to_one_account_only(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $first = $this->member();
        $second = $this->member(username: 'second');
        $player = $this->makePlayer('Dewi');

        $this->patch("/admin/anggota/{$first->id}/tautan", ['player_id' => $player->id])->assertSessionHasNoErrors();
        $this->assertSame($player->id, $first->fresh()->player_id);

        $this->patch("/admin/anggota/{$second->id}/tautan", ['player_id' => $player->id])->assertSessionHasErrors('player_id');
        $this->assertNull($second->fresh()->player_id);

        // The linked player is no longer offered to other accounts.
        $this->get('/admin/anggota?tab=aktif')->assertOk()->assertSee('tertaut ke');

        // Unlinking frees the player again.
        $this->patch("/admin/anggota/{$first->id}/tautan", ['player_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($first->fresh()->player_id);
        $this->patch("/admin/anggota/{$second->id}/tautan", ['player_id' => $player->id])->assertSessionHasNoErrors();
    }

    public function test_resetting_a_password_shows_the_new_one_once_and_the_old_stops_working(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $member = $this->member();

        $response = $this->post("/admin/anggota/{$member->id}/reset-password")->assertRedirect();
        $new = session('new_password');

        $this->assertNotEmpty($new);
        $this->assertTrue(\Hash::check($new, $member->fresh()->password));
        $this->assertFalse(\Hash::check('secret-pass-1', $member->fresh()->password));

        $this->get('/admin/anggota?tab=aktif')->assertSee($new);
        $this->get('/admin/anggota?tab=aktif')->assertDontSee($new);
    }
}
