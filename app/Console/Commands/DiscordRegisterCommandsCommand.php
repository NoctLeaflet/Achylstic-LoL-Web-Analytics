<?php

namespace App\Console\Commands;

use App\Services\Discord\SlashCommands;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

#[Signature('discord:register-commands')]
#[Description('Tell Discord which slash commands the bot has (run again after they change)')]
class DiscordRegisterCommandsCommand extends Command
{
    public function handle(SlashCommands $commands): int
    {
        $application = (string) config('services.discord.application_id');
        $token = (string) config('services.discord.bot_token');
        $guild = (string) config('services.discord.guild_id');

        if (! ctype_digit($application) || $token === '') {
            $this->error('Isi DISCORD_APPLICATION_ID dan DISCORD_BOT_TOKEN di .env lebih dulu.');

            return self::FAILURE;
        }

        if ($guild !== '' && ! ctype_digit($guild)) {
            $this->error('DISCORD_GUILD_ID harus berupa angka (ID server Discord).');

            return self::FAILURE;
        }

        // For one server the commands appear at once; global commands can take a while.
        $url = "https://discord.com/api/v10/applications/{$application}"
            .($guild !== '' ? "/guilds/{$guild}" : '')
            .'/commands';

        try {
            $response = Http::timeout(15)->withToken($token, 'Bot')->acceptJson()->put($url, $commands->definitions());
        } catch (ConnectionException) {
            $this->error('Discord tidak bisa dihubungi. Cek koneksi internet.');

            return self::FAILURE;
        }

        if (! $response->successful()) {
            // The status and Discord's own message only: never the token.
            $this->error("Discord menolak (HTTP {$response->status()}): ".($response->json('message') ?? 'tanpa keterangan'));

            return self::FAILURE;
        }

        $names = array_map(fn (array $command) => '/'.$command['name'], $commands->definitions());
        $this->info('Terdaftar: '.implode(' ', $names).($guild !== '' ? ' (server Discord-mu)' : ' (global)'));

        return self::SUCCESS;
    }
}
