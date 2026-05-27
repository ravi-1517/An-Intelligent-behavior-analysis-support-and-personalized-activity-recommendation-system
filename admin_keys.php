<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'Admin') {
    header('Location: ./index.php');
    exit;
}

$secretsFile = __DIR__ . '/api/secrets.php';
$secrets = file_exists($secretsFile) ? require $secretsFile : [];

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['google_api_key'])) {
        $secrets['google_api_key'] = trim($_POST['google_api_key']);
    }
    if (isset($_POST['google_cx'])) {
        $secrets['google_cx'] = trim($_POST['google_cx']);
    }

    $newContent = "<?php\n// api/secrets.php\n// Auto-updated by admin_keys.php\nreturn " . var_export($secrets, true) . ";\n";
    
    if (file_put_contents($secretsFile, $newContent) !== false) {
        $message = "Keys updated successfully!";
    } else {
        $message = "Error: Could not write to secrets.php. Check file permissions on InfinityFree.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Hidden Key Manager | TechAid</title>
    <link rel="icon" href="../img/favicon2.png">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .key-form-card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            max-width: 600px;
            margin: 40px auto;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3748;
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }
        .btn-update {
            background: #6366f1;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
        }
        .btn-update:hover {
            background: #4f46e5;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body class="app-body">
<div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
        <div class="key-form-card">
            <h2 style="margin-bottom: 20px;"><i class="fa fa-key" style="color:#6366f1;"></i> Update API Keys</h2>
            <p style="margin-bottom: 20px; color:#718096; font-size: 0.9rem;">
                This is a hidden page. Updating keys here will overwrite the <code>api/secrets.php</code> file.
            </p>

            <?php if ($message): ?>
                <div class="alert <?php echo strpos($message, 'Error') !== false ? 'alert-error' : 'alert-success'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label>Google Search API Key</label>
                    <input type="text" name="google_api_key" class="form-control" value="<?php echo htmlspecialchars($secrets['google_api_key'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Google Custom Search Engine ID (CX)</label>
                    <input type="text" name="google_cx" class="form-control" value="<?php echo htmlspecialchars($secrets['google_cx'] ?? ''); ?>" required>
                </div>

                <button type="submit" class="btn-update">Update Keys Safely</button>
            </form>
        </div>
    </main>
</div>
</body>
</html>
