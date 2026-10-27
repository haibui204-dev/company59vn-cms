<?php
/**
 * B-04b one-off migration: inline event handlers -> declarative data attributes.
 *
 * Byte-safe: operates on raw file bytes (UTF-8, LF) and only replaces ASCII
 * attribute fragments. Vietnamese confirmation text is carried through
 * capture groups, never retyped. Fails loudly if a pattern hits an unexpected
 * number of times.
 *
 * Run: php _tools/migrate-handlers.php <app-root>
 */

$root = rtrim($argv[1] ?? '.', '/\\');
$views = $root . '/resources/views';

$report = [];
$failures = [];

$all = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
        $all[] = $file->getPathname();
    }
}
sort($all);

/**
 * Apply a regex across every Blade file and assert the total match count.
 */
function applyAll(array $files, string $regex, string $replacement, int $expected, string $label, array &$report, array &$failures): void
{
    $total = 0;
    foreach ($files as $path) {
        $data = file_get_contents($path);
        $count = 0;
        $new = preg_replace($regex, $replacement, $data, -1, $count);
        if ($new === null) {
            $failures[] = "$label: regex error on $path";
            return;
        }
        if ($count > 0) {
            file_put_contents($path, $new);
            $total += $count;
        }
    }

    if ($total !== $expected) {
        $failures[] = sprintf('%s: expected %d, got %d', $label, $expected, $total);
        return;
    }

    $report[] = sprintf('%-64s %d', $label, $total);
}

// 1. Image fallback ---------------------------------------------------------
applyAll(
    $all,
    '~onerror="this\.onerror=null;\s*this\.src=\'(.*?)\';?"~u',
    'data-fallback-src="$1"',
    23,
    'image onerror -> data-fallback-src',
    $report,
    $failures
);

// 2. Gallery hover ---------------------------------------------------------
applyAll(
    $all,
    '~ onmouseover="this\.style\.transform=\'scale\(1\.0[34]\)\'" onmouseout="this\.style\.transform=\'scale\(1\)\'"~u',
    ' class="gallery-zoom-img"',
    3,
    'onmouseover/onmouseout -> gallery-zoom-img class',
    $report,
    $failures
);

// 3. Form confirmation ----------------------------------------------------
applyAll($all, '~onsubmit="return confirm\(\'([^\']*)\'\);?"~u', 'data-confirm="$1"', 21, 'form onsubmit confirm -> data-confirm', $report, $failures);

// 4. Auto-submit select ---------------------------------------------------
applyAll($all, '~onchange="this\.form\.submit\(\)"~', 'data-auto-submit', 4, 'select onchange submit -> data-auto-submit', $report, $failures);

// 5. Modal open/close -----------------------------------------------------
applyAll($all, '~onclick="document\.getElementById\(\'([^\']+)\'\)\.style\.display=\'flex\'"~u', 'data-csp-action="modal-open" data-csp-target="$1"', 4, 'modal open (inline display toggle)', $report, $failures);
applyAll($all, '~onclick="document\.getElementById\(\'([^\']+)\'\)\.style\.display=\'none\'"~u', 'data-csp-action="modal-close" data-csp-target="$1"', 7, 'modal close (inline display toggle)', $report, $failures);

// 6. Confirm then submit another form ------------------------------------
applyAll(
    $all,
    '~onclick="if\(confirm\(\'([^\']*)\'\)\) document\.getElementById\(\'([^\']*)\'\)\.submit\(\);"~u',
    'data-csp-action="confirm-submit" data-confirm="$1" data-csp-target="$2"',
    1,
    'confirm then form.submit -> data-csp-action',
    $report,
    $failures
);

// 7. Bulk toolbar actions ------------------------------------------------
applyAll($all, '~onclick="window\.AdminBulkActions\.openCategoryModal\(\'([^\']*)\'\)"~u', 'data-csp-action="bulk-open-category" data-module="$1"', 1, 'bulk open category', $report, $failures);
applyAll($all, '~onclick="window\.AdminBulkActions\.executeBulkCvZip\(\'([^\']*)\'\)"~u', 'data-csp-action="bulk-cv-zip" data-module="$1"', 1, 'bulk CV zip', $report, $failures);
applyAll($all, '~onclick="window\.AdminBulkActions\.executeBulkStatus\(\'([^\']*)\', ([01])\)"~u', 'data-csp-action="bulk-status" data-module="$1" data-status="$2"', 2, 'bulk status', $report, $failures);
applyAll($all, '~onclick="window\.AdminBulkActions\.confirmDelete\(\'([^\']*)\'\)"~u', 'data-csp-action="bulk-confirm-delete" data-module="$1"', 1, 'bulk confirm delete', $report, $failures);
applyAll($all, '~onclick="window\.AdminBulkActions\.clearSelection\(\'([^\']*)\'\)"~u', 'data-csp-action="bulk-clear" data-module="$1"', 1, 'bulk clear selection', $report, $failures);

