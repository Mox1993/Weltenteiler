<?php

declare(strict_types=1);

namespace Risiko\Domain;

use InvalidArgumentException;

/**
 * Ein Auftrag von einer Missionskarte.
 *
 * Ein Auftrag gehoert entweder einem Spieler - dann ist er geheim und nur
 * dieser Spieler gewinnt damit - oder niemandem. Ein herrenloser Auftrag liegt
 * offen aus und gewinnt fuer den, der ihn zuerst erfuellt. Im Hotseat, wo alle
 * auf denselben Bildschirm schauen, waere ein geheimer Auftrag ohnehin keiner.
 *
 * Der Auftrag hat keinen Zustand: ob er erfuellt ist, ergibt sich jederzeit
 * neu aus der Lage auf der Karte. Deshalb muss beim Speichern nie etwas
 * nachgefuehrt werden, und eine beendete Partie laesst sich hinterher immer
 * noch fragen, woran sie entschieden wurde.
 */
final class Mission
{
    public const ASIEN_SUEDAMERIKA      = 'asien_suedamerika';
    public const ASIEN_AFRIKA           = 'asien_afrika';
    public const NORDAMERIKA_AFRIKA     = 'nordamerika_afrika';
    public const NORDAMERIKA_AUSTRALIEN = 'nordamerika_australien';
    public const EUROPA_SUEDAMERIKA_X   = 'europa_suedamerika_x';
    public const EUROPA_AUSTRALIEN_X    = 'europa_australien_x';
    public const GEBIETE_24             = 'gebiete_24';
    public const GEBIETE_18_DOPPELT     = 'gebiete_18_doppelt';
    public const ARMEE_VERNICHTEN       = 'armee_vernichten';

    /** Kontinent-IDs wie in den Stammdaten - siehe sql/schema.sql. */
    private const NORDAMERIKA = 1;
    private const SUEDAMERIKA = 2;
    private const EUROPA      = 3;
    private const AFRIKA      = 4;
    private const ASIEN       = 5;
    private const AUSTRALIEN  = 6;

    /**
     * Kontinentauftraege: Pflichtkontinente und wie viele weitere frei
     * waehlbar dazukommen muessen.
     *
     * @var array<string,array{list<int>,int}>
     */
    private const CONTINENT_GOALS = [
        self::ASIEN_SUEDAMERIKA      => [[self::ASIEN, self::SUEDAMERIKA], 0],
        self::ASIEN_AFRIKA           => [[self::ASIEN, self::AFRIKA], 0],
        self::NORDAMERIKA_AFRIKA     => [[self::NORDAMERIKA, self::AFRIKA], 0],
        self::NORDAMERIKA_AUSTRALIEN => [[self::NORDAMERIKA, self::AUSTRALIEN], 0],
        self::EUROPA_SUEDAMERIKA_X   => [[self::EUROPA, self::SUEDAMERIKA], 1],
        self::EUROPA_AUSTRALIEN_X    => [[self::EUROPA, self::AUSTRALIEN], 1],
    ];

    /** Ordnungszahlen fuer den frei waehlbaren Kontinent im Auftragstext. */
    private const ORDINALS = [3 => 'dritten', 4 => 'vierten', 5 => 'fünften'];

    /** Gebiete fuer den reinen Eroberungsauftrag - auch die Ersatzregel. */
    public const TERRITORY_GOAL = 24;

    /** Gebiete fuer den Auftrag mit Mindestbesatzung. */
    public const TERRITORY_GOAL_HELD = 18;
    public const ARMIES_WHEN_HELD    = 2;

    public function __construct(
        public readonly int $slot,
        public readonly string $key,
        public readonly ?int $targetPlayerId  = null,
        public readonly ?int $ownerPlayerId = null,
    ) {
        if (!self::isKnown($key)) {
            throw new InvalidArgumentException("Unbekannter Auftrag: $key");
        }
        if ($key === self::ARMEE_VERNICHTEN && $targetPlayerId === null) {
            throw new InvalidArgumentException('Ein Vernichtungsauftrag braucht ein Ziel.');
        }
    }

    public static function isKnown(string $key): bool
    {
        return isset(self::CONTINENT_GOALS[$key])
            || $key === self::GEBIETE_24
            || $key === self::GEBIETE_18_DOPPELT
            || $key === self::ARMEE_VERNICHTEN;
    }

