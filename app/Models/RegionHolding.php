<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The owner of one region, with its upgrade level and fortress. */
#[Fillable(['region', 'member_id', 'level', 'fortress', 'claimed_at', 'shield_until'])]
class RegionHolding extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['level' => 'integer', 'fortress' => 'integer', 'claimed_at' => 'datetime', 'shield_until' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function shielded(): bool
    {
        return $this->shield_until !== null && $this->shield_until->isFuture();
    }
}
