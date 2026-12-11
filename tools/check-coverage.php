<?php

declare(strict_types=1);

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php tools/check-coverage.php <clover.xml> <minimum-percent>\n");
    exit(2);
}

$coverageFile = $argv[1];
$minimum = (float) $argv[2];

if (! is_file($coverageFile)) {
    fwrite(STDERR, "Coverage report not found: {$coverageFile}\n");
    exit(2);
}

$xml = simplexml_load_file($coverageFile);

if ($xml === false || ! isset($xml->project->metrics)) {
    fwrite(STDERR, "Invalid Clover coverage report: {$coverageFile}\n");
    exit(2);
}

$metrics = $xml->project->metrics;
$statements = (int) $metrics['statements'];
$coveredStatements = (int) $metrics['coveredstatements'];
$percentage = $statements === 0 ? 100.0 : ($coveredStatements / $statements) * 100;

printf("Statement coverage: %.2f%% (required: %.2f%%)\n", $percentage, $minimum);

if ($percentage + 0.00001 < $minimum) {
    fwrite(STDERR, "Coverage is below the required threshold.\n");
    exit(1);
}
