<?php

declare(strict_types=1);

/**
 * Alle Regeltests. Aufruf aus dem Projektwurzelverzeichnis:
 *
 *     php tests/run.php
 *
 * Keine Datenbank, kein Browser, keine externen Pakete.
 */

require __DIR__ . '/../src/autoload.php';

use Risiko\Tests\Tester;

$t = new Tester();

require __DIR__ . '/map_test.php';
require __DIR__ . '/combat_test.php';
require __DIR__ . '/reinforce_test.php';
require __DIR__ . '/attack_test.php';
require __DIR__ . '/fortify_test.php';
require __DIR__ . '/cards_test.php';
require __DIR__ . '/turn_test.php';
require __DIR__ . '/setup_test.php';
require __DIR__ . '/mission_test.php';

exit($t->summary());
