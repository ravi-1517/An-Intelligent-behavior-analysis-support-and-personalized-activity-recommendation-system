<?php
/**
 * studentreport.php — JSON Data API only
 *
 * The HTML page is now embedded in the Student Profile Modal on student.php.
 * This file only handles ?fetch_data=1&sid=X&subject_id=Y AJAX requests.
 */
session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  if (isset($_GET['fetch_data'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
  }
  header('Location:./logout.php');
  exit();
}

if (!isset($_GET['sid'])) {
  header('Location:./student.php');
  exit();
}

$sid = (int)$_GET['sid'];

// --- AJAX DATA HANDLER (line chart data for the profile modal Overview tab) ---
if (isset($_GET['fetch_data'])) {
  header('Content-Type: application/json');
  $subject_id = (int)$_GET['subject_id'];

  $sql = "SELECT er.score, e.date
          FROM examresult er
          JOIN exam e ON er.exam_id = e.id
          WHERE er.student_id = ? AND er.subject_id = ?
          ORDER BY e.date DESC
          LIMIT 5";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ii", $sid, $subject_id);
  $stmt->execute();
  $result = $stmt->get_result();

  $raw_data = [];
  while ($row = $result->fetch_assoc()) {
    $raw_data[] = $row;
  }
  $raw_data = array_reverse($raw_data);

  $weeks = [];
  $scores = [];
  foreach ($raw_data as $index => $data) {
    $weeks[]  = $index + 1;
    $scores[] = (float)$data['score'];
  }

  echo json_encode(['weeks' => $weeks, 'scores' => $scores]);
  exit();
}

// Direct navigation — redirect to student list
header('Location: student.php');
exit();