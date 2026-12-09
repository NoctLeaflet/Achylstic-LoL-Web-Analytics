<?php

namespace App\Console\Commands;

use App\Services\Bingo\Bingo;
use Illuminate\Console\Command;

class BingoCommand extends Command
{
    protected $signature = 'bingo:settle';

    protected $description = 'Give the free bingo squares to the first games, pay them, tell Discord and settle finished weeks';

    public function handle(Bingo $bingo): int
    {
        $run = $bingo->tick();

        $this->info("Kotak direbut: {$run['claimed']}. Diumumkan ke Discord: {$run['announced']}. Minggu diselesaikan: {$run['settled']}.");

        return self::SUCCESS;
    }
}
