<?php
session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    exit('Unauthorized');
}

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    exit('Invalid ID');
}

// Get session details
$session_sql = "SELECT s.*, c.title as class_title, t.fname, t.lname 
                FROM attendance_session s
                JOIN classroom c ON s.class_id = c.hno
                JOIN teacher t ON s.teacher_id = t.tid
                WHERE s.id = $id";
$session_res = $conn->query($session_sql);
$session = $session_res->fetch_assoc();

if (!$session) {
    exit('Session not found');
}

// Get student records
$records_sql = "SELECT r.*, stu.fname, stu.lname 
                FROM attendance_record r
                JOIN student stu ON r.student_id = stu.sid
                WHERE r.session_id = $id
                ORDER BY stu.fname";
$records_res = $conn->query($records_sql);
?>

<div style="margin-bottom: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 14px;">
    <div>
        <div style="color: #6b7280; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-bottom: 2px;">Classroom</div>
        <div style="font-weight: 600; color: var(--text-primary);"><?php echo htmlspecialchars($session['class_title']); ?></div>
    </div>
    <div>
        <div style="color: #6b7280; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-bottom: 2px;">Date</div>
        <div style="font-weight: 600; color: var(--text-primary);"><?php echo date('F d, Y', strtotime($session['date'])); ?></div>
    </div>
    <div>
        <div style="color: #6b7280; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-bottom: 2px;">Teacher</div>
        <div style="font-weight: 600; color: var(--text-primary);"><?php echo htmlspecialchars($session['fname'] . ' ' . $session['lname']); ?></div>
    </div>
</div>

<div class="table-responsive-modern">
<table class="modern-table">
    <thead>
        <tr>
            <th>Student</th>
            <th style="text-align: right;">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $records_res->fetch_assoc()): 
            $status = $row['status'];
            $color = '#6b7280';
            if ($status == 'Present') $color = '#10b981';
            elseif ($status == 'Absent') $color = '#ef4444';
            elseif ($status == 'Late') $color = '#f59e0b';
        ?>
            <tr>
                <td><?php echo htmlspecialchars($row['fname'] . ' ' . $row['lname']); ?></td>
                <td style="text-align: right;">
                    <span style="display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 700; background: <?php echo $color; ?>15; color: <?php echo $color; ?>;">
                        <?php echo $status; ?>
                    </span>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</div>
