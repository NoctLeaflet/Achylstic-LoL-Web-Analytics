<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One of the 16 squares of a bingo board. */
#[Fillable(['bingo_board_id', 'position', 'challenge', 'claimed_by_member_id', 'match_id', 'champion_name', 'score', 'claimed_at', 'lines', 'final', 'announced_at'])]
class BingoSquare extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'claimed_at' => 'datetime',
            'announced_at' => 'datetime',
            'lines' => 'integer',
            'final' => 'boolean',
        ];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(BingoBoard::class, 'bingo_board_id');
    }

    public function claimer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'claimed_by_member_id');
    }

    /** The challenge text, icon and level from config/bingo.php. */
    public function challengeInfo(): array
    {
        return (array) config("bingo.challenges.{$this->challenge}", ['icon' => '❔', 'title' => $this->challenge, 'level' => 'easy']);
    }
}
