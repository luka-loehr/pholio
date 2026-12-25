<?php

declare(strict_types=1);

/**
 * Plain PHP test runner, no PHPUnit.
 *
 * As a script it runs every tests/*Test.php in a fresh PHP process:
 *
 *   php tests/run.php [--only Config,Cli] [--require-node]
 *
 * A test file passes with exit code 0 and fails otherwise. A line starting with
 * "SKIP:" marks skipped work; --require-node turns skips into failures
 * (the test prints a "SKIP: node" style reason; the flag rejects any skip).
 *
 * Included from a test file (`require __DIR__ . '/run.php';`) it defines the
 * helpers below instead and prints a summary when the file ends:
 *
 *   test(string $name, callable $fn)
 *   assert_same(mixed $expected, mixed $actual, string $message = '')
 *   assert_true(bool $condition, string $message = '')
 *   assert_contains(string $needle, string $haystack, string $message = '')
 *   assert_throws(string $class, callable $fn, ?string $messageContains = null): Throwable
 *   skip(string $reason)       skip the current test
 *   skip_all(string $reason)   skip the rest of the file, exit 0
 *   pcre2_supports_full_highlighting(): bool
 *   require_full_pcre2_or_skip(string $why, bool $wholeFile = false)
 *
 * PCRE2 older than 10.43 simplifies some syntax colours (src/lib/Highlight/OnigRegex.php), so the committed
 * expected output cannot match there. Tests that compare such output call require_full_pcre2_or_skip(), which
 * skips on an old PCRE2, or fails when the environment sets PHOLIO_REQUIRE_PCRE2=1.
 */

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    exit(pholio_run_suite(array_slice($argv, 1)));
}

if (!function_exists('test')) {
    final class TestFailure extends \Exception
    {
    }

    final class TestSkipped extends \Exception
    {
    }

    /** @var array{pass:int, fail:int, skip:int} */
    $GLOBALS['pholio_test_counts'] = ['pass' => 0, 'fail' => 0, 'skip' => 0];

    register_shutdown_function(static function (): void {
        $c = $GLOBALS['pholio_test_counts'];
        if ($c['pass'] + $c['fail'] + $c['skip'] === 0) {
            return;
        }
        printf("%d passed, %d failed, %d skipped\n", $c['pass'], $c['fail'], $c['skip']);
        if ($c['fail'] > 0) {
            exit(1);
        }
    });

    function test(string $name, callable $fn): void
    {
        try {
            $fn();
            $GLOBALS['pholio_test_counts']['pass']++;
            echo "ok   {$name}\n";
        } catch (TestSkipped $e) {
            $GLOBALS['pholio_test_counts']['skip']++;
            echo "SKIP: {$name}: {$e->getMessage()}\n";
        } catch (\Throwable $e) {
            $GLOBALS['pholio_test_counts']['fail']++;
            $detail = $e instanceof TestFailure ? $e->getMessage() : get_class($e) . ': ' . $e->getMessage()
                . ' at ' . $e->getFile() . ':' . $e->getLine();
            echo "FAIL {$name}\n     " . str_replace("\n", "\n     ", $detail) . "\n";
        }
    }

    function assert_same(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $show = static fn(mixed $v): string => var_export($v, true);
            throw new TestFailure(($message !== '' ? $message . "\n" : '') . 'expected ' . $show($expected) . "\n     got      " . $show($actual));
        }
    }

    function assert_true(bool $condition, string $message = ''): void
    {
        if (!$condition) {
            throw new TestFailure($message !== '' ? $message : 'expected true');
        }
    }

    function assert_contains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new TestFailure(($message !== '' ? $message . "\n" : '') . 'expected to contain ' . var_export($needle, true) . "\n     in " . var_export($haystack, true));
        }
    }

    function assert_throws(string $class, callable $fn, ?string $messageContains = null): \Throwable
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            if (!$e instanceof $class) {
                throw new TestFailure("expected {$class}, got " . get_class($e) . ': ' . $e->getMessage());
            }
            if ($messageContains !== null && !str_contains($e->getMessage(), $messageContains)) {
                throw new TestFailure("expected message containing '{$messageContains}', got '{$e->getMessage()}'");
            }

            return $e;
        }
        throw new TestFailure("expected {$class}, nothing was thrown");
    }

    function skip(string $reason): never
    {
        throw new TestSkipped($reason);
    }

    function skip_all(string $reason): never
    {
        echo "SKIP: {$reason}\n";
        exit(0);
    }

    /** Whether this PHP links PCRE2 10.43 or newer, which the highlighter needs for its complete grammars. */
    function pcre2_supports_full_highlighting(): bool
    {
        return version_compare(explode(' ', PCRE_VERSION)[0], '10.43', '>=');
    }

    /**
     * Skips the current test ($wholeFile: the rest of the file) when PCRE2 is older than 10.43. With
     * PHOLIO_REQUIRE_PCRE2=1 in the environment that is a failure instead, so a full-fidelity job cannot pass
     * by skipping.
     */
    function require_full_pcre2_or_skip(string $why, bool $wholeFile = false): void
    {
        if (pcre2_supports_full_highlighting()) {
            return;
        }
        $reason = 'PCRE2 ' . explode(' ', PCRE_VERSION)[0] . ' < 10.43: ' . $why;
        if (getenv('PHOLIO_REQUIRE_PCRE2') === '1') {
            $reason .= ' (PHOLIO_REQUIRE_PCRE2=1 requires PCRE2 10.43 or newer)';
            if ($wholeFile) {
                echo "FAIL {$reason}\n";
                exit(1);
            }
            throw new TestFailure($reason);
        }
        if ($wholeFile) {
            skip_all($reason);
        }
        skip($reason);
    }
}

