<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The winner of one mission in one finished week; once stored it never changes. */
#[Fillable(['week_start', 'challenge', 'player_id', 'value', 'detail', 'joke'])]
class ChallengeWin extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        // week_start stays a "Y-m-d" string, so lookups compare the same text on every database.
        return ['value' => 'float'];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
