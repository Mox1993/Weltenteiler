<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\FixedDice;
use Risiko\Domain\Mission;
use Risiko\Domain\Phase;
use Risiko\Domain\Player;
use Risiko\Domain\Game;
use Risiko\Tests\MapFixture;
use Risiko\Tests\Scenario;

$t->group('Missionskarten');

/** Gebiets-IDs eines Kontinents der Testkarte. */
$kontinent = static function (int $id): array {
    return MapFixture::world()->continents()[$id]->territoryIds;
};

/**
 * Gebietsliste in die Aufstellung von Scenario uebersetzen.
 *
 * @param list<int> $ids
 * @return array<int,array{0:int,1:int}>
 */
$halten = static function (array $ids, int $playerId, int $armies = 1): array {
    $out = [];
    foreach ($ids as $tid) {
        $out[$tid] = [$playerId, $armies];
    }

    return $out;
};

// ----------------------------------------------------------------------
// Der Stapel
// ----------------------------------------------------------------------

$t->test('der Stapel hat acht feste Aufträge plus einen je Spieler', function ($t) {
    $t->assertSame(11, count(Mission::catalogue([1, 2, 3])), 'drei Spieler');
    $t->assertSame(14, count(Mission::catalogue([1, 2, 3, 4, 5, 6])), 'sechs Spieler');

    $vernichtung = array_filter(
        Mission::catalogue([1, 2, 3]),
        static fn (array $e): bool => $e['key'] === Mission::ARMEE_VERNICHTEN,
    );
    $t->assertSame([1, 2, 3], array_values(array_column($vernichtung, 'target')));
});

$t->test('unbekannte Auftragsarten werden abgelehnt', function ($t) {
    $t->assertTrue(Mission::isKnown(Mission::GEBIETE_24));
    $t->assertFalse(Mission::isKnown('welteroberung'));

    try {
        new Mission(0, 'welteroberung');
        throw new \Risiko\Tests\AssertionFailed('kein Fehler geworfen');
    } catch (InvalidArgumentException $e) {
        $t->assertTrue(str_contains($e->getMessage(), 'Unbekannter Auftrag'));
    }
});

// ----------------------------------------------------------------------
// Auftragstexte
// ----------------------------------------------------------------------

$t->test('der Auftragstext nennt die Kontinente beim Namen', function ($t) {
    $game = Scenario::make()->rest(1)->build();

    $t->assertSame(
        'Erobere Asien und Südamerika.',
        (new Mission(0, Mission::ASIEN_SUEDAMERIKA))->title($game),
    );
    $t->assertSame(
        'Erobere Europa, Australien und einen dritten Kontinent deiner Wahl.',
        (new Mission(0, Mission::EUROPA_AUSTRALIEN_X))->title($game),
    );
    $t->assertSame(
        'Erobere 24 Gebiete.',
        (new Mission(0, Mission::GEBIETE_24))->title($game),
    );
    $t->assertSame(
        'Vernichte die Armee von Spieler 2.',
        (new Mission(0, Mission::ARMEE_VERNICHTEN, 2))->title($game),
    );
});

$t->test('der Fortschritt zählt mit', function ($t) use ($kontinent, $halten) {
    $game = Scenario::make()
        ->territories($halten($kontinent(5), 1))   // ganz Asien, Südamerika fehlt
        ->rest(2)
        ->build();

    $t->assertSame(
        '1 von 2 Kontinenten',
        (new Mission(0, Mission::ASIEN_SUEDAMERIKA))->progressFor($game, 1),
    );
    $t->assertSame(
        '12 von 24 Gebieten',
        (new Mission(0, Mission::GEBIETE_24))->progressFor($game, 1),
    );
});

// ----------------------------------------------------------------------
// Wann ist ein Auftrag erfüllt?
// ----------------------------------------------------------------------

$t->test('Kontinentauftrag zählt nur bei Vollbesitz beider Kontinente', function ($t) use ($kontinent, $halten) {
    $auftrag = new Mission(0, Mission::ASIEN_SUEDAMERIKA);

    $fast = Scenario::make()
        ->territories($halten(array_merge($kontinent(5), [10, 11, 12]), 1))
        ->rest(2)
        ->build();
    $t->assertFalse($auftrag->isFulfilledBy($fast, 1), 'Argentinien fehlt noch');

    $ganz = Scenario::make()
        ->territories($halten(array_merge($kontinent(5), $kontinent(2)), 1))
        ->rest(2)
        ->build();
    $t->assertTrue($auftrag->isFulfilledBy($ganz, 1), 'Asien und Südamerika stehen');
});

