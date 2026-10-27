#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Company59 CMS — composer audit gate (B-01).
 *
 * Blocks critical, high and unknown-severity advisories outright. Low and
 * medium advisories may be allowlisted only when `security/audit-allowlist.json`
 * carries a matching advisory ID, a documented reason, a linked remediation
 * card and an expiry date that has not passed.
 *
 * Advisories are deduplicated by advisory ID before the policy is applied, so a
 * package appearing under several advisory sources cannot inflate or hide the
 * count. The duplicate CRLF records (PKSA-3r5d-mb8f-1qw9 / PKSA-mdq4-51ck-6kdq)
 * share one GHSA id and are reported as one vulnerability group.
 *
 * Usage:
 *   php security/audit-gate.php [audit.json] [--allowlist=path] [--today=Y-m-d]
 *   php security/audit-gate.php --self-test
 *
 * Exit codes: 0 = pass, 1 = policy failure, 2 = usage/config/input error.
 */

const GATE_PASS = 0;
const GATE_POLICY_FAILURE = 1;
const GATE_USAGE_ERROR = 2;

/**
 * Severities that can never be allowlisted. `unknown` fails closed: Composer
 * omits `severity` for some advisory sources, and an ungraded advisory must not
 * be treated as acceptable.
 */
const GATE_BLOCKING_SEVERITIES = ['critical', 'high', 'unknown'];

const GATE_ALLOWLISTABLE_SEVERITIES = ['low', 'medium'];

const GATE_LINKED_CARD_PATTERN = '/^B-[0-9]{2}$/';

const GATE_MAX_ALLOWLIST_DAYS = 120;

function gateUsage(): string
{
    return <<<TXT
    Company59 CMS composer audit gate

    Usage:
      php security/audit-gate.php [audit.json] [options]

    Arguments:
      audit.json                 Output of `composer audit --format=json`
                                 (default: build/composer-audit.json)

    Options:
      --allowlist=PATH           Allowlist file (default: security/audit-allowlist.json)
      --today=YYYY-MM-DD         Evaluation date, for expiry testing
      --self-test                Run the built-in policy fixtures and exit
      -h, --help                 Show this help

    Policy:
      critical / high / unknown  always fail; never allowlistable
      low / medium               pass only with a non-expired allowlist entry
                                 that names the advisory ID and links a B-xx card

    Exit codes: 0 pass, 1 policy failure, 2 usage/config/input error.
    TXT;
}

/**
 * @param list<string> $argv
 * @return array{audit:string,allowlist:string,today:string,self-test:bool,help:bool}
 */
function gateParseArguments(array $argv): array
{
    $options = [
        'audit' => 'build/composer-audit.json',
        'allowlist' => __DIR__ . DIRECTORY_SEPARATOR . 'audit-allowlist.json',
        'today' => gmdate('Y-m-d'),
        'self-test' => false,
        'help' => false,
    ];

    $arguments = array_slice($argv, 1);

    foreach ($arguments as $argument) {
        if ($argument === '--help' || $argument === '-h') {
            $options['help'] = true;
            continue;
        }

        if ($argument === '--self-test') {
            $options['self-test'] = true;
            continue;
        }

        if (str_starts_with($argument, '--allowlist=')) {
            $options['allowlist'] = substr($argument, strlen('--allowlist='));
            continue;
        }

        if (str_starts_with($argument, '--today=')) {
            $options['today'] = substr($argument, strlen('--today='));
            continue;
        }

        if (str_starts_with($argument, '--audit=')) {
            $options['audit'] = substr($argument, strlen('--audit='));
            continue;
        }

        if (str_starts_with($argument, '-')) {
            throw new InvalidArgumentException("Unknown option: {$argument}");
        }

        $options['audit'] = $argument;
    }

    if (!gateIsDate($options['today'])) {
        throw new InvalidArgumentException('--today must be a valid YYYY-MM-DD date.');
    }

    return $options;
}

function gateIsDate(string $value): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
        return false;
    }

    return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
}

/**
 * @return array<string,mixed>
 */
