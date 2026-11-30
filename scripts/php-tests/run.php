<?php
declare(strict_types=1);

/**
 * Minimal runner for the PHP tests: `npm run test:php`.
 *
 * Every *.test.php file in this directory registers cases with test(); they
 * run against SQLite in memory, so nothing here needs MySQL, Docker or the
 * network. The end-to-end proof against the real stack is the Playwright
 * suite on staging.
 */

error_reporting(E_ALL);
ini_set("display_errors", "1");

final class ExpectationFailed extends Exception
{
}

/** @var array<int, array{0: string, 1: callable}> */
$GLOBALS["__tests"] = [];

function test(string $name, callable $fn): void
{
    $GLOBALS["__tests"][] = [$name, $fn];
}

function describeValue(mixed $value): string
{
    $text = var_export($value, true);
    return strlen($text) > 400 ? substr($text, 0, 400) . "…" : $text;
}

function expectSame(mixed $expected, mixed $actual, string $message = ""): void
{
    if ($expected !== $actual) {
        throw new ExpectationFailed(trim($message . "\n  expected: " . describeValue($expected) . "\n  actual:   " . describeValue($actual)));
    }
}

function expectTrue(bool $condition, string $message = "expected true"): void
{
    if (!$condition) {
        throw new ExpectationFailed($message);
    }
}

function expectContains(string $needle, string $haystack, string $message = ""): void
{
    if (!str_contains($haystack, $needle)) {
        throw new ExpectationFailed(trim($message . "\n  missing: " . describeValue($needle) . "\n  in:      " . describeValue($haystack)));
    }
}

function expectNotContains(string $needle, string $haystack, string $message = ""): void
{
    if (str_contains($haystack, $needle)) {
        throw new ExpectationFailed(trim($message . "\n  unexpected: " . describeValue($needle) . "\n  in:         " . describeValue($haystack)));
    }
}

/** @param class-string<Throwable> $class */
function expectThrows(string $class, callable $fn): Throwable
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $class) {
            return $e;
        }
        throw new ExpectationFailed("expected $class, got " . get_class($e) . ": " . $e->getMessage());
    }
    throw new ExpectationFailed("expected $class, nothing was thrown");
}

function memoryDb(): PDO
{
    return new PDO("sqlite::memory:", null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

$filter = $argv[1] ?? "";
foreach (glob(__DIR__ . "/*.test.php") ?: [] as $file) {
    require $file;
}

// The report goes straight to the console stream, not through PHP's output
// layer, so code under test can still call header() as it does on a server.
function out(string $text): void
{
    fwrite(STDOUT, $text);
}

$failed = 0;
$ran = 0;
foreach ($GLOBALS["__tests"] as [$name, $fn]) {
    if ($filter !== "" && !str_contains($name, $filter)) {
        continue;
    }
    $ran++;
    try {
        $fn();
        out("  ok   $name\n");
    } catch (Throwable $e) {
        $failed++;
        out("  FAIL $name\n       " . str_replace("\n", "\n       ", $e->getMessage()) . "\n");
        if (!$e instanceof ExpectationFailed) {
            out("       at " . $e->getFile() . ":" . $e->getLine() . "\n");
        }
    }
}

out("\n" . ($ran - $failed) . " passed, $failed failed\n");
exit($failed === 0 && $ran > 0 ? 0 : 1);