$t->test('der frei wählbare dritte Kontinent muss wirklich dazukommen', function ($t) use ($kontinent, $halten) {
    $auftrag = new Mission(0, Mission::EUROPA_AUSTRALIEN_X);

    $zwei = Scenario::make()
        ->territories($halten(array_merge($kontinent(3), $kontinent(6)), 1))
        ->rest(2)
        ->build();
    $t->assertFalse($auftrag->isFulfilledBy($zwei, 1), 'zwei Kontinente reichen nicht');
    $t->assertSame('2 von 3 Kontinenten', $auftrag->progressFor($zwei, 1));

    $drei = Scenario::make()
        ->territories($halten(
            array_merge($kontinent(3), $kontinent(6), $kontinent(2)),
            1,
        ))
        ->rest(2)
        ->build();
    $t->assertTrue($auftrag->isFulfilledBy($drei, 1), 'Südamerika ist der dritte');
});

$t->test('24 Gebiete heißt 24, nicht 23', function ($t) use ($halten) {
    $auftrag = new Mission(0, Mission::GEBIETE_24);

    $t->assertFalse($auftrag->isFulfilledBy(
        Scenario::make()->territories($halten(range(1, 23), 1))->rest(2)->build(),
        1,
    ), '23 Gebiete');

    $t->assertTrue($auftrag->isFulfilledBy(
        Scenario::make()->territories($halten(range(1, 24), 1))->rest(2)->build(),
        1,
    ), '24 Gebiete');
});

$t->test('18 Gebiete zählen nur mit Mindestbesatzung', function ($t) use ($halten) {
    $auftrag = new Mission(0, Mission::GEBIETE_18_DOPPELT);

    $duenn = Scenario::make()
        ->territories($halten(range(1, 20), 1, 1))
        ->rest(2)
        ->build();
    $t->assertFalse($auftrag->isFulfilledBy($duenn, 1), '20 Gebiete, aber je eine Einheit');

    $gemischt = Scenario::make()
        ->territories($halten(range(1, 17), 1, 2) + $halten(range(18, 20), 1, 1))
        ->rest(2)
        ->build();
    $t->assertFalse($auftrag->isFulfilledBy($gemischt, 1), 'erst 17 doppelt besetzt');
    $t->assertSame(
        '17 von 18 Gebieten mit mindestens 2 Einheiten',
        $auftrag->progressFor($gemischt, 1),
    );

    $voll = Scenario::make()
        ->territories($halten(range(1, 18), 1, 2))
        ->rest(2)
        ->build();
    $t->assertTrue($auftrag->isFulfilledBy($voll, 1), '18 Gebiete mit je zwei Einheiten');
});

// ----------------------------------------------------------------------
// Vernichtungsauftrag und Ersatzregel
// ----------------------------------------------------------------------

$t->test('der Vernichtungsauftrag zählt nur, wenn man selbst zuschlägt', function ($t) {
    $auftrag = new Mission(0, Mission::ARMEE_VERNICHTEN, 2);

    $lebt = Scenario::make()->players(3)->rest(1)->build();
    $t->assertFalse($auftrag->isFulfilledBy($lebt, 1), 'Spieler 2 lebt noch');

    $selbst = Scenario::make()->players(3)->rest(1)->eliminated(2, 1)->build();
    $t->assertTrue($auftrag->isFulfilledBy($selbst, 1), 'Spieler 1 hat es getan');
});

$t->test('räumt ein anderer das Ziel ab, gilt die Ersatzregel', function ($t) use ($halten) {
    $auftrag = new Mission(0, Mission::ARMEE_VERNICHTEN, 2);

    // Spieler 3 hat Spieler 2 ausgeschaltet - fuer Spieler 1 zaehlt jetzt "24 Gebiete".
    $wenig = Scenario::make()
        ->players(3)
        ->territories($halten(range(1, 20), 1))
        ->rest(3)
        ->eliminated(2, 3)
        ->build();
    $t->assertTrue($auftrag->fallsBackToTerritories($wenig, 1), 'Ersatzregel greift');
    $t->assertFalse($auftrag->isFulfilledBy($wenig, 1), '20 Gebiete reichen nicht');
    $t->assertSame('20 von 24 Gebieten', $auftrag->progressFor($wenig, 1));

    $viel = Scenario::make()
        ->players(3)
        ->territories($halten(range(1, 24), 1))
        ->rest(3)
        ->eliminated(2, 3)
        ->build();
    $t->assertTrue($auftrag->isFulfilledBy($viel, 1), '24 Gebiete erfüllen die Ersatzregel');
});

