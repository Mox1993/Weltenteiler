<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\Combat;
use Risiko\Domain\FixedDice;

$t->group('Combat');

$t->test('Gleichstand geht an den Verteidiger', function ($t) {
    $combat = new Combat(new FixedDice([3, 3]));
    $r      = $combat->resolve(1, 1);
    $t->assertSame(1, $r->attackerLosses, 'Verlust Angreifer');
    $t->assertSame(0, $r->defenderLosses, 'Verlust Verteidiger');
});

$t->test('hoechste gegen hoechste, dann zweithoechste', function ($t) {
    // Angreifer wuerfelt 6,2,5 -> sortiert 6,5,2; Verteidiger 4,4
    $combat = new Combat(new FixedDice([6, 2, 5, 4, 4]));
    $r      = $combat->resolve(3, 2);
    $t->assertSame([6, 5, 2], $r->attackerDice, 'Angreiferwuerfel absteigend');
    $t->assertSame([4, 4], $r->defenderDice, 'Verteidigerwuerfel');
    $t->assertSame(0, $r->attackerLosses, 'Verlust Angreifer');
    $t->assertSame(2, $r->defenderLosses, 'Verlust Verteidiger');
});

$t->test('der Angreifer kann auch beide Vergleiche verlieren', function ($t) {
    $combat = new Combat(new FixedDice([3, 2, 1, 5, 4]));
    $r      = $combat->resolve(3, 2);
    $t->assertSame(2, $r->attackerLosses, 'Verlust Angreifer');
    $t->assertSame(0, $r->defenderLosses, 'Verlust Verteidiger');
});

$t->test('geteiltes Ergebnis bei gemischten Wuerfeln', function ($t) {
    // Angreifer 6,1 -> 6,1; Verteidiger 5,3
    $combat = new Combat(new FixedDice([6, 1, 5, 3]));
    $r      = $combat->resolve(2, 2);
    $t->assertSame(1, $r->attackerLosses, 'Verlust Angreifer');
    $t->assertSame(1, $r->defenderLosses, 'Verlust Verteidiger');
});

$t->test('nur so viele Vergleiche wie der kleinere Wurf hergibt', function ($t) {
    $combat = new Combat(new FixedDice([6, 6, 6, 1]));
    $r      = $combat->resolve(3, 1);
    $t->assertSame(1, $r->defenderLosses, 'genau ein Vergleich');
    $t->assertSame(0, $r->attackerLosses, 'Verlust Angreifer');
});

$t->test('CombatResult ist unveraenderlich und beschreibt die Schlacht', function ($t) {
    $combat = new Combat(new FixedDice([6, 1]));
    $r      = $combat->resolve(1, 1);
    $r2     = $r->inBattle(1, 4, true);
    $t->assertSame(0, $r->from, 'Original bleibt ohne Gebiet');
    $t->assertSame(1, $r2->from, 'Kopie kennt das Ausgangsgebiet');
    $t->assertTrue($r2->conquered, 'Kopie kennt die Eroberung');
});
