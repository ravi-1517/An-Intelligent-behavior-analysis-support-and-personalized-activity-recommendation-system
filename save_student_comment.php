<?php
session_start();
include_once 'database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!isset($_POST['sid']) || !isset($_POST['comment']) || trim($_POST['comment']) === '') {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit;
}

$sid     = (int)$_POST['sid'];
$comment = $conn->real_escape_string(trim($_POST['comment']));
$teacher_email = $conn->real_escape_string($_SESSION['user']);

// Ensure student_comments table exists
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

$sql = "INSERT INTO student_comments (student_id, teacher_email, comment) VALUES ($sid, '$teacher_email', '$comment')";
if ($conn->query($sql) === TRUE) {
    // Also update legacy single-field for backward compat
    $conn->query("UPDATE student SET teacher_comment='$comment' WHERE sid=$sid");
    echo json_encode([
        'success'      => true,
        'comment'      => htmlspecialchars(trim($_POST['comment'])),
        'teacher_email'=> htmlspecialchars($teacher_email),
        'created_at'   => date('Y-m-d H:i:s')
    ]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
