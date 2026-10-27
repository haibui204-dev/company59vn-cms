<?php
/**
 * B-11 read-only local data-quality inventory (aggregate counts ONLY).
 *
 * Never prints names, emails, phones, messages, notes, CV paths or IPs.
 *
 * Usage: php data-quality.php "<sqlite-file>" "<project-root>"
 */

$path = $argv[1] ?? null;
$root = $argv[2] ?? null;
if (!$path || !is_file($path)) {
    fwrite(STDERR, "usage: php data-quality.php <sqlite-file> <project-root>\n");
    exit(2);
}

$pdo = new PDO('sqlite:' . $path);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function tableExists(PDO $pdo, string $t): bool
{
    $s = $pdo->prepare("select count(*) from sqlite_master where type='table' and name=?");
    $s->execute([$t]);
    return (int) $s->fetchColumn() > 0;
}

function scalar(PDO $pdo, string $sql): int
{
    return (int) $pdo->query($sql)->fetchColumn();
}

echo "database=" . basename($path) . "\n";

if (tableExists($pdo, 'oc_contact')) {
    echo "contact.total=" . scalar($pdo, 'select count(*) from oc_contact') . "\n";
    echo "contact.null_message=" . scalar($pdo, 'select count(*) from oc_contact where message is null') . "\n";
    echo "contact.empty_message=" . scalar($pdo, "select count(*) from oc_contact where trim(coalesce(message,''))=''") . "\n";
    echo "contact.null_subject=" . scalar($pdo, 'select count(*) from oc_contact where subject is null') . "\n";
    echo "contact.null_ip=" . scalar($pdo, 'select count(*) from oc_contact where ip_address is null') . "\n";
    echo "contact.distinct_subject=" . scalar($pdo, "select count(distinct coalesce(subject,'')) from oc_contact") . "\n";
}

if (tableExists($pdo, 'oc_formtuyendung')) {
    $total = scalar($pdo, 'select count(*) from oc_formtuyendung');
    echo "cv.total={$total}\n";
    $rows = $pdo->query("select cv_file from oc_formtuyendung")->fetchAll(PDO::FETCH_COLUMN);
    $null = 0; $missing = 0; $present = 0; $unsafe = 0;
    foreach ($rows as $cv) {
        if ($cv === null || trim((string) $cv) === '') { $null++; continue; }
        $rel = ltrim(str_replace('\\', '/', (string) $cv), '/');
        // Containment: no traversal, no absolute path.
        if (str_contains($rel, '..') || preg_match('#^[a-zA-Z]:#', $rel)) { $unsafe++; continue; }
        $candidates = [
            $root . '/storage/app/private/' . $rel,
            $root . '/storage/app/' . $rel,
            $root . '/public/' . $rel,
        ];
        $found = false;
        foreach ($candidates as $abs) {
            if (is_file($abs)) { $found = true; break; }
        }
        if ($found) { $present++; } else { $missing++; }
    }
    echo "cv.null_path={$null}\n";
    echo "cv.missing_file={$missing}\n";
    echo "cv.present_file={$present}\n";
    echo "cv.unsafe_path={$unsafe}\n";
}

foreach (['oc_contact_enquiries', 'oc_job_applications', 'oc_projects', 'oc_investments', 'oc_news_articles'] as $t) {
    if (tableExists($pdo, $t)) {
        echo $t . '.rows=' . scalar($pdo, 'select count(*) from "' . $t . '"') . "\n";
    }
}

if (tableExists($pdo, 'oc_url_alias_description')) {
    echo "aliases.total=" . scalar($pdo, 'select count(*) from oc_url_alias_description') . "\n";
    echo "aliases.empty_link=" . scalar($pdo, "select count(*) from oc_url_alias_description where trim(coalesce(link_than_thien,''))=''") . "\n";
    echo "aliases.with_ids=" . scalar($pdo, "select count(*) from oc_url_alias_description where query like '%_id=%'") . "\n";
}

if (tableExists($pdo, 'oc_audit_logs')) {
    echo "audit.rows=" . scalar($pdo, 'select count(*) from oc_audit_logs') . "\n";
    echo "audit.oldest_days=" . (int) $pdo->query("select coalesce(cast(julianday('now') - julianday(min(created_at)) as integer), 0) from oc_audit_logs")->fetchColumn() . "\n";
}
