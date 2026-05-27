<?php
declare(strict_types=1);

/**
 * Research evaluation runner for activity recommender.
 *
 * Usage:
 *   php activity_research_evaluate.php
 *   php activity_research_evaluate.php --endpoint=http://localhost/techaid2/api/recommend_activities.php
 *   php activity_research_evaluate.php --benchmark=data/activity_research_benchmark.json
 */

$opts = getopt('', ['endpoint::', 'benchmark::', 'out-json::', 'out-md::', 'timeout::']);
$endpoint = is_string($opts['endpoint'] ?? null)
    ? (string) $opts['endpoint']
    : 'http://localhost/techaid2/api/recommend_activities.php';
$benchmarkPath = is_string($opts['benchmark'] ?? null)
    ? (string) $opts['benchmark']
    : __DIR__ . '/data/activity_research_benchmark.json';
$outJsonPath = is_string($opts['out-json'] ?? null)
    ? (string) $opts['out-json']
    : __DIR__ . '/data/activity_research_eval_report.json';
$outMdPath = is_string($opts['out-md'] ?? null)
    ? (string) $opts['out-md']
    : __DIR__ . '/data/activity_research_eval_table.md';
$timeout = is_numeric($opts['timeout'] ?? null) ? max(5, (int) $opts['timeout']) : 35;

if (!is_file($benchmarkPath)) {
    fwrite(STDERR, "Benchmark not found: {$benchmarkPath}\n");
    exit(1);
}

$benchmarkRaw = file_get_contents($benchmarkPath);
$benchmark = is_string($benchmarkRaw) ? json_decode($benchmarkRaw, true) : null;
if (!is_array($benchmark) || !is_array($benchmark['samples'] ?? null)) {
    fwrite(STDERR, "Invalid benchmark file format.\n");
    exit(1);
}

$samples = $benchmark['samples'];
$total = count($samples);
if ($total === 0) {
    fwrite(STDERR, "Benchmark has no samples.\n");
    exit(1);
}

$domainTruth = [];
$domainPred = [];
$strategyTruth = [];
$strategyPred = [];
$rows = [];
$errors = [];

foreach ($samples as $sample) {
    if (!is_array($sample)) {
        continue;
    }

    $id = (string) ($sample['id'] ?? '');
    $category = trim((string) ($sample['category'] ?? ''));
    $criterion = trim((string) ($sample['criterion'] ?? ''));
    $supportLevel = trim((string) ($sample['support_level'] ?? 'Medium Support'));
    $expectedDomain = trim((string) ($sample['expected_domain'] ?? ''));
    $expectedStrategy = trim((string) ($sample['expected_strategy'] ?? ''));
    if ($category === '' || $criterion === '' || $expectedDomain === '' || $expectedStrategy === '') {
        $errors[] = ['id' => $id, 'error' => 'invalid_sample_fields'];
        continue;
    }

    $payload = [
        'research_mode' => true,
        'support_level' => $supportLevel,
        'top_needs' => [
            [
                'category' => $category,
                'criterion' => $criterion,
                'score' => 1,
            ],
        ],
    ];

    $response = postJson($endpoint, $payload, $timeout);
    if (!is_array($response) || ($response['status'] ?? '') !== 'ok') {
        $errors[] = ['id' => $id, 'error' => 'request_failed'];
        continue;
    }

    $activities = is_array($response['activities'] ?? null) ? $response['activities'] : [];
    if (empty($activities) || !is_array($activities[0])) {
        $rows[] = [
            'id' => $id,
            'criterion' => $criterion,
            'expected_domain' => $expectedDomain,
            'pred_domain' => '',
            'expected_strategy' => $expectedStrategy,
            'pred_strategy' => '',
            'domain_correct' => false,
            'strategy_correct' => false,
            'activity_generated' => false,
        ];
        continue;
    }

    $activity = $activities[0];
    $predDomain = trim((string) ($activity['domain_id'] ?? ''));
    $predStrategy = trim((string) (($activity['strategy']['id'] ?? '')));

    $domainTruth[] = $expectedDomain;
    $domainPred[] = $predDomain;
    $strategyTruth[] = $expectedStrategy;
    $strategyPred[] = $predStrategy;

    $rows[] = [
        'id' => $id,
        'criterion' => $criterion,
        'expected_domain' => $expectedDomain,
        'pred_domain' => $predDomain,
        'expected_strategy' => $expectedStrategy,
        'pred_strategy' => $predStrategy,
        'domain_correct' => ($expectedDomain === $predDomain),
        'strategy_correct' => ($expectedStrategy === $predStrategy),
        'activity_generated' => true,
    ];
}

