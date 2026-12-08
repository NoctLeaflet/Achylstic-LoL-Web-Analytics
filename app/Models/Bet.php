<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One member's bet on whether a friend wins or loses a running game. */
#[Fillable(['member_id', 'player_id', 'game_id', 'match_id', 'queue_id', 'champion_id', 'side', 'odds', 'stake', 'matched', 'status', 'outcome', 'payout', 'game_started_at', 'closes_at', 'locked_at', 'settled_at'])]
class Bet extends Model
{
    public const OPEN = 'open';

    public const LOCKED = 'locked';

    public const SETTLED = 'settled';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'odds' => 'float', 'game_id' => 'integer', 'stake' => 'integer', 'matched' => 'integer', 'payout' => 'integer',
            'game_started_at' => 'datetime', 'closes_at' => 'datetime', 'locked_at' => 'datetime', 'settled_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
