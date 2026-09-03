#!/usr/bin/env python3
"""Erzeugt sql/schema.sql fuer das Risiko-Browserspiel.

Aufruf aus dem Projektwurzelverzeichnis:

    python3 tools/gen_schema.py

Erweiterungen gegenueber der ersten Fassung:
  * territories.card_symbol  - Kartensymbol als Stammdatum (14/14/14)
  * game_cards               - Kartenstapel und Handkarten pro Partie
  * games.card_sets_traded   - Zaehler fuer die klassische Progression
  * games.pending_*          - Zwischenzustand nach einer Eroberung
"""

import os

OUT_PATH = os.path.join("sql", "schema.sql")

CONTINENTS = [
    (1, "Nordamerika", 5),
    (2, "Südamerika", 2),
    (3, "Europa", 5),
    (4, "Afrika", 3),
    (5, "Asien", 7),
    (6, "Australien", 2),
]

# (id, name, svg_id, continent_id)
TERRITORIES = [
    (1,  "Alaska",                "t_alaska",        1),
    (2,  "Nordwest-Territorium",  "t_nwterritorium", 1),
    (3,  "Grönland",             "t_groenland",     1),
    (4,  "Alberta",               "t_alberta",       1),
    (5,  "Ontario",               "t_ontario",       1),
    (6,  "Quebec",                "t_quebec",        1),
    (7,  "Weststaaten",           "t_weststaaten",   1),
    (8,  "Oststaaten",            "t_oststaaten",    1),
    (9,  "Mittelamerika",         "t_mittelamerika", 1),
    (10, "Venezuela",             "t_venezuela",     2),
    (11, "Peru",                  "t_peru",          2),
    (12, "Brasilien",             "t_brasilien",     2),
    (13, "Argentinien",           "t_argentinien",   2),
    (14, "Island",                "t_island",        3),
    (15, "Skandinavien",          "t_skandinavien",  3),
    (16, "Großbritannien",       "t_grossbrit",     3),
    (17, "Nordeuropa",            "t_nordeuropa",    3),
    (18, "Ukraine",               "t_ukraine",       3),
    (19, "Westeuropa",            "t_westeuropa",    3),
    (20, "Südeuropa",            "t_suedeuropa",    3),
    (21, "Nordafrika",            "t_nordafrika",    4),
    (22, "Ägypten",              "t_aegypten",      4),
    (23, "Ostafrika",             "t_ostafrika",     4),
    (24, "Kongo",                 "t_kongo",         4),
    (25, "Südafrika",            "t_suedafrika",    4),
    (26, "Madagaskar",            "t_madagaskar",    4),
    (27, "Ural",                  "t_ural",          5),
    (28, "Sibirien",              "t_sibirien",      5),
    (29, "Jakutien",              "t_jakutien",      5),
    (30, "Kamtschatka",           "t_kamtschatka",   5),
    (31, "Irkutsk",               "t_irkutsk",       5),
    (32, "Mongolei",              "t_mongolei",      5),
    (33, "Japan",                 "t_japan",         5),
    (34, "Afghanistan",           "t_afghanistan",   5),
    (35, "China",                 "t_china",         5),
    (36, "Mittlerer Osten",       "t_mittlererost",  5),
    (37, "Indien",                "t_indien",        5),
    (38, "Siam",                  "t_siam",          5),
    (39, "Indonesien",            "t_indonesien",    6),
    (40, "Neuguinea",             "t_neuguinea",     6),
    (41, "Westaustralien",        "t_westaustral",   6),
    (42, "Ostaustralien",         "t_ostaustral",    6),
]

NAME_BY_ID = {t[0]: t[1] for t in TERRITORIES}
ID_BY_NAME = {t[1]: t[0] for t in TERRITORIES}

