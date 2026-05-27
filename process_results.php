<?php
session_start();
include_once 'database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user'])) {
    $exam_id = $_POST['exam_id'];
    $student_id = $_POST['student_id'];
    $scores = $_POST['score']; 

    $success_count = 0;

    // Validation: Ensure the exam is not in the future
    $exam_check = $conn->query("SELECT `date` FROM exam WHERE id = '$exam_id'");
    if ($exam_check && $ex = $exam_check->fetch_assoc()) {
        if (strtotime($ex['date']) > strtotime('monday this week')) {
            die(json_encode(['status' => 'error', 'message' => 'Cannot record scores for future weeks.']));
        }
    }

    foreach ($scores as $subject_id => $score) {
        if ($score === "" || $score === null) continue;
        
        $score = (int)$score;
        if ($score < 1 || $score > 5) continue;

        $sql = "INSERT INTO examresult (exam_id, student_id, subject_id, score) 
                VALUES ('$exam_id', '$student_id', '$subject_id', '$score')
                ON DUPLICATE KEY UPDATE score = '$score'";
        
        if ($conn->query($sql)) {
            $success_count++;
        }
    }

    echo "Successfully updated $success_count metrics for student $student_id.";
} else {
    echo "Unauthorized access.";
}
?>