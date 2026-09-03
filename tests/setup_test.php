<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\CardState;
use Risiko\Domain\Game;
use Risiko\Domain\Phase;
use Risiko\Domain\Player;
use Risiko\Domain\RandomDice;
use Risiko\Tests\MapFixture;

$t->group('Aufstellung');

$colors = ['#c0392b', '#2980b9', '#27ae60', '#8e44ad', '#f39c12', '#16a085'];

$lineup = static function (int $n) use ($colors): array {
    $players = [];
    for ($i = 1; $i <= $n; $i++) {
        $players[] = new Player($i, $i, "Spieler $i", $colors[$i - 1], $i - 1);
    }

    return $players;
};

$t->test('zwei Spieler teilen sich 42 Gebiete und je 40 Einheiten', function ($t) use ($lineup) {
    $game = Game::start(1, 'Test', MapFixture::world(), $lineup(2), new RandomDice());

    $t->assertSame(21, $game->territoryCountOf(1), 'Gebiete Spieler 1');
    $t->assertSame(21, $game->territoryCountOf(2), 'Gebiete Spieler 2');
    $t->assertSame(40, $game->armyCountOf(1), 'Einheiten Spieler 1');
    $t->assertSame(40, $game->armyCountOf(2), 'Einheiten Spieler 2');
});

$t->test('sechs Spieler bekommen je sieben Gebiete und 20 Einheiten', function ($t) use ($lineup) {
    $game = Game::start(1, 'Test', MapFixture::world(), $lineup(6), new RandomDice());

    for ($i = 1; $i <= 6; $i++) {
        $t->assertSame(7, $game->territoryCountOf($i), "Gebiete Spieler $i");
        $t->assertSame(20, $game->armyCountOf($i), "Einheiten Spieler $i");
    }
});

$t->test('jedes Gebiet hat einen Besitzer und mindestens eine Einheit', function ($t) use ($lineup) {
    $game = Game::start(1, 'Test', MapFixture::world(), $lineup(3), new RandomDice());

    foreach ($game->territories() as $tid => $state) {
        $t->assertTrue($state->ownerPlayerId() !== null, "Gebiet $tid hat einen Besitzer");
        $t->assertTrue($state->armies() >= 1, "Gebiet $tid ist besetzt");
    }
});

$t->test('die Partie beginnt in Runde 1 mit dem ersten Spieler', function ($t) use ($lineup) {
    $game = Game::start(1, 'Test', MapFixture::world(), $lineup(4), new RandomDice());

    $t->assertSame(1, $game->round(), 'Runde');
    $t->assertSame(1, $game->currentPlayerId(), 'Spieler mit Zugreihenfolge 0');
    $t->assertSame(Phase::Reinforce, $game->phase(), 'Phase');
    $t->assertSame($game->reinforcementsFor(1), $game->reinforcePool(), 'Vorrat');
});

$t->test('der Kartenstapel besteht aus 44 verdeckten Karten', function ($t) use ($lineup) {
    $game = Game::start(1, 'Test', MapFixture::world(), $lineup(2), new RandomDice());

    $t->assertSame(44, count($game->cards()), 'Karten insgesamt');
    $t->assertSame(44, $game->deckCount(), 'davon im Stapel');

    $positions = [];
    $jokers    = 0;
    foreach ($game->cards() as $card) {
        $t->assertSame(CardState::Deck, $card->state(), 'Karte liegt im Stapel');
        $positions[] = $card->deckPos();
        if ($card->isJoker()) {
            $jokers++;
        }
    }
    sort($positions);
    $t->assertSame(range(1, 44), $positions, 'Ziehreihenfolge lückenlos');
    $t->assertSame(2, $jokers, 'Joker');
});

$t->test('weniger als zwei oder mehr als sechs Spieler sind unzulässig', function ($t) use ($lineup) {
    $t->assertViolation(
        static fn () => Game::start(1, 'Test', MapFixture::world(), $lineup(1), new RandomDice()),
        '2 bis 6 Spieler'
    );
});

$t->test('doppelte Farben werden abgelehnt', function ($t) {
    $players = [
        new Player(1, 1, 'A', '#c0392b', 0),
        new Player(2, 2, 'B', '#c0392b', 1),
    ];

    $t->assertViolation(
        static fn () => Game::start(1, 'Test', MapFixture::world(), $players, new RandomDice()),
        'doppelt vergeben'
    );
});

$t->test('vorgegebene Aufstellung wird unverändert übernommen', function ($t) use ($lineup) {
    $owners = [];
    foreach (MapFixture::world()->territoryIds() as $i => $tid) {
        $owners[$tid] = ($i % 2 === 0) ? 1 : 2;
    }

    $game = Game::start(
        1, 'Test', MapFixture::world(), $lineup(2), new RandomDice(),
        false, $owners, range(1, 44),
    );

    $t->assertSame(1, $game->stateOf(1)->ownerPlayerId(), 'erstes Gebiet');
    $t->assertSame(2, $game->stateOf(2)->ownerPlayerId(), 'zweites Gebiet');
    $t->assertSame(1, $game->cards()[1]->deckPos(), 'vorgegebene Ziehreihenfolge');
});

$t->test('nach dem Start ist alles zum Speichern vorgemerkt', function ($t) use ($lineup) {
    $game = Game::start(1, 'Test', MapFixture::world(), $lineup(2), new RandomDice());

    $t->assertSame(42, count($game->changedTerritories()), 'Gebiete');
    $t->assertSame(44, count($game->changedCards()), 'Karten');
    $t->assertSame(2, count($game->changedPlayers()), 'Spieler');
});
