<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\Phase;
use Risiko\Tests\Scenario;

$t->group('Verschieben');

$fortifyGame = static function (array $spec, int $current = 1) {
    return Scenario::make()
        ->territories($spec)
        ->rest(2)
        ->phase(Phase::Fortify)
        ->current($current)
        ->build();
};

$t->test('über eigene Gebiete hinweg ist erlaubt', function ($t) use ($fortifyGame) {
    // Alaska (1) - Alberta (4) - Ontario (5)
    $game = $fortifyGame([1 => [1, 5], 4 => [1, 1], 5 => [1, 1]]);

    $game->fortify(1, 1, 5, 3);
    $t->assertSame(2, $game->stateOf(1)->armies(), 'Alaska');
    $t->assertSame(4, $game->stateOf(5)->armies(), 'Ontario');
});

$t->test('ohne durchgehend eigenen Weg geht nichts', function ($t) use ($fortifyGame) {
    $game = $fortifyGame([1 => [1, 5], 5 => [1, 1]]);

    $t->assertViolation(
        static fn () => $game->fortify(1, 1, 5, 3),
        'nicht erreichbar'
    );
});

$t->test('im Ausgangsgebiet bleibt mindestens eine Einheit', function ($t) use ($fortifyGame) {
    $game = $fortifyGame([1 => [1, 3], 4 => [1, 1]]);

    $t->assertViolation(static fn () => $game->fortify(1, 1, 4, 3), 'mindestens eine Einheit');
    $game->fortify(1, 1, 4, 2);
    $t->assertSame(1, $game->stateOf(1)->armies(), 'Alaska');
});

$t->test('fremde Gebiete sind kein Ziel', function ($t) use ($fortifyGame) {
    $game = $fortifyGame([1 => [1, 5], 4 => [2, 1]]);

    $t->assertViolation(static fn () => $game->fortify(1, 1, 4, 2), 'eigenen Gebieten');
});

$t->test('nach dem Verschieben ist der Zug vorbei', function ($t) use ($fortifyGame) {
    $game = $fortifyGame([1 => [1, 5], 4 => [1, 1]]);

    $game->fortify(1, 1, 4, 2);
    $t->assertSame(2, $game->currentPlayerId(), 'nächster Spieler');
    $t->assertSame(Phase::Reinforce, $game->phase(), 'neue Phase');
    $t->assertTrue($game->reinforcePool() >= 3, 'Verstärkung für den nächsten Spieler');
});

$t->test('genau einmal pro Zug', function ($t) use ($fortifyGame) {
    $game = $fortifyGame([1 => [1, 5], 4 => [1, 1]]);

    $game->fortify(1, 1, 4, 2);
    // Spieler 1 ist nicht mehr am Zug, ein zweites Verschieben scheitert
    $t->assertViolation(static fn () => $game->fortify(1, 1, 4, 1), 'nicht am Zug');
});

$t->test('erreichbare Ziele werden korrekt aufgelistet', function ($t) use ($fortifyGame) {
    $game = $fortifyGame([1 => [1, 5], 4 => [1, 1], 5 => [1, 1]]);

    $t->assertSame([4, 5], $game->fortifyTargets(1, 1), 'Ziele von Alaska');
});