# Die svg_id verknuepft ein Gebiet mit seiner Form in tools/gen_map.py. Sie ist
# reine Generatorsache und steht deshalb weder in der Datenbank noch im
# PHP-Code - dort laeuft alles ueber die Gebiets-ID.
ID_BY_SVG = {t[2]: t[0] for t in TERRITORIES}

# Kartensymbole reihum: 42 Gebiete ergeben genau 14 / 14 / 14.
SYMBOLS = ["infanterie", "kavallerie", "artillerie"]


def symbol_for(tid):
    return SYMBOLS[(tid - 1) % 3]


# Nachbarschaften nur in EINE Richtung notiert - der Generator spiegelt sie.
NEIGHBOURS = {
    "Alaska": ["Nordwest-Territorium", "Alberta", "Kamtschatka"],
    "Nordwest-Territorium": ["Alberta", "Ontario", "Grönland"],
    "Grönland": ["Ontario", "Quebec", "Island"],
    "Alberta": ["Ontario", "Weststaaten"],
    "Ontario": ["Quebec", "Weststaaten", "Oststaaten"],
    "Quebec": ["Oststaaten"],
    "Weststaaten": ["Oststaaten", "Mittelamerika"],
    "Oststaaten": ["Mittelamerika"],
    "Mittelamerika": ["Venezuela"],

    "Venezuela": ["Peru", "Brasilien"],
    "Peru": ["Brasilien", "Argentinien"],
    "Brasilien": ["Argentinien", "Nordafrika"],

    "Island": ["Skandinavien", "Großbritannien"],
    "Skandinavien": ["Großbritannien", "Nordeuropa", "Ukraine"],
    "Großbritannien": ["Nordeuropa", "Westeuropa"],
    "Nordeuropa": ["Ukraine", "Südeuropa", "Westeuropa"],
    "Ukraine": ["Südeuropa", "Ural", "Afghanistan", "Mittlerer Osten"],
    "Westeuropa": ["Südeuropa", "Nordafrika"],
    "Südeuropa": ["Nordafrika", "Ägypten", "Mittlerer Osten"],

    "Nordafrika": ["Ägypten", "Ostafrika", "Kongo"],
    "Ägypten": ["Ostafrika", "Mittlerer Osten"],
    "Ostafrika": ["Kongo", "Südafrika", "Madagaskar", "Mittlerer Osten"],
    "Kongo": ["Südafrika"],
    "Südafrika": ["Madagaskar"],

    "Ural": ["Sibirien", "China", "Afghanistan"],
    "Sibirien": ["Jakutien", "Irkutsk", "Mongolei", "China"],
    "Jakutien": ["Kamtschatka", "Irkutsk"],
    "Kamtschatka": ["Irkutsk", "Mongolei", "Japan"],
    "Irkutsk": ["Mongolei"],
    "Mongolei": ["Japan", "China"],
    "Afghanistan": ["China", "Indien", "Mittlerer Osten"],
    "China": ["Indien", "Siam"],
    "Mittlerer Osten": ["Indien"],
    "Indien": ["Siam"],
    "Siam": ["Indonesien"],

    "Indonesien": ["Neuguinea", "Westaustralien"],
    "Neuguinea": ["Westaustralien", "Ostaustralien"],
    "Westaustralien": ["Ostaustralien"],
}


def build_pairs():
    pairs = set()
    for a, others in NEIGHBOURS.items():
        for b in others:
            ia, ib = ID_BY_NAME[a], ID_BY_NAME[b]
            pairs.add((ia, ib))
            pairs.add((ib, ia))
    return sorted(pairs)


def sanity_check(pairs):
    """Jedes Gebiet muss mindestens einen Nachbarn haben, Symmetrie muss stimmen."""
    seen = {}
    for a, b in pairs:
        seen.setdefault(a, set()).add(b)
    missing = [NAME_BY_ID[t[0]] for t in TERRITORIES if t[0] not in seen]
    if missing:
        raise SystemExit("Ohne Nachbarn: " + ", ".join(missing))
    for a, bs in seen.items():
        for b in bs:
            if a not in seen.get(b, set()):
                raise SystemExit(f"Unsymmetrisch: {NAME_BY_ID[a]} -> {NAME_BY_ID[b]}")
    if any(a == b for a, b in pairs):
        raise SystemExit("Ein Gebiet grenzt an sich selbst.")
    return seen


