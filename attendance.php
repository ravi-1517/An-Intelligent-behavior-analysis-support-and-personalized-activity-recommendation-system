<?php
session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    header('Location:./logout.php');
    exit;
}

$isAdmin = ($_SESSION['role'] === 'Admin');
$teacher_id = $_SESSION['uid'];

// Get assigned class if teacher
$assigned_class = null;
if (!$isAdmin) {
    $t_res = $conn->query("SELECT class_id FROM teacher WHERE tid = '$teacher_id'");
    if ($t_res && $t_res->num_rows > 0) {
        $assigned_class = $t_res->fetch_assoc()['class_id'];
    }
}

// Handle Attendance Submission
$success_msg = "";
if (isset($_POST['submit_attendance'])) {
    $class_id = $isAdmin ? (int)$_POST['class_id'] : $assigned_class;
    $date = $conn->real_escape_string($_POST['attendance_date']);
    
    // 1. Create or find session
    $stmt = $conn->prepare("INSERT INTO attendance_session (class_id, teacher_id, date) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
    $t_id_to_save = $isAdmin ? (int)$_POST['admin_teacher_id'] : $teacher_id;
    $stmt->bind_param("iis", $class_id, $t_id_to_save, $date);
    $stmt->execute();
    $session_id = $stmt->insert_id;
    
    // 2. Clear old records for this session (re-marking)
    $conn->query("DELETE FROM attendance_record WHERE session_id = $session_id");
    
    // 3. Insert new records
    if (isset($_POST['status'])) {
        foreach ($_POST['status'] as $sid => $status) {
            $sid = (int)$sid;
            $status = $conn->real_escape_string($status);
            $conn->query("INSERT INTO attendance_record (session_id, student_id, status) VALUES ($session_id, $sid, '$status')");
        }
    }
    $success_msg = "Attendance for " . $date . " has been saved successfully!";
}

// Get all classes for Admin
$classes = [];
if ($isAdmin) {
    $c_res = $conn->query("SELECT * FROM classroom ORDER BY title");
    while ($r = $c_res->fetch_assoc()) $classes[] = $r;
}

// Get all teachers for Admin
$teachers = [];
if ($isAdmin) {
    $t_res = $conn->query("SELECT * FROM teacher ORDER BY fname");
    while ($r = $t_res->fetch_assoc()) $teachers[] = $r;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Attendance | TechAid</title>
    <link rel="icon" href="../img/favicon2.png">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .tabs-container { margin-bottom: 25px; }
        .tab-btn {
            background: #fff;
            border: 1px solid var(--border-color);
            padding: 10px 20px;
            cursor: pointer;
            font-weight: 500;
            border-radius: 6px;
            margin-right: 10px;
            transition: all 0.2s;
        }
        .tab-btn.active {
            background: var(--primary-color);
            color: #fff;
            border-color: var(--primary-color);
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .attendance-toggle-group {
            display: flex;
            gap: 2px;
            background: #f3f4f6;
            padding: 2px;
            border-radius: 8px;
            width: fit-content;
        }
        .att-toggle {
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #6b7280;
            transition: all 0.2s;
        }
        .att-toggle.active-p { background: #10b981; color: white; }
        .att-toggle.active-a { background: #ef4444; color: white; }
        .att-toggle.active-l { background: #f59e0b; color: white; }
        
        .filters-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 20px;
            background: #f9fafb;
            padding: 15px;
            border-radius: 10px;
        }
        .filter-group { flex: 1; }
        .filter-group label { display: block; font-size: 12px; color: #6b7280; margin-bottom: 5px; font-weight: 600; }
        
        .alert-modern {
            background: #d1fae5;
            color: #065f46;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid #10b981;
        }
    </style>
</head>
<body class="app-body">
    <div class="app-container">
        <?php include_once 'sidebar.php'; ?>
        <?php include_once 'header.php'; ?>

        <main class="app-main">
            <div class="card-header" style="margin-bottom: 25px; align-items: center;">
                <div>
                    <!-- Section title removed as it is redundant with header.php -->
                </div>
                <div class="tabs-container" style="margin: 0;">
                    <button class="tab-btn active" onclick="switchTab('mark')"><i class="fa fa-pencil"></i> Mark Attendance</button>
                    <button class="tab-btn" onclick="switchTab('history')"><i class="fa fa-history"></i> History & Reports</button>
                </div>
            </div>

            <?php if ($success_msg): ?>
                <div class="alert-modern">
                    <i class="fa fa-check-circle"></i>
                    <span><?php echo $success_msg; ?></span>
                </div>
            <?php endif; ?>

            <!-- TAB: MARK ATTENDANCE -->
            <div id="mark-tab" class="tab-content active">
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="filters-row">
                                <div class="filter-group">
                                    <label>Date</label>
                                    <input type="date" name="attendance_date" id="att_date" class="modern-input" value="<?php echo date('Y-m-d'); ?>" onchange="reloadStudentList()">
                                </div>
                                <?php if ($isAdmin): ?>
                                    <div class="filter-group">
                                        <label>Classroom</label>
                                        <select name="class_id" id="att_class" class="modern-input" onchange="reloadStudentList()">
                                            <?php foreach ($classes as $c): ?>
                                                <option value="<?php echo $c['hno']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="filter-group">
                                        <label>Conducting Teacher</label>
                                        <select name="admin_teacher_id" class="modern-input">
                                            <?php foreach ($teachers as $t): ?>
                                                <option value="<?php echo $t['tid']; ?>" <?php echo ($t['tid'] == $teacher_id) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($t['fname'] . ' ' . $t['lname']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php else: ?>
                                    <div class="filter-group">
                                        <label>Classroom</label>
                                        <input type="text" class="modern-input readonly-input" value="Assigned Class" disabled>
                                        <input type="hidden" id="att_class" value="<?php echo $assigned_class; ?>">
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div id="student-list-container">
                                <!-- Loaded via AJAX/JS on load -->
                                <div style="padding: 40px; text-align: center; color: var(--text-secondary);">
                                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                                    <p>Loading students...</p>
                                </div>
                            </div>

                            <div style="margin-top: 25px; display: flex; justify-content: flex-end;">
                                <button type="submit" name="submit_attendance" id="attendance-submit-btn" class="btn-modern" style="padding: 12px 30px;">
                                    <i class="fa fa-save"></i> <span id="btn-text">Save Attendance</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- TAB: HISTORY -->
            <div id="history-tab" class="tab-content">
                <div class="card">
                    <div class="card-body">
                        <div class="filters-row">
                            <div class="filter-group">
                                <label>Start Date</label>
                                <input type="date" id="hist_start" class="modern-input" value="<?php echo date('Y-m-01'); ?>">
                            </div>
                            <div class="filter-group">
                                <label>End Date</label>
                                <input type="date" id="hist_end" class="modern-input" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <?php if ($isAdmin): ?>
                            <div class="filter-group">
                                <label>Classroom</label>
                                <select id="hist_class" class="modern-input">
                                    <option value="">All Classes</option>
                                    <?php foreach ($classes as $c): ?>
                                        <option value="<?php echo $c['hno']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <button type="button" class="btn-modern" style="margin-bottom: 2px;" onclick="loadHistory()">
                                <i class="fa fa-filter"></i> Apply
                            </button>
                        </div>

                        <div id="history-results">
                            <!-- Loaded via AJAX -->
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <?php include_once 'footer.php'; ?>
    </div>

    <!-- Session Detail Modal -->
    <dialog id="sessionModal" class="modern-dialog" style="max-width: 700px;">
        <div class="dialog-header">
            <h3 id="modal-title">Attendance Details</h3>
            <button type="button" class="btn-icon-only" onclick="this.closest('dialog').close()"><i class="fa fa-times"></i></button>
        </div>
        <div class="dialog-body" id="session-modal-body">
            <!-- Content loaded via JS -->
        </div>
    </dialog>

    <script>
    function switchTab(tab) {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        event.currentTarget.classList.add('active');
        document.getElementById(tab + '-tab').classList.add('active');
        
        if (tab === 'history') loadHistory();
    }

    function reloadStudentList() {
        const date = document.getElementById('att_date').value;
        const cid = document.getElementById('att_class').value;
        const container = document.getElementById('student-list-container');
        
        if (!cid) {
            container.innerHTML = '<p style="text-align:center; padding:20px;">No class assigned.</p>';
            return;
        }

        fetch(`get_attendance_list.php?date=${date}&class_id=${cid}`)
            .then(res => res.text())
            .then(html => {
                container.innerHTML = html;
                const existsFlag = document.getElementById('attendance-exists-flag');
                const btnText = document.getElementById('btn-text');
                if (existsFlag && existsFlag.value === '1') {
                    btnText.innerText = 'Update Attendance';
                } else {
                    btnText.innerText = 'Save Attendance';
                }
            });
    }

    function loadHistory() {
        const start = document.getElementById('hist_start').value;
        const end = document.getElementById('hist_end').value;
        const cid = document.getElementById('hist_class') ? document.getElementById('hist_class').value : '<?php echo $assigned_class; ?>';
        
        fetch(`get_attendance_history.php?start=${start}&end=${end}&class_id=${cid}`)
            .then(res => res.text())
            .then(html => document.getElementById('history-results').innerHTML = html);
    }

    function toggleStatus(studentId, status, btn) {
        // Toggle UI
        const row = btn.parentElement;
        row.querySelectorAll('.att-toggle').forEach(b => {
            b.classList.remove('active-p', 'active-a', 'active-l');
        });
        
        if (status === 'Present') btn.classList.add('active-p');
        else if (status === 'Absent') btn.classList.add('active-a');
        else if (status === 'Late') btn.classList.add('active-l');
        
        // Update hidden input
        document.getElementById('input-status-' + studentId).value = status;
    }

    function viewSession(sessionId) {
        fetch(`get_attendance_session_detail.php?id=${sessionId}`)
            .then(res => res.text())
            .then(html => {
                document.getElementById('session-modal-body').innerHTML = html;
                document.getElementById('sessionModal').showModal();
            });
    }

    // Initialize
    window.onload = reloadStudentList;
    </script>
</body>
</html>