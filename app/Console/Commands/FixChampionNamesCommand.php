<?php

namespace App\Console\Commands;

use App\Models\MatchParticipant;
use App\Services\Riot\DataDragonService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('champions:fix-names')]
#[Description('Rename stored champions from the internal match-v5 name (MonkeyKing) to the official one (Wukong)')]
class FixChampionNamesCommand extends Command
{
    public function handle(DataDragonService $ddragon): int
    {
        $names = $ddragon->championNames();

        if ($names === []) {
            $this->error('Data Dragon tidak bisa dihubungi, nama champion tidak diubah.');

            return self::FAILURE;
        }

        $changed = 0;
        $stored = MatchParticipant::query()->select('champion_id', 'champion_name')->distinct()->toBase()->get();

        foreach ($stored as $row) {
            $name = $names[(int) $row->champion_id] ?? null;

            if ($name === null || $name === $row->champion_name) {
                continue;
            }

            $changed += MatchParticipant::query()
                ->where('champion_id', $row->champion_id)
                ->where('champion_name', $row->champion_name)
                ->toBase()
                ->update(['champion_name' => $name]);
        }

        $this->info("Nama champion diperbaiki: {$changed} baris.");

        return self::SUCCESS;
    }
}
