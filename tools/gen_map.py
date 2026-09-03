#!/usr/bin/env python3
"""Erzeugt die Geometrie der schematischen Weltkarte.

Aufruf aus dem Projektwurzelverzeichnis:

    python3 tools/gen_map.py

Schreibt src/View/map_data.php - ausschliesslich Geometrie: Umriss,
Mittelpunkt und die gestrichelten Seewege. Wie ein Gebiet heisst, zu welchem
Kontinent es gehoert und welche ID es hat, steht in tools/gen_schema.py und
kommt zur Laufzeit aus der Datenbank. Hier wird es nur importiert, damit
Namen und Zuordnung an genau einer Stelle gepflegt werden.

Die Geometrie ist bewusst grob: 42 Vielecke in geografisch plausibler Lage.
Die Spiellogik interessiert sich nicht fuer die Form. Wer spaeter eine echte
Weltkarte einsetzen will, ersetzt die Vielecke unten und behaelt die svg_id
als Zuordnung.
"""

import os

from gen_schema import CONTINENTS, ID_BY_SVG, NAME_BY_ID

VIEW_W, VIEW_H = 1240, 700

# Nur Farbe und Beschriftungspunkt - die Namen kommen aus gen_schema.
CONTINENT_FILL = {
    1: "#f0d9a8",
    2: "#e3b98f",
    3: "#c9d8ef",
    4: "#e8cf9a",
    5: "#d7e7c8",
    6: "#e6c6d6",
}

CONTINENT_LABELS = {
    1: (232, 30),
    2: (334, 690),
    3: (612, 30),
    4: (622, 620),
    5: (945, 30),
    6: (1086, 690),
}

# svg_id -> Vieleck. Die Gebiets-ID steht in gen_schema.
SHAPES = [
    # --- Nordamerika ---------------------------------------------------
    ("t_alaska", [(30, 72), (122, 60), (132, 132), (40, 142)]),
    ("t_nwterritorium", [(138, 60), (262, 54), (266, 132), (140, 138)]),
    ("t_groenland", [(352, 28), (448, 36), (436, 122), (350, 116)]),
    ("t_alberta", [(140, 144), (246, 140), (246, 208), (140, 208)]),
    ("t_ontario", [(252, 138), (336, 136), (336, 208), (252, 208)]),
    ("t_quebec", [(342, 130), (428, 136), (422, 208), (342, 208)]),
    ("t_weststaaten", [(142, 212), (276, 212), (276, 288), (146, 288)]),
    ("t_oststaaten", [(282, 212), (392, 216), (376, 288), (282, 288)]),
    ("t_mittelamerika", [(152, 292), (288, 292), (302, 356), (206, 362), (160, 336)]),
    # --- Südamerika ----------------------------------------------------
    ("t_venezuela", [(246, 372), (352, 368), (358, 432), (250, 434)]),
    ("t_peru", [(246, 442), (322, 440), (328, 532), (252, 532)]),
    ("t_brasilien", [(332, 438), (428, 444), (422, 548), (336, 542)]),
    ("t_argentinien", [(266, 542), (348, 548), (336, 662), (276, 656)]),
    # --- Europa ---------------------------------------------------------
    ("t_island", [(480, 90), (538, 88), (542, 138), (484, 140)]),
    ("t_skandinavien", [(560, 46), (636, 42), (642, 122), (566, 126)]),
    ("t_grossbrit", [(480, 150), (540, 150), (546, 206), (484, 206)]),
    ("t_nordeuropa", [(560, 134), (642, 132), (646, 206), (564, 208)]),
    ("t_ukraine", [(652, 58), (748, 64), (742, 206), (654, 206)]),
    ("t_westeuropa", [(490, 214), (572, 212), (576, 286), (494, 288)]),
    ("t_suedeuropa", [(582, 214), (662, 212), (664, 284), (586, 286)]),
    # --- Afrika ---------------------------------------------------------
    ("t_nordafrika", [(500, 300), (642, 296), (646, 406), (506, 412)]),
    ("t_aegypten", [(650, 298), (732, 300), (734, 376), (654, 378)]),
    ("t_ostafrika", [(656, 384), (742, 388), (746, 482), (662, 478)]),
    ("t_kongo", [(560, 420), (650, 418), (652, 496), (564, 498)]),
    ("t_suedafrika", [(576, 506), (666, 504), (656, 592), (586, 590)]),
    ("t_madagaskar", [(700, 496), (746, 500), (750, 568), (704, 564)]),
    # --- Asien ----------------------------------------------------------
    ("t_ural", [(756, 58), (836, 58), (840, 176), (758, 176)]),
    ("t_sibirien", [(846, 50), (936, 48), (940, 176), (850, 176)]),
    ("t_jakutien", [(946, 44), (1042, 48), (1044, 120), (948, 120)]),
    ("t_kamtschatka", [(1050, 50), (1132, 52), (1136, 190), (1054, 188)]),
    ("t_irkutsk", [(946, 128), (1042, 128), (1044, 192), (948, 192)]),
    ("t_mongolei", [(900, 198), (1042, 198), (1046, 266), (904, 266)]),
    ("t_japan", [(1076, 200), (1142, 202), (1146, 272), (1080, 270)]),
    ("t_afghanistan", [(758, 184), (852, 184), (854, 266), (760, 266)]),
    ("t_china", [(862, 274), (1004, 272), (1008, 356), (866, 358)]),
    ("t_mittlererost", [(752, 274), (852, 274), (854, 360), (754, 360)]),
    ("t_indien", [(862, 366), (952, 366), (946, 458), (866, 456)]),
    ("t_siam", [(960, 366), (1036, 368), (1040, 440), (964, 438)]),
    # --- Australien ------------------------------------------------------
    ("t_indonesien", [(984, 456), (1060, 458), (1064, 530), (988, 528)]),
    ("t_neuguinea", [(1074, 452), (1150, 454), (1154, 522), (1078, 518)]),
    ("t_westaustral", [(1000, 546), (1080, 548), (1084, 640), (1004, 638)]),
    ("t_ostaustral", [(1090, 542), (1170, 544), (1174, 646), (1094, 644)]),
]