function pholio_detect_cpu_count(): int
{
    $env = getenv('PHOLIO_TEST_JOBS');
    if (is_string($env) && ctype_digit($env) && (int) $env >= 1) {
        return (int) $env;
    }
    if (is_readable('/proc/cpuinfo')) {
        $n = substr_count((string) file_get_contents('/proc/cpuinfo'), 'processor');
        if ($n >= 1) {
            return min(8, $n);
        }
    }
    $out = @shell_exec('sysctl -n hw.ncpu 2>/dev/null || getconf _NPROCESSORS_ONLN 2>/dev/null');
    $n = is_string($out) ? (int) trim($out) : 1;

    return min(8, max(1, $n));
}

/** @param list<string> $args */
function pholio_run_suite(array $args): int
{
    $only = null;
    $requireSkipsFree = false;
    $jobs = pholio_detect_cpu_count();
    for ($i = 0; $i < count($args); $i++) {
        $arg = $args[$i];
        if ($arg === '--only' && isset($args[$i + 1])) {
            $only = array_filter(array_map('trim', explode(',', $args[++$i])), 'strlen');
        } elseif (str_starts_with($arg, '--only=')) {
            $only = array_filter(array_map('trim', explode(',', substr($arg, 7))), 'strlen');
        } elseif (($arg === '--jobs' || $arg === '-j') && isset($args[$i + 1]) && ctype_digit($args[$i + 1])) {
            $jobs = max(1, (int) $args[++$i]);
        } elseif (str_starts_with($arg, '--jobs=') && ctype_digit(substr($arg, 7))) {
            $jobs = max(1, (int) substr($arg, 7));
        } elseif ($arg === '--require-node') {
            $requireSkipsFree = true;
        } else {
            fwrite(STDERR, "run.php: unknown argument: {$arg}\nusage: php tests/run.php [--only Name,Name] [--jobs N] [--require-node]\n");

            return 2;
        }
    }

    $files = glob(__DIR__ . '/*Test.php') ?: [];
    sort($files);
    if ($only !== null) {
        $wanted = array_map(static fn(string $n): string => preg_replace('/Test$/', '', $n) . 'Test.php', $only);
        $unknown = array_diff($wanted, array_map('basename', $files));
        if ($unknown !== []) {
            fwrite(STDERR, 'run.php: no such test file: ' . implode(', ', $unknown) . "\n");

            return 2;
        }
        $files = array_values(array_filter($files, static fn(string $f): bool => in_array(basename($f), $wanted, true)));
    }

    // Schedule heaviest suites first across parallel workers while reporting in deterministic alphabetical order.
    $heavyWeight = [
        'BuildTest.php' => 100,
        'ShareCardTest.php' => 90,
        'CliTest.php' => 80,
        'HighlightFallbackTest.php' => 70,
        'RenderTest.php' => 60,
        'SearchRelevanceTest.php' => 50,
        'PipelineTest.php' => 40,
        'HighlightTest.php' => 30,
    ];
    $queue = $files;
    if ($jobs > 1 && count($queue) > 1) {
        usort($queue, static function (string $a, string $b) use ($heavyWeight): int {
            $wa = $heavyWeight[basename($a)] ?? 0;
            $wb = $heavyWeight[basename($b)] ?? 0;

            return $wb <=> $wa ?: strcmp($a, $b);
        });
    }

    /** @var array<string, array{code:int, raw:string}> */
    $results = [];
    /** @var array<int, array{file:string, proc:resource, pipe:resource, buf:string}> */
    $running = [];
    $nextIdx = 0;

    while ($nextIdx < count($queue) || $running !== []) {
        while ($nextIdx < count($queue) && count($running) < $jobs) {
            $file = $queue[$nextIdx++];
            $proc = proc_open([PHP_BINARY, $file], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
            if (!is_resource($proc)) {
                $results[$file] = ['code' => 1, 'raw' => ''];
                continue;
            }
            stream_set_blocking($pipes[1], false);
            $running[(int) $pipes[1]] = ['file' => $file, 'proc' => $proc, 'pipe' => $pipes[1], 'buf' => ''];
        }
        if ($running === []) {
            break;
        }
        $read = array_map(static fn(array $w) => $w['pipe'], $running);
        $write = null;
        $except = null;
        @stream_select($read, $write, $except, 0, 200_000);
        foreach ($read as $pipe) {
            $id = (int) $pipe;
            $chunk = fread($pipe, 65536);
            if ($chunk !== false && $chunk !== '') {
                $running[$id]['buf'] .= $chunk;
            }
            if (feof($pipe)) {
                fclose($pipe);
                $code = proc_close($running[$id]['proc']);
                $results[$running[$id]['file']] = ['code' => $code, 'raw' => $running[$id]['buf']];
                unset($running[$id]);
            }
        }
    }

    $failed = [];
    foreach ($files as $file) {
        $name = basename($file, '.php');
        echo "== {$name}\n";
        $res = $results[$file] ?? ['code' => 1, 'raw' => ''];
        $lines = $res['raw'] === '' ? [] : explode("\n", rtrim($res['raw'], "\n"));
        foreach ($lines as $line) {
            echo '   ', $line, "\n";
        }
        $skipped = array_filter($lines, static fn(string $l): bool => str_starts_with($l, 'SKIP:'));
        if ($res['code'] !== 0 || ($requireSkipsFree && $skipped !== [])) {
            $failed[] = $name . ($res['code'] === 0 ? ' (skips not allowed)' : " (exit {$res['code']})");
        }
    }

    echo "\n", count($files) - count($failed), '/', count($files), " test files passed\n";
    if ($failed !== []) {
        echo 'failed: ', implode(', ', $failed), "\n";

        return 1;
    }

    return 0;
}
