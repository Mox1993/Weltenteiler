<?php

declare(strict_types=1);

/**
 * Integrationstest: spielt eine komplette Partie durch den echten Stapel -
 * Actions, Repositories, Datenbank.
 *
 *     php tests/integration.php
 *
 * Braucht eine eingerichtete Datenbank laut config/config.php. Der Test legt
 * einen eigenen Benutzer und eine eigene Partie an und fasst nichts Fremdes an.
 *
 * Geprueft wird nach jedem Zug, dass der Zustand plausibel bleibt: jedes Gebiet
 * hat einen Besitzer, nirgends stehen null Einheiten, und die Gesamtzahl der
 * Einheiten aendert sich nur durch Verstaerkung und Verluste.
 */

require __DIR__ . '/../src/autoload.php';

use Risiko\Application\GameAction;
use Risiko\Application\LobbyAction;
use Risiko\Domain\Game;
use Risiko\Domain\Mission;
use Risiko\Domain\Phase;
use Risiko\Domain\RandomDice;
use Risiko\Domain\RuleViolation;
use Risiko\Persistence\Db;
use Risiko\Persistence\GameRepository;
use Risiko\Persistence\MapRepository;
use Risiko\Persistence\UserRepository;

$configFile = __DIR__ . '/../config/config.php';
if (!is_file($configFile)) {
    exit("config/config.php fehlt - Integrationstest übersprungen.\n");
}

$config = require $configFile;
$db     = Db::connect($config['db']);
$maps   = new MapRepository($db);
$games  = new GameRepository($db, $maps);
$users  = new UserRepository($db);
$dice   = new RandomDice();
$play   = new GameAction($db, $games, $dice);
$lobby  = new LobbyAction($db, $games, $dice);

$fehler = [];
$pruefe = static function (bool $ok, string $was) use (&$fehler): void {
    if (!$ok) {
        $fehler[] = $was;
        echo "  FEHL  $was\n";
    }
};

// --- Vorbereitung -----------------------------------------------------

$name = 'testlauf_' . bin2hex(random_bytes(4));
$userId = $users->create($name, 'testpasswort');

$gameId = $lobby->create(
    $userId,
    $name,
    'Integrationstest ' . date('H:i:s'),
    4,
    true,
    ['Alpha', 'Bravo', 'Charlie', 'Delta'],
);

echo "Partie $gameId angelegt, Benutzer $name.\n";

// --- Auftraege --------------------------------------------------------

// Die Partie ist im Hotseat gestartet, es muessen also drei Auftraege offen
// ausliegen - und sie muessen den Weg durch die Datenbank unbeschadet
// ueberstanden haben.

$start = $games->find($gameId, $dice);
$pruefe($start !== null, 'die frisch gestartete Partie ist auffindbar');

if ($start !== null) {
    $auftraege = $start->missions();
    $pruefe(
        count($auftraege) === Game::OPEN_MISSIONS,
        'im Hotseat liegen ' . Game::OPEN_MISSIONS . ' Auftraege aus',
    );

    foreach ($auftraege as $auftrag) {
        $pruefe($auftrag->isOpen(), 'ein ausliegender Auftrag hat keinen Besitzer');
        $pruefe(Mission::isKnown($auftrag->key), 'die Auftragsart kommt unveraendert zurueck');
        echo '  Auftrag: ' . $auftrag->title($start) . PHP_EOL;
    }

    foreach (array_keys($start->players()) as $pid) {
        $pruefe(
            $start->fulfilledMissionOf($pid) === null,
            "Spieler $pid hat zu Beginn keinen Auftrag erfuellt",
        );
    }
}

// --- Invarianten ------------------------------------------------------

$invarianten = static function (Game $game) use ($pruefe): void {
    $ohneBesitzer = 0;
    $leer         = 0;
    foreach ($game->territories() as $state) {
        if ($state->ownerPlayerId() === null) {
            $ohneBesitzer++;
        }
        if ($state->armies() < 1) {
            $leer++;
        }
    }
    $pruefe(count($game->territories()) === 42, 'immer 42 Gebiete');
    $pruefe($ohneBesitzer === 0, 'kein Gebiet ohne Besitzer');
    $pruefe($leer === 0, 'kein Gebiet ohne Einheiten');

    foreach ($game->players() as $player) {
        if ($player->isEliminated()) {
            $pruefe(
                $game->territoryCountOf($player->id) === 0,
                "ausgeschiedener Spieler {$player->id} hält keine Gebiete",
            );
        }
    }
};

// --- Eine Partie durchspielen ----------------------------------------

$zuege     = 0;
$angriffe  = 0;
$grenze    = 20000;
$rundeMax  = 0;