    /**
     * Der vollstaendige Stapel fuer diese Aufstellung.
     *
     * Sechs Kontinentauftraege, zwei Gebietsauftraege und je ein
     * Vernichtungsauftrag pro Mitspieler - wie im Brettspiel, wo die
     * Vernichtungskarten die Spielerfarben tragen.
     *
     * @param list<int> $playerIds
     * @return list<array{key:string,target:?int}>
     */
    public static function catalogue(array $playerIds): array
    {
        $out = [];
        foreach (array_keys(self::CONTINENT_GOALS) as $key) {
            $out[] = ['key' => $key, 'target' => null];
        }
        $out[] = ['key' => self::GEBIETE_24, 'target' => null];
        $out[] = ['key' => self::GEBIETE_18_DOPPELT, 'target' => null];

        foreach ($playerIds as $playerId) {
            $out[] = ['key' => self::ARMEE_VERNICHTEN, 'target' => $playerId];
        }

        return $out;
    }

    public function isOpen(): bool
    {
        return $this->ownerPlayerId === null;
    }

    // ------------------------------------------------------------------
    // Erfuellt oder nicht?
    // ------------------------------------------------------------------

    public function isFulfilledBy(Game $game, int $playerId): bool
    {
        $player = $game->player($playerId);
        if ($player === null || $player->isEliminated()) {
            return false;
        }

        return match ($this->key) {
            self::ARMEE_VERNICHTEN   => $this->armyDestroyed($game, $playerId),
            self::GEBIETE_24         => $game->territoryCountOf($playerId) >= self::TERRITORY_GOAL,
            self::GEBIETE_18_DOPPELT => $this->heldTwice($game, $playerId) >= self::TERRITORY_GOAL_HELD,
            default                  => $this->continentScore($game, $playerId) >= $this->continentGoal(),
        };
    }

    /**
     * Die Ersatzregel des Brettspiels.
     *
     * Zielt der Auftrag auf die eigene Armee oder schaltet ein anderer sie
     * aus, lautet er stattdessen "erobere 24 Gebiete". Ohne diese Regel waere
     * ein solcher Auftrag unerfuellbar - und im Hotseat, wo die Auftraege
     * offen ausliegen, trifft der erste Fall regelmaessig einen Mitspieler.
     */
    public function fallsBackToTerritories(Game $game, int $playerId): bool
    {
        if ($this->key !== self::ARMEE_VERNICHTEN) {
            return false;
        }
        if ($this->targetPlayerId === $playerId) {
            return true;
        }

        $target = $game->player((int) $this->targetPlayerId);
        if ($target === null) {
            return true;
        }

        return $target->isEliminated() && $target->eliminatedBy() !== $playerId;
    }

    private function armyDestroyed(Game $game, int $playerId): bool
    {
        if ($this->fallsBackToTerritories($game, $playerId)) {
            return $game->territoryCountOf($playerId) >= self::TERRITORY_GOAL;
        }

        $target = $game->player((int) $this->targetPlayerId);

        return $target !== null
            && $target->isEliminated()
            && $target->eliminatedBy() === $playerId;
    }

    /** Eigene Gebiete mit mindestens der geforderten Besatzung. */
    private function heldTwice(Game $game, int $playerId): int
    {
        $n = 0;
        foreach ($game->territoryIdsOf($playerId) as $tid) {
            if ($game->stateOf($tid)->armies() >= self::ARMIES_WHEN_HELD) {
                $n++;
            }
        }

        return $n;
    }

    /** Wie viele der geforderten Kontinente stehen schon? */
    private function continentScore(Game $game, int $playerId): int
    {
        [$required, $free] = self::CONTINENT_GOALS[$this->key];

        $owned = [];
        foreach ($game->continentsOf($playerId) as $continent) {
            $owned[$continent->id] = true;
        }

        $score = 0;
        foreach ($required as $continentId) {
            if (isset($owned[$continentId])) {
                $score++;
                unset($owned[$continentId]);
            }
        }

        // Was uebrig bleibt, zaehlt fuer die frei waehlbaren Kontinente.
        return $score + min($free, count($owned));
    }

    private function continentGoal(): int
    {
        [$required, $free] = self::CONTINENT_GOALS[$this->key];

        return count($required) + $free;
    }

