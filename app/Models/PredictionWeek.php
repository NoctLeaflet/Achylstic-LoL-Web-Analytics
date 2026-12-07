<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** The stored result of a settled prediction week. */
#[Fillable(['week_start', 'queue_type', 'gain', 'winners', 'guesses'])]
class PredictionWeek extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['winners' => 'array', 'gain' => 'integer', 'guesses' => 'integer'];
    }
}