function gateReadJson(string $path): array
{
    if (!is_file($path)) {
        throw new RuntimeException("File not found: {$path}");
    }

    $raw = file_get_contents($path);

    if ($raw === false || trim($raw) === '') {
        throw new RuntimeException("File is empty or unreadable: {$path}");
    }

    // Tolerate a UTF-8 BOM written by Windows shells.
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;

    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException("Invalid JSON in {$path}: {$exception->getMessage()}");
    }

    if (!is_array($decoded)) {
        throw new RuntimeException("JSON root must be an object: {$path}");
    }

    return $decoded;
}

/**
 * Composer emits `{"advisories": {"vendor/package": [ {...} ]}}`. A few versions
 * emit a flat list instead; both shapes are accepted.
 *
 * @param array<string,mixed> $audit
 * @return list<array<string,string>>
 */
function gateExtractAdvisories(array $audit): array
{
    if (!array_key_exists('advisories', $audit)) {
        throw new RuntimeException('Unexpected audit payload: missing "advisories" key.');
    }

    $raw = $audit['advisories'];

    if ($raw === null || $raw === []) {
        return [];
    }

    if (!is_array($raw)) {
        throw new RuntimeException('Unexpected audit payload: "advisories" must be an object or list.');
    }

    $records = [];

    foreach ($raw as $package => $items) {
        if (is_array($items) && isset($items['advisoryId'])) {
            $records[] = gateNormalizeRecord($items, is_string($package) ? $package : '');
            continue;
        }

        if (!is_array($items)) {
            continue;
        }

        foreach ($items as $item) {
            if (is_array($item)) {
                $records[] = gateNormalizeRecord($item, is_string($package) ? $package : '');
            }
        }
    }

    return $records;
}

/**
 * @param array<string,mixed> $item
 * @return array<string,string>
 */
function gateNormalizeRecord(array $item, string $packageKey): array
{
    $severity = strtolower(trim((string) ($item['severity'] ?? '')));

    if ($severity === '' || $severity === 'null') {
        $severity = 'unknown';
    }

    $link = trim((string) ($item['link'] ?? ''));
    $ghsa = '';

    if (preg_match('/(GHSA-[a-z0-9]{4}-[a-z0-9]{4}-[a-z0-9]{4})/i', $link, $matches) === 1) {
        $ghsa = strtoupper($matches[1]);
    }

    return [
        'advisoryId' => trim((string) ($item['advisoryId'] ?? '')),
        'package' => trim((string) ($item['packageName'] ?? $packageKey)),
        'title' => trim((string) ($item['title'] ?? '')),
        'severity' => $severity,
        'cve' => trim((string) ($item['cve'] ?? '')),
        'link' => $link,
        'ghsa' => $ghsa,
        'affectedVersions' => trim((string) ($item['affectedVersions'] ?? '')),
    ];
}

/**
 * @param list<array<string,string>> $records
 * @return array{records:list<array<string,string>>,unique:list<array<string,string>>,duplicates:list<string>,distinctTitles:int,vulnerabilityGroups:int}
 */
function gateDedupe(array $records): array
{
    $unique = [];
    $duplicates = [];
    $titles = [];
    $groups = [];

    foreach ($records as $record) {
        $key = $record['advisoryId'] !== ''
            ? $record['advisoryId']
            : 'sha1:' . sha1($record['package'] . '|' . $record['title'] . '|' . $record['cve']);

        if (isset($unique[$key])) {
            $duplicates[] = $key;
            continue;
        }

        $unique[$key] = $record;

        $titles[strtolower($record['title'])] = true;

        $group = $record['ghsa'] !== ''
            ? $record['ghsa']
            : strtolower($record['title']);

        $groups[$group] = true;
    }

    return [
        'records' => $records,
        'unique' => array_values($unique),
        'duplicates' => $duplicates,
        'distinctTitles' => count($titles),
        'vulnerabilityGroups' => count($groups),
    ];
}

/**
 * @return list<array<string,string>>
 */
