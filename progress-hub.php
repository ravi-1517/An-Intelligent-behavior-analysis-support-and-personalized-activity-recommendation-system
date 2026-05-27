<?php
session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    header('Location:./logout.php');
    exit;
}

$isAdmin = $_SESSION['role'] === 'Admin';
$teacher_email = $_SESSION['email'] ?? '';

// 1. Get Teacher's assigned class if not admin
$assigned_class = null;
if (!$isAdmin) {
    $t_res = $conn->query("SELECT class_id FROM teacher WHERE email = '$teacher_email'");
    if ($t_res && $row = $t_res->fetch_assoc()) {
        $assigned_class = $row['class_id'];
    }
}

// 2. Determine selected week (Default to current)
$target_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week', strtotime($target_date)));
$week_end = date('Y-m-d', strtotime('sunday this week', strtotime($target_date)));
$week_label = "Week of " . date('M d', strtotime($week_start)) . " - " . date('M d', strtotime($week_end));

// 3. Handle Class Selection
$selectedClassId = isset($_GET['class']) ? (int)$_GET['class'] : $assigned_class;

    // 4. Auto-generate/Ensure weekly log exists for the selected class (ONLY for current or past weeks)
    $current_log_id = null;
    $is_future_week = (strtotime($week_start) > strtotime('monday this week'));

    if ($selectedClassId && !$is_future_week) {
        // Check if a log exists for this class and this week
        // We'll use the record for Monday of the week as the identifier in the 'exam' table
        $check_sql = "SELECT id FROM exam WHERE classroom = '$selectedClassId' AND `date` = '$week_start'";
    $check_res = $conn->query($check_sql);
    
    if ($check_res && $check_res->num_rows > 0) {
        $current_log_id = $check_res->fetch_assoc()['id'];
    } else {
        // Create new log record
        // Find teacher for this class to associate
        $teacher_id = 0;
        $find_t = $conn->query("SELECT tid FROM teacher WHERE class_id = '$selectedClassId' LIMIT 1");
        if ($find_t && $tr = $find_t->fetch_assoc()) {
            $teacher_id = $tr['tid'];
        }
        
        $insert_sql = "INSERT INTO exam (teacher, classroom, `date`, stime, etime) VALUES ($teacher_id, '$selectedClassId', '$week_start', '07:30', '13:30')";
        if ($conn->query($insert_sql)) {
            $current_log_id = $conn->insert_id;
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Progress Hub | TechAid</title>
    <link rel="icon" href="../img/favicon2.png">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .hub-layout {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 24px;
            align-items: start;
        }
        .student-item {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .student-item:hover { background: var(--bg-hover); }
        .student-item.active { 
            background: #1e293b; /* Solid dark background for clarity */
            border-left: 4px solid var(--primary-color);
            color: white;
        }
        .student-item.active .metric-label, 
        .student-item.active .avatar-initials,
        .student-item.active div[style*="font-size:11px"] {
            color: #cbd5e1 !important;
        }
        .student-item.active div[style*="font-size:14px"] {
            color: white !important;
        }
        
        .student-item.completed { border-left: 4px solid #10b981; }
        .student-item.pending { border-left: 4px solid #f59e0b; }
        
        .status-text {
            font-size: 11px;
            margin-top: 2px;
        }
        
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1px;
            background: var(--border-color);
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            overflow: hidden;
        }
        .metric-row {
            background: var(--bg-surface);
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .metric-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
            flex: 1;
            padding-right: 15px;
        }
        
        .score-btns {
            display: flex;
            gap: 4px;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 30px;
        }
        .score-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background: transparent;
            font-size: 13px;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .score-btn:hover { background: #e2e8f0; }
        .score-btn.active {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 2px 4px rgba(59, 130, 246, 0.3);
        }
        
        /* Level Colors when active */
        .score-btn.active[data-val="1"] { background: #10b981; }
        .score-btn.active[data-val="2"] { background: #34d399; }
        .score-btn.active[data-val="3"] { background: #f59e0b; }
        .score-btn.active[data-val="4"] { background: #f97316; }
        .score-btn.active[data-val="5"] { background: #ef4444; }

        .progress-stat {
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 4px;
        }
        .progress-bar-tiny {
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 5px;
        }
        .progress-fill {
            height: 100%;
            background: var(--primary-color);
            width: 0%;
            transition: width 0.3s;
        }
    </style>
</head>
<body class="app-body">
<div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
        <header class="page-header" style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--text-secondary); margin: 0; font-weight: 500; font-size: 14px;"><?php echo $week_label; ?></p>
            </div>
            
            <div style="display: flex; gap: 12px; align-items: center;">
                <?php if ($isAdmin): ?>
                    <select onchange="location.href='progress-hub.php?date=<?php echo $target_date; ?>&class='+this.value" class="modern-input" style="width: 200px;">
                        <option value="">Select Class</option>
                        <?php
                        $classes = $conn->query("SELECT hno, title FROM classroom ORDER BY title ASC");
                        while($c = $classes->fetch_assoc()) {
                            $sel = ($selectedClassId == $c['hno']) ? 'selected' : '';
                            echo "<option value='".$c['hno']."' $sel>Class ".$c['title']."</option>";
                        }
                        ?>
                    </select>
                <?php endif; ?>
                
                <div class="btn-group-modern" style="display: flex; background: var(--bg-surface); border-radius: var(--border-radius-sm); border: 1px solid var(--border-color); overflow: hidden;">
                    <a href="progress-hub.php?class=<?php echo $selectedClassId; ?>&date=<?php echo date('Y-m-d', strtotime('-1 week', strtotime($week_start))); ?>" class="btn-icon-only" style="border:none; border-right: 1px solid var(--border-color);"><i class="fa fa-chevron-left"></i></a>
                    <button class="btn-outline-secondary" style="border:none; background:transparent; font-size: 13px; font-weight: 600; padding: 0 15px;"><?php echo (date('Y-W', strtotime($week_start)) == date('Y-W')) ? 'Current Week' : 'Past Week'; ?></button>
                    <?php if (!$is_future_week && date('Y-W', strtotime($week_start)) != date('Y-W')): ?>
                        <a href="progress-hub.php?class=<?php echo $selectedClassId; ?>&date=<?php echo date('Y-m-d', strtotime('+1 week', strtotime($week_start))); ?>" class="btn-icon-only" style="border:none; border-left: 1px solid var(--border-color);"><i class="fa fa-chevron-right"></i></a>
                    <?php else: ?>
                        <span class="btn-icon-only" style="border:none; border-left: 1px solid var(--border-color); opacity: 0.3; cursor: not-allowed;"><i class="fa fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <?php if (date('N', strtotime($target_date)) >= 5): ?>
        <div class="warning-banner">
            <i class="fa fa-exclamation-triangle" style="font-size: 18px;"></i>
            <span><strong>Weekly Reminder:</strong> Please ensure all behavioral metrics are recorded for your students by the end of today (Friday).</span>
        </div>
        <?php endif; ?>

        <?php if ($is_future_week): ?>
            <div class="card">
                <div class="card-body" style="text-align: center; padding: 80px 40px;">
                    <i class="fa fa-calendar-times-o" style="font-size: 48px; color: var(--warning-color); margin-bottom: 20px; display: block;"></i>
                    <h3 style="font-weight: 700; color: var(--text-primary);">Future Week Selected</h3>
                    <p style="color: var(--text-secondary); max-width: 400px; margin: 10px auto;">You cannot record progress for future weeks. Please select the current week or a past week to continue.</p>
                    <a href="progress-hub.php?class=<?php echo $selectedClassId; ?>&date=<?php echo date('Y-m-d'); ?>" class="btn-primary" style="display: inline-block; margin-top: 20px; text-decoration: none; padding: 10px 20px; border-radius: 6px;">Go to Current Week</a>
                </div>
            </div>
        <?php elseif (!$selectedClassId): ?>
            <div class="card">
                <div class="card-body" style="text-align: center; padding: 80px 40px;">
                    <i class="fa fa-folder-open-o" style="font-size: 48px; color: #E2E8F0; margin-bottom: 20px; display: block;"></i>
                    <h3 style="font-weight: 700; color: var(--text-primary);">No Class Selected</h3>
                    <p style="color: var(--text-secondary); max-width: 400px; margin: 10px auto;">Please select a classroom to view and record student development progress.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="hub-layout">
                <!-- Students Sidebar -->
                <div class="card" style="margin: 0;">
                    <div class="card-header"><h3 class="card-title">Students</h3></div>
                    <div class="card-body" style="padding: 0; max-height: 700px; overflow-y: auto;">
                        <?php
                        $students = $conn->query("SELECT sid, fname, lname FROM student WHERE classroom = '$selectedClassId' ORDER BY fname ASC");
                        if ($students->num_rows > 0) {
                            while($s = $students->fetch_assoc()) {
                                // Check if completed for this log (must have score > 0)
                                $check_comp = $conn->query("SELECT COUNT(*) as cnt FROM examresult WHERE exam_id = '$current_log_id' AND student_id = '".$s['sid']."' AND score > 0");
                                $is_comp = ($check_comp->fetch_assoc()['cnt'] >= 40);
                                $status_class = $is_comp ? 'completed' : 'pending';
                                
                                echo "<div class='student-item $status_class' data-sid='".$s['sid']."' data-name='".htmlspecialchars($s['fname']." ".$s['lname'])."'>
                                        <div class='avatar-initials' style='width:32px; height:32px; font-size:11px;'>".strtoupper(substr($s['fname'],0,1).substr($s['lname'],0,1))."</div>
                                        <div style='flex:1;'>
                                            <div style='font-size:14px; font-weight:600;'>".htmlspecialchars($s['fname']." ".$s['lname'])."</div>
                                            <div class='status-text' style='color:var(--text-secondary);'>".($is_comp ? 'Evaluation Complete' : 'Needs Assessment')."</div>
                                        </div>
                                        <i class='fa ".($is_comp ? 'fa-check-circle text-success' : 'fa-circle-o text-warning')."'></i>
                                      </div>";
                            }
                        } else {
                            echo "<div style='padding:40px; text-align:center; color:var(--text-secondary); font-size:13px;'>No students in this class.</div>";
                        }
                        ?>
                    </div>
                </div>

                <!-- Scoring Hub -->
                <div id="scoring-area">
                    <div id="placeholder" class="card" style="margin: 0;">
                        <div class="card-body" style="text-align: center; padding: 120px 40px;">
                            <i class="fa fa-user-circle-o" style="font-size: 64px; color: #F1F5F9; margin-bottom: 24px; display: block;"></i>
                            <h3 style="font-weight: 700; color: var(--text-primary);">Select a Student</h3>
                            <p style="color: var(--text-secondary);">Click on a student from the list to record their weekly behavioral progress.</p>
                        </div>
                    </div>

                    <div id="scoring-card" class="card" style="margin: 0; display: none; border: 1px solid var(--primary-color); border-top-width: 4px;">
                        <div class="card-header" style="background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 15px 20px;">
                            <div>
                                <h3 class="card-title" style="margin:0;">Assessing: <span id="active-student-name" style="color: var(--primary-color);">...</span></h3>
                                <div id="assessment-progress" class="progress-stat">0 of 40 metrics recorded</div>
                                <div class="progress-bar-tiny"><div id="progress-fill" class="progress-fill"></div></div>
                            </div>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <div id="save-status" style="font-size: 11px; color: var(--success-color); font-weight: 600;"></div>
                                <button type="button" id="btnClone" class="btn-modern" style="padding: 6px 12px; font-size: 12px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569;">
                                    <i class="fa fa-copy"></i> Clone from Previous
                                </button>
                            </div>
                        </div>
                        <div class="card-body" style="padding:0;">
                            <div style="padding: 12px 20px; background: #fff; border-bottom: 1px solid var(--border-color); font-size: 12px; color: var(--text-secondary); display: flex; justify-content: space-between;">
                                <p class="text-muted" style="font-size: 13px; margin: 0;">
                                    <i class="fa fa-info-circle"></i> 
                                    <span style="font-weight: 500;">Scale: 1 (Independent) to 5 (High Need)</span>
                                </p>
                                <strong>Log ID: #<?php echo $current_log_id; ?></strong>
                            </div>
                            
                            <form id="metricsForm">
                                <input type="hidden" name="exam_id" value="<?php echo $current_log_id; ?>">
                                <input type="hidden" name="student_id" id="active-student-id">
                                
                                <div class="metrics-grid">
                                    <?php
                                    $metrics = $conn->query("SELECT * FROM subjects ORDER BY id ASC");
                                    while($m = $metrics->fetch_assoc()) {
                                        echo "<div class='metric-row' id='row-".$m['id']."'>
                                                <div class='metric-label'>".htmlspecialchars($m['title'])."</div>
                                                <div class='score-btns' data-mid='".$m['id']."'>
                                                    <button type='button' class='score-btn' data-val='1'>1</button>
                                                    <button type='button' class='score-btn' data-val='2'>2</button>
                                                    <button type='button' class='score-btn' data-val='3'>3</button>
                                                    <button type='button' class='score-btn' data-val='4'>4</button>
                                                    <button type='button' class='score-btn' data-val='5'>5</button>
                                                </div>
                                                <input type='hidden' name='score[".$m['id']."]' id='input-".$m['id']."' class='score-value'>
                                              </div>";
                                    }
                                    ?>
                                </div>
                                
                                <div style="padding: 24px; background: #F8FAFC; border-top: 1px solid var(--border-color);">
                                    <div style="color: var(--text-secondary); font-size: 13px; text-align: center;"><i class="fa fa-info-circle"></i> Changes are saved automatically as you type.</div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<script src="bower_components/jquery/dist/jquery.min.js"></script>
<script>
    $(document).ready(function() {
        var logId = <?php echo $current_log_id ?? 0; ?>;
        
        function updateProgress() {
            var total = $('.score-value').length;
            var filled = $('.score-value').filter(function() { return $(this).val() !== ""; }).length;
            var pct = (filled / total) * 100;
            $('#assessment-progress').text(filled + ' of ' + total + ' metrics recorded');
            $('#progress-fill').css('width', pct + '%');
            
            // Update sidebar item status
            var activeSid = $('#active-student-id').val();
            var item = $('.student-item[data-sid="'+activeSid+'"]');
            if (filled >= 40) {
                item.removeClass('pending').addClass('completed');
                item.find('i').removeClass('fa-circle-o text-warning').addClass('fa-check-circle text-success');
                item.find('.status-text').text('Evaluation Complete');
            }
        }

        $('.student-item').click(function() {
            var sid = $(this).data('sid');
            var name = $(this).data('name');
            
            $('.student-item').removeClass('active');
            $(this).addClass('active');
            
            $('#active-student-name').text(name);
            $('#active-student-id').val(sid);
            
            // Reset UI
            $('.score-btn').removeClass('active');
            $('.score-value').val('');
            $('#placeholder').hide();
            $('#scoring-card').fadeIn();
            
            // Fetch existing scores
            $.get('fetch_student_scores.php', { exam_id: logId, student_id: sid }, function(data) {
                var scores = JSON.parse(data);
                $.each(scores, function(mid, score) {
                    $('#input-'+mid).val(score);
                    $('.score-btns[data-mid="'+mid+'"] .score-btn[data-val="'+score+'"]').addClass('active');
                });
                updateProgress();
            });
        });
        
        // Handle Score Click
        $(document).on('click', '.score-btn', function() {
            var btn = $(this);
            var container = btn.parent();
            var mid = container.data('mid');
            var val = btn.data('val');
            
            // Visual feedback
            container.find('.score-btn').removeClass('active');
            btn.addClass('active');
            
            // Update hidden input
            $('#input-'+mid).val(val);
            
            saveScore(mid, val);
            updateProgress();
        });

        function saveScore(mid, val) {
            var sid = $('#active-student-id').val();
            if(!sid || !val) return;
            
            $('#save-status').html('<i class="fa fa-spinner fa-spin"></i> Saving...');
            
            // Prepare data for process_results.php (it expects an array of score[mid])
            var data = {
                exam_id: logId,
                student_id: sid,
                score: {}
            };
            data.score[mid] = val;
            
            $.ajax({
                url: 'process_results.php',
                type: 'POST',
                data: data,
                success: function(res) {
                    $('#save-status').html('<i class="fa fa-check"></i> Autosaved');
                    setTimeout(() => $('#save-status').empty(), 1500);
                }
            });
        }

        // Clone Function
        $('#btnClone').click(function() {
            var sid = $('#active-student-id').val();
            if(!sid) return;
            
            Confirm.show(
                'Clone Assessment', 
                'This will copy all scores from the most recent previous assessment. Existing scores for this week will be overwritten. Continue?', 
                function() {
                    $('#btnClone').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Cloning...');
                    
                    $.get('fetch_previous_scores.php', { exam_id: logId, student_id: sid }, function(res) {
                        var data = JSON.parse(res);
                        if (data.success) {
                            var batchData = {
                                exam_id: logId,
                                student_id: sid,
                                score: data.scores
                            };
                            
                            $.post('process_results.php', batchData, function(saveRes) {
                                $.each(data.scores, function(mid, score) {
                                    $('#input-'+mid).val(score);
                                    $('.score-btns[data-mid="'+mid+'"] .score-btn').removeClass('active');
                                    $('.score-btns[data-mid="'+mid+'"] .score-btn[data-val="'+score+'"]').addClass('active');
                                });
                                updateProgress();
                                $('#btnClone').prop('disabled', false).html('<i class="fa fa-copy"></i> Clone from Previous');
                                Toast.show('Assessment data cloned successfully.', 'success');
                            });
                        } else {
                            Toast.show(data.message, 'warning');
                            $('#btnClone').prop('disabled', false).html('<i class="fa fa-copy"></i> Clone from Previous');
                        }
                    });
                },
                { confirmText: 'Yes, Clone Data', icon: 'copy' }
            );
        });
        
    });
</script>
</body>
</html>
