<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/** A profile icon or banner a member owns (won in the gacha, or kept from before it existed). */
#[Fillable(['member_id', 'kind', 'ref', 'name', 'obtained_at'])]
#[WithoutTimestamps]
class MemberCollectible extends Model
{
    public const ICON = 'icon';

    public const BANNER = 'banner';

    protected function casts(): array
    {
        return ['obtained_at' => 'datetime'];
    }
}