function gateLoadAllowlist(string $path): array
{
    $data = gateReadJson($path);

    if (($data['schemaVersion'] ?? null) !== 1) {
        throw new RuntimeException('Allowlist schemaVersion must be the integer 1.');
    }

    if (!isset($data['entries']) || !is_array($data['entries'])) {
        throw new RuntimeException('Allowlist must contain an "entries" array.');
    }

    $required = ['advisoryId', 'package', 'severity', 'title', 'reason', 'linkedCard', 'expiresOn', 'approvedBy'];
    $normalised = [];
    $seen = [];

    foreach ($data['entries'] as $index => $entry) {
        $label = "entries[{$index}]";

        if (!is_array($entry)) {
            throw new RuntimeException("{$label} must be an object.");
        }

        foreach ($required as $field) {
            if (!isset($entry[$field]) || !is_string($entry[$field]) || trim($entry[$field]) === '') {
                throw new RuntimeException("{$label}.{$field} is required and must be a non-empty string.");
            }
        }

        $advisoryId = trim($entry['advisoryId']);
        $severity = strtolower(trim($entry['severity']));
        $linkedCard = trim($entry['linkedCard']);
        $expiresOn = trim($entry['expiresOn']);

        if (isset($seen[$advisoryId])) {
            throw new RuntimeException("Duplicate allowlist entry for advisory {$advisoryId}.");
        }

        if (!in_array($severity, GATE_ALLOWLISTABLE_SEVERITIES, true)) {
            throw new RuntimeException(
                "{$label}: severity '{$severity}' can never be allowlisted. Critical, high and unknown always fail."
            );
        }

        if (preg_match(GATE_LINKED_CARD_PATTERN, $linkedCard) !== 1) {
            throw new RuntimeException("{$label}.linkedCard must look like B-07 (got '{$linkedCard}').");
        }

        if (!gateIsDate($expiresOn)) {
            throw new RuntimeException("{$label}.expiresOn must be a valid YYYY-MM-DD date.");
        }

        $seen[$advisoryId] = true;

        $normalised[] = [
            'advisoryId' => $advisoryId,
            'package' => trim($entry['package']),
            'severity' => $severity,
            'title' => trim($entry['title']),
            'reason' => trim($entry['reason']),
            'linkedCard' => $linkedCard,
            'expiresOn' => $expiresOn,
            'approvedBy' => trim($entry['approvedBy']),
        ];
    }

    return $normalised;
}

/**
 * @param list<array<string,string>> $records
 * @param list<array<string,string>> $entries
 * @return array{
 *     counts:array{records:int,advisories:int,distinctTitles:int,vulnerabilityGroups:int},
 *     allowed:list<array{record:array<string,string>,entry:array<string,string>}>,
 *     violations:list<array{type:string,record:array<string,string>,message:string}>,
 *     warnings:list<string>
 * }
 */
