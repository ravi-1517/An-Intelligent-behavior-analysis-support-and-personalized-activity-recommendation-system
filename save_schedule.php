<?php
session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'Admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$subject = $conn->real_escape_string($_POST['subject']);
$classroom = $conn->real_escape_string($_POST['classroom']);
$day = $conn->real_escape_string($_POST['day']);
$stime = date("H:i:s", strtotime($_POST['stime']));
$etime = date("H:i:s", strtotime($_POST['etime']));

// Validate school hours: 07:30 - 13:30
$school_start = '07:30:00';
$school_end = '13:30:00';

if ($stime < $school_start || $etime > $school_end || $stime >= $etime) {
    echo json_encode(['success' => false, 'message' => 'Hours must be between 07:30 and 13:30.']);
    exit;
}

// Check for conflicts (simple check for the same classroom and time)
$conflict_query = "SELECT * FROM schedule WHERE class = '$classroom' AND day = '$day' 
                    AND (
                        (stime <= '$stime' AND etime > '$stime') OR 
                        (stime < '$etime' AND etime >= '$etime') OR
                        ('$stime' <= stime AND '$etime' >= etime)
                    )";
if ($id > 0) {
    $conflict_query .= " AND id != $id";
}

$conflict_res = $conn->query($conflict_query);
if ($conflict_res && $conflict_res->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'This slot conflicts with another schedule in this classroom.']);
    exit;
}

if ($id > 0) {
    $sql = "UPDATE schedule SET subject='$subject', class='$classroom', day='$day', stime='$stime', etime='$etime' WHERE id=$id";
} else {
    $sql = "INSERT INTO schedule (subject, class, day, stime, etime) VALUES ('$subject', '$classroom', '$day', '$stime', '$etime')";
}

if ($conn->query($sql) === TRUE) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}
?>
