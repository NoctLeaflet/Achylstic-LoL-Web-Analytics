<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A title or frame a member bought in the shop. */
#[Fillable(['member_id', 'kind', 'item', 'price'])]
class MemberItem extends Model
{
    public const TITLE = 'title';

    public const FRAME = 'frame';
}
