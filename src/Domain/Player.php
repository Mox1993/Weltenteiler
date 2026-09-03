<?php

declare(strict_types=1);

namespace Risiko\Domain;

/**
 * Ein Sitzplatz in einer Partie.
 *
 * Ein Spieler ohne Partie existiert nicht, deshalb gibt es kein eigenes
 * Repository - Player wird immer zusammen mit Game geladen und gespeichert.
 */
final class Player
{
    public function __construct(
        public readonly int $id,
        public readonly ?int $userId,
        public readonly string $displayName,
        public readonly string $color,
        public readonly int $turnOrder,
        private bool $eliminated = false,
        private ?int $eliminatedBy = null,
        public readonly bool $isAi = false,
    ) {
    }

    public function isEliminated(): bool
    {
        return $this->eliminated;
    }

    /**
     * Wer diesen Spieler ausgeschaltet hat.
     *
     * Braucht der Vernichtungsauftrag: erfuellt ist er nur, wenn man selbst
     * zugeschlagen hat. Raeumt ein anderer das Ziel ab, greift die Ersatzregel
     * aus Mission::fallsBackToTerritories().
     */
    public function eliminatedBy(): ?int
    {
        return $this->eliminatedBy;
    }

    /** Nur Game darf ausscheiden lassen - alles andere geht ueber die Aggregatwurzel. */
    public function eliminate(int $byPlayerId): void
    {
        $this->eliminated   = true;
        $this->eliminatedBy = $byPlayerId;
    }
}
