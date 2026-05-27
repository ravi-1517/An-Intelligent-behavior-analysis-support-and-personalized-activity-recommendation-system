<?php
include_once 'database.php';
$exam_id = $_GET['exam_id'];
$student_id = $_GET['student_id'];

$res = $conn->query("SELECT subject_id, score FROM examresult WHERE exam_id = '$exam_id' AND student_id = '$student_id'");

$scores = [];
while($row = $res->fetch_assoc()) {
    $scores[$row['subject_id']] = $row['score'];
}

echo json_encode($scores);
?>