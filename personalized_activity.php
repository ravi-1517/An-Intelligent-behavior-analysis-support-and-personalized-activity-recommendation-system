<?php
session_start();
include_once 'database.php';

// 1. Authentication Check
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    header('Location:./logout.php');
    exit();
}

// 2. Get Student ID from URL
if (!isset($_GET['sid'])) {
    header('Location:./student.php');
    exit();
}
$sid = mysqli_real_escape_string($conn, $_GET['sid']);

// 3. Extract Student Details (Specifically the 'level')
$student_query = mysqli_query($conn, "SELECT fname, lname, level FROM student WHERE sid = '$sid'");
$student = mysqli_fetch_assoc($student_query);

if (!$student) {
    die("Student not found.");
}

// Map DB level to 9-level Support Level string for the recommender.
// New students will already have values like "High-High Support" stored in the DB.
// Legacy students will have "Low", "Medium", or "High" — map those gracefully.
$_rawLevel = trim($student['level'] ?? '');
if (strpos($_rawLevel, '-') !== false && stripos($_rawLevel, 'support') !== false) {
    $supportLevel = $_rawLevel; // Already a 9-level value
} elseif (strtolower($_rawLevel) === 'high') {
    $supportLevel = 'High-Medium Support';
} elseif (strtolower($_rawLevel) === 'low') {
    $supportLevel = 'Low-Medium Support';
} else {
    $supportLevel = 'Medium-Medium Support';
}

// 4. Extract Latest Progress Log Scores (Finding the Top 5 Needs)
$scores_query = "
    SELECT s.title as full_subject, er.score 
    FROM examresult er
    JOIN subjects s ON er.subject_id = s.id
    WHERE er.student_id = '$sid'
    AND er.id IN (SELECT MAX(id) FROM examresult WHERE student_id = '$sid' GROUP BY subject_id)
    AND er.score <= 3
    ORDER BY er.score ASC 
    LIMIT 5";

$result_set = mysqli_query($conn, $scores_query);