$domainMetrics = buildMetrics($domainTruth, $domainPred);
$strategyMetrics = buildMetrics($strategyTruth, $strategyPred);

$generatedCount = 0;
foreach ($rows as $row) {
    if (!empty($row['activity_generated'])) {
        $generatedCount++;
    }
}

$report = [
    'created_at' => date('c'),
    'endpoint' => $endpoint,
    'benchmark_path' => $benchmarkPath,
    'total_samples' => $total,
    'evaluated_samples' => count($rows),
    'generated_count' => $generatedCount,
    'coverage' => safeDiv((float) $generatedCount, (float) $total),
    'domain' => $domainMetrics,
    'strategy' => $strategyMetrics,
    'errors' => $errors,
    'rows' => $rows,
];

@mkdir(dirname($outJsonPath), 0777, true);
file_put_contents($outJsonPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

$md = buildMarkdownTable($report);
@mkdir(dirname($outMdPath), 0777, true);
file_put_contents($outMdPath, $md);

echo "Saved JSON report: {$outJsonPath}\n";
echo "Saved Markdown table: {$outMdPath}\n";
echo "Domain macro F1: " . number_format((float) ($domainMetrics['macro_f1'] ?? 0), 4) . "\n";
echo "Strategy macro F1: " . number_format((float) ($strategyMetrics['macro_f1'] ?? 0), 4) . "\n";
echo "Coverage: " . number_format((float) ($report['coverage'] ?? 0), 4) . "\n";

function postJson(string $url, array $payload, int $timeout): ?array
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) {
        return null;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($raw) || $status < 200 || $status >= 300) {
            return null;
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $json,
                'timeout' => $timeout,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);
        if (!is_string($raw)) {
            return null;
        }
        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header) && !empty($http_response_header[0])) {
            if (preg_match('/\s(\d{3})\s/', (string) $http_response_header[0], $m) === 1) {
                $status = (int) $m[1];
            }
        }
        if ($status < 200 || $status >= 300) {
            return null;
        }
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function buildMetrics(array $truth, array $pred): array
{
    $n = count($truth);
    if ($n === 0 || $n !== count($pred)) {
        return [
            'accuracy' => 0.0,
            'macro_f1' => 0.0,
            'labels' => [],
            'per_label' => [],
            'confusion_matrix' => [],
        ];
    }

    $labels = array_values(array_unique(array_merge($truth, $pred)));
    sort($labels);

    $correct = 0;
    for ($i = 0; $i < $n; $i++) {
        if ($truth[$i] === $pred[$i]) {
            $correct++;
        }
    }
    $accuracy = safeDiv((float) $correct, (float) $n);

    $perLabel = [];
    $macroF1Sum = 0.0;
    $matrix = [];
    foreach ($labels as $rowLabel) {
        $matrix[$rowLabel] = [];
        foreach ($labels as $colLabel) {
            $matrix[$rowLabel][$colLabel] = 0;
        }
    }

    for ($i = 0; $i < $n; $i++) {
        $t = (string) $truth[$i];
        $p = (string) $pred[$i];
        if (!isset($matrix[$t][$p])) {
            $matrix[$t][$p] = 0;
        }
        $matrix[$t][$p]++;
    }

    foreach ($labels as $label) {
        $tp = 0;
        $fp = 0;
        $fn = 0;
        $support = 0;
        for ($i = 0; $i < $n; $i++) {
            $t = (string) $truth[$i];
            $p = (string) $pred[$i];
            if ($t === $label) {
                $support++;
            }
            if ($t === $label && $p === $label) {
                $tp++;
            } elseif ($t !== $label && $p === $label) {
                $fp++;
            } elseif ($t === $label && $p !== $label) {
                $fn++;
            }
        }
        $precision = safeDiv((float) $tp, (float) ($tp + $fp));
        $recall = safeDiv((float) $tp, (float) ($tp + $fn));
        $f1 = ($precision + $recall) > 0
            ? (2.0 * $precision * $recall) / ($precision + $recall)
            : 0.0;
        $macroF1Sum += $f1;
        $perLabel[$label] = [
            'precision' => $precision,
            'recall' => $recall,
            'f1' => $f1,
            'support' => $support,
        ];
    }

    return [
        'accuracy' => $accuracy,
        'macro_f1' => safeDiv($macroF1Sum, (float) count($labels)),
        'labels' => $labels,
        'per_label' => $perLabel,
        'confusion_matrix' => $matrix,
    ];
}

