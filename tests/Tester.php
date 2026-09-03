<?php

declare(strict_types=1);

namespace Risiko\Tests;

use Throwable;

/**
 * Winziger Testlaeufer.
 *
 * Absichtlich ohne PHPUnit: die Regeln sollen sich mit einem blossen
 * "php tests/run.php" pruefen lassen, auch auf einem frisch entpackten
 * Uniform Server ohne Composer.
 */
final class Tester
{
    private int $passed = 0;

    /** @var list<string> */
    private array $failures = [];

    private string $group = '';

    public function group(string $name): void
    {
        $this->group = $name;
        echo "\n{$name}\n" . str_repeat('-', strlen($name)) . "\n";
    }

    public function test(string $name, callable $fn): void
    {
        try {
            $fn($this);
            $this->passed++;
            echo "  ok    {$name}\n";
        } catch (Throwable $e) {
            $this->failures[] = "{$this->group} / {$name}: " . $e->getMessage();
            echo "  FEHL  {$name}\n        " . $e->getMessage() . "\n";
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $what = ''): void
    {
        if ($expected !== $actual) {
            throw new AssertionFailed(sprintf(
                '%serwartet %s, bekommen %s',
                $what === '' ? '' : "$what: ",
                $this->dump($expected),
                $this->dump($actual),
            ));
        }
    }

    public function assertTrue(bool $value, string $what = 'Bedingung'): void
    {
        if (!$value) {
            throw new AssertionFailed("$what ist nicht wahr.");
        }
    }

    public function assertFalse(bool $value, string $what = 'Bedingung'): void
    {
        if ($value) {
            throw new AssertionFailed("$what ist nicht falsch.");
        }
    }

    /**
     * Erwartet eine RuleViolation. $needle prueft zusaetzlich die Meldung -
     * Fehlermeldungen sind hier Teil der Fachlichkeit.
     */
    public function assertViolation(callable $fn, string $needle = ''): void
    {
        try {
            $fn();
        } catch (\Risiko\Domain\RuleViolation $e) {
            if ($needle !== '' && !str_contains($e->getMessage(), $needle)) {
                throw new AssertionFailed(
                    "RuleViolation erwartet mit \"$needle\", bekommen: " . $e->getMessage()
                );
            }

            return;
        }

        throw new AssertionFailed('Es wurde keine RuleViolation geworfen.');
    }

    public function summary(): int
    {
        $failed = count($this->failures);
        echo "\n" . str_repeat('=', 52) . "\n";
        echo "{$this->passed} bestanden, {$failed} fehlgeschlagen\n";
        foreach ($this->failures as $f) {
            echo "  * $f\n";
        }

        return $failed === 0 ? 0 : 1;
    }

    private function dump(mixed $v): string
    {
        if (is_array($v)) {
            return json_encode($v, JSON_UNESCAPED_UNICODE) ?: 'array';
        }
        if (is_bool($v)) {
            return $v ? 'true' : 'false';
        }
        if ($v === null) {
            return 'null';
        }
        if (is_object($v)) {
            return get_class($v);
        }

        return var_export($v, true);
    }
}