$t->test('ein Auftrag auf die eigene Armee wird zur Ersatzregel', function ($t) use ($halten) {
    $auftrag = new Mission(0, Mission::ARMEE_VERNICHTEN, 1);

    $game = Scenario::make()
        ->territories($halten(range(1, 24), 1))
        ->rest(2)
        ->build();

    $t->assertTrue($auftrag->fallsBackToTerritories($game, 1), 'eigene Armee');
    $t->assertTrue($auftrag->isFulfilledBy($game, 1), '24 Gebiete zählen stattdessen');
    $t->assertTrue(
        str_contains((string) $auftrag->noteFor($game, 1), 'eigene Armee'),
        'der Hinweis erklärt die Ersatzregel',
    );
    $t->assertSame(null, $auftrag->noteFor($game, 2), 'für andere gilt der Auftrag normal');
});

$t->test('ein ausgeschiedener Spieler gewinnt nicht mehr', function ($t) use ($halten) {
    $game = Scenario::make()
        ->players(3)
        ->territories($halten(range(1, 24), 2))
        ->rest(3)
        ->eliminated(2, 3)
        ->build();

    // Der Zustand waere widerspruechlich, aber die Pruefung muss ihn abfangen.
    $t->assertFalse((new Mission(0, Mission::GEBIETE_24))->isFulfilledBy($game, 2));
});

// ----------------------------------------------------------------------
// Sieg im laufenden Spiel
// ----------------------------------------------------------------------

$t->test('wer seinen Auftrag durch eine Eroberung erfüllt, gewinnt sofort', function ($t) use ($halten) {
    $game = Scenario::make()
        ->territories($halten(range(1, 23), 1, 4) + [24 => [2, 1]])
        ->rest(2)
        ->phase(Phase::Attack)
        ->mission(1, Mission::GEBIETE_24)
        ->dice([6, 6, 6, 1])
        ->build();

    $t->assertFalse($game->isFinished(), 'vorher läuft die Partie');
    $game->attack(1, 23, 24, 3);

    $t->assertTrue($game->isFinished(), 'die Partie ist entschieden');
    $t->assertSame(1, $game->winnerPlayerId(), 'Spieler 1 gewinnt');
    $t->assertSame(24, $game->territoryCountOf(1), '24 Gebiete');

    $aktionen = array_column($game->logEntries(), 'action');
    $t->assertTrue(in_array('mission_victory', $aktionen, true), 'der Sieg steht im Bericht');
});

$t->test('auch Verstärken kann einen Auftrag erfüllen', function ($t) use ($halten) {
    $game = Scenario::make()
        ->territories($halten(range(1, 17), 1, 2) + [18 => [1, 1]])
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(3)
        ->mission(1, Mission::GEBIETE_18_DOPPELT)
        ->build();

    $game->reinforce(1, 18, 1);

    $t->assertTrue($game->isFinished(), '18 Gebiete mit je zwei Einheiten');
    $t->assertSame(1, $game->winnerPlayerId());
});

$t->test('ein fremder geheimer Auftrag gewinnt nicht', function ($t) use ($halten) {
    $game = Scenario::make()
        ->territories($halten(range(1, 24), 1, 2))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(3)
        ->mission(2, Mission::GEBIETE_24)   // gehoert Spieler 2, nicht Spieler 1
        ->build();

    $game->reinforce(1, 1, 1);

    $t->assertFalse($game->isFinished(), 'Spieler 1 erfüllt einen fremden Auftrag nicht');
    $t->assertSame(null, $game->winnerPlayerId());
});

$t->test('ein offener Auftrag gilt für alle', function ($t) use ($halten) {
    $game = Scenario::make()
        ->territories($halten(range(1, 24), 1, 2))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(3)
        ->openMission(Mission::GEBIETE_24)
        ->build();

    $t->assertSame(1, count($game->missionsFor(1)), 'Spieler 1 sieht ihn');
    $t->assertSame(1, count($game->missionsFor(2)), 'Spieler 2 auch');

    $game->reinforce(1, 1, 1);

    $t->assertTrue($game->isFinished(), 'der Erste, der ihn erfüllt, gewinnt');
    $t->assertSame(1, $game->winnerPlayerId());
});

