<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\Card;
use Risiko\Domain\CardState;
use Risiko\Domain\CardSymbol;
use Risiko\Domain\Game;
use Risiko\Domain\Phase;
use Risiko\Tests\Scenario;

$t->group('Ereigniskarten');

$card = static fn (int $no, CardSymbol $s): Card
    => new Card($no, $s === CardSymbol::Joker ? null : $no, $s, 1, CardState::Hand, $no);

$t->test('drei gleiche Symbole sind ein Satz', function ($t) use ($card) {
    $t->assertTrue(Game::isValidSet([
        $card(1, CardSymbol::Infanterie),
        $card(4, CardSymbol::Infanterie),
        $card(7, CardSymbol::Infanterie),
    ]));
});

$t->test('drei verschiedene Symbole sind ein Satz', function ($t) use ($card) {
    $t->assertTrue(Game::isValidSet([
        $card(1, CardSymbol::Infanterie),
        $card(2, CardSymbol::Kavallerie),
        $card(3, CardSymbol::Artillerie),
    ]));
});

$t->test('zwei gleiche und ein anderes sind kein Satz', function ($t) use ($card) {
    $t->assertFalse(Game::isValidSet([
        $card(1, CardSymbol::Infanterie),
        $card(4, CardSymbol::Infanterie),
        $card(2, CardSymbol::Kavallerie),
    ]));
});

$t->test('ein Joker ersetzt jedes Symbol', function ($t) use ($card) {
    $t->assertTrue(Game::isValidSet([
        $card(1, CardSymbol::Infanterie),
        $card(4, CardSymbol::Infanterie),
        $card(43, CardSymbol::Joker),
    ]));
});

$t->test('die klassische Progression läuft 4, 6, 8, 10, 12, 15, dann +5', function ($t) {
    $expected = [0 => 4, 1 => 6, 2 => 8, 3 => 10, 4 => 12, 5 => 15, 6 => 20, 7 => 25, 10 => 40];
    foreach ($expected as $traded => $value) {
        $game = Scenario::make()->rest(1)->setsTraded($traded)->build();
        $t->assertSame($value, $game->nextTradeValue(), "nach $traded Sätzen");
    }
});

$t->test('ein Tausch füllt den Vorrat und erhöht den Zähler', function ($t) {
    $game = Scenario::make()
        ->rest(2)
        ->territories([1 => [1, 1]])
        ->phase(Phase::Reinforce)
        ->pool(3)
        ->hand(1, [
            [20, 20, CardSymbol::Infanterie],
            [21, 21, CardSymbol::Kavallerie],
            [22, 22, CardSymbol::Artillerie],
        ])
        ->build();

    $armies = $game->tradeCards(1, [20, 21, 22]);

    $t->assertSame(4, $armies, 'erster Satz');
    $t->assertSame(7, $game->reinforcePool(), 'Vorrat 3 + 4');
    $t->assertSame(1, $game->cardSetsTraded(), 'Zähler');
    $t->assertSame(0, count($game->handOf(1)), 'Hand ist leer');
    $t->assertSame(6, $game->nextTradeValue(), 'nächster Satz');
});

$t->test('eine getauschte Karte auf eigenem Gebiet bringt zwei Einheiten dorthin', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->phase(Phase::Reinforce)
        ->hand(1, [
            [20, 20, CardSymbol::Infanterie],
            [21, 21, CardSymbol::Kavallerie],
            [22, 22, CardSymbol::Artillerie],
        ])
        ->build();

    $before = $game->stateOf(20)->armies();
    $game->tradeCards(1, [20, 21, 22]);

    $t->assertSame($before + 2, $game->stateOf(20)->armies(), 'Bonus auf Südeuropa');
});

$t->test('fremde Karten lassen sich nicht tauschen', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->phase(Phase::Reinforce)
        ->hand(2, [
            [20, 20, CardSymbol::Infanterie],
            [21, 21, CardSymbol::Kavallerie],
            [22, 22, CardSymbol::Artillerie],
        ])
        ->build();

    $t->assertViolation(
        static fn () => $game->tradeCards(1, [20, 21, 22]),
        'nicht auf deiner Hand'
    );
});

$t->test('ab fünf Karten ist der Tausch Pflicht', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->phase(Phase::Reinforce)
        ->pool(3)
        ->hand(1, [
            [20, 20, CardSymbol::Infanterie],
            [21, 21, CardSymbol::Kavallerie],
            [22, 22, CardSymbol::Artillerie],
            [23, 23, CardSymbol::Infanterie],
            [24, 24, CardSymbol::Kavallerie],
        ])
        ->build();

    $t->assertTrue($game->mustTradeCards(1), 'Tauschpflicht');
    $t->assertViolation(static fn () => $game->reinforce(1, 1, 1), 'Karten');
    $t->assertViolation(static fn () => $game->endPhase(1), 'Kartensatz tauschen');

    $game->tradeCards(1, [20, 21, 22]);
    $t->assertFalse($game->mustTradeCards(1), 'Pflicht erfüllt');
});

$t->test('wer erobert hat, zieht am Zugende eine Karte', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->phase(Phase::Fortify)
        ->conqueredThisTurn()
        ->players(2)
        ->territories([42 => [2, 1]])
        ->deck([[20, 20, CardSymbol::Infanterie], [21, 21, CardSymbol::Kavallerie]])
        ->build();

    $game->endPhase(1);
    $t->assertSame(1, count($game->handOf(1)), 'gezogene Karte');
    $t->assertSame(20, $game->handOf(1)[0]->cardNo, 'oberste Karte des Stapels');
});

$t->test('ohne Eroberung gibt es keine Karte', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->phase(Phase::Fortify)
        ->players(2)
        ->territories([42 => [2, 1]])
        ->deck([[20, 20, CardSymbol::Infanterie]])
        ->build();

    $game->endPhase(1);
    $t->assertSame(0, count($game->handOf(1)), 'keine Karte');
});

$t->test('ist der Stapel leer, wird der Ablagestapel gemischt', function ($t) {
    $game = Scenario::make()
        ->rest(1)
        ->phase(Phase::Reinforce)
        ->players(2)
        ->territories([42 => [2, 1]])
        ->hand(1, [
            [20, 20, CardSymbol::Infanterie],
            [21, 21, CardSymbol::Kavallerie],
            [22, 22, CardSymbol::Artillerie],
        ])
        ->conqueredThisTurn()
        ->build();

    $game->tradeCards(1, [20, 21, 22]);       // drei Karten auf den Ablagestapel
    $t->assertSame(0, $game->deckCount(), 'Nachziehstapel ist leer');

    $game->reinforce(1, 1, $game->reinforcePool());
    $game->endPhase(1);                        // -> Angriff
    $game->endPhase(1);                        // -> Verschieben
    $game->endPhase(1);                        // -> Zugende, Karte ziehen

    $t->assertSame(1, count($game->handOf(1)), 'aus dem gemischten Ablagestapel gezogen');
});
