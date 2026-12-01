<?php

declare(strict_types=1);

// Search relevance and budgets over the demo: every case of verify/fixtures/search-relevance.json
// ranks the expected pages first, and index size, engine start and keystroke time stay within budget,
// on the demo and on the demo built twenty times side by side. The Node checks skip without Node;
// node verify/run.mjs runs the same commands.

require __DIR__ . '/run.php';

const RELEVANCE_ROOT = __DIR__ . '/..';
const RELEVANCE_FIXTURE = RELEVANCE_ROOT . '/verify/fixtures/search-relevance.json';
const RELEVANCE_DEMO = ['--content', RELEVANCE_ROOT . '/examples/demo/content', '--base-url', '/', '--tokenizer', 'english'];

/** Runs verify/search-check.mjs with Node; skips when Node is missing. */
function relevance_node(array $args): array
{
    exec('command -v node 2>/dev/null', $found, $status);
    if ($status !== 0) {
        skip('node: not on PATH');
    }
    $command = 'node ' . escapeshellarg(RELEVANCE_ROOT . '/verify/search-check.mjs') . ' '
        . implode(' ', array_map('escapeshellarg', $args)) . ' 2>&1';
    exec($command, $output, $status);

    return [$status, implode("\n", $output)];
}

test('fixture: at least 30 cases with a query and an expectation each', function (): void {
    $fixture = json_decode((string) file_get_contents(RELEVANCE_FIXTURE), true, 512, JSON_THROW_ON_ERROR);
    assert_true(count($fixture['cases']) >= 30, 'cases: ' . count($fixture['cases']));
    foreach ($fixture['cases'] as $case) {
        assert_true(is_string($case['query'] ?? null) && trim($case['query']) !== '', 'query');
        assert_true(isset($case['top1']) || isset($case['top3']) || ($case['none'] ?? false) === true, 'expectation for ' . $case['query']);
    }
    $queries = array_column($fixture['cases'], 'query');
    assert_same(count($queries), count(array_unique($queries)), 'queries unique');
});

test('node: every demo relevance case ranks the expected pages first', function (): void {
    [$status, $output] = relevance_node(['--relevance', ...RELEVANCE_DEMO, '--fixture', RELEVANCE_FIXTURE]);
    assert_same(0, $status, $output);
    assert_true(preg_match('/(\d+)\/\1 relevance cases pass/', $output) === 1, $output);
});

test('node: the demo index and its keystrokes stay within budget', function (): void {
    [$status, $output] = relevance_node([
        '--perf', ...RELEVANCE_DEMO, '--fixture', RELEVANCE_FIXTURE,
        '--max-bytes', '16000', '--max-gzip', '6500', '--max-load-ms', '5', '--max-p95-ms', '1', '--max-ms', '25',
    ]);
    assert_same(0, $status, $output);
    assert_contains('5/5 budgets passed', $output);
});

test('node: twenty copies of the demo stay within budget', function (): void {
    [$status, $output] = relevance_node([
        '--perf', ...RELEVANCE_DEMO, '--fixture', RELEVANCE_FIXTURE, '--copies', '20',
        '--max-bytes', '160000', '--max-gzip', '12000', '--max-load-ms', '10', '--max-p95-ms', '2', '--max-ms', '50',
    ]);
    assert_same(0, $status, $output);
    assert_contains('200 pages', $output);
    assert_contains('5/5 budgets passed', $output);
});