SEA_ROUTES = [
    ("t_groenland", "t_island"),
    ("t_brasilien", "t_nordafrika"),
    ("t_ostafrika", "t_mittlererost"),
    ("t_siam", "t_indonesien"),
    ("t_suedeuropa", "t_aegypten"),
    ("t_westeuropa", "t_nordafrika"),
    ("t_ostafrika", "t_madagaskar"),
    ("t_suedafrika", "t_madagaskar"),
    ("t_kamtschatka", "t_japan"),
    ("t_mongolei", "t_japan"),
    ("t_mittelamerika", "t_venezuela"),
]

# Alaska und Kamtschatka liegen an gegenueberliegenden Kartenraendern.
# Eine durchgehende Linie liefe quer ueber die halbe Welt, deshalb zwei Stummel.
WRAP_ROUTE = ("t_alaska", "t_kamtschatka")


def path_d(points):
    head = f"M{points[0][0]} {points[0][1]}"
    rest = " ".join(f"L{x} {y}" for x, y in points[1:])
    return f"{head} {rest} Z"


def centroid(points):
    """Flaechenschwerpunkt - fuer die Truppenzahl in der Mitte des Gebiets."""
    a = cx = cy = 0.0
    n = len(points)
    for i in range(n):
        x0, y0 = points[i]
        x1, y1 = points[(i + 1) % n]
        cross = x0 * y1 - x1 * y0
        a += cross
        cx += (x0 + x1) * cross
        cy += (y0 + y1) * cross
    a *= 0.5
    if abs(a) < 1e-9:                       # entartetes Vieleck
        return (sum(p[0] for p in points) / n, sum(p[1] for p in points) / n)
    return (cx / (6 * a), cy / (6 * a))


def build():
    """svg_id -> {tid, cx, cy, d}."""
    data = {}
    for svg_id, pts in SHAPES:
        cx, cy = centroid(pts)
        data[svg_id] = {
            "tid": ID_BY_SVG[svg_id],
            "d": path_d(pts),
            "cx": round(cx, 1),
            "cy": round(cy, 1),
        }
    return data


