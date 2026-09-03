-- ============================================================
-- Nachtrag: Missionskarten
-- ============================================================
--
-- Nur fuer bestehende Installationen. Eine frische Datenbank braucht das
-- nicht - sql/schema.sql enthaelt beides bereits, setzt dabei aber alle
-- Tabellen zurueck.
--
--   mysql -u root -p risiko < sql/migration_missionen.sql
--
-- Laufende Partien bleiben unberuehrt: sie bekommen keine Auftraege und
-- spielen weiter auf Welteroberung. Auftraege gibt es ab der naechsten
-- neu gestarteten Partie.

SET NAMES utf8mb4;

ALTER TABLE players
    ADD COLUMN eliminated_by INT UNSIGNED NULL
        COMMENT 'players.id des Angreifers - fuer den Vernichtungsauftrag'
        AFTER is_eliminated;

CREATE TABLE IF NOT EXISTS game_missions (
    game_id          INT UNSIGNED     NOT NULL,
    slot             TINYINT UNSIGNED NOT NULL COMMENT 'laufende Nummer innerhalb der Partie',
    mission_key      VARCHAR(32)      NOT NULL COMMENT 'Auftragsart, siehe src/Domain/Mission.php',
    target_player_id INT UNSIGNED     NULL COMMENT 'nur beim Vernichtungsauftrag',
    owner_player_id  INT UNSIGNED     NULL COMMENT 'NULL = liegt offen aus und gilt fuer alle',
    PRIMARY KEY (game_id, slot),
    KEY idx_missions_owner (game_id, owner_player_id),
    CONSTRAINT fk_missions_game   FOREIGN KEY (game_id) REFERENCES games (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_missions_target FOREIGN KEY (target_player_id) REFERENCES players (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_missions_owner  FOREIGN KEY (owner_player_id) REFERENCES players (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COMMENT='Missionskarten. Ohne Eintrag spielt die Partie auf Welteroberung.';
