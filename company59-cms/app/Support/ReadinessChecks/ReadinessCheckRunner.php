<?php

namespace App\Support\ReadinessChecks;

/**
 * Runs the base readiness checks and, when requested, the B-02 full checks.
 *
 * Returns renderable rows plus the aggregate gate result; the command owns
 * presentation, warning counting and strict-mode exit codes.
 */
class ReadinessCheckRunner
{
    public function __construct(
        private BaseReadinessChecks $base,
        private FullReadinessChecks $full
    ) {
    }

    /**
     * @return array{results: array<int, array{Category: string, Check: string, Status: string, Details: string}>, allPassed: bool}
     */
    public function run(bool $full): array
    {
        $results = [];
        $allPassed = true;

        $this->base->append($results, $allPassed);

        if ($full) {
            $this->full->append($results, $allPassed);
        }

        return [
            'results' => $results,
            'allPassed' => $allPassed,
        ];
    }
}
