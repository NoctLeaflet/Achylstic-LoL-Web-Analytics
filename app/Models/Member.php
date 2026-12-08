<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A member account of the "member" guard. Anyone can ask for one, but only an admin can
 * approve it and link it to a Player. Members have no access to the admin area.
 */
#[Fillable(['username', 'display_name', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Member extends Authenticatable
{
    public const WAITING = 'waiting';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const INACTIVE = 'inactive';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Assigning a plain password stores its bcrypt hash.
            'password' => 'hashed',
            'approved_at' => 'datetime',
        ];
    }

    /** Extra accounts (second accounts) of this member, besides the main player. */
    public function extraPlayers(): HasMany
    {
        return $this->hasMany(Player::class, 'owner_member_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * Every account of this member (main and extra ones): what counts for game rewards and missions.
     *
     * @return list<int>
     */
    public function accountIds(): array
    {
        return $this->extraPlayers->pluck('id')->push($this->player_id)->filter()->unique()->values()->all();
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }
}
