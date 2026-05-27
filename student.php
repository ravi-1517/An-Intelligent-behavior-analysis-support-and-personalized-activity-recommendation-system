<?php session_start();
include_once 'database.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  header('Location:./logout.php');
}
$isAdmin = $_SESSION['role'] === 'Admin';

// --- DB Migrations ---
$conn->query("ALTER TABLE student ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) DEFAULT NULL");
$conn->query("ALTER TABLE student ADD COLUMN IF NOT EXISTS teacher_comment TEXT DEFAULT NULL");
$conn->query("CREATE TABLE IF NOT EXISTS student_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    teacher_email VARCHAR(255),
    comment TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (student_id)
)");

// Handle delete
if (isset($_GET['delete'])) {
  if (!$isAdmin) {
    $_SESSION['toast'] = ['message' => 'Access denied.', 'type' => 'error'];
    header('Location: student.php');
    exit;
  }
  $del_sid = $conn->real_escape_string($_GET['delete']);
  if ($conn->query("DELETE FROM student WHERE sid='$del_sid'")) {
    $_SESSION['toast'] = ['message' => 'Student deleted successfully!', 'type' => 'success'];
  }
  header('Location: student.php');
  exit;
}

$sid = $fname = $lname = $classroom = $dob = $gender = $address = $parent = "";
$openModal = false;

// Handle ?update= for pre-filling edit modal
if (isset($_GET['update'])) {
  $update_id = $conn->real_escape_string($_GET['update']);
  $res = $conn->query("SELECT * FROM student WHERE sid='$update_id'");
  if ($res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
      $sid      = $row['sid'];
      $fname    = $row['fname'];
      $lname    = $row['lname'];
      $classroom= $row['classroom'];
      $dob      = date_format(new DateTime($row['bday']), 'Y-m-d');
      $gender   = $row['gender'];
      $address  = $row['address'];
      $parent   = $row['parent'];
    }
    $openModal = true;
  }
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

