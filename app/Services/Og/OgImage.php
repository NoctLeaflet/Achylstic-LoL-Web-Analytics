<?php

namespace App\Services\Og;

use App\Enums\MatchQueue;
use App\Enums\RankedQueue;
use App\Models\GameMatch;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\PerformanceStats;
use App\Services\Stats\RankScore;
use GdImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Draws the 1200 x 630 picture that chat apps show when a link to a player or a match is shared.
 * Uses GD with the Instrument Sans font of the site. The champion art and the icons come from Data
 * Dragon and are kept on disk; when one cannot be fetched the picture is simply drawn without it.
 * Anything else that goes wrong throws, and the caller falls back to the plain default picture.
 */
class OgImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    private const SEMIBOLD = 'instrument-sans-600.woff';

    private const REGULAR = 'instrument-sans-400.woff';

    /** The colour of a tier, as r, g, b. */
    private const TIERS = [
        'IRON' => [139, 139, 139], 'BRONZE' => [205, 127, 50], 'SILVER' => [192, 200, 212], 'GOLD' => [245, 197, 66],
        'PLATINUM' => [45, 212, 191], 'EMERALD' => [52, 211, 153], 'DIAMOND' => [96, 165, 250], 'MASTER' => [192, 132, 252],
        'GRANDMASTER' => [251, 113, 133], 'CHALLENGER' => [251, 191, 36],
    ];

    private const VIOLET = [168, 85, 247];

    public function __construct(private readonly DataDragonService $ddragon, private readonly PerformanceStats $stats) {}

    /** @return string the PNG */
    public function player(Player $player): string
    {
        $snapshot = $player->rankSnapshots()->where('queue_type', RankedQueue::Solo->value)->orderByDesc('captured_at')->orderByDesc('id')->first();
        $top = $this->stats->topChampions($player->id, null, 3);
        $games = $snapshot === null ? 0 : $snapshot->wins + $snapshot->losses;
        $accent = $snapshot === null ? self::VIOLET : (self::TIERS[strtoupper((string) $snapshot->tier)] ?? self::VIOLET);

        $image = $this->canvas($top === [] ? null : $this->ddragon->championSplash($top[0]['champion_name'], $top[0]['champion_id']), $accent);

        // The profile icon in a round frame, with the name next to it.
        $icon = $this->remote($this->ddragon->profileIcon($player->profile_icon_id));
        $this->circle($image, $icon, 70, 70, 132, $accent);
        $name = $this->shorten($player->name, 560, 64);
        $this->text($image, $name['size'], 232, 128, [255, 255, 255], self::SEMIBOLD, $name['text']);
        $this->text($image, 28, 232, 176, [199, 210, 254], self::REGULAR, $player->riot_id);

        // Rank, the thing everyone looks at first.
        $this->text($image, 24, 70, 300, [199, 210, 254], self::REGULAR, 'Solo/Duo');
        $this->text($image, 60, 70, 370, $accent, self::SEMIBOLD, $snapshot === null ? 'Belum ada rank' : RankScore::label($snapshot->tier, $snapshot->rank, $snapshot->league_points));

        $stats = [['Game', $games > 0 ? (string) $games : '–']];

        if ($games > 0) {
            array_unshift($stats, ['Winrate', round($snapshot->wins / $games * 100).'%']);
        }

        if ($top !== []) {
            $stats[] = ['KDA '.$top[0]['champion_name'], number_format($top[0]['kda'], 1)];
        }

        $this->statBoxes($image, $stats, 70, 410);

        if ($top !== []) {
            $this->text($image, 24, 70, 551, [203, 213, 225], self::REGULAR, 'Andalan: '.implode(', ', array_column($top, 'champion_name')));
        }

        return $this->png($image);
    }

    /** @return string the PNG */
    public function match(GameMatch $match): string
    {
        $match->loadMissing('participants.player');
        $mine = $match->participants->whereNotNull('player_id')->values();

        if ($mine->isEmpty()) {
            throw new RuntimeException('No tracked player in this match.');
        }

        $best = $mine->sortByDesc(fn ($p) => ($p->kills + $p->assists) / max($p->deaths, 1))->first();
        $sides = $mine->pluck('win')->unique();
        $result = $sides->count() > 1 ? ['LAWAN TEMAN', self::VIOLET] : ($sides->first() ? ['MENANG', [52, 211, 153]] : ['KALAH', [251, 113, 133]]);

        $image = $this->canvas($this->ddragon->championSplash($best->champion_name, $best->champion_id), $result[1]);

        $mode = MatchQueue::fromQueueId($match->queue_id)?->label() ?? ucfirst(strtolower((string) $match->game_mode));
        $when = $match->game_start_at->copy()->setTimezone('Asia/Jakarta')->format('j M Y');

        $this->text($image, 26, 70, 100, [199, 210, 254], self::REGULAR, sprintf('%s · %d:%02d · %s', $mode, intdiv($match->game_duration, 60), $match->game_duration % 60, $when));
        $this->text($image, 72, 70, 190, $result[1], self::SEMIBOLD, $result[0]);

        foreach ($mine->take(5)->values() as $row => $participant) {
            $y = 235 + $row * 70;
            $this->circle($image, $this->remote($this->ddragon->championIcon($participant->champion_name, $participant->champion_id)), 70, $y, 56, $result[1]);
            $name = $this->shorten($participant->player->name, 360, 30);
            $this->text($image, $name['size'], 144, $y + 38, [255, 255, 255], self::SEMIBOLD, $name['text']);
            $this->text($image, 26, 540, $y + 38, [148, 163, 184], self::REGULAR, $participant->champion_name);
            $this->text($image, 30, 760, $y + 38, [226, 232, 240], self::SEMIBOLD, "{$participant->kills} / {$participant->deaths} / {$participant->assists}");
        }

        return $this->png($image);
    }

    /** The dark background with the champion art fading in from the right, and the footer. */
    private function canvas(?string $splashUrl, array $accent): GdImage
    {
        if (! function_exists('imagettftext') || ! is_file($this->font(self::SEMIBOLD)) || ! is_file($this->font(self::REGULAR))) {
            throw new RuntimeException('GD with FreeType or the font is not available.');
        }

        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagealphablending($image, true);

        // The site's night sky: deep indigo at the top fading to near black.
        for ($y = 0; $y < self::HEIGHT; $y++) {
            $t = $y / self::HEIGHT;
            imagefilledrectangle($image, 0, $y, self::WIDTH, $y, $this->color($image, [(int) (40 - 32 * $t), (int) (36 - 28 * $t), (int) (96 - 70 * $t)]));
        }

        $splash = $this->remote($splashUrl);

        if ($splash !== null) {
            [$sw, $sh] = [imagesx($splash), imagesy($splash)];
            $scale = max(self::WIDTH / $sw, self::HEIGHT / $sh);
            [$dw, $dh] = [(int) ceil($sw * $scale), (int) ceil($sh * $scale)];
            imagecopyresampled($image, $splash, self::WIDTH - $dw, (int) (($dh - self::HEIGHT) / -2), 0, 0, $dw, $dh, $sw, $sh);
        }

        // An indigo wash over the art, so every picture shares the colour of the site.
        imagefilledrectangle($image, 0, 0, self::WIDTH, self::HEIGHT, $this->color($image, [67, 56, 202], 100));

        // Dark on the left where the text is, clear on the right where the art is.
        for ($x = 0; $x < self::WIDTH; $x++) {
            $alpha = $x < 420 ? 8 : (int) (8 + ($x - 420) / (self::WIDTH - 420) * 92);
            imagefilledrectangle($image, $x, 0, $x, self::HEIGHT, $this->color($image, [12, 10, 40], $alpha));
        }

        // A little darker at the bottom for the footer.
        for ($y = 520; $y < self::HEIGHT; $y++) {
            imagefilledrectangle($image, 0, $y, self::WIDTH, $y, $this->color($image, [4, 4, 20], max(0, 127 - (int) (($y - 520) / 110 * 70))));
        }

        foreach ([[1010, 250, 15], [1130, 330, 9], [790, 380, 8], [880, 470, 11], [1150, 80, 7]] as [$x, $y, $radius]) {
            $this->sparkle($image, $x, $y, $radius);
        }

        // The wordmark of the site, top right.
        $logo = $this->local(public_path('images/logo.webp'));

        if ($logo !== null) {
            $width = 330;
            $height = (int) ($width * imagesy($logo) / imagesx($logo));
            imagecopyresampled($image, $logo, self::WIDTH - $width - 30, 8, 0, 0, $width, $height, imagesx($logo), imagesy($logo));
        }

        // The accent bar: indigo into violet into the colour of the rank or the result.
        for ($x = 0; $x < self::WIDTH; $x++) {
            $t = $x / self::WIDTH;
            $from = $t < 0.5 ? [99, 102, 241] : self::VIOLET;
            $to = $t < 0.5 ? self::VIOLET : $accent;
            $m = $t < 0.5 ? $t * 2 : ($t - 0.5) * 2;
            imagefilledrectangle($image, $x, self::HEIGHT - 8, $x, self::HEIGHT, $this->color($image, [
                (int) ($from[0] + ($to[0] - $from[0]) * $m), (int) ($from[1] + ($to[1] - $from[1]) * $m), (int) ($from[2] + ($to[2] - $from[2]) * $m),
            ]));
        }

        $this->text($image, 22, 70, self::HEIGHT - 24, [165, 180, 252], self::REGULAR, 'achylstic.online  ·  League of Legends Analysis');

        return $image;
    }

    /**
     * Boxes with a small caption and a big number.
     *
     * @param  list<array{0: string, 1: string}>  $stats
     */
    private function statBoxes(GdImage $image, array $stats, int $x, int $y): void
    {
        foreach ($stats as [$label, $value]) {
            $label = $this->shorten($label, 190, 20)['text'];
            imagefilledrectangle($image, $x, $y, $x + 230, $y + 100, $this->color($image, [99, 102, 241], 104));
            imagefilledrectangle($image, $x, $y, $x + 230, $y + 3, $this->color($image, [165, 180, 252]));
            $this->text($image, 20, $x + 20, $y + 38, [199, 210, 254], self::REGULAR, $label);
            $this->text($image, 44, $x + 20, $y + 84, [255, 255, 255], self::SEMIBOLD, $value);
            $x += 250;
        }
    }

    /** A four pointed star, the sparkle of the logo. */
    private function sparkle(GdImage $image, int $x, int $y, int $radius): void
    {
        $waist = $radius * 0.22;
        imagefilledpolygon($image, [
            $x, $y - $radius, (int) ($x + $waist), (int) ($y - $waist), $x + $radius, $y, (int) ($x + $waist), (int) ($y + $waist),
            $x, $y + $radius, (int) ($x - $waist), (int) ($y + $waist), $x - $radius, $y, (int) ($x - $waist), (int) ($y - $waist),
        ], $this->color($image, [224, 231, 255], 20));
    }

    /** A picture that ships with the site; null when it cannot be read. */
    private function local(string $path): ?GdImage
    {
        if (! is_file($path) || ! function_exists('imagecreatefromwebp')) {
            return null;
        }

        $image = @imagecreatefromwebp($path);

        return $image === false ? null : $image;
    }

    /** Puts the source in a round frame at the position; without a source an empty ring is drawn. */
    private function circle(GdImage $image, ?GdImage $source, int $x, int $y, int $diameter, array $ring): void
    {
        if ($source !== null) {
            $part = imagecreatetruecolor($diameter, $diameter);
            imagealphablending($part, false);
            imagesavealpha($part, true);
            $clear = imagecolorallocatealpha($part, 0, 0, 0, 127);
            imagefill($part, 0, 0, $clear);
            imagecopyresampled($part, $source, 0, 0, 0, 0, $diameter, $diameter, imagesx($source), imagesy($source));
            $radius = $diameter / 2;

            for ($px = 0; $px < $diameter; $px++) {
                for ($py = 0; $py < $diameter; $py++) {
                    if (($px - $radius + 0.5) ** 2 + ($py - $radius + 0.5) ** 2 > $radius ** 2) {
                        imagesetpixel($part, $px, $py, $clear);
                    }
                }
            }

            imagealphablending($image, true);
            imagecopy($image, $part, $x, $y, 0, 0, $diameter, $diameter);
        }

        imagesetthickness($image, 4);
        imageellipse($image, $x + intdiv($diameter, 2), $y + intdiv($diameter, 2), $diameter, $diameter, $this->color($image, $ring));
        imagesetthickness($image, 1);
    }

    /** @return array{text: string, size: int} the text at the largest size that fits, cut with "…" at the smallest */
    private function shorten(string $text, int $maxWidth, int $size): array
    {
        $min = (int) round($size * 0.6);

        while ($size > $min && $this->width($text, self::SEMIBOLD, $size) > $maxWidth) {
            $size -= 2;
        }

        while (mb_strlen($text) > 1 && $this->width($text, self::SEMIBOLD, $size) > $maxWidth) {
            $text = mb_substr($text, 0, -2).'…';
        }

        return ['text' => $text, 'size' => $size];
    }

    private function width(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size, 0, $this->font($font), $text);

        return $box === false ? 0 : $box[2] - $box[0];
    }

    private function text(GdImage $image, int $size, int $x, int $y, array $rgb, string $font, string $text): void
    {
        imagettftext($image, $size, 0, $x, $y, $this->color($image, $rgb), $this->font($font), $text);
    }

    private function color(GdImage $image, array $rgb, int $alpha = 0): int
    {
        return (int) imagecolorallocatealpha($image, $rgb[0], $rgb[1], $rgb[2], $alpha);
    }

    private function font(string $file): string
    {
        return resource_path('fonts/'.$file);
    }

    private function png(GdImage $image): string
    {
        ob_start();
        imagepng($image, null, 6);

        return (string) ob_get_clean();
    }

    /** A picture from Data Dragon, kept on disk. Null when it cannot be fetched or read. */
    private function remote(?string $url): ?GdImage
    {
        if ($url === null || ! str_starts_with($url, 'https://ddragon.leagueoflegends.com/')) {
            return null;
        }

        $file = rtrim((string) config('og.cache_path'), '/\\').DIRECTORY_SEPARATOR.'remote'.DIRECTORY_SEPARATOR.sha1($url);

        try {
            if (! is_file($file)) {
                $response = Http::timeout(6)->get($url);

                if (! $response->successful()) {
                    return null;
                }

                File::ensureDirectoryExists(dirname($file));
                file_put_contents($file, $response->body());
            }

            $image = @imagecreatefromstring((string) file_get_contents($file));
        } catch (Throwable) {
            return null;
        }

        return $image === false ? null : $image;
    }
}
