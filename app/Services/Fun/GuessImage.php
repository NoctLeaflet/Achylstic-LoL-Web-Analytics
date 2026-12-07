<?php

namespace App\Services\Fun;

use App\Services\Riot\DataDragonService;
use GdImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The pictures of "Tebak champion". They are cut and blurred here, so the
 * browser never receives the whole picture (or a file name with the answer).
 */
final class GuessImage
{
    /** Zoom of the "splash" riddle by the number of wrong tries. */
    private const ZOOM = [20, 14, 10, 7, 5, 3];

    /** Block size of the pixels of the "skill" riddle by the number of wrong tries (1 is sharp). */
    private const PIXELS = [24, 16, 10, 6, 3, 1];

    public function __construct(private readonly DailyGuess $guess, private readonly DataDragonService $ddragon) {}

    /**
     * @return array{type: string, body: string}|null null for a mode without picture or when it cannot be made
     */
    public function render(string $mode, string $date, int $wrong): ?array
    {
        $wrong = max(0, min($wrong, DailyGuess::MAX_TRIES - 1));

        if (! in_array($mode, ['skill', 'splash'], true) || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        // The cache (a text column on the database driver) cannot hold raw image bytes, so they are kept as base64.
        $stored = Cache::remember("fun.guess-image.{$date}.{$mode}.{$wrong}", now()->addDays(2), function () use ($mode, $date, $wrong) {
            $answer = $this->guess->answer($mode, $date);

            if ($answer === null) {
                return null;
            }

            $image = $mode === 'skill' ? $this->skill($answer, $date, $wrong) : $this->splash($answer, $date, $wrong);

            return $image === null ? null : ['type' => $image['type'], 'body' => base64_encode($image['body'])];
        });

        return $stored === null ? null : ['type' => $stored['type'], 'body' => (string) base64_decode($stored['body'])];
    }

    private function skill(array $answer, string $date, int $wrong): ?array
    {
        $url = $answer['spells'][$this->guess->skillIndex($date)]['icon'] ?? null;
        $source = $url ? $this->download($url) : null;

        if ($source === null) {
            return null;
        }

        $size = 192;
        $image = imagecreatetruecolor($size, $size);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));

        if (self::PIXELS[$wrong] > 1) {
            imagefilter($image, IMG_FILTER_PIXELATE, self::PIXELS[$wrong], true);
        }

        return ['type' => 'image/png', 'body' => $this->encode(fn () => imagepng($image))];
    }

    private function splash(array $answer, string $date, int $wrong): ?array
    {
        $source = $this->download((string) $this->ddragon->championSplash($answer['file']));

        if ($source === null) {
            return null;
        }

        [$spotX, $spotY] = $this->guess->splashSpot($date);
        $width = 540;
        $height = 320;
        $cropWidth = imagesx($source) / self::ZOOM[$wrong];
        $cropHeight = $cropWidth * $height / $width;
        $x = max(0, min(imagesx($source) - $cropWidth, imagesx($source) * $spotX / 100 - $cropWidth / 2));
        $y = max(0, min(imagesy($source) - $cropHeight, imagesy($source) * $spotY / 100 - $cropHeight / 2));

        $image = imagecreatetruecolor($width, $height);
        imagecopyresampled($image, $source, 0, 0, (int) $x, (int) $y, $width, $height, (int) $cropWidth, (int) $cropHeight);

        // The smallest cuts are blurred a little more, so single pixels do not give the answer away.
        if ($wrong <= 1) {
            imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
        }

        return ['type' => 'image/jpeg', 'body' => $this->encode(fn () => imagejpeg($image, null, 82))];
    }

    private function download(string $url): ?GdImage
    {
        $response = Http::timeout(10)->get($url);
        $image = $response->successful() ? @imagecreatefromstring($response->body()) : false;

        return $image instanceof GdImage ? $image : null;
    }

    private function encode(callable $write): string
    {
        ob_start();
        $write();

        return (string) ob_get_clean();
    }
}
