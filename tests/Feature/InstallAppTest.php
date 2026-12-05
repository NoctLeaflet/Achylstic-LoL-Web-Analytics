<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class InstallAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
    }

    public function test_pages_link_the_manifest_and_offer_the_install_button(): void
    {
        $this->get('/leaderboard')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('Pasang di HP')
            ->assertSee('Tambah ke Layar Utama');
    }

    public function test_the_manifest_points_to_icons_and_pages_that_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['Achylstic', '/leaderboard', 'standalone'], [$manifest['short_name'], $manifest['start_url'], $manifest['display']]);

        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}", $icon['src']);
        }

        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
        $this->assertSame(['Leaderboard', 'Live', 'Matches', 'Tantangan'], array_column($manifest['shortcuts'], 'name'));

        foreach ($manifest['shortcuts'] as $shortcut) {
            $this->get($shortcut['url'])->assertOk();
        }
    }

    public function test_only_the_offline_page_is_kept_on_the_phone(): void
    {
        $worker = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("const FILES = [OFFLINE, '/icon-192.png'];", $worker);
        $this->assertStringNotContainsString('cache.put', $worker);
        $this->assertStringContainsString('Tidak ada koneksi', file_get_contents(public_path('offline.html')));
    }
}
