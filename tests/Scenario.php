<?php

declare(strict_types=1);

namespace Risiko\Tests;

use Risiko\Domain\Card;
use Risiko\Domain\CardState;
use Risiko\Domain\CardSymbol;
use Risiko\Domain\Dice;
use Risiko\Domain\FixedDice;
use Risiko\Domain\Game;
use Risiko\Domain\GameStatus;
use Risiko\Domain\Mission;
use Risiko\Domain\Phase;
use Risiko\Domain\Player;
use Risiko\Domain\TerritoryState;
use Risiko\Domain\WorldMap;

/**
 * Baukasten fuer Regeltests.
 *
 * Nutzt bewusst Game::fromStorage() - das ist genau der Weg, den auch das
 * Repository nimmt: ein bereits gueltiger Zustand wird uebernommen, ohne
 * dass die Aufstellungsregeln dazwischenfunken.
 */
final class Scenario
{
    private WorldMap $map;
    private Phase $phase       = Phase::Attack;
    private int $currentPlayer = 1;
    private int $playerCount   = 2;
    private int $round         = 1;
    private int $reinforcePool = 0;
    private int $cardSetsTraded = 0;
    private bool $conquered    = false;
    private ?Dice $dice        = null;

    /** @var array<int,array{0:int,1:int}> Gebiets-ID => [Spieler, Einheiten] */
    private array $spec = [];

    private int $defaultOwner  = 2;
    private int $defaultArmies = 1;

    /** @var array<int,Card> */
    private array $cards = [];

    /** @var array<int,Mission> */
    private array $missions = [];

    /** @var array<int,int> Spieler-ID => wer ihn ausgeschaltet hat */
    private array $eliminated = [];

    public function __construct(?WorldMap $map = null)
    {
        $this->map = $map ?? MapFixture::world();
    }

    public static function make(): self
    {
        return new self();
    }

    /** @param array<int,array{0:int,1:int}> $spec Gebiets-ID => [Spieler, Einheiten] */
    public function territories(array $spec): self
    {
        $this->spec = $spec;

        return $this;
    }

    public function rest(int $playerId, int $armies = 1): self
    {
        $this->defaultOwner  = $playerId;
        $this->defaultArmies = $armies;

        return $this;
    }

    public function players(int $n): self
    {
        $this->playerCount = $n;

        return $this;
    }

    public function phase(Phase $phase): self
    {
        $this->phase = $phase;

        return $this;
    }

    public function current(int $playerId): self
    {
        $this->currentPlayer = $playerId;

        return $this;
    }

    public function pool(int $n): self
    {
        $this->reinforcePool = $n;

        return $this;
    }

    public function setsTraded(int $n): self
    {
        $this->cardSetsTraded = $n;

        return $this;
    }

    public function conqueredThisTurn(bool $flag = true): self
    {
        $this->conquered = $flag;

        return $this;
    }

    /** @param list<int> $values */
    public function dice(array $values): self
    {
        $this->dice = new FixedDice($values);

        return $this;
    }

    /**
     * Handkarten setzen.
     *
     * @param list<array{0:int,1:?int,2:CardSymbol}> $cards [Nummer, Gebiet, Symbol]
     */
    public function hand(int $playerId, array $cards): self
    {
        foreach ($cards as [$no, $territoryId, $symbol]) {
            $this->cards[$no] = new Card($no, $territoryId, $symbol, $playerId, CardState::Hand, $no);
        }

        return $this;
    }

    /** @param list<array{0:int,1:?int,2:CardSymbol}> $cards */
    public function deck(array $cards): self
    {
        foreach ($cards as [$no, $territoryId, $symbol]) {
            $this->cards[$no] = new Card($no, $territoryId, $symbol, null, CardState::Deck, $no);
        }

        return $this;
    }

    /**
     * Einen geheimen Auftrag vergeben - der Empfaenger ist zugleich der
     * einzige, der ihn erfuellen kann.
     */
    public function mission(int $ownerPlayerId, string $key, ?int $targetPlayerId = null): self
    {
        $slot                  = count($this->missions);
        $this->missions[$slot] = new Mission($slot, $key, $targetPlayerId, $ownerPlayerId);

        return $this;
    }

    /** Einen offen ausliegenden Auftrag hinlegen - er gilt fuer alle. */
    public function openMission(string $key, ?int $targetPlayerId = null): self
    {
        $slot                  = count($this->missions);
        $this->missions[$slot] = new Mission($slot, $key, $targetPlayerId, null);

        return $this;
    }

    /**
     * Einen Spieler als bereits ausgeschaltet aufstellen.
     *
     * Wer zugeschlagen hat, gehoert dazu: der Vernichtungsauftrag zaehlt nur
     * fuer den, der es selbst getan hat.
     */
    public function eliminated(int $playerId, int $byPlayerId): self
    {
        $this->eliminated[$playerId] = $byPlayerId;

        return $this;
    }

    public function build(): Game
    {
        $players = [];
        $colors  = ['#c0392b', '#2980b9', '#27ae60', '#8e44ad', '#f39c12', '#16a085'];
        for ($i = 1; $i <= $this->playerCount; $i++) {
            $players[$i] = new Player($i, $i, "Spieler $i", $colors[$i - 1], $i - 1);
            if (isset($this->eliminated[$i])) {
                $players[$i]->eliminate($this->eliminated[$i]);
            }
        }

        $states = [];
        foreach ($this->map->territoryIds() as $tid) {
            if (isset($this->spec[$tid])) {
                [$owner, $armies] = $this->spec[$tid];
            } else {
                $owner  = $this->defaultOwner;
                $armies = $this->defaultArmies;
            }
            $states[$tid] = new TerritoryState($tid, $owner, $armies);
        }

        return Game::fromStorage(
            id: 1,
            name: 'Testpartie',
            map: $this->map,
            players: $players,
            territories: $states,
            cards: $this->cards,
            missions: $this->missions,
            status: GameStatus::Running,
            phase: $this->phase,
            currentPlayerId: $this->currentPlayer,
            round: $this->round,
            reinforcePool: $this->reinforcePool,
            conqueredThisTurn: $this->conquered,
            cardSetsTraded: $this->cardSetsTraded,
            pendingFrom: null,
            pendingTo: null,
            pendingMin: null,
            winnerPlayerId: null,
            hotseat: false,
            dice: $this->dice ?? new FixedDice(array_fill(0, 200, 6)),
        );
    }
}
