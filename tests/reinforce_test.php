<?php

declare(strict_types=1);

/** @var Risiko\Tests\Tester $t */

use Risiko\Domain\Phase;
use Risiko\Tests\Scenario;

$t->group('Verstärkung');

/** @param list<int> $ids */
$own = static function (array $ids, int $player, int $armies = 1): array {
    $out = [];
    foreach ($ids as $id) {
        $out[$id] = [$player, $armies];
    }

    return $out;
};

$t->test('mindestens drei Einheiten, auch bei wenig Gebieten', function ($t) use ($own) {
    $game = Scenario::make()
        ->territories($own([1, 2], 1))
        ->rest(2)
        ->build();
    $t->assertSame(3, $game->reinforcementsFor(1), 'Verstärkung');
});

$t->test('Gebiete durch drei, abgerundet', function ($t) use ($own) {
    // 11 Gebiete in Asien, kein vollstaendiger Kontinent -> 11/3 = 3
    $game = Scenario::make()
        ->territories($own([27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37], 1))
        ->rest(2)
        ->build();
    $t->assertSame(11, $game->territoryCountOf(1), 'Gebiete');
    $t->assertSame(3, $game->reinforcementsFor(1), 'Verstärkung');
});

$t->test('Kontinentbonus nur bei Vollbesitz', function ($t) use ($own) {
    $ohne = Scenario::make()
        ->territories($own([39, 40, 41], 1))
        ->rest(2)
        ->build();
    $t->assertSame(3, $ohne->reinforcementsFor(1), 'Australien unvollständig');

    $mit = Scenario::make()
        ->territories($own([39, 40, 41, 42], 1))
        ->rest(2)
        ->build();
    $t->assertSame(5, $mit->reinforcementsFor(1), 'Australien komplett: 3 + 2');
});

$t->test('alle Kontinente ergeben 14 + 24', function ($t) {
    $game = Scenario::make()->rest(1)->build();
    $t->assertSame(42, $game->territoryCountOf(1), 'Gebiete');
    $t->assertSame(24, $game->continentBonusFor(1), 'Summe aller Boni');
    $t->assertSame(38, $game->reinforcementsFor(1), 'Verstärkung');
});

$t->test('Einheiten landen auf dem gewählten Gebiet', function ($t) use ($own) {
    $game = Scenario::make()
        ->territories($own([1], 1))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(5)
        ->build();

    $game->reinforce(1, 1, 3);
    $t->assertSame(4, $game->stateOf(1)->armies(), 'Einheiten auf Alaska');
    $t->assertSame(2, $game->reinforcePool(), 'Rest im Vorrat');
    $t->assertSame([1], $game->changedTerritories(), 'geändertes Gebiet');
});

$t->test('fremdes Gebiet kann nicht verstärkt werden', function ($t) use ($own) {
    $game = Scenario::make()
        ->territories($own([1], 1))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(5)
        ->build();

    $t->assertViolation(static fn () => $game->reinforce(1, 4, 1), 'gehört dir nicht');
});

$t->test('mehr setzen als im Vorrat ist nicht möglich', function ($t) use ($own) {
    $game = Scenario::make()
        ->territories($own([1], 1))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(2)
        ->build();

    $t->assertViolation(static fn () => $game->reinforce(1, 1, 3), 'nur noch 2');
});

$t->test('die Phase endet erst, wenn der Vorrat leer ist', function ($t) use ($own) {
    $game = Scenario::make()
        ->territories($own([1], 1))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(2)
        ->build();

    $t->assertViolation(static fn () => $game->endPhase(1), 'noch 2 Einheiten setzen');

    $game->reinforce(1, 1, 2);
    $game->endPhase(1);
    $t->assertSame(Phase::Attack, $game->phase(), 'Phase nach dem Setzen');
});

$t->test('wer nicht am Zug ist, verstärkt nicht', function ($t) use ($own) {
    $game = Scenario::make()
        ->territories($own([1], 1))
        ->rest(2)
        ->phase(Phase::Reinforce)
        ->pool(5)
        ->build();

    $t->assertViolation(static fn () => $game->reinforce(2, 4, 1), 'nicht am Zug');
});

$t->test('verstärken geht nicht in der Angriffsphase', function ($t) use ($own) {
    $game = Scenario::make()
        ->territories($own([1], 1))
        ->rest(2)
        ->phase(Phase::Attack)
        ->pool(5)
        ->build();

    $t->assertViolation(static fn () => $game->reinforce(1, 1, 1), 'Verstärkung');
});