function gateEvaluate(array $records, array $entries, string $today): array
{
    $deduped = gateDedupe($records);

    $index = [];

    foreach ($entries as $entry) {
        $index[$entry['advisoryId']] = $entry;
    }

    $allowed = [];
    $violations = [];
    $warnings = [];

    foreach ($deduped['unique'] as $record) {
        $id = $record['advisoryId'] !== '' ? $record['advisoryId'] : '(no advisory id)';
        $severity = $record['severity'];

        if (in_array($severity, GATE_BLOCKING_SEVERITIES, true)) {
            $message = $severity === 'unknown'
                ? 'Severity missing from composer output; ungraded advisories fail closed.'
                : strtoupper($severity) . ' severity is never allowlistable.';

            $violations[] = ['type' => 'blocking', 'record' => $record, 'message' => $message];
            continue;
        }

        if (!in_array($severity, GATE_ALLOWLISTABLE_SEVERITIES, true)) {
            $violations[] = [
                'type' => 'unknown',
                'record' => $record,
                'message' => "Unrecognised severity '{$severity}'; treated as blocking.",
            ];
            continue;
        }

        $entry = $index[$id] ?? null;

        if ($entry === null) {
            $violations[] = [
                'type' => 'not_allowlisted',
                'record' => $record,
                'message' => 'Not allowlisted. Add an entry with a reason, linked card and expiry, or fix it.',
            ];
            continue;
        }

        unset($index[$id]);

        if ($entry['package'] !== $record['package']) {
            $violations[] = [
                'type' => 'package_mismatch',
                'record' => $record,
                'message' => "Allowlist package '{$entry['package']}' does not match '{$record['package']}'.",
            ];
            continue;
        }

        if ($entry['severity'] !== $severity) {
            $violations[] = [
                'type' => 'severity_mismatch',
                'record' => $record,
                'message' => "Allowlist severity '{$entry['severity']}' is stale; composer reports '{$severity}'.",
            ];
            continue;
        }

        if ($entry['expiresOn'] < $today) {
            $violations[] = [
                'type' => 'expired',
                'record' => $record,
                'message' => "Allowlist expired on {$entry['expiresOn']} (linked {$entry['linkedCard']}).",
            ];
            continue;
        }

        $maxExpiry = gmdate('Y-m-d', strtotime($today . ' +' . GATE_MAX_ALLOWLIST_DAYS . ' days'));

        if ($entry['expiresOn'] > $maxExpiry) {
            $warnings[] = "{$id} expires on {$entry['expiresOn']}, more than " . GATE_MAX_ALLOWLIST_DAYS . ' days from evaluation; keep the window short.';
        }

        $allowed[] = ['record' => $record, 'entry' => $entry];
    }

    foreach (array_keys($index) as $unused) {
        $warnings[] = "Allowlist entry {$unused} matches no current advisory; remove it or confirm the fix.";
    }

    return [
        'counts' => [
            'records' => count($deduped['records']),
            'advisories' => count($deduped['unique']),
            'distinctTitles' => $deduped['distinctTitles'],
            'vulnerabilityGroups' => $deduped['vulnerabilityGroups'],
        ],
        'allowed' => $allowed,
        'violations' => $violations,
        'warnings' => $warnings,
    ];
}

/**
 * @param array{audit:string,allowlist:string,today:string} $options
 * @param list<array<string,string>> $records
 * @param list<array<string,string>> $entries
 */
function gateReport(array $options, array $records, array $entries): int
{
    $result = gateEvaluate($records, $entries, $options['today']);
    $counts = $result['counts'];

    echo "Company59 composer audit gate" . PHP_EOL;
    echo "  audit file : {$options['audit']}" . PHP_EOL;
    echo "  allowlist  : {$options['allowlist']}" . PHP_EOL;
    echo "  today      : {$options['today']}" . PHP_EOL;
    echo "  records    : {$counts['records']}" . PHP_EOL;
    echo "  advisories : {$counts['advisories']} unique (deduplicated by advisory ID)" . PHP_EOL;
    echo "  titles     : {$counts['distinctTitles']} distinct title strings" . PHP_EOL;
    echo "  groups     : {$counts['vulnerabilityGroups']} distinct vulnerability groups (GHSA, title fallback)" . PHP_EOL;

    if ($counts['records'] === 0) {
        echo PHP_EOL . 'PASS: no advisories reported.' . PHP_EOL;
        return GATE_PASS;
    }

    echo PHP_EOL;

    foreach ($result['allowed'] as $item) {
        $record = $item['record'];
        $entry = $item['entry'];

        echo '  [ALLOW] ' . str_pad($record['severity'], 8) . ' ' . $record['advisoryId']
            . '  ' . $record['package']
            . '  expires ' . $entry['expiresOn']
            . '  card ' . $entry['linkedCard']
            . PHP_EOL;
    }

    foreach ($result['violations'] as $violation) {
        $record = $violation['record'];

        echo '  [BLOCK] ' . str_pad($record['severity'], 8) . ' ' . $record['advisoryId']
            . '  ' . $record['package']
            . ($record['cve'] !== '' ? '  ' . $record['cve'] : '')
            . PHP_EOL;
        echo '          ' . $record['title'] . PHP_EOL;
        echo '          ' . $violation['message'] . PHP_EOL;
    }

    foreach ($result['warnings'] as $warning) {
        echo '  [WARN]  ' . $warning . PHP_EOL;
    }

    $blocked = count($result['violations']);
    $allowedCount = count($result['allowed']);

    echo PHP_EOL;

    if ($blocked > 0) {
        echo "FAIL: {$blocked} blocking advisor" . ($blocked === 1 ? 'y' : 'ies')
            . ", {$allowedCount} allowlisted." . PHP_EOL;
        return GATE_POLICY_FAILURE;
    }

    echo "PASS: 0 blocking advisories, {$allowedCount} allowlisted with unexpired entries." . PHP_EOL;

    return GATE_PASS;
}

