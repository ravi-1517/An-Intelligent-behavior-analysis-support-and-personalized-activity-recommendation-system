<?php
session_start();
include_once 'database.php';
set_time_limit(300); // Increase limit for  batch processing

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    die(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
}

$class_id = $_POST['class_id'] ?? null;
if (!$class_id)
    die(json_encode(['status' => 'error', 'message' => 'Class ID missing']));

try {
    // 1. Get the latest exam ID for this class that actually has scores recorded
    $exam_res = $conn->query("
        SELECT e.id 
        FROM exam e
        JOIN examresult er ON e.id = er.exam_id
        WHERE e.classroom = '$class_id'
        GROUP BY e.id
        HAVING COUNT(er.id) >= 40
        ORDER BY e.date DESC, e.id DESC 
        LIMIT 1
    ");

    if ($exam_res->num_rows == 0) {
        die(json_encode(['status' => 'error', 'message' => 'No complete evaluation records (40 metrics) found for this class.']));
    }

    $exam = $exam_res->fetch_assoc();
    $exam_id = $exam['id'];

    // 2. Get students in this class who haven't been updated for this specific week yet
    $students_res = $conn->query("
        SELECT sid FROM student 
        WHERE classroom = '$class_id' 
        AND sid NOT IN (SELECT student_id FROM student_level_history WHERE exam_id = '$exam_id')
    ");

    $payload = ['students' => []];

    while ($student = $students_res->fetch_assoc()) {
        $sid = $student['sid'];

        // 3. Get 40 scores for the latest exam, ordered by subject_id to match model input
        $scores_res = $conn->query("
            SELECT score FROM examresult 
            WHERE student_id = '$sid' AND exam_id = '$exam_id' 
            ORDER BY subject_id ASC 
            LIMIT 40
        ");

        $scores = [];
        while ($row = $scores_res->fetch_assoc()) {
            $scores[] = (int) $row['score'];
        }

        if (count($scores) === 40) {
            $payload['students'][] = [
                'sid' => $sid,
                'data' => $scores
            ];
        }
    }

    if (empty($payload['students'])) {
        die(json_encode(['status' => 'error', 'message' => 'All students are already up-to-date, or no students have completed the required 40 exam subjects yet.']));
    }

    // 4. Send to Flask API
    $config = include_once 'api/config.php';
    $api_url = ($config['python_api_base_url'] ?? 'http://127.0.0.1:5000') . '/predict';
    $api_key = $config['python_api_key'] ?? '';

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['input_list' => $payload['students']])); // Match the 'predict' expected format
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-API-Key: ' . $api_key
    ]);
    $response = curl_exec($ch);
    $api_data = json_decode($response, true);
    curl_close($ch);

    if ($api_data['status'] == 'success') {
        // 5. Update Database with new Levels (History + Latest Cache)
        foreach ($api_data['results'] as $res) {
            $sid = $conn->real_escape_string($res['sid']);
            $level = $res['prediction'];

            // Mapping prediction to your DB standard (strip " Support" if present)
            $db_level = str_replace(" Support", "", $level);
            $db_level = $conn->real_escape_string($db_level);

            // Save to history tracking
            $conn->query("INSERT INTO student_level_history (student_id, exam_id, level) VALUES ('$sid', '$exam_id', '$db_level')");

            // Update latest cache
            $conn->query("UPDATE student SET level = '$db_level' WHERE sid = '$sid'");

            // --- AUTO-GENERATE WEEKLY PLAN (40 ACTIVITIES) ---
            $gen_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) . "/api/generate_weekly_plan.php";
            $gen_ch = curl_init($gen_url);
            curl_setopt($gen_ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($gen_ch, CURLOPT_POST, true);
            curl_setopt($gen_ch, CURLOPT_POSTFIELDS, json_encode(['student_id' => $sid, 'exam_id' => $exam_id]));
            curl_setopt($gen_ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_exec($gen_ch); // Execute generation (sequential for now)
            curl_close($gen_ch);
        }
        echo json_encode(['status' => 'success', 'updated' => count($api_data['results'])]);
    } else {
        echo $response;
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}