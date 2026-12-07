<?php

namespace App\Console\Commands;

use App\Services\Discord\BankReport;
use App\Services\Discord\DiscordNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('discord:bank')]
#[Description('Send the weekly Bank Poro note (richest members, the Penghoetang, negative balances) to the Discord webhook')]
class DiscordBankCommand extends Command
{
    public function handle(DiscordNotifier $notifier, BankReport $report): int
    {
        if (! $notifier->enabled()) {
            $this->error('DISCORD_WEBHOOK_URL belum diisi atau bukan URL webhook Discord yang valid.');

            return self::FAILURE;
        }

        $embed = $report->embed();

        if ($embed === null) {
            $this->info('Belum ada member yang punya koin, jadi tidak ada yang dikirim.');

            return self::SUCCESS;
        }

        if (! $notifier->send([$embed])) {
            $this->error('Pesan gagal terkirim (detail di storage/logs/laravel.log).');

            return self::FAILURE;
        }

        $this->info('Kabar Bank Poro terkirim.');

        return self::SUCCESS;
    }
}
