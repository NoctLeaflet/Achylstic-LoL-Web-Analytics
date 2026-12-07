<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberCollectible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MemberAvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        Http::fake(['*' => Http::response([], 500)]);
    }

    private function member(): Member
    {
        $member = Member::create(['username' => 'dewi', 'display_name' => 'Dewi', 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED])->save();

        return $member->fresh();
    }

    private function own(Member $member, string $kind, string $ref): void
    {
        MemberCollectible::create(['member_id' => $member->id, 'kind' => $kind, 'ref' => $ref, 'name' => $ref, 'obtained_at' => now()]);
    }

    private function save(Member $member, string $type, ?string $ref)
    {
        return $this->actingAs($member, 'member')->from('/akun')->patch('/akun/ikon', ['type' => $type, 'ref' => $ref]);
    }

    public function test_a_member_can_choose_an_icon_they_own_and_it_shows_on_the_profile(): void
    {
        $member = $this->member();
        $this->own($member, 'icon', '4568');

        $this->save($member, 'icon', '4568')->assertRedirect('/akun')->assertSessionHas('status');

        $this->assertSame('4568', $member->fresh()->avatar_ref);
        $this->actingAs($member->fresh(), 'member')->get('/akun')->assertOk()->assertSee('/img/profileicon/4568.png', false);
    }

    public function test_starter_icons_are_free_but_other_icons_must_be_owned(): void
    {
        $member = $this->member();

        $this->save($member, 'icon', '3')->assertSessionHas('status');
        $this->assertSame('3', $member->fresh()->avatar_ref);

        $this->save($member->fresh(), 'icon', '4568')->assertSessionHasErrors('avatar');
        $this->assertSame('3', $member->fresh()->avatar_ref);
    }

    public function test_champion_tiles_and_junk_are_refused(): void
    {
        $member = $this->member();

        foreach ([['champion', 'Ahri:3'], ['icon', 'abc'], ['icon', '../x'], ['other', '1']] as [$type, $ref]) {
            $this->save($member, $type, $ref)->assertRedirect('/akun');
            $this->assertNull($member->fresh()->avatar_type, "$type $ref");
        }
    }

    public function test_none_goes_back_to_the_letter(): void
    {
        $member = $this->member();
        $this->save($member, 'icon', '2');

        $this->save($member->fresh(), 'none', null)->assertSessionHas('status');

        $this->assertNull($member->fresh()->avatar_type);
        $this->assertNull($member->fresh()->avatar_ref);
    }

    public function test_a_banner_must_be_owned_and_can_be_cleared(): void
    {
        $member = $this->member();

        $this->actingAs($member, 'member')->from('/akun')->patch('/akun/banner', ['ref' => 'Ahri:3'])->assertSessionHasErrors('banner');
        $this->assertNull($member->fresh()->banner_ref);

        $this->own($member, 'banner', 'Ahri:3');
        $this->actingAs($member, 'member')->from('/akun')->patch('/akun/banner', ['ref' => 'Ahri:3'])->assertSessionHas('status');
        $this->assertSame('Ahri:3', $member->fresh()->banner_ref);
        $this->actingAs($member->fresh(), 'member')->get('/akun')->assertOk()->assertSee('Ahri_3.jpg', false);

        $this->actingAs($member->fresh(), 'member')->from('/akun')->patch('/akun/banner', ['ref' => ''])->assertSessionHas('status');
        $this->assertNull($member->fresh()->banner_ref);
    }

    public function test_choosing_needs_a_member_login(): void
    {
        $this->patch('/akun/ikon', ['type' => 'none'])->assertRedirect(route('member.login'));
        $this->patch('/akun/banner', ['ref' => ''])->assertRedirect(route('member.login'));
    }

    public function test_the_profile_has_the_gear_the_picker_and_the_shop_has_a_way_back(): void
    {
        $member = $this->member();

        $this->actingAs($member, 'member')->get('/akun')->assertOk()
            ->assertSee('Pengaturan akun')->assertSee('Ganti ikon profil')->assertSee('Ganti banner')->assertSee('Peta wilayah');

        $this->actingAs($member, 'member')->get('/toko')->assertOk()->assertSee('Kembali ke profil');
    }
}
