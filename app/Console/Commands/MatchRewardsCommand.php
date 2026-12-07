<?php

namespace App\Console\Commands;

use App\Services\Wallet\MatchRewards;
use Illuminate\Console\Command;

class MatchRewardsCommand extends Command
{
    protected $signature = 'coins:match-rewards';

    protected $description = 'Pay Poro Coin to members for the recent games of their linked accounts';

    public function handle(MatchRewards $rewards): int
    {
        $this->info('Game dibayar: '.$rewards->settle().'.');

        return self::SUCCESS;
    }
}