def sea_segments(data):
    """Alle gestrichelten Verbindungen als (x1, y1, x2, y2, Beschriftung)."""
    def name(svg_id):
        return NAME_BY_ID[data[svg_id]["tid"]]

    segs = []
    for a, b in SEA_ROUTES:
        pa, pb = data[a], data[b]
        segs.append((pa["cx"], pa["cy"], pb["cx"], pb["cy"],
                     f"{name(a)} - {name(b)}"))
    left, right = data[WRAP_ROUTE[0]], data[WRAP_ROUTE[1]]
    segs.append((left["cx"], left["cy"], 4, left["cy"],
                 f"{name(WRAP_ROUTE[0])} - {name(WRAP_ROUTE[1])} (Kartenrand)"))
    segs.append((right["cx"], right["cy"], VIEW_W - 4, right["cy"],
                 f"{name(WRAP_ROUTE[1])} - {name(WRAP_ROUTE[0])} (Kartenrand)"))
    return segs


def write_php(data, path):
    out = []
    w = out.append
    w("<?php")
    w("/**")
    w(" * Geometrie der schematischen Weltkarte.")
    w(" * Erzeugt von tools/gen_map.py - nicht von Hand nachpflegen.")
    w(" *")
    w(" * Nur Form und Lage. Name, Kontinent und Kartensymbol eines Gebiets")
    w(" * stehen in der Datenbank und kommen ueber WorldMap - sonst muesste man")
    w(" * jeden Namen an zwei Stellen pflegen.")
    w(" *")
    w(" * @return array{width:int, height:int, continents:array, sea:list,")
    w(" *               territories:array<int,array{d:string,cx:float,cy:float}>}")
    w(" */")
    w("return [")
    w(f"    'width'  => {VIEW_W},")
    w(f"    'height' => {VIEW_H},")
    w("    'continents' => [")
    for cid, cname, _bonus in CONTINENTS:
        x, y = CONTINENT_LABELS[cid]
        w(f"        {cid} => ['name' => '{cname}', 'fill' => '{CONTINENT_FILL[cid]}',"
          f" 'x' => {x}, 'y' => {y}],")
    w("    ],")
    w("    'sea' => [")
    for x1, y1, x2, y2, note in sea_segments(data):
        w(f"        [{x1}, {y1}, {x2}, {y2}],  // {note}")
    w("    ],")
    w("    'territories' => [")
    for svg_id, entry in sorted(data.items(), key=lambda kv: kv[1]["tid"]):
        w(f"        {entry['tid']} => [")
        w(f"            'cx' => {entry['cx']},")
        w(f"            'cy' => {entry['cy']},")
        w(f"            'd'  => '{entry['d']}',")
        w(f"        ],  // {NAME_BY_ID[entry['tid']]}")
    w("    ],")
    w("];")

    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf-8", newline="\n") as f:
        f.write("\n".join(out) + "\n")


def main():
    if len(SHAPES) != 42:
        raise SystemExit(f"Es sind {len(SHAPES)} Formen definiert, erwartet werden 42.")

    svg_ids = [s[0] for s in SHAPES]
    if len(set(svg_ids)) != len(svg_ids):
        raise SystemExit("Doppelte svg_id.")

    # Die Formen muessen genau die Gebiete abdecken, die gen_schema kennt -
    # sonst faellt eine Umbenennung erst im Browser auf.
    unbekannt = [s for s in svg_ids if s not in ID_BY_SVG]
    if unbekannt:
        raise SystemExit(f"Formen ohne Gebiet in gen_schema: {', '.join(unbekannt)}")
    fehlend = [s for s in ID_BY_SVG if s not in svg_ids]
    if fehlend:
        raise SystemExit(f"Gebiete ohne Form: {', '.join(fehlend)}")

    data = build()
    write_php(data, os.path.join("src", "View", "map_data.php"))
    print(f"map_data.php geschrieben: {len(SHAPES)} Gebiete, "
          f"{len(SEA_ROUTES) + 2} Seewege")


if __name__ == "__main__":
    main()
