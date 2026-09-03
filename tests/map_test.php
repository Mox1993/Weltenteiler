<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Tests\MapFixture;

$t->group('WorldMap');

$t->test('42 Gebiete, 6 Kontinente', function ($t) {
    $map = MapFixture::world();
    $t->assertSame(42, count($map->territories()), 'Gebiete');
    $t->assertSame(6, count($map->continents()), 'Kontinente');
});

$t->test('Nachbarschaften sind symmetrisch', function ($t) {
    $map = MapFixture::world();
    foreach ($map->territoryIds() as $a) {
        foreach ($map->neighbours($a) as $b) {
            $t->assertTrue(
                $map->areNeighbours($b, $a),
                $map->territory($b)->name . ' grenzt zurueck an ' . $map->territory($a)->name
            );
        }
    }
});

$t->test('83 Grenzen, kein Gebiet ohne Nachbarn', function ($t) {
    $map   = MapFixture::world();
    $edges = 0;
    foreach ($map->territoryIds() as $a) {
        $n = count($map->neighbours($a));
        $t->assertTrue($n > 0, $map->territory($a)->name . ' hat Nachbarn');
        $edges += $n;
    }
    $t->assertSame(83, intdiv($edges, 2), 'Grenzen');
});

$t->test('die Karte ist zusammenhaengend', function ($t) {
    $map       = MapFixture::world();
    $reachable = $map->reachable(1, static fn (int $tid): bool => true);
    $t->assertSame(41, count($reachable), 'von Alaska aus erreichbar');
});

$t->test('Kontinentgroessen und Boni stimmen', function ($t) {
    $map      = MapFixture::world();
    $expected = [
        1 => [9, 5], 2 => [4, 2], 3 => [7, 5],
        4 => [6, 3], 5 => [12, 7], 6 => [4, 2],
    ];
    $continents = $map->continents();
    foreach ($expected as $cid => [$size, $bonus]) {
        $c = $continents[$cid];
        $t->assertSame($size, count($c->territoryIds), $c->name . ' Groesse');
        $t->assertSame($bonus, $c->bonus, $c->name . ' Bonus');
    }
});

$t->test('Alaska grenzt an Kamtschatka, nicht an Ontario', function ($t) {
    $map = MapFixture::world();
    $t->assertTrue($map->areNeighbours(1, 30), 'Alaska - Kamtschatka');
    $t->assertFalse($map->areNeighbours(1, 5), 'Alaska - Ontario');
});

$t->test('connected laeuft nur ueber passierbare Gebiete', function ($t) {
    $map   = MapFixture::world();
    $mine  = [1 => true, 4 => true, 5 => true];
    $pass  = static fn (int $tid): bool => isset($mine[$tid]);
    $t->assertTrue($map->connected(1, 5, $pass), 'Alaska - Alberta - Ontario');

    $mine2 = [1 => true, 5 => true];
    $pass2 = static fn (int $tid): bool => isset($mine2[$tid]);
    $t->assertFalse($map->connected(1, 5, $pass2), 'ohne Alberta kein Weg');
});
