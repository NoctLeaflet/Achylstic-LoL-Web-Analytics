<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/** One result of a gacha pull. */
#[Fillable(['member_id', 'batch', 'kind', 'ref', 'name', 'rarity', 'is_new', 'refund', 'created_at'])]
#[WithoutTimestamps]
class GachaPull extends Model
{
    protected function casts(): array
    {
        return ['is_new' => 'boolean', 'refund' => 'integer', 'created_at' => 'datetime'];
    }
}
