<?php
declare(strict_types=1);

require_once __DIR__ . '/api/nlp_classifier.php';

function normalize_id(string $value): string
{
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9_]+/', '_', $value) ?? '';
    return trim($value, '_');
}

function shuffle_deterministic(array &$items): void
{
    $count = count($items);
    for ($i = $count - 1; $i > 0; $i--) {
        $j = mt_rand(0, $i);
        $tmp = $items[$i];
        $items[$i] = $items[$j];
        $items[$j] = $tmp;
    }
}

function safe_percent(float $value): string
{
    return number_format($value * 100, 2) . '%';
}

function score_ratio(int $numerator, int $denominator): float
{
    if ($denominator <= 0) {
        return 0.0;
    }
    return $numerator / $denominator;
}

$datasetPath = __DIR__ . '/data/nlp_training_data.json';
if (!is_file($datasetPath)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Dataset not found: {$datasetPath}";
    exit;
}

$raw = file_get_contents($datasetPath);
if ($raw === false) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Failed to read dataset.";
    exit;
}

$dataset = json_decode($raw, true);
if (!is_array($dataset) || !isset($dataset['categories']) || !is_array($dataset['categories'])) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Invalid dataset format.";
    exit;
}

$requestedFolds = filter_input(INPUT_GET, 'folds', FILTER_VALIDATE_INT);
$requestedSeed = filter_input(INPUT_GET, 'seed', FILTER_VALIDATE_INT);
$format = isset($_GET['format']) ? strtolower(trim((string) $_GET['format'])) : 'html';
$useScope = isset($_GET['scope']) ? ((int) $_GET['scope'] !== 0) : true;

$seed = is_int($requestedSeed) ? $requestedSeed : 42;
mt_srand($seed);

$categoryMeta = [];
$samplesByCategory = [];
$minSamplesPerClass = PHP_INT_MAX;

foreach ($dataset['categories'] as $category) {
    if (!is_array($category)) {
        continue;
    }

    $categoryId = normalize_id((string) ($category['id'] ?? ''));
    if ($categoryId === '') {
        continue;
    }

    $label = (string) ($category['label'] ?? $categoryId);
    $broad = normalize_id((string) ($category['broad_category'] ?? ''));
    $samples = [];

    foreach (($category['samples'] ?? []) as $sample) {
        if (!is_string($sample)) {
            continue;
        }
        $sample = trim($sample);
        if ($sample !== '') {
            $samples[] = $sample;
        }
    }

    if (count($samples) < 2) {
        continue;
    }

    shuffle_deterministic($samples);

    $categoryMeta[$categoryId] = [
        'id' => $categoryId,
        'label' => $label,
        'broad_category' => $broad,
    ];
    $samplesByCategory[$categoryId] = $samples;
    $minSamplesPerClass = min($minSamplesPerClass, count($samples));
}

if (empty($categoryMeta) || $minSamplesPerClass < 2) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not enough category data to evaluate.';
    exit;
}

$folds = is_int($requestedFolds) ? $requestedFolds : 5;
$folds = max(2, min($folds, $minSamplesPerClass));

$foldedSamples = [];
foreach ($samplesByCategory as $categoryId => $samples) {
    $foldedSamples[$categoryId] = array_fill(0, $folds, []);
    foreach ($samples as $index => $sample) {
        $foldIndex = $index % $folds;
        $foldedSamples[$categoryId][$foldIndex][] = $sample;
    }
}

$labelOrder = array_keys($categoryMeta);
$confusion = [];
foreach ($labelOrder as $trueId) {
    $confusion[$trueId] = [];
    foreach ($labelOrder as $predId) {
        $confusion[$trueId][$predId] = 0;
    }
}

$totalSamples = 0;
$totalCorrect = 0;

