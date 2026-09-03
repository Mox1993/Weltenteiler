<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\Phase;
use Risiko\Tests\Scenario;

$t->group('Zugablauf');

$t->test('die Phasen laufen Verstärkung, Angriff, Verschieben', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->territories([42 => [2, 1]])
        ->phase(Phase::Reinforce)
        ->pool(2)
        ->build();

    $game->reinforce(1, 1, 2);
    $game->endPhase(1);
    $t->assertSame(Phase::Attack, $game->phase(), 'nach der Verstärkung');

    $game->endPhase(1);
    $t->assertSame(Phase::Fortify, $game->phase(), 'nach dem Angriff');

    $game->endPhase(1);
    $t->assertSame(Phase::Reinforce, $game->phase(), 'neuer Zug');
    $t->assertSame(2, $game->currentPlayerId(), 'nächster Spieler');
});

/** Spielt einen Zug ohne Angriff zu Ende: setzen, durchklicken, abgeben. */
$playTurn = static function (Risiko\Domain\Game $game): void {
    $playerId = $game->currentPlayerId();
    if ($game->phase() === Phase::Reinforce) {
        $target = $game->territoryIdsOf($playerId)[0];
        if ($game->reinforcePool() > 0) {
            $game->reinforce($playerId, $target, $game->reinforcePool());
        }
        $game->endPhase($playerId);
    }
    if ($game->phase() === Phase::Attack) {
        $game->endPhase($playerId);
    }
    $game->endPhase($playerId);
};

$t->test('die Runde zählt erst beim Umlauf hoch', function ($t) use ($playTurn) {
    $game = Scenario::make()
        ->players(3)
        ->rest(1)
        ->territories([41 => [2, 1], 42 => [3, 1]])
        ->phase(Phase::Fortify)
        ->build();

    $game->endPhase(1);
    $t->assertSame(2, $game->currentPlayerId(), 'zweiter Spieler');
    $t->assertSame(1, $game->round(), 'noch Runde 1');

    $playTurn($game);
    $t->assertSame(3, $game->currentPlayerId(), 'dritter Spieler');
    $t->assertSame(1, $game->round(), 'noch Runde 1');

    $playTurn($game);
    $t->assertSame(1, $game->currentPlayerId(), 'wieder der erste');
    $t->assertSame(2, $game->round(), 'jetzt Runde 2');
});

$t->test('ausgeschiedene Spieler werden übersprungen', function ($t) {
    $game = Scenario::make()
        ->players(3)
        ->rest(1)
        ->territories([42 => [3, 1]])
        ->phase(Phase::Fortify)
        ->eliminated(2, 1)
        ->build();

    $game->endPhase(1);
    $t->assertSame(3, $game->currentPlayerId(), 'Spieler 2 übersprungen');
});

$t->test('der Vorrat wird zu Zugbeginn neu berechnet', function ($t) {
    $game = Scenario::make()
        ->players(2)
        ->territories([39 => [2, 1], 40 => [2, 1], 41 => [2, 1], 42 => [2, 1]])
        ->rest(1)
        ->phase(Phase::Fortify)
        ->build();

    $game->endPhase(1);
    // Spieler 2 haelt ganz Australien: 4 Gebiete -> min. 3, plus Bonus 2
    $t->assertSame(2, $game->currentPlayerId(), 'nächster Spieler');
    $t->assertSame(5, $game->reinforcePool(), 'Vorrat');
});

$t->test('fremde Spieler können die Phase nicht beenden', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->territories([42 => [2, 1]])
        ->phase(Phase::Attack)
        ->build();

    $t->assertViolation(static fn () => $game->endPhase(2), 'nicht am Zug');
});

$t->test('jede Handlung wird protokolliert', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->territories([42 => [2, 1]])
        ->phase(Phase::Reinforce)
        ->pool(1)
        ->build();

    $game->reinforce(1, 1, 1);
    $game->endPhase(1);

    $actions = array_column($game->logEntries(), 'action');
    $t->assertSame(['reinforce', 'end_phase'], $actions, 'Protokoll');

    $game->clearChanges();
    $t->assertSame([], $game->logEntries(), 'nach dem Speichern geleert');
});
