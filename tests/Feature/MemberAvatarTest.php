<?php

namespace Tests\Feature;

use App\Models\Member;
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

        $icons = [];
        foreach ([1, 22, 4568, 4569] as $id) {
            $icons[$id] = ['id' => $id, 'image' => ['full' => "{$id}.png"]];
        }

        Http::fake([
            '*/data/en_US/profileicon.json' => Http::response(['data' => $icons]),
            '*/data/en_US/champion.json' => Http::response(['data' => [
                'Ahri' => ['key' => '103', 'id' => 'Ahri', 'name' => 'Ahri', 'tags' => ['Mage'], 'info' => [], 'stats' => []],
                'Zed' => ['key' => '238', 'id' => 'Zed', 'name' => 'Zed', 'tags' => ['Assassin'], 'info' => [], 'stats' => []],
            ]]),
            '*/data/en_US/champion/Ahri.json' => Http::response(['data' => ['Ahri' => ['skins' => [
                ['num' => 0, 'name' => 'default'],
                ['num' => 3, 'name' => 'Foxfire Ahri'],
            ]]]]),
            '*' => Http::response([], 500),
        ]);
    }

    private function member(): Member
    {
        $member = Member::create(['username' => 'dewi', 'display_name' => 'Dewi', 'password' => 'secret-pass-1']);
        $member->forceFill(['status' => Member::APPROVED])->save();

        return $member->fresh();
    }

    private function save(Member $member, string $type, ?string $ref)
    {
        return $this->actingAs($member, 'member')->from('/akun')->patch('/akun/ikon', ['type' => $type, 'ref' => $ref]);
    }

    public function test_icons_are_listed_newest_first_and_can_be_searched(): void
    {
        $member = $this->member();

        $all = $this->actingAs($member, 'member')->getJson('/akun/ikon/daftar')->assertOk()->json();
        $this->assertSame(['4569', '4568', '22', '1'], array_column($all['items'], 'ref'));
        $this->assertFalse($all['more']);
        $this->assertStringContainsString('/img/profileicon/4569.png', $all['items'][0]['url']);

        $found = $this->actingAs($member, 'member')->getJson('/akun/ikon/daftar?q=456')->json();
        $this->assertSame(['4569', '4568'], array_column($found['items'], 'ref'));
    }

    public function test_champions_and_their_skins_are_listed(): void
    {
        $member = $this->member();

        $champions = $this->actingAs($member, 'member')->getJson('/akun/ikon/champion?q=ah')->json('items');
        $this->assertSame(['Ahri'], array_column($champions, 'name'));

        $skins = $this->actingAs($member, 'member')->getJson('/akun/ikon/champion/Ahri')->json('items');
        $this->assertSame(['Klasik', 'Foxfire Ahri'], array_column($skins, 'name'));
        $this->assertStringContainsString('/img/champion/tiles/Ahri_3.jpg', $skins[1]['url']);

        $this->actingAs($member, 'member')->getJson('/akun/ikon/champion/Nobody')->assertOk()->assertJson(['items' => []]);
    }

    public function test_a_member_can_choose_an_icon_and_it_shows_on_the_profile(): void
    {
        $member = $this->member();

        $this->save($member, 'icon', '4568')->assertRedirect('/akun')->assertSessionHas('status');

        $this->assertSame('4568', $member->fresh()->avatar_ref);
        $this->actingAs($member->fresh(), 'member')->get('/akun')->assertOk()->assertSee('/img/profileicon/4568.png', false);
    }

    public function test_a_member_can_choose_a_champion_skin(): void
    {
        $member = $this->member();

        $this->save($member, 'champion', 'Ahri:3')->assertSessionHas('status');

        $fresh = $member->fresh();
        $this->assertSame('champion', $fresh->avatar_type);
        $this->assertSame('Ahri:3', $fresh->avatar_ref);
        $this->actingAs($fresh, 'member')->get('/akun')->assertSee('/img/champion/tiles/Ahri_3.jpg', false);
    }

    public function test_choices_that_data_dragon_does_not_have_are_refused(): void
    {
        $member = $this->member();

        foreach ([['icon', '9999999'], ['icon', 'abc'], ['champion', 'Ahri:99'], ['champion', 'Nobody:0'], ['champion', '../x:0'], ['other', '1']] as [$type, $ref]) {
            $this->save($member, $type, $ref)->assertRedirect('/akun');
            $this->assertNull($member->fresh()->avatar_type, "$type $ref");
        }
    }

    public function test_none_goes_back_to_the_letter(): void
    {
        $member = $this->member();
        $this->save($member, 'icon', '22');

        $this->save($member->fresh(), 'none', null)->assertSessionHas('status');

        $this->assertNull($member->fresh()->avatar_type);
        $this->assertNull($member->fresh()->avatar_ref);
    }

    public function test_the_picker_needs_a_member_login(): void
    {
        $this->getJson('/akun/ikon/daftar')->assertUnauthorized();
        $this->patch('/akun/ikon', ['type' => 'none'])->assertRedirect(route('member.login'));
    }

    public function test_the_profile_has_the_gear_the_pencil_and_the_shop_has_a_way_back(): void
    {
        $member = $this->member();

        $this->actingAs($member, 'member')->get('/akun')->assertOk()
            ->assertSee('Pengaturan akun')->assertSee('Ganti ikon profil')->assertSee('Pilih ikon profil')->assertSee('Peta wilayah');

        $this->actingAs($member, 'member')->get('/toko')->assertOk()->assertSee('Kembali ke profil');
    }
}
