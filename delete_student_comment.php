<?php
session_start();
include_once 'database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!isset($_POST['id'])) {
    echo json_encode(['success' => false, 'error' => 'Missing comment ID']);
    exit;
}

$id = (int)$_POST['id'];

// Note: You might want to check if the teacher deleting the comment is the one who wrote it
// but for simplicity and based on the request (Teacher/Admin access), we allow deletion by any staff.

$sql = "DELETE FROM student_comments WHERE id = $id";

if ($conn->query($sql) === TRUE) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>
