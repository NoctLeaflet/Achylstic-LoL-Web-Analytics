<?php

namespace App\Console\Commands;

use App\Services\Predictions\Predictions;
use Illuminate\Console\Command;

class SettlePredictionsCommand extends Command
{
    protected $signature = 'predictions:settle';

    protected $description = 'Settle finished weeks of the weekly prediction and pay the right guesses';

    public function handle(Predictions $predictions): int
    {
        $this->info('Minggu diselesaikan: '.$predictions->settleDue().'.');

        return self::SUCCESS;
    }
}
