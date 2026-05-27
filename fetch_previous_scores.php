<?php
include_once 'database.php';
$exam_id = $_GET['exam_id'];
$student_id = $_GET['student_id'];

// Find the most recent exam ID that is strictly less than the current one
// and has at least one result for this student.
$res = $conn->query("
    SELECT DISTINCT exam_id 
    FROM examresult 
    WHERE student_id = '$student_id' AND exam_id < '$exam_id' 
    ORDER BY exam_id DESC LIMIT 1
");

if ($res && $row = $res->fetch_assoc()) {
    $prev_id = $row['exam_id'];
    $scores_res = $conn->query("SELECT subject_id, score FROM examresult WHERE exam_id = '$prev_id' AND student_id = '$student_id'");
    
    $scores = [];
    while($srow = $scores_res->fetch_assoc()) {
        $scores[$srow['subject_id']] = $srow['score'];
    }
    echo json_encode(['success' => true, 'scores' => $scores, 'prev_id' => $prev_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'No previous assessment found for this student.']);
}
?>
