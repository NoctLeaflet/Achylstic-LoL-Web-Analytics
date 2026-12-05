<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Services\Draft\DraftBoard;
use App\Services\Draft\DraftSelection;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\Lanes;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Tim Building: lanes, champion picks, bans and what the draft lacks, for the friends about to play. */
class DraftController extends Controller
{
    public function __invoke(Request $request, DraftBoard $board, DataDragonService $dragon): View
    {
        $players = Player::active()->orderBy('id')->get()->keyBy('id');
        $selection = DraftSelection::fromRequest($request, $players->keys()->all());
        $draft = $board->build($selection, $players);

        return view('draft', [
            'players' => $players,
            'selection' => $selection,
            'draft' => $draft,
            'text' => $draft ? $this->text($draft) : '',
            'champions' => collect($dragon->championTraits())->map(fn (array $c, int $id) => ['id' => $id, 'name' => $c['name']])->sortBy('name')->values()->all(),
        ]);
    }

    /** The draft as a message for a chat. */
    private function text(array $draft): string
    {
        $lines = ['🛠️ Draft'];

        foreach ($draft['slots'] as $lane => $slot) {
            $lines[] = Lanes::LABELS[$lane].': '.($slot['player']->name ?? 'orang luar').($slot['champion'] ? " ({$slot['champion']['name']})" : '');
        }

        if ($draft['bans'] !== []) {
            $lines[] = 'Saran ban: '.implode(', ', array_column($draft['bans'], 'name'));
        }

        foreach ($draft['gaps'] as $gap) {
            $lines[] = "⚠️ {$gap['title']}";
        }

        return implode("\n", $lines);
    }
}
