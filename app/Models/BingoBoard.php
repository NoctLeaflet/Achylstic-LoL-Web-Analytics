<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The shared bingo board of one week. */
#[Fillable(['week_start', 'settled_at', 'result_announced_at', 'king_member_id'])]
class BingoBoard extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settled_at' => 'datetime',
            'result_announced_at' => 'datetime',
        ];
    }

    public function squares(): HasMany
    {
        return $this->hasMany(BingoSquare::class)->orderBy('position');
    }

    public function king(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'king_member_id');
    }
}
