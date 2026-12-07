<?php

namespace App\Console\Commands;

use App\Services\Wallet\Loans;
use Illuminate\Console\Command;

class SettleLoansCommand extends Command
{
    protected $signature = 'loans:settle';

    protected $description = 'Collect the bank loans whose deadline has passed (and seize regions when the balance is short)';

    public function handle(Loans $loans): int
    {
        $this->info('Pinjaman ditagih: '.$loans->settleDue().'.');

        return self::SUCCESS;
    }
}