    // ------------------------------------------------------------------
    // Text
    // ------------------------------------------------------------------

    /** Der Auftragstext, wie er auf der Karte staende. */
    public function title(Game $game): string
    {
        return match ($this->key) {
            self::ARMEE_VERNICHTEN => sprintf(
                'Vernichte die Armee von %s.',
                $this->targetName($game),
            ),
            self::GEBIETE_24 => sprintf(
                'Erobere %d Gebiete.',
                self::TERRITORY_GOAL,
            ),
            self::GEBIETE_18_DOPPELT => sprintf(
                'Erobere %d Gebiete und besetze jedes davon mit mindestens %d Einheiten.',
                self::TERRITORY_GOAL_HELD,
                self::ARMIES_WHEN_HELD,
            ),
            default => $this->continentTitle($game),
        };
    }

    /**
     * Der Zusatz, wenn fuer diesen Spieler die Ersatzregel greift.
     *
     * Ohne ihn liest sich ein offener Vernichtungsauftrag auf die eigene Armee
     * wie ein Fehler im Spiel.
     */
    public function noteFor(Game $game, int $playerId): ?string
    {
        if (!$this->fallsBackToTerritories($game, $playerId)) {
            return null;
        }

        $grund = $this->targetPlayerId === $playerId
            ? 'Das ist die eigene Armee'
            : sprintf('%s wurde von jemand anderem ausgeschaltet', $this->targetName($game));

        return sprintf(
            '%s — es gilt stattdessen: erobere %d Gebiete.',
            $grund,
            self::TERRITORY_GOAL,
        );
    }

    /** Kurzer Stand fuer die Anzeige - immer aus der Sicht eines Spielers. */
    public function progressFor(Game $game, int $playerId): string
    {
        if ($this->fallsBackToTerritories($game, $playerId)) {
            return $this->territoryProgress($game, $playerId);
        }

        return match ($this->key) {
            self::ARMEE_VERNICHTEN   => $this->targetProgress($game),
            self::GEBIETE_24         => $this->territoryProgress($game, $playerId),
            self::GEBIETE_18_DOPPELT => sprintf(
                '%d von %d Gebieten mit mindestens %d Einheiten',
                $this->heldTwice($game, $playerId),
                self::TERRITORY_GOAL_HELD,
                self::ARMIES_WHEN_HELD,
            ),
            default => sprintf(
                '%d von %d Kontinenten',
                $this->continentScore($game, $playerId),
                $this->continentGoal(),
            ),
        };
    }

    private function territoryProgress(Game $game, int $playerId): string
    {
        return sprintf(
            '%d von %d Gebieten',
            $game->territoryCountOf($playerId),
            self::TERRITORY_GOAL,
        );
    }

    private function targetProgress(Game $game): string
    {
        $target = $game->player((int) $this->targetPlayerId);
        if ($target === null) {
            return 'Ziel unbekannt';
        }
        if ($target->isEliminated()) {
            return sprintf('%s ist ausgeschaltet', $target->displayName);
        }

        return sprintf(
            '%s hält noch %d Gebiete',
            $target->displayName,
            $game->territoryCountOf($target->id),
        );
    }

    private function targetName(Game $game): string
    {
        return $game->player((int) $this->targetPlayerId)?->displayName ?? 'einem Mitspieler';
    }

    private function continentTitle(Game $game): string
    {
        [$required, $free] = self::CONTINENT_GOALS[$this->key];

        $continents = $game->map()->continents();

        $parts = [];
        foreach ($required as $continentId) {
            $parts[] = ($continents[$continentId] ?? null)?->name ?? "Kontinent $continentId";
        }
        for ($i = 0; $i < $free; $i++) {
            $parts[] = sprintf(
                'einen %s Kontinent deiner Wahl',
                self::ORDINALS[count($parts) + 1] ?? 'weiteren',
            );
        }

        return 'Erobere ' . self::joinGerman($parts) . '.';
    }

    /**
     * "A und B" beziehungsweise "A, B und C".
     *
     * @param list<string> $parts
     */
    private static function joinGerman(array $parts): string
    {
        if (count($parts) < 2) {
            return $parts[0] ?? '';
        }

        $last = array_pop($parts);

        return implode(', ', $parts) . ' und ' . $last;
    }
}
