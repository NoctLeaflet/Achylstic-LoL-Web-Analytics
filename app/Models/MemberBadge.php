<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An achievement badge a member earned. Kept for good. */
#[Fillable(['member_id', 'badge', 'awarded_at'])]
class MemberBadge extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['awarded_at' => 'datetime'];
    }
}