function buildMarkdownTable(array $report): string
{
    $domain = is_array($report['domain'] ?? null) ? $report['domain'] : [];
    $strategy = is_array($report['strategy'] ?? null) ? $report['strategy'] : [];
    $coverage = (float) ($report['coverage'] ?? 0.0);

    $md = [];
    $md[] = '# Activity Recommender Research Evaluation';
    $md[] = '';
    $md[] = '## Summary';
    $md[] = '';
    $md[] = '| Metric | Value |';
    $md[] = '|---|---:|';
    $md[] = '| Coverage | ' . number_format($coverage, 4) . ' |';
    $md[] = '| Domain Accuracy | ' . number_format((float) ($domain['accuracy'] ?? 0.0), 4) . ' |';
    $md[] = '| Domain Macro F1 | ' . number_format((float) ($domain['macro_f1'] ?? 0.0), 4) . ' |';
    $md[] = '| Strategy Accuracy | ' . number_format((float) ($strategy['accuracy'] ?? 0.0), 4) . ' |';
    $md[] = '| Strategy Macro F1 | ' . number_format((float) ($strategy['macro_f1'] ?? 0.0), 4) . ' |';
    $md[] = '';

    $md[] = '## Domain Per-Label';
    $md[] = '';
    $md[] = '| Label | Precision | Recall | F1 | Support |';
    $md[] = '|---|---:|---:|---:|---:|';
    $domainRows = is_array($domain['per_label'] ?? null) ? $domain['per_label'] : [];
    foreach ($domainRows as $label => $row) {
        $md[] = '| ' . $label . ' | ' .
            number_format((float) ($row['precision'] ?? 0.0), 4) . ' | ' .
            number_format((float) ($row['recall'] ?? 0.0), 4) . ' | ' .
            number_format((float) ($row['f1'] ?? 0.0), 4) . ' | ' .
            (int) ($row['support'] ?? 0) . ' |';
    }
    $md[] = '';

    $md[] = '## Strategy Per-Label';
    $md[] = '';
    $md[] = '| Label | Precision | Recall | F1 | Support |';
    $md[] = '|---|---:|---:|---:|---:|';
    $strategyRows = is_array($strategy['per_label'] ?? null) ? $strategy['per_label'] : [];
    foreach ($strategyRows as $label => $row) {
        $md[] = '| ' . $label . ' | ' .
            number_format((float) ($row['precision'] ?? 0.0), 4) . ' | ' .
            number_format((float) ($row['recall'] ?? 0.0), 4) . ' | ' .
            number_format((float) ($row['f1'] ?? 0.0), 4) . ' | ' .
            (int) ($row['support'] ?? 0) . ' |';
    }
    $md[] = '';

    return implode("\n", $md) . "\n";
}

function safeDiv(float $a, float $b): float
{
    if (abs($b) < 1e-12) {
        return 0.0;
    }
    return $a / $b;
}