def connectivity_check(seen):
    """Die Karte muss ein einziger zusammenhaengender Graph sein."""
    start = TERRITORIES[0][0]
    stack, visited = [start], {start}
    while stack:
        cur = stack.pop()
        for nb in seen[cur]:
            if nb not in visited:
                visited.add(nb)
                stack.append(nb)
    if len(visited) != len(TERRITORIES):
        lost = [NAME_BY_ID[t[0]] for t in TERRITORIES if t[0] not in visited]
        raise SystemExit("Nicht erreichbar: " + ", ".join(lost))


def esc(s):
    return s.replace("'", "''")


FIXTURE_PATH = os.path.join("tests", "MapFixture.php")


def write_fixture(seen):
    """Dieselben Stammdaten als PHP - damit Regeltests ohne Datenbank laufen."""
    out = []
    w = out.append
    w("<?php")
    w("")
    w("declare(strict_types=1);")
    w("")
    w("namespace Risiko\\Tests;")
    w("")
    w("use Risiko\\Domain\\CardSymbol;")
    w("use Risiko\\Domain\\Continent;")
    w("use Risiko\\Domain\\Territory;")
    w("use Risiko\\Domain\\WorldMap;")
    w("")
    w("/**")
    w(" * Die echte Weltkarte als Testfixture.")
    w(" * Erzeugt von tools/gen_schema.py - nicht von Hand nachpflegen.")
    w(" */")
    w("final class MapFixture")
    w("{")
    w("    public static function world(): WorldMap")
    w("    {")
    w("        $territories = [];")
    for tid, name, svg, cid in TERRITORIES:
        w(f"        $territories[{tid}] = new Territory({tid}, "
          f"'{esc(name)}', {cid}, CardSymbol::from('{symbol_for(tid)}'));")
    w("")
    w("        $continents = [];")
    for cid, cname, bonus in CONTINENTS:
        members = [str(t[0]) for t in TERRITORIES if t[3] == cid]
        w(f"        $continents[{cid}] = new Continent({cid}, '{esc(cname)}', "
          f"{bonus}, [{', '.join(members)}]);")
    w("")
    w("        $adjacency = [")
    for tid, _, _, _ in TERRITORIES:
        nb = ", ".join(str(n) for n in sorted(seen[tid]))
        w(f"            {tid} => [{nb}],")
    w("        ];")
    w("")
    w("        return new WorldMap($territories, $continents, $adjacency);")
    w("    }")
    w("}")

    os.makedirs(os.path.dirname(FIXTURE_PATH), exist_ok=True)
    with open(FIXTURE_PATH, "w", encoding="utf-8", newline="\n") as f:
        f.write("\n".join(out) + "\n")


