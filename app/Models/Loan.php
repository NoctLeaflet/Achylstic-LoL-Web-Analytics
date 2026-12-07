<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A Poro Coin loan of a member. Created by the member, decided by the admin, collected by the scheduler. */
class Loan extends Model
{
    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const REPAID = 'repaid';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer', 'interest' => 'integer', 'total' => 'integer', 'term_days' => 'integer',
            'shortfall' => 'integer', 'seized' => 'integer',
            'approved_at' => 'datetime', 'due_at' => 'datetime', 'settled_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
