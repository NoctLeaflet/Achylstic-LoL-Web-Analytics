<?php

namespace App\Console\Commands;

use App\Services\Challenges\WeeklyChallenges;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('challenges:close {--weeks=4 : How many finished weeks to look back}')]
#[Description('Store the winners of finished weekly challenges that are not stored yet')]
class ChallengesCloseCommand extends Command
{
    public function handle(WeeklyChallenges $challenges): int
    {
        $weeks = min(max((int) $this->option('weeks'), 1), 52);
        $added = $challenges->closeRecent($weeks);

        $this->info("Pemenang tantangan yang baru disimpan: {$added}.");

        return self::SUCCESS;
    }
}