// Handle form submission (add or update)
  if (isset($_POST['submit'])) {
  if (!$isAdmin) {
    $_SESSION['toast'] = ['message' => 'Access denied. Only administrators can add or edit students.', 'type' => 'error'];
    header('Location: student.php');
    exit;
  }
  $fn = $conn->real_escape_string($_POST['fname']);
  $ln = $conn->real_escape_string($_POST['lname']);
  $db = $conn->real_escape_string($_POST['dob']);
  $ad = $conn->real_escape_string($_POST['address']);
  $pt = $conn->real_escape_string($_POST['parent']);
  $gn = $conn->real_escape_string($_POST['gender']);
  $cl = $conn->real_escape_string($_POST['classroom']);

  $pic_sql_part = "";
  if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
    if ($isAdmin) {
      $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
      $newname = "stu_" . time() . "." . $ext;
      if (!is_dir("uploads/students")) {
        mkdir("uploads/students", 0777, true);
      }
      move_uploaded_file($_FILES['profile_pic']['tmp_name'], "uploads/students/" . $newname);
      $pic_sql_part = ", profile_pic='$newname'";
    }
  }

  if (isset($_POST['sid']) && $_POST['sid'] != '') {
    $update_sid = $conn->real_escape_string($_POST['sid']);
    $sql = "UPDATE student SET fname='$fn', lname='$ln', bday='$db', gender='$gn', address='$ad', classroom='$cl', parent='$pt' $pic_sql_part WHERE sid='$update_sid'";
  } else {
    $sql = "INSERT INTO student (fname, lname, bday, address, parent, gender, classroom) VALUES ('$fn','$ln','$db','$ad','$pt','$gn','$cl')";
    if ($pic_sql_part) {
      if ($conn->query($sql) === TRUE) {
        $last_id = $conn->insert_id;
        $just_name = substr($pic_sql_part, 15, -1); // Extract 'newname'
        $conn->query("UPDATE student SET profile_pic='$just_name' WHERE sid=$last_id");
        $_SESSION['toast'] = ['message' => 'Success!', 'type' => 'success'];
        header('Location: student.php');
        exit;
      }
    }
  }

  if ($conn->query($sql) === TRUE) {
    $_SESSION['toast'] = ['message' => 'Success!', 'type' => 'success'];
    header('Location: student.php');
    exit;
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Student Management</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  
  <!-- Modern Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Custom Modern Design System -->
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
  <style>
    .search-bar-row { margin-bottom: 15px; }

    /* Clickable row */
    .student-row { cursor: pointer; transition: background 0.15s; }
    .student-row:hover { background-color: #eaf4fb !important; }


    /* Profile modal */
    #studentProfileModal .modal-dialog { width: 90%; max-width: 1100px; }
    #studentProfileModal .modal-body   { padding: 20px; }

    .profile-pic-wrap {
      width: 100px; height: 100px; border-radius: 50%;
      overflow: hidden; border: 3px solid #ddd;
      display: flex; align-items: center; justify-content: center;
      background: #f0f0f0; margin: 0 auto 10px;
    }
    .profile-pic-wrap img { width: 100%; height: 100%; object-fit: cover; }
    .profile-pic-wrap i   { font-size: 48px; color: #bbb; }

    .student-details-card { background:#f9f9f9; border-radius:8px; padding:15px; }
    .student-details-card .detail-row { display:flex; margin-bottom:6px; }
    .student-details-card .detail-label {
      font-weight:600; width:130px; flex-shrink:0; color:#555;
    }

    .comment-list { max-height:280px; overflow-y:auto; margin-bottom:10px; padding-bottom: 60px; }
    .comment-item {
      background:#fff; border:1px solid #e8e8e8; border-radius:6px;
      padding:8px 12px; margin-bottom:6px;
    }
    .comment-item .comment-meta { font-size:11px; color:#999; margin-top:4px; }

    /* Forecast boxes */
    .forecast-box { padding:12px; border-radius:5px; text-align:center; margin-bottom:10px; }
    .bg-improvement { background:#dff0d8; border:1px solid #d6e9c6; color:#3c763d; }
    .bg-decline     { background:#f2dede; border:1px solid #ebccd1; color:#a94442; }
    .bg-stable      { background:#f5f5f5; border:1px solid #ddd;    color:#333; }

    .spinner-sm {
      border:3px solid #f3f3f3; border-top:3px solid #3c8dbc;
      border-radius:50%; width:24px; height:24px;
      animation: spin 1s linear infinite; display:inline-block;
    }
    @keyframes spin { 0%{transform:rotate(0deg)} 100%{transform:rotate(360deg)} }

    .activity-card {
      border-radius:8px; border:1px solid #ddd; background:#fff;
      margin-bottom:16px; box-shadow:0 2px 4px rgba(0,0,0,.08);
    }
    .activity-header { padding:12px 15px; border-bottom:1px solid #eee; background:#fdfdfd; }
    .activity-body   { padding:12px 15px; }
    .label-need {
      background:#f39c12 !important; color:#fff;
      padding:3px 8px; border-radius:4px; font-size:11px;
    }

    /* Tab content scroll */
    #profileTabContent { max-height: 520px; overflow-y: auto; padding-right: 4px; }
  </style>
</head>

<body class="app-body">
<div class="app-container">
  <?php include_once 'sidebar.php'; ?>
  <?php include_once 'header.php'; ?>

  <main class="app-main">

    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Student List</h2>
        <div style="display: flex; gap: 15px; align-items: center;">
          <!-- Search -->
          <form method="GET" action="student.php" style="display: flex; align-items: center; gap: 8px; margin: 0;">
            <input type="text" class="modern-input" name="search" placeholder="Search students..." value="<?php echo htmlspecialchars($search); ?>" style="width: 200px; padding: 8px 12px; height: 38px;">
            <button class="btn-icon-only" type="submit" style="height: 38px; width: 38px;"><i class="fa fa-search"></i></button>
            <?php if ($search): ?>
              <a href="student.php" class="btn-icon-only" style="height: 38px; width: 38px; display: flex; align-items: center; justify-content: center;"><i class="fa fa-times"></i></a>
            <?php endif; ?>
          </form>

          <?php if ($isAdmin): ?>
          <button class="btn-modern" onclick="document.getElementById('studentModal').showModal(); clearStudentForm();" style="white-space: nowrap;">
            <i class="fa fa-plus"></i> Add Student
          </button>
          <?php endif; ?>
        </div>
      </div>

      <div class="table-responsive-modern">
        <table id="studentTable" class="modern-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Class</th>
              <th>Level</th>
              <th style="width:50px;"></th>
            </tr>
          </thead>
          <tbody>
                  <?php
                  $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                  if ($page < 1) $page = 1;
                  $limit = 10;
                  $offset = ($page - 1) * $limit;

                  $whereSql = "";
                  if ($search != '') {
                    $whereSql = "WHERE s.fname LIKE '%$search%' OR s.lname LIKE '%$search%' OR CONCAT(s.fname,' ',s.lname) LIKE '%$search%'";
                  }

                  // Count total for pagination
                  $countSql = "SELECT COUNT(*) as total FROM student s LEFT JOIN classroom c ON s.classroom = c.hno $whereSql";
                  $countRes = $conn->query($countSql);
                  $totalRows = $countRes->fetch_assoc()['total'];
                  $totalPages = ceil($totalRows / $limit);

                  $sql_q = "SELECT s.*, c.hno as class_id, c.title as class_title 
                            FROM student s 
                            LEFT JOIN classroom c ON s.classroom = c.hno 
                            $whereSql 
                            LIMIT $offset, $limit";

                  $result = $conn->query($sql_q);
                  while ($row = $result->fetch_assoc()) {
                    $lvl = $row['level'];
                    $badgeStyle = 'background: #DBEAFE; color: #1E40AF;'; // Default (Medium)
                    
                    if (strpos($lvl, 'High - 3') !== false)            $badgeStyle = 'background: #FEE2E2; color: #991B1B;'; // Red
                    elseif (strpos($lvl, 'High') !== false)             $badgeStyle = 'background: #FEF3C7; color: #92400E;'; // Orange
                    elseif (strpos($lvl, 'Medium - 3') !== false)       $badgeStyle = 'background: #FEF08A; color: #854D0Y;'; // Yellow
                    elseif (strpos($lvl, 'Low') !== false)              $badgeStyle = 'background: #DCFCE7; color: #166534;'; // Green
                    $class_id    = $row['class_id'] ?? $row['classroom'];
                    $class_title = !empty($row['class_title']) ? htmlspecialchars($row['class_title']) : '';
                    $class_cell  = '<span style="font-weight:600;">#' . htmlspecialchars($class_id) . '</span>';
                    if ($class_title) $class_cell .= ' <span style="color:var(--text-secondary); font-size:12px;">— ' . $class_title . '</span>';
                    echo "<tr class='student-row' onclick=\"openStudentProfile({$row['sid']}, event)\">
                      <td>" . $row["sid"] . "</td>
                      <td>" . htmlspecialchars($row["fname"] . " " . $row["lname"]) . "</td>
                      <td>" . $class_cell . "</td>
                      <td><span class='badge-modern' style='$badgeStyle'>" . htmlspecialchars($lvl) . "</span></td>
                      <td>
                        <div class='dropdown-dots'>";
                          if ($isAdmin) {
                            echo "<button class='btn-dots' type='button'>
                              <i class='fa fa-ellipsis-v'></i>
                            </button>
                            <div class='dropdown-menu-custom'>
                               <a href='#' onclick=\"editStudent({$row['sid']}); return false;\"><i class='fa fa-pencil text-warning'></i> Edit</a>
                               <a href='#' onclick=\"deleteStudent({$row['sid']}, '" . htmlspecialchars($row['fname'] . " " . $row['lname'], ENT_QUOTES) . "'); return false;\"><i class='fa fa-trash text-danger'></i> Delete</a>
                            </div>";
                          }
                    echo "</div>
                      </td>
                    </tr>";
                  }
                  ?>
        </table>
      </div>

      <!-- Pagination -->
      <div class="pagination-container">
        <div class="pagination-info">
          <?php 
          $start = $offset + 1;
          $end = min($offset + $limit, $totalRows);
          if ($totalRows > 0) {
            echo "Showing $start-$end of $totalRows students";
          } else {
            echo "No students found";
          }
          ?>
        </div>
        <div class="pagination-nav">
          <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" class="page-link"><i class="fa fa-chevron-left"></i></a>
          <?php else: ?>
            <span class="page-link disabled"><i class="fa fa-chevron-left"></i></span>
          <?php endif; ?>

          <?php
          $range = 2;
          for ($i = 1; $i <= $totalPages; $i++) {
            if ($i == 1 || $i == $totalPages || ($i >= $page - $range && $i <= $page + $range)) {
              $active = ($i == $page) ? 'active' : '';
              echo "<a href='?page=$i" . ($search ? '&search='.urlencode($search) : '') . "' class='page-link $active'>$i</a>";
            } elseif ($i == $page - $range - 1 || $i == $page + $range + 1) {
              echo "<span class='page-link disabled'>...</span>";
            }
          }
          ?>

          <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" class="page-link"><i class="fa fa-chevron-right"></i></a>
          <?php else: ?>
            <span class="page-link disabled"><i class="fa fa-chevron-right"></i></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

  <!-- ============================
       ADD / EDIT STUDENT MODAL
  ============================= -->
  <dialog id="studentModal" class="modern-dialog">
    <div class="dialog-header">
      <h4 class="dialog-title" id="studentModalLabel">
        <?php echo $openModal ? "Update Student" : "Add Student"; ?>
      </h4>
      <button type="button" class="btn-icon-only" onclick="document.getElementById('studentModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
    </div>
    <form role="form" method="POST" enctype="multipart/form-data" onsubmit="return validateStudentForm(this)">
      <div class="dialog-body">
        <div id="validation-errors" style="margin-bottom: 20px;"></div>
        <input type="hidden" name="sid" id="modal_sid" value="<?php echo htmlspecialchars($sid); ?>">

        <div class="form-group-modern">
          <label>Profile Photo</label>
          <input type="file" name="profile_pic" id="modal_pic" accept="image/*">
        </div>
        <div class="form-group-modern">
          <label>First Name</label>
          <input name="fname" id="modal_fname" type="text" required value="<?php echo htmlspecialchars($fname); ?>">
        </div>
        <div class="form-group-modern">
          <label>Last Name</label>
          <input name="lname" id="modal_lname" type="text" required value="<?php echo htmlspecialchars($lname); ?>">
        </div>
        <div class="form-group-modern">
          <label>Date of Birth</label>
          <input name="dob" id="modal_dob" type="date" required value="<?php echo htmlspecialchars($dob); ?>">
        </div>
        <div class="form-group-modern">
          <label>Gender</label>
          <select name="gender" id="modal_gender">
            <option <?php if ($gender == "Male") echo "selected"; ?>>Male</option>
            <option <?php if ($gender == "Female") echo "selected"; ?>>Female</option>
          </select>
        </div>
        <div class="form-group-modern">
          <label>Classroom</label>
          <select name="classroom" id="modal_classroom" required>
            <option value="">Select Class</option>
            <?php
            $sql_cl = "SELECT * FROM classroom";
            $res_cl = $conn->query($sql_cl);
            while ($row_cl = $res_cl->fetch_assoc()) {
              $sel = ($classroom == $row_cl["hno"]) ? "selected" : "";
              echo "<option value='" . $row_cl["hno"] . "' $sel>" . htmlspecialchars($row_cl["title"]) . "</option>";
            }
            ?>
          </select>
        </div>
        <div class="form-group-modern">
          <label>Parent / Guardian</label>
          <select name="parent" id="modal_parent" required>
            <option value="">Select Parent</option>
            <?php
            $sql_p = "SELECT pid, fname, lname FROM parent";
            $res_p = $conn->query($sql_p);
            while ($row_p = $res_p->fetch_assoc()) {
              $sel_p = ($parent == $row_p["pid"]) ? "selected" : "";
              echo "<option value='" . $row_p["pid"] . "' $sel_p>" . $row_p["pid"] . ": " . htmlspecialchars($row_p["fname"] . " " . $row_p["lname"]) . "</option>";
            }
            ?>
          </select>
        </div>
        <div class="form-group-modern">
          <label>Address</label>
          <textarea name="address" id="modal_address" rows="3"><?php echo htmlspecialchars($address); ?></textarea>
        </div>
      </div>
      <div class="dialog-footer">
        <button type="button" class="btn-outline-secondary" onclick="document.getElementById('studentModal').close()">Cancel</button>
        <button type="submit" name="submit" class="btn-modern" id="modal_submit_btn">
          <?php echo $openModal ? "Update Student" : "Add Student"; ?>
        </button>
      </div>
    </form>
  </dialog>

  <!-- ============================
       STUDENT PROFILE MODAL
  ============================= -->
  <!-- ============================
       STUDENT PROFILE MODAL
  ============================= -->
  <dialog id="studentProfileModal" class="modern-dialog" style="max-width: 1000px; width: 95%;">
    <div class="dialog-header">
      <h4 class="dialog-title" id="profileModalTitle">Student Profile</h4>
      <button type="button" class="btn-icon-only" onclick="document.getElementById('studentProfileModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
    </div>
    <div class="dialog-body" style="padding: 30px; overflow-x: hidden;">
      <!-- Spinner while loading -->
      <div id="profileLoading" style="text-align:center; padding:60px;">
        <div class="spinner-sm"></div><p style="color:var(--text-secondary); margin-top:10px;">Loading profile...</p>
      </div>

      <!-- Profile content (hidden until loaded) -->
      <div id="profileContent" style="display:none;">
        <!-- Top section: photo + details + comments -->
        <div class="grid-profile-top">
          <!-- Photo + name -->
          <div class="text-center" style="display:flex; flex-direction:column; align-items:center;">
            <div class="profile-pic-wrap" id="profilePicWrap">
              <i class="fa fa-user"></i>
            </div>
            <strong id="profileName" style="font-size:16px;"></strong>
            <span id="profileLevelBadge" class="badge-modern" style="margin-top:8px;"></span>
          </div>
          <!-- Details -->
          <div>
            <div class="student-details-card">
              <div class="detail-row"><span class="detail-label">Class:</span><span id="pClass"></span></div>
              <div class="detail-row"><span class="detail-label">Date of Birth:</span><span id="pDob"></span></div>
              <div class="detail-row"><span class="detail-label">Gender:</span><span id="pGender"></span></div>
              <div class="detail-row"><span class="detail-label">Parent:</span><span id="pParent"></span></div>
              <div class="detail-row"><span class="detail-label">Address:</span><span id="pAddress"></span></div>
            </div>
          </div>
          <!-- Comments -->
          <div>
            <h5 style="font-weight:700; margin-top:0; margin-bottom: 12px; color: var(--text-primary);"><i class="fa fa-comments-o"></i> Teacher Notes</h5>
            <div class="comment-list" id="commentList" style="max-height: 200px;">
              <p class="text-muted text-center" style="font-size:12px;">No comments yet.</p>
            </div>
            <div style="display:flex; gap: 8px;">
              <textarea id="commentText" class="modern-input" rows="2" placeholder="Add a note..." style="resize:none; padding: 8px; font-size: 13px;"></textarea>
              <button class="btn-modern" onclick="postComment()"><i class="fa fa-send"></i></button>
            </div>
          </div>
        </div>

        <!-- Tabs -->
        <div class="modern-tabs" id="profileTabs">
          <button class="modern-tab active" onclick="switchTab('tabOverview', this)"><i class="fa fa-bar-chart"></i> Overview</button>
          <button class="modern-tab" onclick="switchTab('tabActivities', this); loadActivities();"><i class="fa fa-lightbulb-o"></i> Activities</button>
        </div>

        <div id="profileTabContent">
          <!-- OVERVIEW TAB -->
          <div class="modern-tab-pane active" id="tabOverview">
            <div class="card" style="margin-bottom:20px;">
              <div class="card-header" style="padding: 15px 20px;">
                <h3 class="card-title" style="font-size:14px;"><i class="fa fa-bar-chart"></i> Category Performance (Latest Assessments)</h3>
              </div>
              <div style="padding:20px;">
                <div style="height:200px; position:relative;">
                  <canvas id="summaryBarChart"></canvas>
                </div>
              </div>
            </div>

            <!-- Support Level Timeline -->
            <div class="card" style="margin-bottom:20px;" id="timelineCard">
              <div class="card-header" style="padding: 15px 20px;">
                <h3 class="card-title" style="font-size:14px;"><i class="fa fa-line-chart"></i> Support Level Growth Timeline</h3>
              </div>
              <div style="padding:20px;">
                <div id="timeline-initial-msg" style="text-align:center; padding:30px; color:var(--text-secondary); font-size:13px; display:none;">
                  No historical support level data available yet.
                </div>
                <div style="height:200px; position:relative;" id="timeline-canvas-container">
                  <canvas id="supportTimelineChart"></canvas>
                </div>
              </div>
            </div>

            <div class="grid-chart-row">
              <div class="card" style="margin-bottom:0;">
                <div class="card-header" style="padding: 15px 20px;">
                  <h3 class="card-title" style="font-size:13px;">Select Criterion</h3>
                </div>
                <div style="padding:20px;">
                  <div class="form-group-modern">
                    <label>1. Category</label>
                    <select id="profile-category-select">
                      <option value="">-- Choose Category --</option>
                      <option value="comm">Communication Skills</option>
                      <option value="social">Social Interaction</option>
                      <option value="behavior">Behavior &amp; Emotional</option>
                      <option value="academic">Academic &amp; Cognitive</option>
                      <option value="motor">Motor Skills</option>
                      <option value="daily">Daily Living</option>
                      <option value="sensory">Sensory Sensitivities</option>
                    </select>
                  </div>
                  <div class="form-group-modern" style="margin-bottom:0;">
                    <label>2. Criterion</label>
                    <select id="profile-criterion-select" disabled>
                      <option value="">Select Category First</option>
                    </select>
                  </div>
                  <div class="col-xs-12" style="margin-top: 15px; font-size: 11px; color:#777; border-top: 1px solid #eee; padding-top: 10px;">
                <strong>Score Key:</strong><br>1 = Independent / Mastered<br>5 = High Need / Struggling
              </div>
                </div>
              </div>
              <div>
                <div class="card" style="margin-bottom:15px;">
                  <div class="card-header" style="padding: 15px 20px;">
                    <h3 class="card-title" style="font-size:13px;" id="profile-chart-title">Progress Visualization</h3>
                  </div>
                  <div style="padding:20px;">
                    <div id="profile-initial-msg" style="text-align:center; padding:30px; color:var(--text-secondary); font-size:13px;">
                      Select a category and criterion to view progress.
                    </div>
                    <div id="profile-loading-area" style="display:none; text-align:center; padding:30px;">
                      <div class="spinner-sm"></div><p style="color:var(--text-secondary); margin-top:8px; font-size:12px;">Fetching data...</p>
                    </div>
                    <div id="profile-canvas-container" style="display:none; height:220px; position:relative;">
                      <canvas id="progressChart"></canvas>
                    </div>
                  </div>
                </div>
                <div id="profile-forecast-area" class="card" style="display:none; margin-bottom:0;">
                  <div class="card-header" style="padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;">
                    <h3 class="card-title text-blue" style="font-size:13px; margin: 0; color: var(--primary-color);">Predicted 4-Week Trend</h3>
                    <select id="forecast-algorithm" class="modern-input" style="width: auto; padding: 2px 10px; font-size: 11px; height: 26px;">
                      <option value="lr">Linear Regression</option>
                      <option value="ma">Moving Average</option>
                      <option value="lstm">LSTM</option>
                    </select>
                  </div>
                  <div style="padding:20px;">
                    <div id="profile-forecast-summary" style="background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 12px; margin-bottom: 12px; display:none;"></div>
                    <div id="profile-forecast-details" style="display: flex; gap: 10px; justify-content: space-between;"></div>
                  </div>
                </div>
              </div>
            </div>
          </div><!-- /tabOverview -->

          <!-- ACTIVITIES TAB -->
          <div class="modern-tab-pane" id="tabActivities">
            <div id="activitiesContainer">
              <div id="activitiesLoading" style="text-align:center; padding:40px;">
                <div class="spinner-sm"></div>
                <p style="color:var(--text-secondary); margin-top:8px;">Loading activity recommendations...</p>
              </div>
              <div id="activitiesResults"></div>
            </div>
          </div>
        </div><!-- /tab-content -->
      </div><!-- /profileContent -->
    </div>
  </dialog>
  </main>

  <?php include_once 'footer.php'; ?>
</div>

<script src="bower_components/jquery/dist/jquery.min.js"></script>

<script>
<?php if ($openModal): ?>
document.addEventListener('DOMContentLoaded', function() { document.getElementById('studentModal').showModal(); });
<?php endif; ?>

let summaryChart = null;
let progressChartInst = null;
let timelineChartInst = null;
let currentSid = null;
let activitiesLoaded = false;

const LEVEL_MAP = {
  'Low - 1': 1, 'Low - 2': 2, 'Low - 3': 3,
  'Medium - 1': 4, 'Medium - 2': 5, 'Medium - 3': 6,
  'High - 1': 7, 'High - 2': 8, 'High - 3': 9
};
const LEVEL_LABELS = Object.keys(LEVEL_MAP);

function mapLevel(val) {
  for (const [key, num] of Object.entries(LEVEL_MAP)) {
    if (val.indexOf(key) !== -1) return num;
  }
  if (val.indexOf('High') !== -1) return 8;
  if (val.indexOf('Medium') !== -1) return 5;
  if (val.indexOf('Low') !== -1) return 2;
  return 0;
}
function clearStudentForm() {
  document.getElementById('modal_sid').value = '';
  document.getElementById('modal_fname').value = '';
  document.getElementById('modal_lname').value = '';
  document.getElementById('modal_dob').value = '';
  document.getElementById('modal_gender').value = 'Male';
  document.getElementById('modal_classroom').value = '';
  document.getElementById('modal_parent').value = '';
  document.getElementById('studentModalLabel').innerText = 'Add Student';
  document.getElementById('modal_submit_btn').innerText = 'Add Student';
  document.getElementById('validation-errors').innerHTML = '';
}

// ---- Edit Student (from 3-dots menu) ----
function editStudent(sid) {
  window.location.href = 'student.php?update=' + sid;
}

// ---- Delete Student ----
function deleteStudent(sid, name) {
  Confirm.show('Delete Student', 'Are you sure you want to delete "' + name + '"? This action cannot be undone.', () => {
    window.location.href = 'student.php?delete=' + sid;
  }, { confirmText: 'Yes, Delete', icon: 'trash' });
}

// ---- Validation ----
function validateStudentForm(form) {
  const errorContainer = document.getElementById('validation-errors');
  errorContainer.innerHTML = '';
  let errors = [];
  const dobValue = new Date(form.dob.value);
  const today = new Date();
  today.setHours(0,0,0,0);
  if (dobValue > today) errors.push('<strong>Date of Birth Error:</strong> Cannot be in the future.');
  let minAgeDate = new Date();
  minAgeDate.setFullYear(today.getFullYear() - 5);
  if (dobValue > minAgeDate) errors.push('<strong>Age Error:</strong> Student must be at least 5 years old.');
  
  if (errors.length > 0) {
    let errorHtml = `
      <div class="modern-alert modern-alert-danger">
        <div class="modern-alert-title">
          <i class="fa fa-exclamation-circle"></i>
          Please correct the following errors:
        </div>
        <ul class="modern-alert-list">
          ${errors.map(err => `<li>${err}</li>`).join('')}
        </ul>
      </div>`;
    errorContainer.innerHTML = errorHtml;
    errorContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    return false;
  }
  return true;
}

document.addEventListener('DOMContentLoaded', function() {
  const d = document.querySelector('input[name="dob"]');
  if (d) d.setAttribute('max', new Date().toISOString().split('T')[0]);
});

</script>
<script src="dist/js/standard-actions.js"></script>
<script>


// ========================================================
//  STUDENT PROFILE MODAL
// ========================================================
// (Variables declared in the previous script block)

function switchTab(tabId, btnElement) {
  document.querySelectorAll('#profileTabContent .modern-tab-pane').forEach(el => el.classList.remove('active'));
  if (btnElement) {
    btnElement.closest('.modern-tabs').querySelectorAll('.modern-tab').forEach(b => b.classList.remove('active'));
    btnElement.classList.add('active');
  } else {
    document.querySelectorAll('#profileTabs .modern-tab').forEach(b => b.classList.remove('active'));
    document.querySelector('#profileTabs .modern-tab').classList.add('active'); // default to first
  }
  document.getElementById(tabId).classList.add('active');
}

function openStudentProfile(sid, event) {
  if (event && $(event.target).closest('.dropdown-dots').length) return; // ignore dots clicks
  currentSid = sid;
  activitiesLoaded = false;

  // Reset
  $('#profileLoading').show();
  $('#profileContent').hide();
  switchTab('tabOverview', null);
  $('#activitiesResults').html('');
  $('#activitiesLoading').show();
  if (summaryChart) { summaryChart.destroy(); summaryChart = null; }
  if (progressChartInst) { progressChartInst.destroy(); progressChartInst = null; }
  $('#profile-initial-msg').show();
  $('#profile-canvas-container').hide();
  $('#profile-forecast-area').hide();
  $('#profile-category-select').val('');
  $('#profile-criterion-select').val('').prop('disabled', true);

  document.getElementById('studentProfileModal').showModal();

  // Fetch profile data
  $.getJSON('get_student_profile.php?sid=' + sid, function(data) {
    if (!data.success) {
      $('#profileLoading').html('<div class="alert alert-danger">Failed to load student profile.</div>');
      return;
    }
    renderProfile(data);
    $('#profileLoading').hide();
    $('#profileContent').fadeIn(200);
  });
}

function renderProfile(data) {
  const s = data.student;
  $('#profileModalTitle').text('Student Profile — ' + s.fname + ' ' + s.lname);
  document.getElementById('profileName').textContent = s.fname + ' ' + s.lname;

  // Photo
  const picWrap = document.getElementById('profilePicWrap');
  if (s.profile_pic) {
    picWrap.innerHTML = '<img src="uploads/students/' + s.profile_pic + '" alt="Photo">';
  } else {
    picWrap.innerHTML = '<i class="fa fa-user"></i>';
  }

  // Level badge
  const lvlRaw = s.level || '';
  let lvlColor = '#00a65a';
  if (lvlRaw.indexOf('High - 3') !== -1) lvlColor = '#dd4b39';
  else if (lvlRaw.indexOf('High') !== -1) lvlColor = '#f39c12';
  else if (lvlRaw.indexOf('Medium') !== -1) lvlColor = '#3c8dbc';
  else if (lvlRaw.indexOf('Low') !== -1) lvlColor = '#00a65a';
  const badge = document.getElementById('profileLevelBadge');
  badge.textContent = lvlRaw || 'N/A';
  badge.style.backgroundColor = lvlColor;

  // Details
  document.getElementById('pClass').textContent   = s.class_title || s.classroom || '—';
  document.getElementById('pDob').textContent     = s.bday || '—';
  document.getElementById('pGender').textContent  = s.gender || '—';
  document.getElementById('pParent').textContent  = s.parent_name || '—';
  document.getElementById('pAddress').textContent = s.address || '—';

  // Comments
  renderComments(data.comments);

  // Bar chart
  if (data.bar_categories.length > 0) {
    setTimeout(function() {
      const ctx = document.getElementById('summaryBarChart').getContext('2d');
      if (summaryChart) summaryChart.destroy();
      summaryChart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: data.bar_categories,
          datasets: [{
            label: 'Average Score',
            data: data.bar_averages,
            backgroundColor: ['#3c8dbc','#00a65a','#f39c12','#dd4b39','#605ca8','#001f3f','#39cccc'],
            borderWidth: 1
          }]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          scales: { y: { min: 0, max: 5, ticks: { stepSize: 1 } } }
        }
      });
    }, 200);
  }

  // Timeline chart
  if (data.level_history && data.level_history.length > 0) {
    $('#timeline-initial-msg').hide();
    $('#timeline-canvas-container').show();
    setTimeout(function() {
      renderTimelineChart(data.level_history);
    }, 250);
  } else {
    $('#timeline-initial-msg').show();
    $('#timeline-canvas-container').hide();
  }

  // Store top_needs + weekly_plan + support_level for activities tab
  window._profileTopNeeds    = data.top_needs || [];
  window._profileWeeklyPlan  = data.weekly_plan || [];
  window._profileSupportLevel = data.support_level;
}

function renderTimelineChart(history) {
  const ctx = document.getElementById('supportTimelineChart').getContext('2d');
  if (timelineChartInst) timelineChartInst.destroy();
  
  const labels = history.map(h => h.date);
  const dataPoints = history.map(h => mapLevel(h.level));
  
  timelineChartInst = new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Support Level Intensity',
        data: dataPoints,
        borderColor: '#605ca8',
        backgroundColor: 'rgba(96, 92, 168, 0.1)',
        fill: true,
        tension: 0.3,
        pointRadius: 6,
        pointBackgroundColor: dataPoints.map(v => v >= 7 ? '#dd4b39' : (v >= 4 ? '#3c8dbc' : '#00a65a'))
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          min: 0,
          max: 10,
          ticks: {
            stepSize: 1,
            callback: function(value) {
               if (value === 1) return 'Low-1';
               if (value === 3) return 'Low-3';
               if (value === 5) return 'Med-2';
               if (value === 7) return 'High-1';
               if (value === 9) return 'High-3';
               return '';
            }
          }
        }
      },
      plugins: {
        tooltip: {
          callbacks: {
            label: function(context) {
              const val = context.parsed.y;
              const entry = history[context.dataIndex];
              return ' Level: ' + entry.level;
            }
          }
        }
      }
    }
  });
}

function renderComments(comments) {
  const list = document.getElementById('commentList');
  if (!comments || comments.length === 0) {
    list.innerHTML = '<p class="text-muted text-center" style="font-size:12px;">No comments yet.</p>';
    return;
  }
  list.innerHTML = comments.map(c => `
    <div class="comment-item" style="position:relative; padding-right:30px;">
      <div style="font-size:13px; line-height:1.4;">${escapeHtml(c.comment)}</div>
      <div class="comment-meta">${escapeHtml(c.teacher_email)} &middot; ${c.created_at}</div>
      <div class='dropdown-dots' style="position:absolute; top:8px; right:8px;">
        <button class='btn-dots' type='button' style="font-size:14px; padding:0 4px;"><i class='fa fa-ellipsis-v'></i></button>
        <div class='dropdown-menu-custom' style="min-width:100px;">
           <a href='#' onclick=\"deleteComment(${c.id}); return false;\" style="padding:8px 12px; color:var(--error-color);"><i class='fa fa-trash'></i> Delete</a>
        </div>
      </div>
    </div>`).join('');
}

function postComment() {
  const txt = document.getElementById('commentText').value.trim();
  if (!txt || !currentSid) return;
  $.post('save_student_comment.php', { sid: currentSid, comment: txt }, function(res) {
    if (res.success) {
      document.getElementById('commentText').value = '';
      $.getJSON('get_student_comments.php?sid=' + currentSid, function(data) {
        renderComments(data.comments);
      });
      Toast.show('Note added', 'success');
    } else { Toast.show('Failed to save comment.', 'error'); }
  }, 'json');
}

function deleteComment(id) {
  if (!id) {
    Toast.show('Error: Comment ID is missing from local data.', 'error');
    console.error('deleteComment called with missing ID:', id);
    return;
  }
  Confirm.show('Delete Comment', 'Are you sure you want to delete this comment?', () => {
    $.post('delete_student_comment.php', { id: id }, function(res) {
      if (res.success) {
        $.getJSON('get_student_comments.php?sid=' + currentSid, function(data) {
          renderComments(data.comments);
        });
        Toast.show('Comment deleted', 'success');
      } else { 
        Toast.show('Error deleting comment: ' + res.error, 'error');
        console.error('Comment deletion failed:', res);
      }
    }, 'json');
  }, { confirmText: 'Yes, Delete', icon: 'trash' });
}

// ---- Criterion drill-down (same logic as studentreport.php) ----
const MAPPING = {
  "comm":["1","2","3","4","5","6"], "social":["7","8","9","10","11","12"],
  "behavior":["13","14","15","16","17"], "academic":["19","20","21","22","23","24"],
  "motor":["25","26","27","28","29"], "daily":["30","31","32","33","34","35"],
  "sensory":["36","37","38","39","40"]
};
const SUBJECT_TITLES = {
  "1":"Responds to Name","2":"Gestures","3":"Sentences","4":"Initiates Conversation",
  "5":"Understands Instructions","6":"Eye Contact","7":"Shares Toys","8":"Takes Turns",
  "9":"Joins Group Play","10":"Emotions","11":"Personal Space","12":"Imaginative Play",
  "13":"Self-Regulation","14":"Repetitive Behaviors","15":"Aggressive Behaviors",
  "16":"Coping Strategies","17":"Accepts Changes","19":"Completes Tasks",
  "20":"Follows Rules","21":"Numbers/Letters","22":"Learning Materials",
  "23":"Solves Problems","24":"Remembers Sequences","25":"Holds Pencil",
  "26":"Uses Scissors","27":"Walks/Runs/Jumps","28":"Movement Activities",
  "29":"Hand-Eye Coordination","30":"Uses Toilet","31":"Washes Hands","32":"Eats",
  "33":"Packs Bag","34":"Follows Routines","35":"Organizes Items","36":"Reacts to Sounds",
  "37":"Avoids Textures","38":"Distress in Noise","39":"Fidget Tools","40":"Can Stay Focused"
};

$('#profile-category-select').on('change', function() {
  const cat = $(this).val();
  const $crit = $('#profile-criterion-select');
  $crit.empty().append('<option value="">-- Select Criterion --</option>');
  if (cat && MAPPING[cat]) {
    MAPPING[cat].forEach(id => {
      $crit.append('<option value="'+id+'">'+SUBJECT_TITLES[id]+'</option>');
    });
    $crit.prop('disabled', false);
  } else { $crit.prop('disabled', true); }
});

$('#profile-criterion-select').on('change', function() {
  const subId = $(this).val();
  if (!subId || !currentSid) return;
  $('#profile-initial-msg').hide();
  $('#profile-canvas-container').hide();
  $('#profile-forecast-area').hide();
  $('#profile-loading-area').show();

  $.getJSON('studentreport.php?fetch_data=1&sid='+currentSid+'&subject_id='+subId, function(data) {
    $('#profile-loading-area').hide();
    if (data.scores.length < 4) {
      $('#profile-initial-msg').html('<div class="alert alert-warning">Insufficient data — need at least 4 exam results for an accurate prediction.</div>').show();
      return;
    }
    $('#profile-canvas-container').show();
    renderProgressChart(data.weeks, data.scores, $('#profile-criterion-select option:selected').text());
  });
});

let currentChartWeeks = [];
let currentChartScores = [];
let currentChartTitle = '';

function calculateForecastLR(x, y) {
  const n = x.length;
  let sumX=0, sumY=0, sumXY=0, sumX2=0;
  for (let i=0; i<n; i++) { sumX+=x[i]; sumY+=parseFloat(y[i]); sumXY+=x[i]*parseFloat(y[i]); sumX2+=x[i]*x[i]; }
  const m = (n*sumXY - sumX*sumY) / (n*sumX2 - sumX*sumX);
  const b = (sumY - m*sumX) / n;
  const forecast = [];
  const lastWeek = x[n-1];
  for (let i=1; i<=4; i++) {
    let pred = Math.max(1, Math.min(5, m*(lastWeek+i)+b));
    forecast.push({ week: lastWeek+i, score: pred.toFixed(1) });
  }
  return { forecast };
}

function calculateForecastMA(x, y) {
  const n = x.length;
  const points = Math.min(3, n);
  let sum = 0;
  for (let i=n-points; i<n; i++) sum += parseFloat(y[i]);
  const avg = sum / points;
  const forecast = [];
  const lastWeek = x[n-1];
  for (let i=1; i<=4; i++) {
    forecast.push({ week: lastWeek+i, score: avg.toFixed(1) });
  }
  return { forecast };
}

function calculateForecastLSTM(x, y) {
  // A simplified deterministic sequence approximation inspired by LSTM gates
  // Using an EMA approach with momentum to simulate short-term memory
  const n = x.length;
  const forecast = [];
  const lastWeek = x[n-1];
  
  let cellState = parseFloat(y[0]);
  let hiddenState = parseFloat(y[0]);
  const forgetGate = 0.8;
  const inputGate = 0.3;
  
  // "Train" the state through the given sequence
  for (let i = 1; i < n; i++) {
    const val = parseFloat(y[i]);
    // Simulate gate updates
    cellState = (cellState * forgetGate) + (val * inputGate);
    hiddenState = Math.tanh(cellState);
  }
  
  // Forecast using the learned states
  let currentVal = parseFloat(y[n-1]);
  for (let i = 1; i <= 4; i++) {
    // Project next step
    cellState = (cellState * forgetGate) + (currentVal * inputGate);
    hiddenState = Math.tanh(cellState);
    
    // Scale back up to 1-5 range context approximation
    let trend = hiddenState * (currentVal - cellState);
    currentVal = currentVal + trend;
    
    // Bound the prediction between 1 and 5
    currentVal = Math.max(1, Math.min(5, currentVal));
    forecast.push({ week: lastWeek+i, score: currentVal.toFixed(1) });
  }
  
  return { forecast };
}

$('#forecast-algorithm').on('change', function() {
  if (currentChartWeeks.length > 0) {
    renderProgressChart(currentChartWeeks, currentChartScores, currentChartTitle);
  }
});

function renderProgressChart(weeks, scores, title) {
  currentChartWeeks = weeks;
  currentChartScores = scores;
  currentChartTitle = title;

  // --- DATA SUFFICIENCY CHECK ---
  if (!weeks || weeks.length < 4) {
      $('#profile-forecast-summary').html(`
        <div style="display:flex; align-items:center; gap:10px; color:#64748b; background:#f1f5f9; padding:12px; border-radius:8px; border:1px solid #e2e8f0;">
            <i class="fa fa-info-circle"></i>
            <div style="font-size:12px;"><strong>Insufficient Data:</strong> At least 4 weeks of evaluation are required to generate a reliable AI prediction.</div>
        </div>
      `).show();
      $('#profile-forecast-details').hide();
      
      // Still render the basic chart of existing points but no forecast line
      if (progressChartInst) progressChartInst.destroy();
      const ctx = document.getElementById('progressChart').getContext('2d');
      progressChartInst = new Chart(ctx, {
        type: 'line',
        data: {
          labels: weeks,
          datasets: [{ label:'Exam Scores', data:scores, borderColor:'#3c8dbc', fill:false, tension:0.1, pointRadius:5 }]
        },
        options: {
          responsive:true, maintainAspectRatio:false,
          scales: { y:{ min:1, max:5, ticks:{ stepSize:1 } } }
        }
      });
      return;
  }

  const algo = $('#forecast-algorithm').val();
  let forecastData;
  if(algo === 'ma') forecastData = calculateForecastMA(weeks, scores);
  else if(algo === 'lstm') forecastData = calculateForecastLSTM(weeks, scores);
  else forecastData = calculateForecastLR(weeks, scores);
  
  const forecast = forecastData.forecast;

  const lastScore = parseFloat(scores[scores.length-1]);
  
  // --- HOLISTIC AUTISM PREDICTION LOGIC ---
  const initialScore = parseFloat(scores[0]);
  const currentLevel = window._profileSupportLevel || 'Medium - 2';
  const targetWeek = forecast.find(f => parseFloat(f.score) <= 1.5)?.week || null;
  const isImproving = parseFloat(forecast[forecast.length-1].score) < lastScore;
  
  let summaryHtml = '';
  if (isImproving) {
      summaryHtml = `
        <div style="display:flex; align-items:center; gap:10px; color:#166534;">
            <div style="background:#dcfce7; padding:8px; border-radius:50%; width:36px; height:36px; display:flex; align-items:center; justify-content:center;">
                <i class="fa fa-line-chart"></i>
            </div>
            <div>
                <div style="font-weight:700; font-size:13px;">Positive Momentum Detected</div>
                <div style="font-size:11px;">Student is on a consistent improvement path for this skill.</div>
            </div>
        </div>
      `;
      if (targetWeek) {
          summaryHtml += `<div style="margin-top:8px; font-size:12px; border-top:1px solid #f0f0f0; padding-top:8px;">
            <i class="fa fa-trophy" style="color:#f59e0b;"></i> <strong>Mastery Milestone:</strong> 
            Expected to reach independence in <b>Week ${targetWeek}</b> based on current velocity.
          </div>`;
      }
  } else if (parseFloat(forecast[forecast.length-1].score) > lastScore + 0.3) {
      summaryHtml = `
        <div style="display:flex; align-items:center; gap:10px; color:#991b1b;">
            <div style="background:#fee2e2; padding:8px; border-radius:50%; width:36px; height:36px; display:flex; align-items:center; justify-content:center;">
                <i class="fa fa-warning"></i>
            </div>
            <div>
                <div style="font-weight:700; font-size:13px;">Regression Risk Warning</div>
                <div style="font-size:11px;">Scores indicate a potential stall or decline. Review current activities.</div>
            </div>
        </div>
      `;
  } else {
      summaryHtml = `
        <div style="display:flex; align-items:center; gap:10px; color:#1e40af;">
            <div style="background:#dbeafe; padding:8px; border-radius:50%; width:36px; height:36px; display:flex; align-items:center; justify-content:center;">
                <i class="fa fa-minus"></i>
            </div>
            <div>
                <div style="font-weight:700; font-size:13px;">Stable Consolidation</div>
                <div style="font-size:11px;">Student is maintaining current skill levels. Consistent practice is recommended.</div>
            </div>
        </div>
      `;
  }

  $('#profile-forecast-summary').html(summaryHtml).show();

  let html = '';
  forecast.forEach(f => {
    let cls='bg-stable', icon='fa-minus';
    if(parseFloat(f.score) < lastScore){cls='bg-improvement';icon='fa-level-down';}
    else if(parseFloat(f.score) > lastScore){cls='bg-decline';icon='fa-level-up';}
    html += `<div style="flex:1"><div class="forecast-box ${cls}" style="padding:8px 5px;">
      <strong style="font-size:10px">Week ${f.week}</strong><br>
      <span style="font-size:14px;font-weight:bold">${f.score}</span> <i class="fa ${icon}" style="font-size:10px"></i>
    </div></div>`;
  });
  $('#profile-forecast-details').html(html);
  $('#profile-forecast-area').show();

  if (progressChartInst) progressChartInst.destroy();
  const ctx = document.getElementById('progressChart').getContext('2d');
  progressChartInst = new Chart(ctx, {
    type: 'line',
    data: {
      labels: [...weeks, ...forecast.map(f=>f.week)],
      datasets: [
        { label:'Exam Scores', data:scores, borderColor:'#3c8dbc', fill:false, tension:0.1, pointRadius:5 },
        { label:'Forecast (' + (algo==='ma'?'Moving Avg':(algo==='lstm'?'LSTM':'Linear Reg')) + ')', data:[...Array(weeks.length-1).fill(null), scores[scores.length-1], ...forecast.map(f=>parseFloat(f.score))],
          borderColor:'#f39c12', borderDash:[5,5], fill:false, pointStyle:'star', pointRadius:7 }
      ]
    },
    options: {
      responsive:true, maintainAspectRatio:false,
      scales: { y:{ min:1, max:5, ticks:{ stepSize:1 } } }
    }
  });
}

// ---- Activities Tab ----
function loadActivities() {
  if (activitiesLoaded) return;
  
  const weeklyPlan = window._profileWeeklyPlan || [];
  const topNeeds = window._profileTopNeeds || [];
  const supportLevel = window._profileSupportLevel || 'Medium - 2';

  // If we have a stored weekly plan, use it!
  if (weeklyPlan.length > 0) {
    activitiesLoaded = true;
    $('#activitiesLoading').hide();
    
    // Create a toggle for "Full Plan" vs "Top Needs"
    let html = `
      <div style="margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; background:#f4f7f6; padding:10px 15px; border-radius:8px; border:1px solid #e0e0e0;">
        <div>
           <h4 style="margin:0; font-size:15px; color:var(--primary-color); font-weight:700;"><i class="fa fa-calendar-check-o"></i> Weekly Lesson Plan</h4>
           <small style="color:#666;">Balanced curriculum for ${supportLevel} • <a href="#" onclick="manualGeneratePlan(); return false;" style="color:var(--primary-color); text-decoration:none;"><i class="fa fa-refresh"></i> Update</a></small>
        </div>
        <div class="btn-group">
          <button class="btn-modern btn-xs active" id="btnShowTop" onclick="filterActivities('top')">Critical Needs</button>
          <button class="btn-modern btn-xs" id="btnShowFull" onclick="filterActivities('full')">Full Plan (40)</button>
        </div>
      </div>
      <div id="planContainer">
        ${renderActivityBatch(weeklyPlan, true)}
      </div>
    `;
    $('#activitiesResults').html(html);
    return;
  }

  // If no weekly plan exists, show a "Generate Now" button
  $('#activitiesLoading').hide();
  let emptyHtml = `
    <div style="text-align:center; padding:50px 20px; background:#f9f9f9; border-radius:12px; border:2px dashed #ddd;">
      <i class="fa fa-magic" style="font-size:40px; color:#ccc; margin-bottom:15px;"></i>
      <h4 style="margin-bottom:8px; font-weight:bold; color:#555;">No Weekly Plan Generated</h4>
      <p style="color:#777; margin-bottom:20px; font-size:14px;">A full 40-activity curriculum has not been created for this evaluation period yet.</p>
      <button class="btn-modern" onclick="manualGeneratePlan()"><i class="fa fa-bolt"></i> Generate Weekly Plan Now</button>
      <div id="manualGenFeedback" style="margin-top:15px; font-size:12px; color:var(--primary-color); display:none;">
         <div class="spinner-sm" style="width:16px; height:16px; vertical-align:middle; margin-right:5px;"></div> 
         <span>Consulting Gemini for ${supportLevel} activities... (this may take a minute)</span>
      </div>
    </div>
  `;
  $('#activitiesResults').html(emptyHtml);
}

function manualGeneratePlan() {
    $('#manualGenFeedback').show();
    $('.btn-modern').prop('disabled', true);
    
    fetch('./api/generate_weekly_plan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: json_encode_manual({ student_id: currentSid }) // No exam ID = auto-detect latest
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            // Success! Reload the profile data to populate window._profileWeeklyPlan
            activitiesLoaded = false;
            openStudentProfile(currentSid); 
        } else {
            alert('Error generating plan: ' + (data.message || 'Unknown error'));
            $('#manualGenFeedback').hide();
            $('.btn-modern').prop('disabled', false);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Connection error. Please check your internet or API key.');
        $('#manualGenFeedback').hide();
        $('.btn-modern').prop('disabled', false);
    });
}

