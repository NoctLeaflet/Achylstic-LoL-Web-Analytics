<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A Duel Performa for a region. */
#[Fillable(['region', 'challenger_id', 'owner_id', 'challenger_player_id', 'owner_player_id', 'fee', 'deposit', 'starts_at', 'ends_at', 'status', 'winner', 'challenger_score', 'owner_score', 'challenger_games', 'owner_games', 'owner_fortress', 'finished_at'])]
class RegionDuel extends Model
{
    public const ACTIVE = 'active';

    public const FINISHED = 'finished';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee' => 'integer', 'deposit' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'finished_at' => 'datetime',
            'challenger_score' => 'float', 'owner_score' => 'float',
        ];
    }

    public function challenger(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'challenger_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'owner_id');
    }
}
