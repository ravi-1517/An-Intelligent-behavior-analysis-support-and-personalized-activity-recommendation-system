<?php session_start();
include_once 'database.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Admin', 'Teacher'])) {
    header('Location:./logout.php');
    exit;
}

$isAdmin = ($_SESSION['role'] === 'Admin');
$teacher_id = $_SESSION['uid'] ?? 0;

// Fetch teacher's assigned class if not admin
$defaultClass = '';
if (!$isAdmin) {
    $t_res = $conn->query("SELECT class_id FROM teacher WHERE tid = '$teacher_id'");
    if ($t_res && $row = $t_res->fetch_assoc()) {
        $defaultClass = $row['class_id'];
    }
}

$selectedClass = isset($_GET['class_id']) ? $_GET['class_id'] : $defaultClass;
if (!$isAdmin) {
    if ($defaultClass) {
        $selectedClass = $defaultClass;
    } else {
        // Teacher has no class assigned
        $selectedClass = '';
        if (!isset($_SESSION['toast'])) {
            $_SESSION['toast'] = ['message' => 'No class assigned to your profile. Please contact Admin.', 'type' => 'warning'];
        }
    }
}

// Fetch all classes for selector
$classes = [];
$c_res = $conn->query("SELECT hno, title FROM classroom ORDER BY title ASC");
while ($row = $c_res->fetch_assoc()) {
    $classes[] = $row;
    if (empty($selectedClass)) $selectedClass = $row['hno'];
}

// Fetch schedule for selected class
$scheduleItems = [];
if (!empty($selectedClass)) {
    $s_res = $conn->query("SELECT * FROM schedule WHERE class = '$selectedClass'");
    while ($row = $s_res->fetch_assoc()) {
        $scheduleItems[] = $row;
    }
}