for ($foldIndex = 0; $foldIndex < $folds; $foldIndex++) {
    $trainDataset = $dataset;
    foreach ($trainDataset['categories'] as &$category) {
        if (!is_array($category)) {
            continue;
        }
        $categoryId = normalize_id((string) ($category['id'] ?? ''));
        if (!isset($foldedSamples[$categoryId])) {
            continue;
        }
        $trainSamples = [];
        for ($j = 0; $j < $folds; $j++) {
            if ($j === $foldIndex) {
                continue;
            }
            $trainSamples = array_merge($trainSamples, $foldedSamples[$categoryId][$j]);
        }
        $category['samples'] = $trainSamples;
    }
    unset($category);

    $tmpDataset = tempnam(sys_get_temp_dir(), 'nlp_ds_');
    $tmpCache = tempnam(sys_get_temp_dir(), 'nlp_mc_');

    if ($tmpDataset === false || $tmpCache === false) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Failed to create temporary files for evaluation.';
        exit;
    }

    $encoded = json_encode($trainDataset, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false || file_put_contents($tmpDataset, $encoded) === false) {
        @unlink($tmpDataset);
        @unlink($tmpCache);
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Failed to write temporary training dataset.';
        exit;
    }

    try {
        $classifier = new AutismResourceClassifier($tmpDataset, 1.0, $tmpCache);
    } catch (Throwable $e) {
        @unlink($tmpDataset);
        @unlink($tmpCache);
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Model initialization failed during evaluation: ' . $e->getMessage();
        exit;
    }

    foreach ($labelOrder as $trueId) {
        $testSamples = $foldedSamples[$trueId][$foldIndex] ?? [];
        foreach ($testSamples as $sampleText) {
            $scope = $useScope ? ($categoryMeta[$trueId]['broad_category'] ?? null) : null;
            $result = $classifier->classify((string) $sampleText, 2, $scope ?: null);
            $predictedId = normalize_id((string) ($result['primary_category']['id'] ?? ''));
            if (!isset($confusion[$trueId][$predictedId])) {
                $predictedId = $labelOrder[0];
            }
            $confusion[$trueId][$predictedId]++;
            $totalSamples++;
            if ($predictedId === $trueId) {
                $totalCorrect++;
            }
        }
    }

    @unlink($tmpDataset);
    @unlink($tmpCache);
}

$perClass = [];
$macroPrecision = 0.0;
$macroRecall = 0.0;
$macroF1 = 0.0;
$weightedPrecision = 0.0;
$weightedRecall = 0.0;
$weightedF1 = 0.0;

foreach ($labelOrder as $classId) {
    $tp = $confusion[$classId][$classId];
    $support = array_sum($confusion[$classId]);
    $fp = 0;
    $fn = $support - $tp;

    foreach ($labelOrder as $otherId) {
        if ($otherId === $classId) {
            continue;
        }
        $fp += $confusion[$otherId][$classId];
    }

    $precision = score_ratio($tp, $tp + $fp);
    $recall = score_ratio($tp, $tp + $fn);
    $f1 = ($precision + $recall) > 0
        ? (2.0 * $precision * $recall) / ($precision + $recall)
        : 0.0;

    $perClass[] = [
        'id' => $classId,
        'label' => $categoryMeta[$classId]['label'],
        'support' => $support,
        'precision' => $precision,
        'recall' => $recall,
        'f1' => $f1,
    ];

    $macroPrecision += $precision;
    $macroRecall += $recall;
    $macroF1 += $f1;

    $weightedPrecision += $precision * $support;
    $weightedRecall += $recall * $support;
    $weightedF1 += $f1 * $support;
}

$classCount = max(1, count($perClass));
$accuracy = score_ratio($totalCorrect, $totalSamples);
$macroPrecision /= $classCount;
$macroRecall /= $classCount;
$macroF1 /= $classCount;
$weightedPrecision = $totalSamples > 0 ? ($weightedPrecision / $totalSamples) : 0.0;
$weightedRecall = $totalSamples > 0 ? ($weightedRecall / $totalSamples) : 0.0;
$weightedF1 = $totalSamples > 0 ? ($weightedF1 / $totalSamples) : 0.0;
$microF1 = $accuracy;

