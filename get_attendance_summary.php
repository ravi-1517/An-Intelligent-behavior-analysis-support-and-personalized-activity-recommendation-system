<?php
include_once 'database.php';

if (!isset($_GET['sid'])) {
    echo '<div class="alert alert-danger" style="border-radius: var(--border-radius-md);">Student ID missing.</div>';
    exit;
}

$sid = $conn->real_escape_string($_GET['sid']);

// Check current month stats
$current_month = date('m');
$current_year = date('Y');

$sql = "SELECT 
            SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN status='Late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN status='Absent' THEN 1 ELSE 0 END) as absent_count,
            COUNT(*) as total_days
        FROM attendance 
        WHERE student_id='$sid' AND MONTH(date)='$current_month' AND YEAR(date)='$current_year'";

$res = $conn->query($sql);
$stats = $res->fetch_assoc();

$present = $stats['present_count'] ?: 0;
$late = $stats['late_count'] ?: 0;
$absent = $stats['absent_count'] ?: 0;
$total = $stats['total_days'] ?: 0;

if ($total == 0) {
    echo '<div class="alert alert-info" style="border-radius: var(--border-radius-md); text-align: center;">No attendance records found for this month.</div>';
    exit;
}

$present_pct = round(($present / $total) * 100);
$late_pct = round(($late / $total) * 100);
$absent_pct = round(($absent / $total) * 100);

echo '
<div class="row text-center">
    <div class="col-xs-4">
        <div style="background: #f8fafc; padding: 15px; border-radius: var(--border-radius-md); border: 1px solid #e2e8f0;">
            <div style="color: var(--success-color); font-size: 24px; font-weight: 700;">'.$present.'</div>
            <div style="color: var(--text-muted); font-size: 0.85rem; font-weight: 500; text-transform: uppercase;">Days Present</div>
            <div class="progress" style="height: 6px; margin-top: 10px; margin-bottom: 0;">
                <div class="progress-bar progress-bar-success" role="progressbar" style="width: '.$present_pct.'%"></div>
            </div>
        </div>
    </div>
    <div class="col-xs-4">
        <div style="background: #f8fafc; padding: 15px; border-radius: var(--border-radius-md); border: 1px solid #e2e8f0;">
            <div style="color: var(--warning-color); font-size: 24px; font-weight: 700;">'.$late.'</div>
            <div style="color: var(--text-muted); font-size: 0.85rem; font-weight: 500; text-transform: uppercase;">Days Late</div>
            <div class="progress" style="height: 6px; margin-top: 10px; margin-bottom: 0;">
                <div class="progress-bar progress-bar-warning" role="progressbar" style="width: '.$late_pct.'%"></div>
            </div>
        </div>
    </div>
    <div class="col-xs-4">
        <div style="background: #f8fafc; padding: 15px; border-radius: var(--border-radius-md); border: 1px solid #e2e8f0;">
            <div style="color: var(--danger-color); font-size: 24px; font-weight: 700;">'.$absent.'</div>
            <div style="color: var(--text-muted); font-size: 0.85rem; font-weight: 500; text-transform: uppercase;">Days Absent</div>
            <div class="progress" style="height: 6px; margin-top: 10px; margin-bottom: 0;">
                <div class="progress-bar progress-bar-danger" role="progressbar" style="width: '.$absent_pct.'%"></div>
            </div>
        </div>
    </div>
</div>
<div class="text-center" style="margin-top: 15px; color: var(--text-muted); font-size: 0.85rem;">
    * Showing statistics for current calendar month ('.date('F Y').'). Total of '.$total.' recorded days.
</div>
';
?>
