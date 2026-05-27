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

// Migration: Ensure id column exists
$res = $conn->query("SHOW COLUMNS FROM student_comments LIKE 'id'");
if ($res->num_rows == 0) {
    $conn->query("ALTER TABLE student_comments ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
}

$sid = (int)$_GET['sid'];
$stmt = $conn->prepare("
    SELECT id, comment, teacher_email, created_at
    FROM student_comments
    WHERE student_id = ?
    ORDER BY created_at DESC
    LIMIT 30
");
$stmt->bind_param("i", $sid);
$stmt->execute();
$result = $stmt->get_result();
$comments = [];
while ($row = $result->fetch_assoc()) {
    $comments[] = $row;
}
echo json_encode(['success' => true, 'comments' => $comments]);