test('node: ranking handles compound heads and tails, long-word typos, rare terms, plural headings and stopword titles', function (): void {
    $root = sys_get_temp_dir() . '/pholio-relevance-de-' . bin2hex(random_bytes(6));
    $write = static function (string $rel, string|array $contents) use ($root): void {
        $file = $root . '/' . $rel;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, is_array($contents) ? json_encode($contents) : $contents);
    };
    register_shutdown_function(static function () use ($root): void {
        if (!is_dir($root)) {
            return;
        }
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($root);
    });

    $write('content/meta.json', ['title' => 'Handbuch', 'pages' => ['index', 'components', 'chat-erinnerungen', 'einstellungen-konto', 'meine-daten', 'admin-prompts', 'admin-skills', 'admin-benutzer', 'admin-speicherquoten']]);
    $write('content/index.md', "---\ntitle: Überblick\ndescription: Kurze Einführung.\n---\n\nEnthält Callouts und andere Bausteine.\n");
    $write('content/components.md', "---\ntitle: Komponenten\ndescription: Alle verfügbaren Bausteine.\n---\n\n## Callouts\n\nEin Callout hebt Hinweise hervor. Nutzen Sie ein Callout für Warnungen.\n\n## Karten\n\nKarten verlinken auf Seiten.\n\n## Tabs\n\nTabs gruppieren Alternativen.\n\n## Schritte\n\nSchritte nummerieren Abläufe.\n");
    $write('content/chat-erinnerungen.md', "---\ntitle: Erinnerungen\ndescription: Fakten, die der Assistent behält.\n---\n\n## Übersicht\n\nDer Assistent speichert Hinweise als Erinnerungen.\n\n## Entfernen\n\nAlle Erinnerungen lassen sich dauerhaft löschen.\n");
    $write('content/einstellungen-konto.md', "---\ntitle: Konto und Sicherheit\ndescription: Passwort ändern und Konto löschen.\n---\n\n## Konto löschen\n\nLöschen Sie Ihr Konto endgültig. Auch beim letzten Schritt müssen Sie das Löschen bestätigen.\n");
    $write('content/meine-daten.md', "---\ntitle: Meine Daten\ndescription: Übersicht aller gespeicherten Informationen.\n---\n\n## Archiv anfordern\n\nExportieren Sie eine Kopie Ihrer Kontodaten.\n");
    $write('content/admin-prompts.md', "---\ntitle: Prompts\ndescription: Globale Vorlagen und System-Anweisungen bearbeiten.\n---\n\n## Vorlagen bearbeiten\n\nAdministratoren erstellen und bearbeiten zentrale Prompts.\n");
    $write('content/admin-skills.md', "---\ntitle: Skills\ndescription: Erweiterungen für den Assistenten konfigurieren.\n---\n\n## Skill bearbeiten\n\nJeder Skill hat einen eigenen Systemprompt, den Sie hier bearbeiten können.\n");
    $write('content/admin-benutzer.md', "---\ntitle: Benutzerverwaltung\ndescription: Konten und Rollen verwalten.\n---\n\n## Rollen\n\nEs gibt Schüler, Lehrkräfte und Superadmins.\n\n## Konten entfernen\n\nDer letzte Superadmin ist geschützt und lässt sich nicht löschen.\n");
    $write('content/admin-speicherquoten.md', "---\ntitle: Speicherquoten\ndescription: Kontingente pro Rolle festlegen.\n---\n\n## Quoten konfigurieren\n\nLegen Sie Speicherquoten für Schüler und Lehrkräfte fest.\n");

    $write('fixture.json', [
        'cases' => [
            ['query' => 'callout', 'top1' => '/manuals/components'],
            ['query' => 'erinerungen löschen', 'top1' => '/manuals/chat-erinnerungen'],
            ['query' => 'erinerung löschen', 'top1' => '/manuals/chat-erinnerungen'],
            ['query' => 'systemprompt bearbeiten', 'top1' => '/manuals/admin-prompts'],
            ['query' => 'speicherplatz', 'top1' => '/manuals/admin-speicherquoten'],
            ['query' => 'letzten superadmin löschen', 'top1' => '/manuals/admin-benutzer'],
            ['query' => 'meine daten runterladen', 'top1' => '/manuals/meine-daten'],
        ],
    ]);

    [$status, $output] = relevance_node([
        '--relevance', '--content', $root . '/content', '--base-url', '/manuals', '--tokenizer', 'german',
        '--fixture', $root . '/fixture.json',
    ]);
    assert_same(0, $status, $output);
    assert_true(preg_match('/7\/7 relevance cases pass/', $output) === 1, $output);
});
