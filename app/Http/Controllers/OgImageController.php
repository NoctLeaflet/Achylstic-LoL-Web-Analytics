<?php

namespace App\Http\Controllers;

use App\Models\GameMatch;
use App\Models\Player;
use App\Services\Og\OgImage;
use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * The picture of a shared link to a player or a match. It is drawn at most once per hour and kept on
 * disk. When it cannot be drawn (no GD on the server, a match without friends) the usual site picture
 * is sent instead, so a link preview never ends up without an image.
 */
class OgImageController extends Controller
{
    public function player(Player $player, OgImage $og): BinaryFileResponse
    {
        return $this->serve("player-{$player->id}", fn () => $og->player($player));
    }

    public function match(GameMatch $gameMatch, OgImage $og): BinaryFileResponse
    {
        return $this->serve("match-{$gameMatch->id}", fn () => $og->match($gameMatch));
    }

    /** @param  Closure(): string  $draw  gives the PNG */
    private function serve(string $key, Closure $draw): BinaryFileResponse
    {
        $file = rtrim((string) config('og.cache_path'), '/\\').DIRECTORY_SEPARATOR.$key.'.png';
        $fresh = is_file($file) && filemtime($file) > now()->subMinutes((int) config('og.cache_minutes', 60))->getTimestamp();

        if (! $fresh) {
            try {
                File::ensureDirectoryExists(dirname($file));
                file_put_contents($file, $draw());
            } catch (Throwable $e) {
                Log::warning('Link preview picture could not be drawn', ['picture' => $key, 'reason' => $e->getMessage()]);

                // A short cache, so it is tried again soon.
                return response()->file(public_path('og-image.png'), ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=300']);
            }
        }

        return response()->file($file, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=3600']);
    }
}
