<?php

namespace App\Console\Commands;

use App\Services\Discord\DiscordMessages;
use App\Services\Discord\DiscordNotifier;
use App\Services\Stats\MonthlyRecap;
use App\Services\Stats\ServerActivity;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('discord:monthly')]
#[Description('Tell Discord that the recap of last month is ready')]
class DiscordMonthlyCommand extends Command
{
    public function handle(DiscordNotifier $notifier, DiscordMessages $messages, MonthlyRecap $recap): int
    {
        if (! $notifier->enabled()) {
            $this->error('DISCORD_WEBHOOK_URL belum diisi atau bukan URL webhook Discord yang valid.');

            return self::FAILURE;
        }

        $month = now()->setTimezone(ServerActivity::TIMEZONE)->startOfMonth()->subMonth()->format('Y-m');
        $embed = $messages->monthly($recap->build($month), $month);

        if ($embed === null) {
            $this->info('Tidak ada game bulan lalu, jadi tidak ada yang dikirim.');

            return self::SUCCESS;
        }

        if (! $notifier->send([$embed])) {
            $this->error('Pesan gagal terkirim (detail di storage/logs/laravel.log).');

            return self::FAILURE;
        }

        $this->info('Rekap bulanan terkirim.');

        return self::SUCCESS;
    }
}
