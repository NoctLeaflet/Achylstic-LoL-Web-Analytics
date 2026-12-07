<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One friend's try at one riddle of "Tebak champion" on one day. */
#[Fillable(['player_id', 'play_date', 'mode', 'guesses', 'solved', 'finished', 'points'])]
class GuessPlay extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        // play_date stays a "Y-m-d" string, so lookups compare the same text on every database.
        return ['guesses' => 'array', 'solved' => 'boolean', 'finished' => 'boolean', 'points' => 'integer'];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
