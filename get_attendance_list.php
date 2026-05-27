<?php
session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    exit('Unauthorized');
}

$date = $_GET['date'] ?? date('Y-m-d');
$class_id = (int)($_GET['class_id'] ?? 0);

if (!$class_id) {
    exit('<p style="text-align:center; padding:20px;">Please select a class.</p>');
}

// 1. Get existing records for this session if any
$exists = false;
$existing = [];
$session_res = $conn->query("SELECT id FROM attendance_session WHERE class_id = $class_id AND date = '$date'");
if ($session_res && $session_res->num_rows > 0) {
    $exists = true;
    $session_id = $session_res->fetch_assoc()['id'];
    $rec_res = $conn->query("SELECT student_id, status FROM attendance_record WHERE session_id = $session_id");
    while ($r = $rec_res->fetch_assoc()) {
        $existing[$r['student_id']] = $r['status'];
    }
}
?>
<input type="hidden" id="attendance-exists-flag" value="<?php echo $exists ? '1' : '0'; ?>">
<?php
// 2. Get students in this class
$sql = "SELECT sid, fname, lname, profile_pic FROM student WHERE classroom = $class_id ORDER BY fname";
$res = $conn->query($sql);

if (!$res || $res->num_rows == 0) {
    exit('<p style="text-align:center; padding:20px;">No students found in this class.</p>');
}
?>

<div class="table-responsive-modern">
<table class="modern-table">
    <thead>
        <tr>
            <th>Student</th>
            <th style="text-align: right;">Attendance Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $res->fetch_assoc()): 
            $sid = $row['sid'];
            $status = $existing[$sid] ?? 'Present'; // Default to Present
            $pic = !empty($row['profile_pic']) ? 'uploads/students/' . $row['profile_pic'] : 'dist/img/avatar5.png';
        ?>
            <tr>
                <td>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <img src="<?php echo $pic; ?>" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
                        <span style="font-weight: 500;"><?php echo htmlspecialchars($row['fname'] . ' ' . $row['lname']); ?></span>
                    </div>
                </td>
                <td style="text-align: right;">
                    <input type="hidden" name="status[<?php echo $sid; ?>]" id="input-status-<?php echo $sid; ?>" value="<?php echo $status; ?>">
                    <div class="attendance-toggle-group">
                        <button type="button" class="att-toggle <?php echo $status == 'Present' ? 'active-p' : ''; ?>" onclick="toggleStatus(<?php echo $sid; ?>, 'Present', this)">Present</button>
                        <button type="button" class="att-toggle <?php echo $status == 'Late' ? 'active-l' : ''; ?>" onclick="toggleStatus(<?php echo $sid; ?>, 'Late', this)">Late</button>
                        <button type="button" class="att-toggle <?php echo $status == 'Absent' ? 'active-a' : ''; ?>" onclick="toggleStatus(<?php echo $sid; ?>, 'Absent', this)">Absent</button>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</div>
