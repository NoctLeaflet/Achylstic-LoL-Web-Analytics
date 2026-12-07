<?php

namespace App\Console\Commands;

use App\Services\Betting\Bets;
use Illuminate\Console\Command;

class SettleBetsCommand extends Command
{
    protected $signature = 'bets:settle';

    protected $description = 'Close betting that ran out of time and pay the bets of finished games';

    public function handle(Bets $bets): int
    {
        $settled = $bets->settle();

        $this->info("Taruhan diselesaikan: {$settled}.");

        return self::SUCCESS;
    }
}
