<?php

namespace Tests\Unit;

use App\Services\Stats\ItemClasses;
use Tests\TestCase;

class ItemClassesTest extends TestCase
{
    public function test_listed_items_use_the_hand_written_classes(): void
    {
        $classes = new ItemClasses;

        $this->assertSame(['mage'], $classes->for(['id' => 4646, 'tags' => ['SpellDamage', 'GoldPer']])); // Stormsurge
        $this->assertSame(['assassin'], $classes->for(['id' => 3179, 'tags' => ['Damage', 'Vision']])); // Umbral Glaive
        $this->assertSame(['tank'], $classes->for(['id' => 3075, 'tags' => ['Health', 'Armor']])); // Thornmail
    }

    public function test_unlisted_items_are_guessed_from_their_tags(): void
    {
        $classes = new ItemClasses;

        $this->assertSame(['mage'], $classes->for(['id' => 999001, 'tags' => ['SpellDamage', 'AbilityHaste']]));
        $this->assertSame(['marksman'], $classes->for(['id' => 999002, 'tags' => ['CriticalStrike', 'AttackSpeed']]));
        $this->assertSame(['assassin'], $classes->for(['id' => 999003, 'tags' => ['Damage', 'ArmorPenetration']]));
        $this->assertSame(['fighter'], $classes->for(['id' => 999004, 'tags' => ['Damage', 'Health']]));
        $this->assertSame(['tank'], $classes->for(['id' => 999005, 'tags' => ['Health', 'Armor']]));
        $this->assertSame(['support'], $classes->for(['id' => 999006, 'tags' => ['Aura', 'ManaRegen']]));
        $this->assertSame(['support', 'tank'], $classes->for(['id' => 999008, 'tags' => ['Aura', 'Health']]));
        $this->assertSame([], $classes->for(['id' => 999007, 'tags' => ['Boots']]));
    }
}