def main():
    pairs = build_pairs()
    seen = sanity_check(pairs)
    connectivity_check(seen)

    out = []
    w = out.append

    w("-- ============================================================")
    w("-- Risiko-Browserspiel  |  Schema + Stammdaten")
    w("-- MySQL / MariaDB, InnoDB, utf8mb4")
    w("-- Erzeugt von tools/gen_schema.py - nicht von Hand nachpflegen.")
    w("-- ============================================================")
    w("")
    w("SET NAMES utf8mb4;")
    w("SET FOREIGN_KEY_CHECKS = 0;")
    w("")
    w("DROP TABLE IF EXISTS game_log;")
    w("DROP TABLE IF EXISTS game_missions;")
    w("DROP TABLE IF EXISTS game_cards;")
    w("DROP TABLE IF EXISTS game_territories;")
    w("DROP TABLE IF EXISTS players;")
    w("DROP TABLE IF EXISTS games;")
    w("DROP TABLE IF EXISTS territory_neighbors;")
    w("DROP TABLE IF EXISTS territories;")
    w("DROP TABLE IF EXISTS continents;")
    w("DROP TABLE IF EXISTS users;")
    w("")
    w("SET FOREIGN_KEY_CHECKS = 1;")
    w("")

    w("-- ------------------------------------------------------------")
    w("-- 1. Stammdaten der Karte (statisch, spielunabhaengig)")
    w("-- ------------------------------------------------------------")
    w("")
    w("""CREATE TABLE continents (
    id          TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    name        VARCHAR(40)      NOT NULL,
    bonus       TINYINT UNSIGNED NOT NULL COMMENT 'Zusatzeinheiten bei Vollbesitz'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;""")
    w("")
    w("""CREATE TABLE territories (
    id           TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    name         VARCHAR(40)      NOT NULL,
    continent_id TINYINT UNSIGNED NOT NULL,
    card_symbol  ENUM('infanterie','kavallerie','artillerie') NOT NULL
                 COMMENT 'Symbol der zugehoerigen Ereigniskarte',
    KEY idx_territories_continent (continent_id),
    CONSTRAINT fk_territories_continent
        FOREIGN KEY (continent_id) REFERENCES continents (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;""")
    w("")
    w("""CREATE TABLE territory_neighbors (
    territory_id TINYINT UNSIGNED NOT NULL,
    neighbor_id  TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (territory_id, neighbor_id),
    CONSTRAINT fk_neigh_from FOREIGN KEY (territory_id) REFERENCES territories (id),
    CONSTRAINT fk_neigh_to   FOREIGN KEY (neighbor_id)  REFERENCES territories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COMMENT='Beide Richtungen sind eingetragen - Abfragen brauchen kein OR.';""")
    w("")

    w("-- ------------------------------------------------------------")
    w("-- 2. Accounts")
    w("-- ------------------------------------------------------------")
    w("")
    w("""CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL COMMENT 'password_hash(), PASSWORD_DEFAULT',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;""")
    w("")

    w("-- ------------------------------------------------------------")
    w("-- 3. Partien")
    w("-- ------------------------------------------------------------")
    w("")
    w("""CREATE TABLE games (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(60)  NOT NULL,
    status            ENUM('lobby','running','finished') NOT NULL DEFAULT 'lobby',
    phase             ENUM('reinforce','attack','fortify') NOT NULL DEFAULT 'reinforce',
    current_player_id INT UNSIGNED NULL COMMENT 'players.id - NULL solange Lobby',
    round_no          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    reinforce_pool    SMALLINT UNSIGNED NOT NULL DEFAULT 0
                      COMMENT 'noch zu setzende Einheiten in der Verstaerkungsphase',
    conquered_this_turn TINYINT(1) NOT NULL DEFAULT 0
                      COMMENT 'steuert die Kartenvergabe am Zugende',
    card_sets_traded  SMALLINT UNSIGNED NOT NULL DEFAULT 0
                      COMMENT 'Anzahl bereits getauschter Saetze - klassische Progression',
    pending_from      TINYINT UNSIGNED NULL
                      COMMENT 'Eroberung schwebt: Ausgangsgebiet',
    pending_to        TINYINT UNSIGNED NULL
                      COMMENT 'Eroberung schwebt: erobertes Gebiet',
    pending_min       TINYINT UNSIGNED NULL
                      COMMENT 'Eroberung schwebt: Mindestzahl nachrueckender Einheiten',
    max_players       TINYINT UNSIGNED NOT NULL DEFAULT 6,
    hotseat           TINYINT(1) NOT NULL DEFAULT 0
                      COMMENT '1 = alle Spieler an einem Rechner',
    winner_player_id  INT UNSIGNED NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                      ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_games_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;""")
    w("")
    w("""CREATE TABLE players (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    game_id      INT UNSIGNED NOT NULL,
    user_id      INT UNSIGNED NULL COMMENT 'NULL = Hotseat-Sitzplatz oder KI',
    display_name VARCHAR(32)  NOT NULL,
    color        CHAR(7)      NOT NULL COMMENT 'Hex, z.B. #c0392b - direkt als SVG-fill',
    turn_order   TINYINT UNSIGNED NOT NULL,
    is_eliminated TINYINT(1)  NOT NULL DEFAULT 0,
    eliminated_by INT UNSIGNED NULL
                 COMMENT 'players.id des Angreifers - fuer den Vernichtungsauftrag.
                          Bewusst ohne Fremdschluessel: eine selbstbezuegliche
                          Kaskade laesst InnoDB nicht zuverlaessig zu, und die
                          Zeile verschwindet ohnehin mit der Partie.',
    is_ai        TINYINT(1)   NOT NULL DEFAULT 0,
    UNIQUE KEY uq_players_order (game_id, turn_order),
    KEY idx_players_game (game_id),
    KEY idx_players_user (user_id),
    CONSTRAINT fk_players_game FOREIGN KEY (game_id) REFERENCES games (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_players_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;""")
    w("")
    w("""CREATE TABLE game_territories (
    game_id         INT UNSIGNED     NOT NULL,
    territory_id    TINYINT UNSIGNED NOT NULL,
    owner_player_id INT UNSIGNED     NULL,
    armies          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (game_id, territory_id),
    KEY idx_gt_owner (game_id, owner_player_id),
    CONSTRAINT fk_gt_game  FOREIGN KEY (game_id)      REFERENCES games (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_gt_terr  FOREIGN KEY (territory_id) REFERENCES territories (id),
    CONSTRAINT fk_gt_owner FOREIGN KEY (owner_player_id) REFERENCES players (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COMMENT='Der eigentliche Spielzustand. 42 Zeilen pro Partie.';""")
    w("")
    w("""CREATE TABLE game_cards (
    game_id         INT UNSIGNED     NOT NULL,
    card_no         TINYINT UNSIGNED NOT NULL COMMENT '1..44, stabil innerhalb der Partie',
    territory_id    TINYINT UNSIGNED NULL COMMENT 'NULL = Joker',
    owner_player_id INT UNSIGNED     NULL,
    state           ENUM('deck','hand','discard') NOT NULL DEFAULT 'deck',
    deck_pos        TINYINT UNSIGNED NOT NULL COMMENT 'Ziehreihenfolge, klein zuerst',
    PRIMARY KEY (game_id, card_no),
    KEY idx_cards_hand (game_id, owner_player_id),
    KEY idx_cards_deck (game_id, state, deck_pos),
    CONSTRAINT fk_cards_game  FOREIGN KEY (game_id)      REFERENCES games (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_cards_terr  FOREIGN KEY (territory_id) REFERENCES territories (id),
    CONSTRAINT fk_cards_owner FOREIGN KEY (owner_player_id) REFERENCES players (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COMMENT='42 Gebietskarten + 2 Joker je Partie. Symbol steht in territories.';""")
    w("")
    w("""CREATE TABLE game_missions (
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
  COMMENT='Missionskarten. Ohne Eintrag spielt die Partie auf Welteroberung.';""")
    w("")
    w("""CREATE TABLE game_log (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    game_id    INT UNSIGNED    NOT NULL,
    round_no   SMALLINT UNSIGNED NOT NULL,
    player_id  INT UNSIGNED    NULL,
    action     VARCHAR(24)     NOT NULL COMMENT 'reinforce|attack|fortify|end_phase|...',
    payload    JSON            NULL COMMENT 'Wuerfel, Gebiete, Verluste',
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_log_game (game_id, id),
    CONSTRAINT fk_log_game FOREIGN KEY (game_id) REFERENCES games (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;""")
    w("")

    w("-- ------------------------------------------------------------")
    w("-- 4. Stammdaten einspielen")
    w("-- ------------------------------------------------------------")
    w("")
    w("INSERT INTO continents (id, name, bonus) VALUES")
    rows = [f"    ({i}, '{esc(n)}', {b})" for i, n, b in CONTINENTS]
    w(",\n".join(rows) + ";")
    w("")

    w("INSERT INTO territories (id, name, continent_id, card_symbol) VALUES")
    rows = []
    current_cont = None
    cont_names = {c[0]: c[1] for c in CONTINENTS}
    for tid, name, svg, cid in TERRITORIES:
        if cid != current_cont:
            rows.append(f"    -- {cont_names[cid]}")
            current_cont = cid
        rows.append(
            f"    ({tid:>2}, '{esc(name)}', {cid}, '{symbol_for(tid)}'),"
        )
    body = "\n".join(rows)
    # letztes Komma durch Semikolon ersetzen
    body = body[::-1].replace(",", ";", 1)[::-1]
    w(body)
    w("")

    w(f"-- {len(pairs)} Eintraege = {len(pairs)//2} Grenzen, jeweils beidseitig")
    w("INSERT INTO territory_neighbors (territory_id, neighbor_id) VALUES")
    lines = []
    for tid, _, _, _ in TERRITORIES:
        nb = sorted(seen[tid])
        vals = ", ".join(f"({tid},{n})" for n in nb)
        lines.append((vals, NAME_BY_ID[tid]))
    fixed = []
    for i, (vals, comment) in enumerate(lines):
        sep = ";" if i == len(lines) - 1 else ","
        fixed.append(f"    {vals}{sep}  -- {comment}")
    w("\n".join(fixed))
    w("")

    w("-- ------------------------------------------------------------")
    w("-- 5. Nuetzliche Abfragen")
    w("-- ------------------------------------------------------------")
    w("--")
    w("-- Verstaerkung berechnen (Gebiete/3, min. 3) - Kontinentboni separat:")
    w("--   SELECT GREATEST(3, FLOOR(COUNT(*)/3)) FROM game_territories")
    w("--    WHERE game_id = ? AND owner_player_id = ?;")
    w("--")
    w("-- Komplett besessene Kontinente eines Spielers:")
    w("--   SELECT c.id, c.bonus FROM continents c")
    w("--     JOIN territories t ON t.continent_id = c.id")
    w("--     JOIN game_territories gt ON gt.territory_id = t.id AND gt.game_id = ?")
    w("--    GROUP BY c.id, c.bonus")
    w("--   HAVING SUM(gt.owner_player_id = ?) = COUNT(*);")
    w("--")
    w("-- Grenzt A an B?")
    w("--   SELECT 1 FROM territory_neighbors")
    w("--    WHERE territory_id = ? AND neighbor_id = ?;")
    w("--")
    w("-- Naechste Karte vom Stapel:")
    w("--   SELECT card_no FROM game_cards")
    w("--    WHERE game_id = ? AND state = 'deck'")
    w("--    ORDER BY deck_pos LIMIT 1;")

    sql = "\n".join(out) + "\n"
    os.makedirs(os.path.dirname(OUT_PATH), exist_ok=True)
    with open(OUT_PATH, "w", encoding="utf-8", newline="\n") as f:
        f.write(sql)

    write_fixture(seen)

    print(f"{OUT_PATH} geschrieben: {len(TERRITORIES)} Gebiete, "
          f"{len(CONTINENTS)} Kontinente, {len(pairs)//2} Grenzen")
    for cid, cname, bonus in CONTINENTS:
        n = sum(1 for t in TERRITORIES if t[3] == cid)
        print(f"  {cname:<14} {n:>2} Gebiete, Bonus {bonus}")
    for sym in SYMBOLS:
        n = sum(1 for t in TERRITORIES if symbol_for(t[0]) == sym)
        print(f"  Kartensymbol {sym:<11} {n:>2}x")


if __name__ == "__main__":
    main()
