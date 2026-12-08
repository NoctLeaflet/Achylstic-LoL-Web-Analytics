<?php

namespace App\Console\Commands;

use App\Models\GameMatch;
use App\Services\Riot\Exceptions\RiotApiException;
use App\Services\Riot\Exceptions\RiotAuthException;
use App\Services\Riot\MatchService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('riot:backfill-details {--limit=30 : Maximum number of matches to complete in this run (1-200)}')]
#[Description('Fetch the extra match numbers (wards, casts, pings) and the timeline events (kills, objectives) for matches stored before they were kept')]
class BackfillMatchDetailsCommand extends Command
{
    public function handle(MatchService $matches): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);

        if ($limit === false) {
            $this->error('Opsi --limit harus berupa angka 1 sampai 200.');

            return self::FAILURE;
        }

        $pending = $this->pending()->orderByDesc('game_start_at')->limit($limit)->get();

        if ($pending->isEmpty()) {
            $this->info('Semua match sudah lengkap.');

            return self::SUCCESS;
        }

        $done = 0;
        $failed = 0;

        foreach ($pending as $match) {
            try {
                // The extra numbers come from the match itself, the events from its timeline.
                if ($match->participants()->where(fn ($query) => $query->whereNull('spell_casts')->orWhereNull('damage_to_objectives'))->exists()) {
                    $payload = $matches->fetchMatch($match->match_id);

                    if ($payload !== null) {
                        $matches->storeDetails($match, $payload);
                    }
                }

                // Events stored before the champion positions were kept are fetched once more.
                if (! isset($match->timeline_events['positions'])) {
                    $matches->syncTimeline($match);
                }

                $done++;
            } catch (RiotAuthException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            } catch (RiotApiException $e) {
                $failed++;
                $this->error("{$match->match_id}: gagal ({$e->getMessage()})");
            }
        }

        $this->info("Selesai: {$done} match dilengkapi, {$failed} gagal. Sisa antrean: {$this->pending()->count()}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Matches (no remakes) that miss the extra numbers, the timeline events or the champion positions. */
    private function pending()
    {
        return GameMatch::query()
            ->where('game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->where(fn ($query) => $query
                ->whereNull('timeline_events')
                ->orWhereNull('timeline_events->positions')
                ->orWhereHas('participants', fn ($participants) => $participants->where(fn ($missing) => $missing->whereNull('spell_casts')->orWhereNull('damage_to_objectives'))));
    }
}