// School hours: 07:30 to 13:30 (intervals of 30 mins)
$time_slots = [];
$start = new DateTime('07:30');
$end = new DateTime('13:30');
while ($start <= $end) {
    $time_slots[] = $start->format('H:i');
    $start->add(new DateInterval('PT30M'));
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Schedule Management | TechAid</title>
    <link rel="icon" href="../img/favicon2.png">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --slot-height: 60px;
        }
        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 20px;
            flex-wrap: wrap;
        }
        .schedule-controls {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .schedule-grid-container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            overflow: hidden;
            border: 1px solid #edf2f7;
            position: relative;
        }
        .schedule-grid {
            display: grid;
            grid-template-columns: 80px repeat(5, 1fr);
            min-width: 800px;
        }
        .grid-header {
            background: #f8fafc;
            border-bottom: 2px solid #edf2f7;
            padding: 15px 10px;
            text-align: center;
            font-weight: 600;
            color: #4a5568;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
        }
        .time-column {
            background: #f8fafc;
            border-right: 1px solid #edf2f7;
            text-align: center;
            font-size: 0.8rem;
            color: #718096;
            font-weight: 500;
            padding-top: 10px;
        }
        .grid-cell {
            border-right: 1px solid #edf2f7;
            border-bottom: 1px solid #f1f5f9;
            height: var(--slot-height);
            position: relative;
        }
        .grid-cell:nth-child(5n) {
            border-right: none;
        }
        .schedule-item {
            position: absolute;
            left: 4px;
            right: 4px;
            background: #ebf8ff;
            border-left: 4px solid #3182ce;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 0.75rem;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            z-index: 10;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .schedule-item:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            z-index: 20;
        }
        .item-title {
            font-weight: 700;
            color: #2c5282;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .item-teacher {
            color: #4a5568;
            font-size: 0.7rem;
            font-weight: 500;
        }
        .item-time {
            position: absolute;
            bottom: 4px;
            right: 8px;
            font-size: 0.65rem;
            color: #718096;
        }
        
        /* Subject specific colors based on hash */
        .color-0 { background: #E6FFFA; border-left-color: #319795; } /* Teal */
        .color-1 { background: #EBF8FF; border-left-color: #3182CE; } /* Blue */
        .color-2 { background: #FAF5FF; border-left-color: #805AD5; } /* Purple */
        .color-3 { background: #FFF5F7; border-left-color: #D53F8C; } /* Pink */
        .color-4 { background: #FFFFF0; border-left-color: #D69E2E; } /* Yellow */
        .color-5 { background: #F0FFF4; border-left-color: #38A169; } /* Green */
        .color-6 { background: #FFFAF0; border-left-color: #DD6B20; } /* Orange */

        @media (max-width: 900px) {
            .schedule-grid-container { overflow-x: auto; }
        }
    </style>
</head>
<body class="app-body">
<div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
        <div class="schedule-header">
            <div class="schedule-controls">
                <label style="font-weight:600; color:#4a5568;">Classroom:</label>
                <select class="modern-input" id="classSelector" onchange="window.location.href='schedule.php?class_id='+this.value" style="width:200px;" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['hno']; ?>" <?php echo ($selectedClass == $class['hno']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($isAdmin): ?>
                <button class="btn-modern" onclick="openAddModal()">
                    <i class="fa fa-plus"></i> Add Session
                </button>
            <?php endif; ?>
        </div>

        <div class="schedule-grid-container">
            <div class="schedule-grid">
                <!-- Header row -->
                <div class="grid-header">Time</div>
                <?php foreach ($days as $day): ?>
                    <div class="grid-header"><?php echo $day; ?></div>
                <?php endforeach; ?>

                <!-- Time rows -->
                <?php foreach ($time_slots as $time): ?>
                    <?php if ($time == '13:30') continue; // Last slot starts at 13:00 ?>
                    <div class="time-column"><?php echo $time; ?></div>
                    <?php foreach ($days as $day): ?>
                        <div class="grid-cell" data-time="<?php echo $time; ?>" data-day="<?php echo $day; ?>">
                            <?php 
                            foreach ($scheduleItems as $item) {
                                if ($item['day'] == $day) {
                                    $itemStart = strtotime($item['stime']);
                                    $slotTime = strtotime($time);
                                    
                                    // Match if item starts within this 30-min slot
                                    if ($itemStart >= $slotTime && $itemStart < ($slotTime + 1800)) {
                                        // Calculate height and position from the actual start time
                                        $startTime = strtotime($item['stime']);
                                        $endTime = strtotime($item['etime']);
                                        $durationMinutes = ($endTime - $startTime) / 60;
                                        $height = ($durationMinutes / 30) * 60 - 8;
                                        
                                        // Vertical offset within the slot if it doesn't start exactly at the hour
                                        $topOffset = (($itemStart - $slotTime) / 60 / 30) * 60;
                                        
                                        $colorIndex = abs(crc32($item['subject'])) % 7;
                                        $displayStart = date('H:i', $startTime);
                                        $displayEnd = date('H:i', $endTime);
                                        
                                        echo "<div class='schedule-item color-$colorIndex' 
                                                   style='height: {$height}px; top: " . ($topOffset + 4) . "px;' 
                                                   onclick='handleItemClick(" . json_encode($item) . ")'>
                                                <div class='item-title'>" . htmlspecialchars($item['subject']) . "</div>
                                                <div class='item-time'>$displayStart - $displayEnd</div>
                                              </div>";
                                    }
                                }
                            }
                            ?>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <?php include_once 'footer.php'; ?>
</div>

<!-- Add/Edit Modal -->
<dialog id="scheduleModal" class="modern-dialog">
    <div class="dialog-header">
        <h3 id="modalTitle">Add Schedule Entry</h3>
        <button type="button" class="btn-icon-only" onclick="closeModal()"><i class="fa fa-times"></i></button>
    </div>
    <form id="scheduleForm">
        <input type="hidden" name="id" id="entryId">
        <input type="hidden" name="classroom" value="<?php echo htmlspecialchars($selectedClass); ?>">
        
        <div class="dialog-body">
            <div class="form-group-modern">
                <label>Activity / Subject</label>
                <input type="text" class="modern-input" name="subject" required id="formSubject" placeholder="Enter activity name...">
            </div>
            <div class="form-group-modern">
                <label>Day</label>
                <select class="modern-input" name="day" required id="formDay">
                    <?php foreach ($days as $day): ?>
                        <option value="<?php echo $day; ?>"><?php echo $day; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group-modern">
                    <label>Start Time</label>
                    <input type="time" name="stime" class="modern-input" required id="formStime">
                </div>
                <div class="form-group-modern">
                    <label>End Time</label>
                    <input type="time" name="etime" class="modern-input" required id="formEtime">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <?php if ($isAdmin): ?>
                <button type="button" id="deleteBtn" class="btn-modern" style="background:#ef4444; border-color:#ef4444; display:none;" onclick="deleteEntry()">Delete</button>
                <div style="flex-grow:1;"></div>
                <button type="button" class="btn-outline-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-modern" id="saveBtn">Save Entry</button>
            <?php else: ?>
                <button type="button" class="btn-modern" onclick="closeModal()">Close</button>
            <?php endif; ?>
        </div>
    </form>
</dialog>

<script>
    const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
    const modal = document.getElementById('scheduleModal');
    const form = document.getElementById('scheduleForm');

    function openAddModal() {
        if (!isAdmin) return;
        form.reset();
        document.getElementById('entryId').value = '';
        document.getElementById('modalTitle').textContent = 'Add Schedule Entry';
        document.getElementById('deleteBtn').style.display = 'none';
        modal.showModal();
    }

    function handleItemClick(item) {
        document.getElementById('entryId').value = item.id;
        document.getElementById('formSubject').value = item.subject;
        document.getElementById('formDay').value = item.day;
        document.getElementById('formStime').value = item.stime.substring(0, 5);
        document.getElementById('formEtime').value = item.etime.substring(0, 5);
        
        document.getElementById('modalTitle').textContent = isAdmin ? 'Edit Schedule Entry' : 'Session Details';
        document.getElementById('deleteBtn').style.display = isAdmin ? 'block' : 'none';
        
        if (!isAdmin) {
            // Disable inputs for teachers
            Array.from(form.elements).forEach(el => el.disabled = true);
        }
        
        modal.showModal();
    }

    function closeModal() {
        if (!isAdmin) {
            Array.from(form.elements).forEach(el => el.disabled = false);
        }
        modal.close();
    }

    if (isAdmin) {
        form.onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            const res = await fetch('save_schedule.php', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                location.reload();
            } else {
                Toast.show(data.message || 'Failed to save schedule.', 'error');
            }
        };

        async function deleteEntry() {
            const id = document.getElementById('entryId').value;
            const subject = document.getElementById('formSubject').value;
            
            Confirm.show('Delete Session', 'Are you sure you want to delete "' + subject + '"?', async () => {
                const formData = new FormData();
                formData.append('id', id);
                
                const res = await fetch('delete_schedule.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    location.reload();
                } else {
                    Toast.show(data.message || 'Failed to delete entry.', 'error');
                }
            }, { confirmText: 'Yes, Delete', icon: 'trash' });
        }
    }

    var r = document.getElementById("schedule"); 
    if (r) r.classList.add("active"); 
</script>
</body>
</html>