<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A reward a member claimed for a mission in one day or week. */
#[Fillable(['member_id', 'mission', 'period', 'reward'])]
class MissionClaim extends Model {}