// 8. Fixed-string global handlers ---------------------------------------
$simple = [
    'onclick="window.AdminBulkActions.closeModal()"'          => ['data-csp-action="bulk-close-modal"', 2],
    'onclick="window.AdminBulkActions.closeCategoryModal()"'  => ['data-csp-action="bulk-close-category"', 2],
    'onclick="window.AdminBulkActions.executeBulkDelete()"'   => ['data-csp-action="bulk-execute-delete"', 1],
    'onclick="window.AdminBulkActions.executeBulkCategory()"' => ['data-csp-action="bulk-execute-category"', 1],
    'onclick="window.AdminCommandPalette.open()"'             => ['data-csp-action="palette-open"', 1],
    'onclick="window.AdminCommandPalette.close()"'            => ['data-csp-action="palette-close"', 1],
    'onclick="window.AdminMediaPicker.close()"'               => ['data-csp-action="media-picker-close"', 2],
    'onclick="window.AdminMediaPicker.confirmSelection()"'    => ['data-csp-action="media-picker-confirm"', 1],
    'onclick="openShortcutsModal()"'                          => ['data-csp-action="shortcuts-open"', 1],
    'onclick="closeShortcutsModal()"'                         => ['data-csp-action="shortcuts-close"', 2],
    'onclick="openContactModal(this)"'                        => ['data-csp-action="contact-open"', 2],
    'onclick="closeContactModal()"'                           => ['data-csp-action="contact-close"', 2],
    'onclick="openCandidateDossier(this)"'                    => ['data-csp-action="candidate-open"', 2],
    'onclick="closeCandidateDossier()"'                       => ['data-csp-action="candidate-close"', 2],
    'onclick="openProjectModalFromElement(this);"'            => ['data-csp-action="project-modal"', 2],
    'onclick="closeModal()"'                                  => ['data-csp-action="project-modal-close"', 1],
    'onclick="openPruneModal()"'                              => ['data-csp-action="modal-open" data-csp-target="pruneModal"', 1],
    'onclick="closePruneModal()"'                             => ['data-csp-action="modal-close" data-csp-target="pruneModal"', 2],
    'onclick="switchLangTab(\'vi\')"'                         => ['data-csp-action="lang-tab" data-lang="vi"', 2],
    'onclick="switchLangTab(\'en\')"'                         => ['data-csp-action="lang-tab" data-lang="en"', 2],
];
foreach ($simple as $old => [$new, $expected]) {
    $total = 0;
    foreach ($all as $path) {
        $data = file_get_contents($path);
        $count = substr_count($data, $old);
        if ($count > 0) {
            file_put_contents($path, str_replace($old, $new, $data));
            $total += $count;
        }
    }
    if ($total !== $expected) {
        $failures[] = sprintf('%s: expected %d, got %d', $old, $expected, $total);
    } else {
        $report[] = sprintf('%-64s %d', $old, $total);
    }
}

// 9. Parameterised onclick handlers ------------------------------------
applyAll($all, '~onclick="alert\(\'[^\']*\'\);"~u', 'data-csp-action="video-placeholder"', 1, 'video placeholder alert', $report, $failures);
applyAll($all, '~onclick="copyPath\(\'(.*?)\'\)"~u', 'data-csp-action="copy-path" data-path="$1"', 1, 'copy media path', $report, $failures);

// 10. Audit-log prune: move the confirmation onto the form -------------
$audit = $views . '/admin/audit_logs/index.blade.php';
$data = file_get_contents($audit);
if (preg_match('~onclick="return confirm\(\'([^\']*)\'\)"~u', $data, $m)) {
    $message = $m[1];
    $data = str_replace($m[0], '', $data);
    $old = '<form method="POST" action="{{ route(\'admin.audit-logs.prune\') }}">';
    if (substr_count($data, $old) === 1) {
        $data = str_replace($old, $old . ' data-confirm="' . $message . '"', $data);
        file_put_contents($audit, $data);
        $report[] = sprintf('%-64s %d', 'audit prune confirm moved onto <form>', 1);
    } else {
        $failures[] = 'audit prune: form tag not found exactly once';
    }
} else {
    $failures[] = 'audit prune: confirm onclick not found';
}

echo "APPLIED:\n";
foreach ($report as $line) {
    echo '  ' . $line . "\n";
}

if ($failures !== []) {
    echo "\nFAILURES:\n";
    foreach ($failures as $line) {
        echo '  ' . $line . "\n";
    }
    exit(1);
}

echo "\nAll expected counts matched.\n";
