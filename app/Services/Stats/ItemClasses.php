<?php

namespace App\Services\Stats;

/** Tells which champion classes an item suits: the hand-written list first, a stat-tag guess for new items. */
class ItemClasses
{
    public const CLASSES = ['tank', 'fighter', 'assassin', 'mage', 'marksman', 'support'];

    /**
     * @param  array{id: int, tags: list<string>, boots?: bool}  $item
     * @return list<string>
     */
    public function for(array $item): array
    {
        $known = config('item-classes.'.$item['id']);

        return is_array($known) ? $known : $this->guess($item['tags']);
    }

    /**
     * @param  list<string>  $tags  Data Dragon item tags
     * @return list<string>
     */
    public function guess(array $tags): array
    {
        $has = fn (string ...$wanted) => array_intersect($wanted, $tags) !== [];

        $physical = $has('Damage');
        $magic = $has('SpellDamage');
        $health = $has('Health');
        $defence = $has('Armor', 'SpellBlock', 'Health');
        $speed = $has('CriticalStrike', 'AttackSpeed');

        $classes = [];

        if ($has('Aura', 'ManaRegen', 'Vision', 'GoldPer')) {
            $classes[] = 'support';
        }

        if ($magic && ! $physical) {
            $classes[] = 'mage';
        }

        if ($speed && ! $health && ! $magic) {
            $classes[] = 'marksman';
        }

        if ($physical && $has('ArmorPenetration') && ! $health && ! $speed) {
            $classes[] = 'assassin';
        }

        if ($physical && $health) {
            $classes[] = 'fighter';
        }

        if ($defence && ! $physical && ! $magic) {
            $classes[] = 'tank';
        }

        return $classes;
    }
}
