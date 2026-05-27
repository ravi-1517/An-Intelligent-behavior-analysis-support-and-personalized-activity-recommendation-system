<?php
include_once 'database.php';

header('Content-Type: application/json');

if (!isset($_GET['sid'])) {
    echo json_encode(['success' => false, 'error' => 'Missing student ID']);
    exit;
}

$sid = $conn->real_escape_string($_GET['sid']);

// Check if teacher_comment column exists in student table, if not, create it
$check_col = $conn->query("SHOW COLUMNS FROM student LIKE 'teacher_comment'");
if ($check_col->num_rows == 0) {
    $conn->query("ALTER TABLE student ADD COLUMN teacher_comment TEXT DEFAULT NULL");
}

$sql = "SELECT teacher_comment FROM student WHERE sid='$sid'";
$res = $conn->query($sql);

if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo json_encode(['success' => true, 'comment' => $row['teacher_comment'] ?: '']);
} else {
    echo json_encode(['success' => false, 'error' => 'Student not found']);
}
?>