function json_encode_manual(obj) {
    return JSON.stringify(obj);
}

function renderActivityBatch(plan, onlyTop) {
  const topNeedsCrit = (window._profileTopNeeds || []).map(n => n.criterion.toLowerCase());
  
  return plan.map(act => {
    const isTop = topNeedsCrit.includes(act.subject_title.toLowerCase());
    const displayStyle = (onlyTop && !isTop) ? 'display:none;' : '';
    
    // Map DB fields to renderActivityCard format
    const activity = {
        Activity_Name: act.activity_name,
        Detailed_Instructions: act.instructions,
        Materials_Needed: act.materials,
        Why_Recommended: act.why_recommended,
        Fit_Score: 0.98,
        need: { 
            criterion: act.subject_title, 
            category: act.subject_category,
            score: isTop ? 'High Need' : 'Maintenance'
        }
    };
    
    return `<div class="activity-item-wrap" data-is-top="${isTop}" style="${displayStyle}">
      ${renderActivityCard(activity)}
    </div>`;
  }).join('');
}

function filterActivities(type) {
  $('.modern-tab-pane#tabActivities .btn-group .btn-modern').removeClass('active');
  if (type === 'top') {
    $('#btnShowTop').addClass('active');
    $('.activity-item-wrap').hide();
    $('.activity-item-wrap[data-is-top="true"]').fadeIn(200);
  } else {
    $('#btnShowFull').addClass('active');
    $('.activity-item-wrap').fadeIn(200);
  }
}