$report = [
    'dataset' => basename($datasetPath),
    'settings' => [
        'folds' => $folds,
        'seed' => $seed,
        'scope_by_broad_category' => $useScope,
        'minimum_samples_per_class' => $minSamplesPerClass,
    ],
    'overall' => [
        'samples_evaluated' => $totalSamples,
        'classes' => count($perClass),
        'accuracy' => round($accuracy, 6),
        'micro_f1' => round($microF1, 6),
        'macro_precision' => round($macroPrecision, 6),
        'macro_recall' => round($macroRecall, 6),
        'macro_f1' => round($macroF1, 6),
        'weighted_precision' => round($weightedPrecision, 6),
        'weighted_recall' => round($weightedRecall, 6),
        'weighted_f1' => round($weightedF1, 6),
    ],
    'per_class' => array_map(
        static fn(array $row): array => [
            'id' => $row['id'],
            'label' => $row['label'],
            'support' => $row['support'],
            'precision' => round($row['precision'], 6),
            'recall' => round($row['recall'], 6),
            'f1' => round($row['f1'], 6),
        ],
        $perClass
    ),
    'confusion_matrix' => $confusion,
];

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>NLP Model Metrics</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1f2937; }
        h1, h2 { margin-bottom: 8px; }
        .meta { margin-bottom: 16px; color: #4b5563; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; font-size: 14px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
        th { background: #f3f4f6; }
        .mono { font-family: Consolas, monospace; }
    </style>
</head>
<body>
    <h1>NLP Model Evaluation</h1>
    <div class="meta">
        Dataset: <span class="mono"><?= htmlspecialchars((string) $report['dataset'], ENT_QUOTES, 'UTF-8') ?></span><br>
        Folds: <?= (int) $report['settings']['folds'] ?> |
        Seed: <?= (int) $report['settings']['seed'] ?> |
        Scope by broad category: <?= $report['settings']['scope_by_broad_category'] ? 'Yes' : 'No' ?>
    </div>

    <h2>Overall Metrics</h2>
    <table>
        <tr><th>Metric</th><th>Value</th></tr>
        <tr><td>Samples Evaluated</td><td><?= (int) $report['overall']['samples_evaluated'] ?></td></tr>
        <tr><td>Accuracy</td><td><?= safe_percent((float) $report['overall']['accuracy']) ?></td></tr>
        <tr><td>Micro F1</td><td><?= safe_percent((float) $report['overall']['micro_f1']) ?></td></tr>
        <tr><td>Macro Precision</td><td><?= safe_percent((float) $report['overall']['macro_precision']) ?></td></tr>
        <tr><td>Macro Recall</td><td><?= safe_percent((float) $report['overall']['macro_recall']) ?></td></tr>
        <tr><td>Macro F1</td><td><?= safe_percent((float) $report['overall']['macro_f1']) ?></td></tr>
        <tr><td>Weighted Precision</td><td><?= safe_percent((float) $report['overall']['weighted_precision']) ?></td></tr>
        <tr><td>Weighted Recall</td><td><?= safe_percent((float) $report['overall']['weighted_recall']) ?></td></tr>
        <tr><td>Weighted F1</td><td><?= safe_percent((float) $report['overall']['weighted_f1']) ?></td></tr>
    </table>

    <h2>Per-Class Metrics</h2>
    <table>
        <tr>
            <th>Class ID</th>
            <th>Label</th>
            <th>Support</th>
            <th>Precision</th>
            <th>Recall</th>
            <th>F1</th>
        </tr>
        <?php foreach ($report['per_class'] as $row): ?>
            <tr>
                <td class="mono"><?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $row['label'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $row['support'] ?></td>
                <td><?= safe_percent((float) $row['precision']) ?></td>
                <td><?= safe_percent((float) $row['recall']) ?></td>
                <td><?= safe_percent((float) $row['f1']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Confusion Matrix (True x Predicted)</h2>
    <table>
        <tr>
            <th>True \\ Pred</th>
            <?php foreach ($labelOrder as $predId): ?>
                <th class="mono"><?= htmlspecialchars($predId, ENT_QUOTES, 'UTF-8') ?></th>
            <?php endforeach; ?>
        </tr>
        <?php foreach ($labelOrder as $trueId): ?>
            <tr>
                <th class="mono"><?= htmlspecialchars($trueId, ENT_QUOTES, 'UTF-8') ?></th>
                <?php foreach ($labelOrder as $predId): ?>
                    <td><?= (int) ($report['confusion_matrix'][$trueId][$predId] ?? 0) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>

    <p class="meta">Tip: Add <span class="mono">?format=json</span> to get machine-readable output.</p>
</body>
</html>
