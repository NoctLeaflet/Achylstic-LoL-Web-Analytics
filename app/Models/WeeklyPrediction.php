<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One member's guess of the climber of a week. */
#[Fillable(['member_id', 'player_id', 'week_start'])]
class WeeklyPrediction extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['correct' => 'boolean', 'reward' => 'integer'];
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
