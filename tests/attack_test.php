<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\CardSymbol;
use Risiko\Domain\Phase;
use Risiko\Tests\Scenario;

$t->group('Angriff');

$t->test('ohne gemeinsame Grenze kein Angriff', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 5], 5 => [2, 1]])
        ->rest(2)
        ->build();

    // Alaska (1) grenzt nicht an Ontario (5)
    $t->assertViolation(static fn () => $game->attack(1, 1, 5, 1), 'keine Grenze');
});

$t->test('eigene Gebiete werden nicht angegriffen', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 5], 4 => [1, 2]])
        ->rest(2)
        ->build();

    $t->assertViolation(static fn () => $game->attack(1, 1, 4, 1), 'eigenes Gebiet');
});

$t->test('drei Würfel brauchen vier Einheiten', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 3], 4 => [2, 1]])
        ->rest(2)
        ->build();

    $t->assertViolation(static fn () => $game->attack(1, 1, 4, 3), 'mindestens 4 Einheiten');

    // Mit zwei Wuerfeln geht es
    $game->attack(1, 1, 4, 2);
});

$t->test('Verluste werden auf beiden Seiten abgezogen', function ($t) {
    // Angreifer 3,2 ; Verteidiger 5,4  -> Angreifer verliert zwei
    $game = Scenario::make()
        ->territories([1 => [1, 5], 4 => [2, 4]])
        ->rest(2)
        ->dice([3, 2, 5, 4])
        ->build();

    $r = $game->attack(1, 1, 4, 2);
    $t->assertSame(2, $r->attackerLosses, 'Verlust Angreifer');
    $t->assertSame(3, $game->stateOf(1)->armies(), 'Alaska nach dem Angriff');
    $t->assertSame(4, $game->stateOf(4)->armies(), 'Alberta unverändert');
    $t->assertFalse($r->conquered, 'nicht erobert');
});

$t->test('Eroberung wechselt den Besitzer und rückt die Würfelzahl nach', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 5], 4 => [2, 1]])
        ->rest(2)
        ->dice([6, 6, 6, 1])
        ->build();

    $r = $game->attack(1, 1, 4, 3);
    $t->assertTrue($r->conquered, 'erobert');
    $t->assertSame(1, $game->stateOf(4)->ownerPlayerId(), 'neuer Besitzer');
    $t->assertSame(3, $game->stateOf(4)->armies(), 'nachgerückte Einheiten');
    $t->assertSame(2, $game->stateOf(1)->armies(), 'Rest im Ausgangsgebiet');
    $t->assertTrue($game->hasPendingConquest(), 'Eroberung wartet auf Entscheidung');
});

$t->test('solange die Eroberung offen ist, geht kein zweiter Angriff', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 8], 4 => [2, 1], 2 => [2, 1]])
        ->rest(2)
        ->dice([6, 6, 6, 1, 6, 6, 6, 1])
        ->build();

    $game->attack(1, 1, 4, 3);
    $t->assertViolation(static fn () => $game->attack(1, 1, 2, 3), 'nachrücken');
    $t->assertViolation(static fn () => $game->endPhase(1), 'nachrücken');
});

$t->test('nachrücken verschiebt zusätzliche Einheiten', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 8], 4 => [2, 1]])
        ->rest(2)
        ->dice([6, 6, 6, 1])
        ->build();

    $game->attack(1, 1, 4, 3);
    $game->occupy(1, 2);

    $t->assertSame(5, $game->stateOf(4)->armies(), 'im eroberten Gebiet');
    $t->assertSame(3, $game->stateOf(1)->armies(), 'im Ausgangsgebiet');
    $t->assertFalse($game->hasPendingConquest(), 'Eroberung abgeschlossen');
});

$t->test('im Ausgangsgebiet bleibt immer eine Einheit', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 5], 4 => [2, 1]])
        ->rest(2)
        ->dice([6, 6, 6, 1])
        ->build();

    $game->attack(1, 1, 4, 3);
    // Alaska hat noch 2 Einheiten, es darf hoechstens eine nachruecken
    $t->assertViolation(static fn () => $game->occupy(1, 2), 'mindestens eine Einheit');
    $game->occupy(1, 1);
    $t->assertSame(1, $game->stateOf(1)->armies(), 'Alaska');
});

$t->test('wer alle Gebiete verliert, scheidet aus und gibt seine Karten ab', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 5], 4 => [2, 1]])
        ->rest(1)
        ->players(3)
        ->hand(2, [[10, 10, CardSymbol::Infanterie], [11, 11, CardSymbol::Kavallerie]])
        ->dice([6, 6, 6, 1])
        ->build();

    // Spieler 3 haelt ein Gebiet, damit die Partie weiterlaeuft
    $game->stateOf(42)->transferTo(3, 1);

    $game->attack(1, 1, 4, 3);

    $t->assertTrue($game->player(2)->isEliminated(), 'Spieler 2 ausgeschieden');
    $t->assertSame(2, count($game->handOf(1)), 'Karten beim Angreifer');
    $t->assertSame(0, count($game->handOf(2)), 'Karten beim Ausgeschiedenen');
    $t->assertFalse($game->isFinished(), 'Partie läuft weiter');
});

$t->test('bleibt nur ein Spieler übrig, ist die Partie entschieden', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 5], 4 => [2, 1]])
        ->rest(1)
        ->dice([6, 6, 6, 1])
        ->build();

    $game->attack(1, 1, 4, 3);

    $t->assertTrue($game->isFinished(), 'Partie beendet');
    $t->assertSame(1, $game->winnerPlayerId(), 'Sieger');
    $t->assertFalse($game->hasPendingConquest(), 'kein offener Zwischenschritt');
});

$t->test('angreifen geht nur in der Angriffsphase', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 5], 4 => [2, 1]])
        ->rest(2)
        ->phase(Phase::Fortify)
        ->build();

    $t->assertViolation(static fn () => $game->attack(1, 1, 4, 1), 'Angriff');
});

$t->test('angreifbare Ziele werden korrekt aufgelistet', function ($t) {
    $game = Scenario::make()
        ->territories([1 => [1, 3], 4 => [1, 1], 2 => [2, 1], 30 => [2, 1]])
        ->rest(2)
        ->build();

    $t->assertSame([2, 30], $game->attackTargets(1, 1), 'Ziele von Alaska');
    $t->assertSame([], $game->attackTargets(1, 4), 'Alberta hat nur eine Einheit');
});
