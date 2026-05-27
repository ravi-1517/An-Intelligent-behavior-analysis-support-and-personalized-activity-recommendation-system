<?php
include_once 'database.php';
$exam_id = $_GET['exam_id'];

// Get the classroom linked to this exam
$exam_info = $conn->query("SELECT classroom FROM exam WHERE id = '$exam_id'")->fetch_assoc();
$classroom = $exam_info['classroom'];

// Fetch students and check if they have any scores for this exam
$sql = "SELECT s.sid, s.fname, s.lname, 
        (SELECT COUNT(*) FROM examresult er WHERE er.exam_id = '$exam_id' AND er.student_id = s.sid) as score_count
        FROM student s 
        WHERE s.classroom = '$classroom'";

$res = $conn->query($sql);

if ($res->num_rows > 0) {
    while($row = $res->fetch_assoc()) {
        $status_class = ($row['score_count'] > 0) ? 'completed' : 'pending';
        $icon = ($row['score_count'] > 0) ? 'fa-check-circle text-success' : 'fa-circle-o text-danger';
        
        echo "<div class='student-list-item $status_class' data-sid='".$row['sid']."' data-name='".$row['fname']." ".$row['lname']."'>
                <i class='fa $icon'></i> ".$row['fname']." ".$row['lname']."
                <small class='pull-right'>".($row['score_count'] > 0 ? 'Evaluated' : 'Pending')."</small>
              </div>";
    }
} else {
    echo "<div style='padding:20px;'>No students found in class $classroom</div>";
}
?>