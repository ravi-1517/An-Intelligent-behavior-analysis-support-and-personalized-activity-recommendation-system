<?php
session_start();
include_once 'database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['sid'])) {
    echo json_encode(['success' => false, 'error' => 'Missing sid']);
    exit;
}

$sid = (int)$_GET['sid'];

// --- DB Migrations (run once) ---
$conn->query("ALTER TABLE student ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) DEFAULT NULL");
$conn->query("ALTER TABLE student ADD COLUMN IF NOT EXISTS teacher_comment TEXT DEFAULT NULL");
$conn->query("
    CREATE TABLE IF NOT EXISTS student_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        teacher_email VARCHAR(255),
        comment TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (student_id)
    )
");

// --- Fetch student ---
$stmt = $conn->prepare("
    SELECT s.*, c.title as class_title, CONCAT(p.fname,' ',p.lname) as parent_name
    FROM student s
    LEFT JOIN classroom c ON s.classroom = c.hno
    LEFT JOIN parent p ON s.parent = p.pid
    WHERE s.sid = ?
");
$stmt->bind_param("i", $sid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    echo json_encode(['success' => false, 'error' => 'Student not found']);
    exit;
}

// --- Fetch comments ---
$cstmt = $conn->prepare("
    SELECT comment, teacher_email, created_at
    FROM student_comments
    WHERE student_id = ?
    ORDER BY created_at DESC
    LIMIT 20
");
$cstmt->bind_param("i", $sid);
$cstmt->execute();
$cres = $cstmt->get_result();
$comments = [];
while ($row = $cres->fetch_assoc()) {
    $comments[] = $row;
}

// --- Fetch category bar chart data ---
$bar_categories = [];
$bar_averages = [];
$sql_bar = "SELECT s.category, AVG(er.score) as avg_score
            FROM examresult er
            JOIN (
                SELECT subject_id, MAX(exam_id) as max_exam_id
                FROM examresult
                WHERE student_id = ?
                GROUP BY subject_id
            ) latest ON er.subject_id = latest.subject_id AND er.exam_id = latest.max_exam_id
            JOIN subjects s ON er.subject_id = s.id
            WHERE er.student_id = ?
            GROUP BY s.category";
$stmt_bar = $conn->prepare($sql_bar);
$stmt_bar->bind_param("ii", $sid, $sid);
$stmt_bar->execute();
$res_bar = $stmt_bar->get_result();
while ($row = $res_bar->fetch_assoc()) {
    $bar_categories[] = str_replace('_', ' ', $row['category']);
    $bar_averages[] = round($row['avg_score'], 2);
}

// --- Fetch top needs for activities ---
$scores_query = "
    SELECT s.title as full_subject, er.score
    FROM examresult er
    JOIN subjects s ON er.subject_id = s.id
    WHERE er.student_id = $sid
    AND er.id IN (SELECT MAX(id) FROM examresult WHERE student_id = $sid GROUP BY subject_id)
    AND er.score <= 3
    ORDER BY er.score ASC
    LIMIT 5";
$result_set = $conn->query($scores_query);
$top_needs = [];
while ($row = $result_set->fetch_assoc()) {
    $parts = explode(':', $row['full_subject']);
    $top_needs[] = [
        'category'  => trim($parts[0]),
        'criterion' => trim($parts[1] ?? $parts[0]),
        'score'     => $row['score']
    ];
}

// --- Fetch level history for timeline chart ---
$sql_history = "SELECT slh.level, e.date 
                FROM student_level_history slh
                JOIN exam e ON slh.exam_id = e.id
                WHERE slh.student_id = $sid
                ORDER BY e.date ASC, slh.id ASC
                LIMIT 20";
$res_hist = $conn->query($sql_history);
$level_history = [];
while ($row = $res_hist->fetch_assoc()) {
    $level_history[] = $row;
}

// Level mapping for activity recommender
$rawLevel = trim($student['level'] ?? '');
if (strpos($rawLevel, '-') !== false) {
    // New 9-level format (Low - 1, etc.)
    $supportLevel = $rawLevel;
} elseif (strtolower($rawLevel) === 'high') {
    $supportLevel = 'High - 2';
} elseif (strtolower($rawLevel) === 'low') {
    $supportLevel = 'Low - 2';
} else {
    $supportLevel = 'Medium - 2';
}

// --- Fetch latest weekly plan (40 activities) ---
$plan_query = "
    SELECT swp.*, s.title as subject_title, s.category as subject_category
    FROM student_weekly_plan swp
    JOIN subjects s ON swp.subject_id = s.id
    WHERE swp.student_id = $sid
    AND swp.exam_id = (SELECT MAX(exam_id) FROM student_weekly_plan WHERE student_id = $sid)
    ORDER BY swp.subject_id ASC";
$plan_res = $conn->query($plan_query);
$weekly_plan = [];
while ($row = $plan_res->fetch_assoc()) {
    $weekly_plan[] = $row;
}

echo json_encode([
    'success'       => true,
    'student'       => $student,
    'comments'      => $comments,
    'bar_categories'=> $bar_categories,
    'bar_averages'  => $bar_averages,
    'level_history' => $level_history,
    'top_needs'     => $top_needs,
    'weekly_plan'   => $weekly_plan,
    'support_level' => $supportLevel,
    'log_type'      => 'Development Log'
]);