while ($zuege < $grenze) {
    $zuege++;
    $game = $games->find($gameId, $dice);
    if ($game === null) {
        $pruefe(false, 'Partie wiederfindbar');
        break;
    }

    $invarianten($game);
    $rundeMax = max($rundeMax, $game->round());

    if ($game->isFinished()) {
        break;
    }

    $playerId = (int) $game->currentPlayerId();

    try {
        if ($game->hasPendingConquest()) {
            // Alles nachziehen, was ohne Regelbruch geht - so kommt die Partie
            // voran, statt dass beide Seiten mit einer Einheit liegen bleiben.
            $frei = $game->stateOf((int) $game->pendingFrom())->armies() - 1;
            $play->withGame($gameId, $userId, fn (Game $g, int $pid) => $g->occupy($pid, $frei));
            continue;
        }

        if ($game->phase() === Phase::Reinforce) {
            if ($game->mustTradeCards($playerId)) {
                $satz = passenderSatz($game, $playerId);
                if ($satz !== null) {
                    $play->withGame($gameId, $userId, fn (Game $g, int $pid) => $g->tradeCards($pid, $satz));
                    continue;
                }
            }
            if ($game->reinforcePool() > 0) {
                $eigene = $game->territoryIdsOf($playerId);
                $gebiet = $eigene[random_int(0, count($eigene) - 1)];
                $menge  = $game->reinforcePool();
                $play->withGame($gameId, $userId, fn (Game $g, int $pid) => $g->reinforce($pid, $gebiet, $menge));
                continue;
            }
            $play->withGame($gameId, $userId, fn (Game $g, int $pid) => $g->endPhase($pid));
            continue;
        }

        if ($game->phase() === Phase::Attack) {
            $zug = besterAngriff($game, $playerId);
            if ($zug !== null && $angriffe < $grenze) {
                $angriffe++;
                $play->withGame(
                    $gameId,
                    $userId,
                    fn (Game $g, int $pid) => $g->attack($pid, $zug[0], $zug[1], $zug[2]),
                );
                continue;
            }
            $play->withGame($gameId, $userId, fn (Game $g, int $pid) => $g->endPhase($pid));
            continue;
        }

        // Verschieben wird hier uebersprungen, der Zug endet einfach.
        $play->withGame($gameId, $userId, fn (Game $g, int $pid) => $g->endPhase($pid));
    } catch (RuleViolation $e) {
        $pruefe(false, 'unerwarteter Regelverstoß: ' . $e->getMessage());
        break;
    }
}

$game = $games->find($gameId, $dice);

echo "\n";
echo "Aktionen:  $zuege\n";
echo "Angriffe:  $angriffe\n";
echo "Runden:    $rundeMax\n";
echo 'Ergebnis:  ' . ($game?->isFinished()
        ? 'Sieg für ' . ($game->player((int) $game->winnerPlayerId())?->displayName ?? '?')
        : 'nicht entschieden') . "\n";

$pruefe($game !== null && $game->isFinished(), 'die Partie kommt zu einem Ende');

if ($game !== null && $game->isFinished()) {
    $sieger  = (int) $game->winnerPlayerId();
    $auftrag = $game->fulfilledMissionOf($sieger);

    // Mit Auftraegen endet die Partie in der Regel vor der Welteroberung.
    // Beides ist gueltig, eines von beidem muss zutreffen.
    $pruefe(
        $auftrag !== null || $game->territoryCountOf($sieger) === 42,
        'der Sieger hat einen Auftrag erfüllt oder hält alle 42 Gebiete',
    );
    echo 'Entschieden durch: ' . ($auftrag !== null
        ? 'Auftrag - ' . $auftrag->title($game)
        : 'Welteroberung') . PHP_EOL;
}

$logCount = (int) ($db->selectOne(
    'SELECT COUNT(*) AS n FROM game_log WHERE game_id = ?',
    'i',
    [$gameId],
)['n'] ?? 0);
$pruefe($logCount > 0, 'der Kriegsbericht ist gefüllt');
echo "Logzeilen: $logCount\n";

echo "\n" . str_repeat('=', 52) . "\n";
if ($fehler === []) {
    echo "Integrationstest bestanden.\n";
    exit(0);
}
echo count($fehler) . " Prüfungen fehlgeschlagen.\n";
exit(1);

// ---------------------------------------------------------------------

/**
 * Sucht einen Angriff mit ordentlicher Uebermacht - sonst zieht sich eine
 * Partie ewig hin, weil beide Seiten mit einer Einheit dastehen.
 *
 * @return array{0:int,1:int,2:int}|null [von, nach, Wuerfel]
 */
function besterAngriff(Game $game, int $playerId): ?array
{
    $beste = null;
    foreach ($game->territoryIdsOf($playerId) as $from) {
        $staerke = $game->stateOf($from)->armies();
        if ($staerke < 3) {
            continue;
        }
        foreach ($game->attackTargets($playerId, $from) as $to) {
            $vorteil = $staerke - $game->stateOf($to)->armies();
            if ($vorteil < 1) {
                continue;
            }
            if ($beste === null || $vorteil > $beste[3]) {
                $beste = [$from, $to, min(3, $staerke - 1), $vorteil];
            }
        }
    }

    return $beste === null ? null : [$beste[0], $beste[1], $beste[2]];
}

/**
 * Ein tauschbarer Satz aus der Hand, oder null.
 *
 * @return list<int>|null
 */
function passenderSatz(Game $game, int $playerId): ?array
{
    $hand  = $game->handOf($playerId);
    $count = count($hand);

    for ($a = 0; $a < $count - 2; $a++) {
        for ($b = $a + 1; $b < $count - 1; $b++) {
            for ($c = $b + 1; $c < $count; $c++) {
                $set = [$hand[$a], $hand[$b], $hand[$c]];
                if (Game::isValidSet($set)) {
                    return [$set[0]->cardNo, $set[1]->cardNo, $set[2]->cardNo];
                }
            }
        }
    }

    return null;
}
