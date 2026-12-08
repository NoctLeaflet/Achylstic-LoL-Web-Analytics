<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'match_id',
    'player_id',
    'puuid',
    'riot_id_name',
    'riot_id_tag',
    'champion_id',
    'champion_name',
    'team_id',
    'team_position',
    'win',
    'kills',
    'deaths',
    'assists',
    'penta_kills',
    'total_minions_killed',
    'neutral_minions_killed',
    'gold_earned',
    'total_damage_dealt_to_champions',
    'damage_taken',
    'damage_to_objectives',
    'vision_score',
    'wards_placed',
    'wards_killed',
    'control_wards_bought',
    'spell_casts',
    'pings',
    'items',
    'summoner_spells',
    'perks',
    'item_purchases',
    'skill_order',
    'metrics',
])]
#[WithoutTimestamps]
class MatchParticipant extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'champion_id' => 'integer',
            'team_id' => 'integer',
            'win' => 'boolean',
            'kills' => 'integer',
            'deaths' => 'integer',
            'assists' => 'integer',
            'penta_kills' => 'integer',
            'total_minions_killed' => 'integer',
            'neutral_minions_killed' => 'integer',
            'gold_earned' => 'integer',
            'total_damage_dealt_to_champions' => 'integer',
            'damage_taken' => 'integer',
            'damage_to_objectives' => 'integer',
            'vision_score' => 'integer',
            'wards_placed' => 'integer',
            'wards_killed' => 'integer',
            'control_wards_bought' => 'integer',
            'spell_casts' => 'array',
            'pings' => 'array',
            'items' => 'array',
            'summoner_spells' => 'array',
            'perks' => 'array',
            'item_purchases' => 'array',
            'skill_order' => 'array',
            'metrics' => 'array',
        ];
    }

    public function gameMatch(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    /** Only set when this participant is one of our tracked players. */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