function renderActivityCard(activity) {
  const need = activity.need || {};
  const criterion = need.criterion || 'Target Skill';
  const score = (need.score !== undefined) ? need.score : '-';
  const fitScore = activity.Fit_Score ? Number(activity.Fit_Score).toFixed(2) : null;
  const steps = parseInstructions(activity.Detailed_Instructions || '');
  const whyRec = activity.Why_Recommended || '';
  const materials = (Array.isArray(activity.Materials_Needed) ? activity.Materials_Needed.join(', ') : (activity.Materials_Needed||''))
    .split(',').map(m=>m.trim()).filter(Boolean);

  return `<div class="activity-card">
    <div class="activity-header">
      <div class="pull-right text-right">
        <span class="label label-danger" style="font-size:11px; padding: 4px 8px;">Target: ${escapeHtml(String(score))}</span>
      </div>
      <h4 class="text-blue" style="margin:0 0 6px; font-weight:bold; font-size:16px;"><i class="fa fa-mortar-board"></i> ${escapeHtml(activity.Activity_Name)}</h4>
      <span class="label-need" style="background:var(--primary-color) !important;"><i class="fa fa-bullseye"></i> Criterion: ${escapeHtml(criterion)}</span>
    </div>
    <div class="activity-body" style="padding: 15px;">
      <h5 style="font-weight:bold; color:var(--text-primary); margin-bottom:12px; font-size:14px;"><i class="fa fa-list-ol"></i> Action Steps</h5>
      ${steps}
      ${whyRec?`<div class="alert alert-info" style="margin-top:15px; margin-bottom:0; font-size:12.5px; border-left:4px solid #3c8dbc; background:#f0f7ff; color:#31708f; border-top:none; border-right:none; border-bottom:none;"><strong>Teacher Goal:</strong> ${escapeHtml(whyRec)}</div>`:''}
      ${materials.length?`<hr style="margin:15px 0;"><h5 style="font-weight:bold; color:var(--text-primary); font-size:13.5px;"><i class="fa fa-cubes"></i> Required Materials</h5><ul style="font-size:13px; columns: 2; -webkit-columns: 2; -moz-columns: 2;">${materials.map(m=>`<li>${escapeHtml(m)}</li>`).join('')}</ul>`:''}
    </div>
  </div>`;
}

function parseInstructions(text) {
  // Enhanced parsing to handle various Gemini numbering styles
  const steps = String(text||'').split(/(?:\r?\n)+\d+\.\s+/).filter(s=>s.trim().length>0);
  if (steps.length <= 1) {
      // Try again with just number dot space
      const altSteps = String(text||'').split(/\d+\.\s+/).filter(s=>s.trim().length>0);
      if (altSteps.length > 1) return '<ol style="font-size:13px; line-height:1.6;">' + altSteps.map(s=>`<li style="margin-bottom:8px;">${escapeHtml(s.trim())}</li>`).join('') + '</ol>';
      return `<p style="font-size:13.5px; line-height:1.5;">${escapeHtml(text)}</p>`;
  }
  return '<ol style="font-size:13.5px; line-height:1.6;">' + steps.map(s=>`<li style="margin-bottom:8px;">${escapeHtml(s.trim())}</li>`).join('') + '</ol>';
}
function escapeHtml(v) {
  return String(v||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}
</script>
  <?php include_once 'footer.php'; ?>
  </div> <!-- /.app-container -->
</body>
</html>