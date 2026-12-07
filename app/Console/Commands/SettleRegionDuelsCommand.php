<?php

namespace App\Console\Commands;

use App\Services\Regions\Duels;
use Illuminate\Console\Command;

class SettleRegionDuelsCommand extends Command
{
    protected $signature = 'regions:settle';

    protected $description = 'Finish the region duels whose week is over';

    public function handle(Duels $duels): int
    {
        $this->info('Duel selesai: '.$duels->settleDue().'.');

        return self::SUCCESS;
    }
}