$t->test('ohne Aufträge bleibt es bei der Welteroberung', function ($t) use ($halten) {
    $game = Scenario::make()
        ->territories($halten(range(1, 24), 1, 2))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(3)
        ->build();

    $game->reinforce(1, 1, 1);

    $t->assertFalse($game->isFinished(), '24 Gebiete entscheiden nichts');
    $t->assertSame([], $game->missionsFor(1), 'diese Partie hat keine Aufträge');
});

// ----------------------------------------------------------------------
// Austeilen beim Start
// ----------------------------------------------------------------------

/** @return list<Player> */
$aufstellung = static function (int $n): array {
    $colors  = ['#c0392b', '#2980b9', '#27ae60', '#8e44ad', '#f39c12', '#16a085'];
    $players = [];
    for ($i = 1; $i <= $n; $i++) {
        $players[] = new Player($i, $i, "Spieler $i", $colors[$i - 1], $i - 1);
    }

    return $players;
};

$starten = static function (int $n, bool $hotseat) use ($aufstellung): Game {
    return Game::start(
        1,
        'Testpartie',
        MapFixture::world(),
        $aufstellung($n),
        new FixedDice(array_fill(0, 200, 6)),
        $hotseat,
    );
};

$t->test('im Hotseat liegen drei Aufträge offen aus', function ($t) use ($starten) {
    $game = $starten(4, true);

    $t->assertSame(3, count($game->missions()), 'drei Aufträge');
    foreach ($game->missions() as $mission) {
        $t->assertTrue($mission->isOpen(), 'kein Auftrag hat einen Besitzer');
    }
    // Jeder Spieler sieht dieselben drei.
    $t->assertSame(3, count($game->missionsFor(1)));
    $t->assertSame(3, count($game->missionsFor(4)));
});

$t->test('sonst bekommt jeder genau einen geheimen Auftrag', function ($t) use ($starten) {
    $game = $starten(4, false);

    $t->assertSame(4, count($game->missions()), 'einer je Spieler');
    foreach ([1, 2, 3, 4] as $pid) {
        $eigene = $game->missionsFor($pid);
        $t->assertSame(1, count($eigene), "Spieler $pid sieht genau einen");
        $t->assertSame($pid, $eigene[0]->ownerPlayerId, 'und zwar seinen eigenen');
    }
});

$t->test('niemand bekommt den Auftrag auf die eigene Armee', function ($t) use ($starten) {
    // Zufall ist im Spiel, also oft genug ziehen.
    for ($i = 0; $i < 50; $i++) {
        foreach ($starten(6, false)->missions() as $mission) {
            $t->assertFalse(
                $mission->key === Mission::ARMEE_VERNICHTEN
                    && $mission->targetPlayerId === $mission->ownerPlayerId,
                'kein Auftrag zielt auf die eigene Armee',
            );
        }
    }
});

$t->test('kein Auftrag ist in der Startaufstellung schon erfüllt', function ($t) use ($starten) {
    // Der kritische Fall: bei zwei Spielern bekommt jeder 21 Gebiete, davon
    // 19 mit zwei Einheiten - "18 Gebiete mit Mindestbesatzung" waere sonst
    // vor dem ersten Wurf gewonnen.
    foreach ([2, 3, 6] as $anzahl) {
        foreach ([true, false] as $hotseat) {
            for ($i = 0; $i < 25; $i++) {
                $game = $starten($anzahl, $hotseat);
                $t->assertFalse($game->isFinished(), "$anzahl Spieler, Hotseat: " . var_export($hotseat, true));
                foreach (array_keys($game->players()) as $pid) {
                    $t->assertSame(
                        null,
                        $game->fulfilledMissionOf($pid),
                        "Spieler $pid hat zu Beginn nichts erfüllt",
                    );
                }
            }
        }
    }
});

$t->test('die Aufträge sind nach dem Start zum Speichern vorgemerkt', function ($t) use ($starten) {
    $game = $starten(3, false);

    $t->assertSame([0, 1, 2], $game->changedMissions(), 'alle drei');

    $game->clearChanges();
    $t->assertSame([], $game->changedMissions(), 'danach nichts mehr');
});
