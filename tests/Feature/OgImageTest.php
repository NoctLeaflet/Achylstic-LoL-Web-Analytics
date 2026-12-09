<?php

namespace Tests\Feature;

use App\Enums\RankedQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsGames;
use Tests\TestCase;

class OgImageTest extends TestCase
{
    use BuildsGames;
    use RefreshDatabase;

    private string $cacheDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        // No champion art or icons: the picture must still be drawn without them.
        Http::fake(['ddragon.leagueoflegends.com/*' => Http::response('', 404)]);
        $this->cacheDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'og-test-'.uniqid();
        config(['og.cache_path' => $this->cacheDir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->cacheDir);

        parent::tearDown();
    }

    /** The bytes of a file response. */
    private function bytes($response): string
    {
        return (string) file_get_contents($response->baseResponse->getFile()->getPathname());
    }

    private function assertPng(string $bytes): void
    {
        $size = getimagesizefromstring($bytes);

        $this->assertNotFalse($size, 'not an image');
        $this->assertSame(IMAGETYPE_PNG, $size[2]);
        $this->assertSame([1200, 630], [$size[0], $size[1]]);
    }

    public function test_a_player_gets_a_1200_by_630_picture_that_is_kept(): void
    {
        $player = $this->makePlayer('Budi');
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'II', 54, wins: 60, losses: 40);
        $this->addGame($player, ['win' => true]);

        $first = $this->get("/og/player/{$player->id}.png")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertPng($this->bytes($first));
        $this->assertFileExists($this->cacheDir.DIRECTORY_SEPARATOR."player-{$player->id}.png");

        // The second visit is served from the kept file.
        $kept = $this->cacheDir.DIRECTORY_SEPARATOR."player-{$player->id}.png";
        file_put_contents($kept, 'kept');
        $this->assertSame('kept', $this->bytes($this->get("/og/player/{$player->id}.png")->assertOk()));
    }

    public function test_a_player_without_rank_or_games_still_gets_a_picture(): void
    {
        $player = $this->makePlayer('Baru');

        $this->assertPng($this->bytes($this->get("/og/player/{$player->id}.png")->assertOk()));
    }

    public function test_a_long_name_does_not_break_the_picture(): void
    {
        $player = $this->makePlayer('Nama Yang Sangat Sangat Sangat Sangat Panjang Sekali Sampai Melewati Batas');

        $this->assertPng($this->bytes($this->get("/og/player/{$player->id}.png")->assertOk()));
    }

    public function test_a_match_with_friends_gets_a_picture(): void
    {
        $a = $this->makePlayer('Alpha');
        $b = $this->makePlayer('Beta');
        $match = $this->addTeamGame([$a, $b], [], true);

        $this->assertPng($this->bytes($this->get("/og/match/{$match->match_id}.png")->assertOk()));
    }

    public function test_a_picture_that_cannot_be_drawn_falls_back_to_the_site_picture(): void
    {
        // A match without any tracked player has nothing to show.
        $match = $this->addGame($this->makePlayer('Alpha'));
        $match->participants()->update(['player_id' => null]);

        $response = $this->get("/og/match/{$match->match_id}.png")->assertOk()->assertHeader('Cache-Control', 'max-age=300, public');

        $this->assertSame(public_path('og-image.png'), $response->baseResponse->getFile()->getPathname());
        // Nothing is kept for it, so it is tried again later.
        $this->assertFileDoesNotExist($this->cacheDir.DIRECTORY_SEPARATOR."match-{$match->id}.png");
    }

    public function test_unknown_players_and_matches_are_not_found(): void
    {
        $this->get('/og/player/999999.png')->assertNotFound();
        $this->get('/og/match/SG2_NOPE.png')->assertNotFound();
    }

    public function test_the_pages_point_link_previews_at_their_own_picture(): void
    {
        $player = $this->makePlayer('Budi');
        $this->addSnapshot($player, RankedQueue::Solo, 'GOLD', 'II', 54);
        $match = $this->addGame($player);

        $this->get("/players/{$player->id}")->assertOk()
            ->assertSee("/og/player/{$player->id}.png?v=", false)
            ->assertSee('twitter:image', false);
        $this->get("/matches/{$match->match_id}")->assertOk()->assertSee("/og/match/{$match->match_id}.png?v=", false);

        // Every other page keeps the site picture.
        $this->get('/belajar')->assertOk()->assertSee('og-image.png', false)->assertDontSee('/og/player/', false);
    }
}
