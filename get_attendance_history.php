<?php
session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    exit('Unauthorized');
}

$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
$class_id = (int)($_GET['class_id'] ?? 0);

$where = "s.date BETWEEN '$start' AND '$end'";
if ($class_id) $where .= " AND s.class_id = $class_id";

$sql = "SELECT s.*, c.title as class_title, t.fname, t.lname,
        (SELECT COUNT(*) FROM attendance_record r WHERE r.session_id = s.id) as total_students,
        (SELECT COUNT(*) FROM attendance_record r WHERE r.session_id = s.id AND r.status = 'Present') as present_count
        FROM attendance_session s
        JOIN classroom c ON s.class_id = c.hno
        JOIN teacher t ON s.teacher_id = t.tid
        WHERE $where
        ORDER BY s.date DESC, s.created_at DESC";

$res = $conn->query($sql);

if (!$res || $res->num_rows == 0) {
    exit('<p style="text-align:center; padding:40px; color:var(--text-secondary);">No attendance sessions found for the selected filters.</p>');
}
?>

<div class="table-responsive-modern">
<table class="modern-table">
    <thead>
        <tr>
            <th>Date</th>
            <th>Classroom</th>
            <th>Teacher</th>
            <th>Attendance Rate</th>
            <th style="text-align: right;">Action</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $res->fetch_assoc()): 
            $rate = ($row['total_students'] > 0) ? round(($row['present_count'] / $row['total_students']) * 100) : 0;
            $color = $rate >= 90 ? '#10b981' : ($rate >= 70 ? '#f59e0b' : '#ef4444');
        ?>
            <tr>
                <td style="font-weight: 600;"><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                <td><?php echo htmlspecialchars($row['class_title']); ?></td>
                <td><?php echo htmlspecialchars($row['fname'] . ' ' . $row['lname']); ?></td>
                <td>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 100px; height: 6px; background: #e5e7eb; border-radius: 3px; overflow: hidden;">
                            <div style="width: <?php echo $rate; ?>%; height: 100%; background: <?php echo $color; ?>;"></div>
                        </div>
                        <span style="font-weight: 600; color: <?php echo $color; ?>;"><?php echo $rate; ?>%</span>
                    </div>
                </td>
                <td style="text-align: right;">
                    <button class="btn-ghost" onclick="viewSession(<?php echo $row['id']; ?>)">
                        <i class="fa fa-eye"></i> View Details
                    </button>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</div>