/**
 * @param list<array<string,string>> $records
 * @param list<array<string,string>> $entries
 * @return array{0:int,1:int} [violation count, allowed count]
 */
function gateCounts(array $records, array $entries, string $today): array
{
    $result = gateEvaluate($records, $entries, $today);

    return [count($result['violations']), count($result['allowed'])];
}

function gateSelfTest(): int
{
    $today = '2026-10-27';
    $passed = 0;
    $failed = 0;

    $check = static function (string $name, bool $condition, string $detail = '') use (&$passed, &$failed): void {
        if ($condition) {
            $passed++;
            echo "  [PASS] {$name}" . PHP_EOL;
            return;
        }

        $failed++;
        echo "  [FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    };

    $record = static function (string $id, string $severity, string $title = 'Example advisory', string $link = 'https://github.com/advisories/GHSA-aaaa-bbbb-cccc'): array {
        return [
            'advisoryId' => $id,
            'package' => 'laravel/framework',
            'title' => $title,
            'severity' => $severity,
            'cve' => '',
            'link' => $link,
            'ghsa' => preg_match('/(GHSA-[a-z0-9]{4}-[a-z0-9]{4}-[a-z0-9]{4})/i', $link, $m) === 1 ? strtoupper($m[1]) : '',
            'affectedVersions' => '<1.0',
        ];
    };

    $entry = static function (string $id, string $severity, string $expiry = '2026-12-31'): array {
        return [
            'advisoryId' => $id,
            'package' => 'laravel/framework',
            'severity' => $severity,
            'title' => 'Example advisory',
            'reason' => 'Fixture entry for the self-test.',
            'linkedCard' => 'B-07',
            'expiresOn' => $expiry,
            'approvedBy' => 'self-test',
        ];
    };

    [$violations] = gateCounts([$record('PKSA-critical', 'critical')], [], $today);
    $check('critical is blocking', $violations === 1, "violations={$violations}");

    [$violations] = gateCounts([$record('PKSA-high', 'high')], [], $today);
    $check('high is blocking', $violations === 1, "violations={$violations}");

    [$violations, $allowed] = gateCounts([$record('PKSA-low', 'low')], [$entry('PKSA-low', 'low')], $today);
    $check('low passes with a valid allowlist entry', $violations === 0 && $allowed === 1, "violations={$violations} allowed={$allowed}");

    [$violations, $allowed] = gateCounts([$record('PKSA-medium', 'medium')], [$entry('PKSA-medium', 'medium')], $today);
    $check('medium passes with a valid allowlist entry', $violations === 0 && $allowed === 1, "violations={$violations} allowed={$allowed}");

    [$violations] = gateCounts([$record('PKSA-low', 'low')], [], $today);
    $check('low without an allowlist entry fails', $violations === 1, "violations={$violations}");

    [$violations] = gateCounts([$record('PKSA-low', 'low')], [$entry('PKSA-low', 'low', '2026-10-26')], $today);
    $check('expired allowlist entry fails', $violations === 1, "violations={$violations}");

    [$violations] = gateCounts([$record('PKSA-unknown', 'unknown')], [], $today);
    $check('unknown severity fails closed', $violations === 1, "violations={$violations}");

    [$violations] = gateCounts([$record('PKSA-low', 'low')], [$entry('PKSA-low', 'medium')], $today);
    $check('stale allowlist severity fails', $violations === 1, "violations={$violations}");

    $duplicated = [
        $record('PKSA-1', 'low', 'One'),
        $record('PKSA-1', 'low', 'One'),
        $record('PKSA-2', 'low', 'Two'),
        $record('PKSA-3', 'low', 'Three'),
        $record('PKSA-4', 'low', 'Four'),
    ];
    $deduped = gateDedupe($duplicated);
    $check(
        'duplicate advisory IDs are deduplicated',
        count($deduped['unique']) === 4 && count($deduped['records']) === 5,
        'unique=' . count($deduped['unique']) . ' records=' . count($deduped['records'])
    );

    $crossSource = [
        $record('PKSA-3r5d-mb8f-1qw9', 'high', 'Laravel Framework: CRLF injection in default email rule'),
        $record('PKSA-mdq4-51ck-6kdq', 'unknown', 'Laravel CRLF injection in default email rule'),
    ];
    $deduped = gateDedupe($crossSource);
    $check(
        'cross-source records group by GHSA',
        $deduped['vulnerabilityGroups'] === 1 && $deduped['distinctTitles'] === 2,
        'groups=' . $deduped['vulnerabilityGroups'] . ' titles=' . $deduped['distinctTitles']
    );

    $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'c59-audit-gate-' . bin2hex(random_bytes(4));
    mkdir($tempDir, 0700, true);

    $writeAllowlist = static function (array $entries) use ($tempDir, $record): string {
        $path = $tempDir . DIRECTORY_SEPARATOR . 'allowlist-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($path, json_encode([
            'schemaVersion' => 1,
            'entries' => $entries,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $path;
    };

    $rejectedCritical = false;

    try {
        gateLoadAllowlist($writeAllowlist([$entry('PKSA-critical', 'critical')]));
    } catch (RuntimeException $exception) {
        $rejectedCritical = true;
    }

    $check('allowlist rejects critical entries', $rejectedCritical);

    $rejectedCard = false;

    try {
        $bad = $entry('PKSA-low', 'low');
        $bad['linkedCard'] = 'ticket-7';
        gateLoadAllowlist($writeAllowlist([$bad]));
    } catch (RuntimeException $exception) {
        $rejectedCard = true;
    }

    $check('allowlist rejects unlinked cards', $rejectedCard);

    $accepted = 0;

    try {
        $accepted = count(gateLoadAllowlist($writeAllowlist([$entry('PKSA-low', 'low')])));
    } catch (RuntimeException $exception) {
        $accepted = 0;
    }

    $check('allowlist accepts a complete low entry', $accepted === 1, "accepted={$accepted}");

    foreach (glob($tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        @unlink($file);
    }

    @rmdir($tempDir);

    echo PHP_EOL . "Self-test: {$passed} passed, {$failed} failed." . PHP_EOL;

    return $failed === 0 ? GATE_PASS : GATE_POLICY_FAILURE;
}

/**
 * @param list<string> $argv
 */
function gateMain(array $argv): int
{
    try {
        $options = gateParseArguments($argv);
    } catch (Throwable $exception) {
        fwrite(STDERR, '[audit-gate] ' . $exception->getMessage() . PHP_EOL . gateUsage() . PHP_EOL);

        return GATE_USAGE_ERROR;
    }

    if ($options['help']) {
        echo gateUsage() . PHP_EOL;

        return GATE_PASS;
    }

    if ($options['self-test']) {
        return gateSelfTest();
    }

    try {
        $audit = gateReadJson($options['audit']);
        $records = gateExtractAdvisories($audit);
        $entries = gateLoadAllowlist($options['allowlist']);
    } catch (Throwable $exception) {
        fwrite(STDERR, '[audit-gate] ' . $exception->getMessage() . PHP_EOL);

        return GATE_USAGE_ERROR;
    }

    return gateReport($options, $records, $entries);
}

exit(gateMain($argv));
