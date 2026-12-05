<?php

namespace App\Services\Admin;

use App\Enums\RankedQueue;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\RankScore;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * What the admin page shows besides the forms: the health of the background work
 * and a face (rank and favourite champion) for every player card. Reads only the database.
 */
final class AdminOverview
{
    /** The database is dumped every night, so a dump older than this many days means something is wrong. */
    public const BACKUP_STALE_DAYS = 2;

    private const GOOD = '#34d399';

    private const WARNING = '#fbbf24';

    private const BAD = '#f87171';

    private const UNKNOWN = '#94a3b8';

    public function __construct(private readonly DataDragonService $ddragon) {}

    /**
     * @param  array{alive: bool, last: CarbonInterface|null}  $scheduler
     * @param  array{status: int, since: CarbonInterface}|null  $keyRejection
     * @param  array{state: string, at: CarbonInterface, message: string|null}|null  $sync
     * @param  array{at: CarbonInterface, size: int}|null  $backup
     * @return list<array{label: string, value: string, detail: string, color: string}>
     */
    public function health(array $scheduler, ?array $keyRejection, ?array $sync, ?array $backup): array
    {
        return [
            $scheduler['alive']
                ? $this->card('Penjadwal', 'Berjalan', 'tugas otomatis aktif', self::GOOD)
                : $this->card('Penjadwal', 'Berhenti', $scheduler['last'] ? 'terakhir aktif '.$scheduler['last']->diffForHumans() : 'belum pernah terdeteksi', self::WARNING),
            $keyRejection
                ? $this->card('API key Riot', 'Ditolak', 'HTTP '.$keyRejection['status'].' · '.$keyRejection['since']->diffForHumans(), self::BAD)
                : $this->card('API key Riot', 'Aman', 'tidak ada penolakan', self::GOOD),
            $this->syncCard($sync),
            $this->backupCard($backup),
        ];
    }

    /**
     * The Solo/Duo rank of each player (Flex when there is none) and the art of the champion they play most.
     *
     * @param  Collection<int, Player>  $players
     * @return array<int, array{rank: string, tier: string|null, splash: string|null}>
     */
    public function profiles(Collection $players): array
    {
        $champions = MatchParticipant::query()
            ->whereIn('player_id', $players->modelKeys())
            ->groupBy('player_id', 'champion_id', 'champion_name')
            ->selectRaw('player_id, champion_id, champion_name, COUNT(*) as games')
            ->orderByDesc('games')
            ->orderBy('champion_name')
            ->get()
            ->groupBy('player_id');

        return $players->mapWithKeys(function (Player $player) use ($champions) {
            [$snapshot, $queue] = $this->rank($player);
            $champion = $champions->get($player->id)?->first();

            return [$player->id => [
                'rank' => $snapshot
                    ? RankScore::label($snapshot->tier, $snapshot->rank, $snapshot->league_points).($queue === RankedQueue::Flex ? ' · Flex' : '')
                    : 'Unranked',
                'tier' => $snapshot?->tier,
                'splash' => $champion ? $this->ddragon->championSplash($champion->champion_name, (int) $champion->champion_id) : null,
            ]];
        })->all();
    }

    /**
     * @return array{0: RankSnapshot|null, 1: RankedQueue|null}
     */
    private function rank(Player $player): array
    {
        foreach ([RankedQueue::Solo, RankedQueue::Flex] as $queue) {
            $snapshot = $player->rankSnapshots()
                ->where('queue_type', $queue->value)
                ->orderByDesc('captured_at')
                ->orderByDesc('id')
                ->first();

            if ($snapshot !== null) {
                return [$snapshot, $queue];
            }
        }

        return [null, null];
    }

    /**
     * @param  array{state: string, at: CarbonInterface, message: string|null}|null  $sync
     * @return array{label: string, value: string, detail: string, color: string}
     */
    private function syncCard(?array $sync): array
    {
        $label = 'Sinkron manual';

        return match ($sync['state'] ?? null) {
            'running' => $this->card($label, 'Berjalan', 'mulai '.$sync['at']->diffForHumans(), self::WARNING),
            'failed' => $this->card($label, 'Gagal', $sync['at']->diffForHumans(), self::BAD),
            'done' => $this->card($label, 'Selesai', $sync['at']->diffForHumans(), self::GOOD),
            default => $this->card($label, 'Belum ada', 'belum pernah ditekan', self::UNKNOWN),
        };
    }

    /**
     * @param  array{at: CarbonInterface, size: int}|null  $backup
     * @return array{label: string, value: string, detail: string, color: string}
     */
    private function backupCard(?array $backup): array
    {
        $label = 'Backup database';

        if ($backup === null) {
            return $this->card($label, 'Belum ada', 'jalankan php artisan db:backup', self::BAD);
        }

        $stale = $backup['at']->lt(now()->subDays(self::BACKUP_STALE_DAYS));
        $size = number_format($backup['size'] / 1024, 0, ',', '.').' KB';

        return $this->card($label, $backup['at']->diffForHumans(), $size.($stale ? ' · sudah usang' : ''), $stale ? self::BAD : self::GOOD);
    }

    /**
     * @return array{label: string, value: string, detail: string, color: string}
     */
    private function card(string $label, string $value, string $detail, string $color): array
    {
        return compact('label', 'value', 'detail', 'color');
    }
}