$top_needs = [];
while ($row = mysqli_fetch_assoc($result_set)) {
    // Split "Category: Criterion" to match test project structure
    $parts = explode(':', $row['full_subject']);
    $top_needs[] = [
        'category' => trim($parts[0]),
        'criterion' => trim($parts[1] ?? $parts[0]),
        'score' => $row['score']
    ];
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Activity Recommendation | <?php echo $student['fname']; ?></title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
    <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">

    <style>
        .activity-card {
            border-radius: 8px;
            border: 1px solid #ddd;
            background: #fff;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .activity-header {
            padding: 15px;
            border-bottom: 1px solid #eee;
            background: #fdfdfd;
        }

        .activity-body {
            padding: 15px;
        }

        .label-need {
            background-color: #f39c12 !important;
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
        }

        #loading-section {
            padding: 40px;
            text-align: center;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3c8dbc;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            display: inline-block;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php include_once 'header.php'; ?>
        <?php include_once 'sidebar.php'; ?>

        <div class="content-wrapper">
            <section class="content-header">
                <h1>Personalized Activity Plan <small><?php echo $student['fname'] . " " . $student['lname']; ?></small></h1>
            </section>

            <section class="content">
                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">Top 5 Recommended Activities</h3>
                                <div class="pull-right">
                                    <span class="badge bg-blue"><?php echo $supportLevel; ?></span>
                                </div>
                            </div>

                            <div class="box-body">
                                <?php if (empty($top_needs)): ?>
                                    <div class="alert alert-success">No critical needs (Score <= 3) found for this student based on latest development logs.</div>
                                        <?php else: ?>
                                            <div id="loading-section">
                                                <div class="spinner"></div>
                                                <p>Running model-guided ranking and building personalized activities...</p>
                                            </div>
                                            <div id="results-container"></div>
                                        <?php endif; ?>
                                    </div>
                            </div>
                        </div>
                    </div>
            </section>
        </div>
        <?php include_once 'footer.php'; ?>
    </div>

    <script src="bower_components/jquery/dist/jquery.min.js"></script>
    <script src="bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="dist/js/adminlte.min.js"></script>

    <script>
        const apiBase = './api';
        const STUDENT_LEVEL = "<?php echo $supportLevel; ?>";
        const TOP_NEEDS = <?php echo json_encode($top_needs); ?>;

        function parseInstructions(text) {
            const safe = String(text || '');
            const steps = safe.split(/\d+\.\s+/).filter(s => s.trim().length > 0);
            if (steps.length <= 1) return `<p>${safe}</p>`;

            let html = '<ol class="instruction-list">';
            steps.forEach(step => {
                html += `<li>${step.trim()}</li>`;
            });
            html += '</ol>';
            return html;
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function prettySource(source) {
            const map = {
                python_domain_model: 'Domain model',
                python_strategy_model: 'Strategy model',
                python_case_model: 'Case model',
                catalog_mapping: 'Catalog mapping',
                catalog_low_confidence_fallback: 'Catalog fallback (low model confidence)',
                python_domain_model_low_confidence: 'Domain model (low confidence)',
                nlp_ranking_engine: 'NLP ranking'
            };
            return map[source] || source || '';
        }

        function renderEvidenceSources(sources) {
            if (!Array.isArray(sources) || sources.length === 0) {
                return '<p class="text-muted small">No validated source extracted for this activity.</p>';
            }

            let html = '<ul class="list-unstyled">';
            sources.forEach(source => {
                const title = escapeHtml(source.title || 'Untitled Source');
                const link = escapeHtml(source.link || '#');
                const evidence = escapeHtml(source.evidence || '');
                const quality = escapeHtml(source.evidence_quality || '');
                html += `
                    <li style="margin-bottom:10px;">
                        <a href="${link}" target="_blank" rel="noopener noreferrer">${title}</a>
                        ${quality ? `<span class="label label-default" style="margin-left:6px;">${quality}</span>` : ''}
                        ${evidence ? `<div class="text-muted small">${evidence}</div>` : ''}
                    </li>`;
            });
            html += '</ul>';
            return html;
        }

        function renderCard(activity) {
            const need = activity.need || {};
            const criterion = need.criterion || 'Target Skill';
            const score = need.score !== null && need.score !== undefined ? need.score : '-';
            const strategy = activity.strategy || {};
            const strategyLabel = strategy.label || '';
            const strategySource = strategy.source || '';
            const domainSource = activity.domain_source || '';
            const caseSource = activity.case_source || '';
            const generationMethod = activity.Generation_Method || '';
            const fitScore = (activity.Fit_Score !== null && activity.Fit_Score !== undefined)
                ? Number(activity.Fit_Score).toFixed(2)
                : null;
            const whyRecommended = activity.Why_Recommended || '';
            const domainPrediction = activity.domain_prediction || {};
            const strategyPrediction = activity.strategy_prediction || {};
            const casePrediction = activity.case_prediction || {};
            const domainConfidence = (domainPrediction.confidence !== null && domainPrediction.confidence !== undefined)
                ? Number(domainPrediction.confidence).toFixed(2)
                : '';
            const strategyConfidence = (strategyPrediction.confidence !== null && strategyPrediction.confidence !== undefined)
                ? Number(strategyPrediction.confidence).toFixed(2)
                : '';
            const caseConfidence = (casePrediction.confidence !== null && casePrediction.confidence !== undefined)
                ? Number(casePrediction.confidence).toFixed(2)
                : '';
            const showDomainModelConfidence = domainSource === 'python_domain_model' || domainSource === 'python_domain_model_low_confidence';
            const showCaseModelConfidence = caseSource === 'python_case_model';
            const formattedSteps = parseInstructions(activity.Detailed_Instructions || '');
            const materialsText = Array.isArray(activity.Materials_Needed)
                ? activity.Materials_Needed.join(', ')
                : (activity.Materials_Needed || '');
            const materialsArray = materialsText.split(',').map(m => m.trim()).filter(Boolean);
            const keywordsText = Array.isArray(activity.Search_Keywords)
                ? activity.Search_Keywords.join(' | ')
                : (activity.Search_Keywords || '');
            const sourcesHtml = renderEvidenceSources(activity.Evidence_Sources);

            return `
                <div class="activity-card">
                    <div class="activity-header">
                        <div class="pull-right text-right">
                            <span class="label label-danger" style="font-size: 12px;">Need Score: ${escapeHtml(score)}/5</span>
                        </div>
                        <h3 class="text-blue" style="margin:0 0 5px 0; font-weight:bold;">
                            <i class="fa fa-mortar-board"></i> ${escapeHtml(activity.Activity_Name)}
                        </h3>
                        <span class="label-need"><i class="fa fa-target"></i> Target: ${escapeHtml(criterion)}</span>
                        ${strategyLabel ? `<span class="label label-info" style="margin-left:8px;"><i class="fa fa-sitemap"></i> Strategy: ${escapeHtml(strategyLabel)}</span>` : ''}
                        ${strategySource ? `<span class="label label-default" style="margin-left:8px;">Strategy source: ${escapeHtml(prettySource(strategySource))}</span>` : ''}
                        ${domainSource ? `<span class="label label-default" style="margin-left:8px;">Domain source: ${escapeHtml(prettySource(domainSource))}</span>` : ''}
                        ${caseSource ? `<span class="label label-default" style="margin-left:8px;">Case source: ${escapeHtml(prettySource(caseSource))}</span>` : ''}
                        ${generationMethod ? `<div class="text-muted small" style="margin-top:6px;">Generation: ${escapeHtml(generationMethod)}</div>` : ''}
                        ${(showDomainModelConfidence && domainConfidence) || strategyConfidence || (showCaseModelConfidence && caseConfidence) ? `<div class="text-muted small">Model confidence: ${(showDomainModelConfidence && domainConfidence) ? `domain ${escapeHtml(domainConfidence)}` : ''}${((showDomainModelConfidence && domainConfidence) && strategyConfidence) ? ' | ' : ''}${strategyConfidence ? `strategy ${escapeHtml(strategyConfidence)}` : ''}${(((showDomainModelConfidence && domainConfidence) || strategyConfidence) && (showCaseModelConfidence && caseConfidence)) ? ' | ' : ''}${(showCaseModelConfidence && caseConfidence) ? `case ${escapeHtml(caseConfidence)}` : ''}</div>` : ''}
                    </div>
                    <div class="activity-body">
                        <h4 style="font-weight:bold; color:#555;"><i class="fa fa-list-ol"></i> Action Steps</h4>
                        ${formattedSteps}
                        ${whyRecommended ? `<div class="alert alert-info" style="margin-top:12px; margin-bottom:0;"><strong>Why selected:</strong> ${escapeHtml(whyRecommended)}</div>` : ''}

                        <hr style="margin: 15px 0;">

                        <div class="row">
                            <div class="col-sm-6">
                                <h4 style="font-weight:bold; color:#555;"><i class="fa fa-cubes"></i> Materials</h4>
                                <ul class="materials-list">
                                    ${materialsArray.map(m => `<li>${escapeHtml(m)}</li>`).join('')}
                                </ul>
                            </div>
                            <div class="col-sm-6">
                                <h4 style="font-weight:bold; color:#555;"><i class="fa fa-search"></i> Training Keywords</h4>
                                <p class="text-muted small">${escapeHtml(keywordsText)}</p>
                            </div>
                        </div>

                        <hr style="margin: 15px 0;">

                        <h4 style="font-weight:bold; color:#555;"><i class="fa fa-link"></i> Validated Sources</h4>
                        ${sourcesHtml}
                    </div>
                </div>`;
        }

        async function runPipeline() {
            if (!Array.isArray(TOP_NEEDS) || TOP_NEEDS.length === 0) {
                $('#loading-section').hide();
                $('#results-container').html('<div class="alert alert-info">No needs available for activity generation.</div>');
                return;
            }

            try {
                const response = await fetch(`${apiBase}/recommend_activities.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        support_level: STUDENT_LEVEL,
                        top_needs: TOP_NEEDS
                    })
                });

                const data = await response.json();
                if (!response.ok || !data || data.status !== 'ok') {
                    throw new Error((data && data.error) ? data.error : 'Failed to generate activities');
                }

                const activities = Array.isArray(data.activities) ? data.activities : [];
                if (activities.length === 0) {
                    $('#loading-section').hide();
                    $('#results-container').html('<div class="alert alert-warning">No activity recommendations were generated.</div>');
                    return;
                }

                $('#loading-section').hide();
                $('#results-container').html(activities.map(renderCard).join(''));
            } catch (error) {
                $('#loading-section').html('<div class="alert alert-danger">Error generating activities. Check server logs for details.</div>');
                console.error(error);
            }
        }

        window.onload = runPipeline;
    </script>
</body>

</html>
