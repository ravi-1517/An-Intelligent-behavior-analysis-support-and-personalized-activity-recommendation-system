<?php session_start();
include_once 'database.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  header('Location:./logout.php');
}
$isAdmin = $_SESSION['role'] === 'Admin';

// --- DB Migrations ---
$conn->query("ALTER TABLE teacher ADD COLUMN IF NOT EXISTS class_id VARCHAR(50) DEFAULT NULL");

$tid = 0;
$fname = $lname = $address = $contact = $dob = $skill = $gender = $email = $class_id = "";
$openModal = false;

if (isset($_GET['update'])) {
  $update = "SELECT * FROM teacher WHERE tid=" . (int)$_GET['update'];
  $result = $conn->query($update);
  if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
      $tid = (int)$row['tid'];
      $fname = $row['fname'];
      $lname = $row['lname'];
      $contact = $row['contact'];
      $skill = $row['skill'];
      $dob = date_format(new DateTime($row['bday']), 'm/d/Y');
      $gender = $row['gender'];
      $address = $row['address'];
      $email = $row['email'];
      $class_id = $row['class_id'];
    }
    $openModal = true;
  }
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

// Handle Add
if (isset($_POST['add_submit'])) {
  if (!$isAdmin) {
    $_SESSION['toast'] = ['message' => 'Access denied. Only administrators can add teachers.', 'type' => 'error'];
    header('Location: teacher.php');
    exit;
  }
  $nfname = $conn->real_escape_string($_POST['fname']);
  $nlname = $conn->real_escape_string($_POST['lname']);
  $ndob = date_format(new DateTime($_POST['dob']), 'Y-m-d');
  $ngender = $conn->real_escape_string($_POST['gender']);
  $naddress = $conn->real_escape_string($_POST['address']);
  $nskill = $conn->real_escape_string($_POST['skill']);
  $nemail = $conn->real_escape_string($_POST['email']);
  $ncontact = $conn->real_escape_string($_POST['contact']);
  $nclass = $conn->real_escape_string($_POST['class_id']);

  try {
    $sql = "INSERT INTO teacher (fname,lname,bday,address,gender,skill,contact,email,class_id) VALUES ('$nfname','$nlname','$ndob','$naddress','$ngender','$nskill','$ncontact','$nemail','$nclass')";
    if ($conn->query($sql) === TRUE) {
      $_SESSION['toast'] = ['message' => 'Teacher added successfully!', 'type' => 'success'];
      header('Location: teacher.php');
      exit;
    }
  } catch (Exception $e) {}
}

// Handle Update
if (isset($_POST['update_submit'])) {
  if (!$isAdmin) {
    $_SESSION['toast'] = ['message' => 'Access denied. Only administrators can edit teachers.', 'type' => 'error'];
    header('Location: teacher.php');
    exit;
  }
  $utid = (int)$_POST['sid'];
  $ufname = $conn->real_escape_string($_POST['fname']);
  $ulname = $conn->real_escape_string($_POST['lname']);
  $uemail = $conn->real_escape_string($_POST['email']);
  $udob = date_format(new DateTime($_POST['dob']), 'Y-m-d');
  $ugender = $conn->real_escape_string($_POST['gender']);
  $uaddress = $conn->real_escape_string($_POST['address']);
  $uskill = $conn->real_escape_string($_POST['skill']);
  $ucontact = $conn->real_escape_string($_POST['contact']);
  $uclass = $conn->real_escape_string($_POST['class_id']);

  try {
    $sql = "UPDATE teacher SET fname='$ufname',lname='$ulname',bday='$udob',address='$uaddress',gender='$ugender',skill='$uskill',contact='$ucontact',email='$uemail',class_id='$uclass' WHERE tid=$utid";
    if ($conn->query($sql) === TRUE) {
      $_SESSION['toast'] = ['message' => 'Teacher updated successfully!', 'type' => 'success'];
      header('Location: teacher.php');
      exit;
    }
  } catch (Exception $e) {}
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Teacher | TechAid</title>
  <link rel="icon" href="../img/favicon2.png">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  
  <!-- Modern Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- FontAwesome for Icons -->
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  
  <!-- Custom Modern Design System -->
  <link rel="stylesheet" href="css/style.css">
</head>

<body class="app-body">
  <div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">All Teachers</h2>
          <div style="display: flex; gap: 15px; align-items: center;">
            <!-- Search Bar -->
            <form method="GET" action="teacher.php" style="display: flex; align-items: center; gap: 8px; margin: 0;">
              <input type="text" class="modern-input" name="search" placeholder="Search teachers..." value="<?php echo htmlspecialchars($search); ?>" style="width: 200px; padding: 8px 12px; height: 38px;">
              <button class="btn-icon-only" type="submit" style="height: 38px; width: 38px;"><i class="fa fa-search"></i></button>
              <?php if ($search): ?>
                <a href="teacher.php" class="btn-icon-only" style="height: 38px; width: 38px; display: flex; align-items: center; justify-content: center;"><i class="fa fa-times"></i></a>
              <?php endif; ?>
            </form>

            <?php if ($isAdmin): ?>
            <button class="btn-modern" onclick="setAddMode()" style="white-space: nowrap;">
              <i class="fa fa-plus"></i> Add Teacher
            </button>
            <?php endif; ?>
          </div>
        </div>

        <div class="table-responsive-modern">
          <table class="modern-table">
                  <thead>
                    <tr>
                      <th>Teacher ID</th>
                      <th>Full Name</th>
                      <th>Date of Birth</th>
                      <th>Gender</th>
                      <th>Address</th>
                      <th>Contact</th>
                      <th>Skills</th>
                      <th>Class</th>
                      <th>Actions</th>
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
                      $whereSql = "WHERE fname LIKE '%$search%' OR lname LIKE '%$search%' OR CONCAT(fname,' ',lname) LIKE '%$search%'";
                    }

                    // Count total for pagination
                    $countSql = "SELECT COUNT(*) as total FROM teacher $whereSql";
                    $countRes = $conn->query($countSql);
                    $totalRows = $countRes->fetch_assoc()['total'];
                    $totalPages = ceil($totalRows / $limit);

                    $sql = "SELECT * FROM teacher $whereSql LIMIT $offset, $limit";
                    $result = $conn->query($sql);
                    if ($result->num_rows > 0) {
                      while ($row = $result->fetch_assoc()) {
                    ?>
                        <tr>
                          <td><?php echo htmlspecialchars($row["tid"]); ?></td>
                          <td>
                              <div style='display: flex; align-items: center; gap: 12px;'>
                                  <div class='avatar-initials'><?php echo strtoupper(substr($row["fname"], 0, 1) . substr($row["lname"], 0, 1)); ?></div>
                                  <span style='font-weight: 600;'><?php echo htmlspecialchars($row["fname"] . " " . $row["lname"]); ?></span>
                              </div>
                          </td>
                          <td><?php echo $row["bday"]; ?></td>
                          <td><span class='badge-modern <?php echo ($row["gender"] == 'Male' ? 'badge-warning' : 'badge-success'); ?>'><?php echo $row["gender"]; ?></span></td>
                          <td><?php echo htmlspecialchars($row["address"]); ?></td>
                          <td><i class='fa fa-phone' style='color: var(--text-secondary); margin-right: 6px;'></i><?php echo $row["contact"]; ?></td>
                          <td style='max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;'><?php echo htmlspecialchars($row["skill"]); ?></td>
                          <td>
                            <?php 
                            if ($row['class_id']) {
                                $c_id = $row['class_id'];
                                $c_res = $conn->query("SELECT title FROM classroom WHERE hno='$c_id'");
                                if ($c_res && $crow = $c_res->fetch_assoc()) {
                                    echo "<span class='badge-modern badge-primary'>" . htmlspecialchars($crow['title']) . "</span>";
                                } else {
                                    echo "<span style='color:var(--text-secondary); font-size:12px;'><i>Assigned (External)</i></span>";
                                }
                            } else {
                                echo "<span style='color:var(--text-secondary); font-size:12px;'><i>Not Assigned</i></span>";
                            }
                            ?>
                          </td>
                          <td>
                            <div class='dropdown-dots'>
                              <?php if ($isAdmin): ?>
                                <button class='btn-dots' type='button'><i class='fa fa-ellipsis-v'></i></button>
                                <div class='dropdown-menu-custom'>
                                  <a href='teacher.php?update=<?php echo urlencode($row["tid"]); ?>'><i class='fa fa-pencil text-warning'></i> Edit</a>
                                </div>
                              <?php else: ?>
                                <span style='color:var(--text-secondary);font-size:12px;'>View only</span>
                              <?php endif; ?>
                            </div>
                          </td>
                        </tr>
                    <?php
                      }
                    } else {
                      echo "<tr><td colspan='8' style='text-align: center; color: var(--text-secondary); padding: 40px;'><i class='fa fa-inbox fa-3x' style='margin-bottom: 15px; display: block;'></i> No teachers found.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>

              <!-- Pagination -->
              <div class="pagination-container">
                <div class="pagination-info">
                  <?php 
                  $start = $offset + 1;
                  $end = min($offset + $limit, $totalRows);
                  if ($totalRows > 0) {
                    echo "Showing $start-$end of $totalRows teachers";
                  } else {
                    echo "No teachers found";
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

       <!-- Teacher Form Dialog -->
        <dialog id="teacherModal" class="modern-dialog" style="max-width: 650px;">
          <div class="dialog-header">
            <h3><?php echo $openModal ? 'Edit Teacher' : 'Add New Teacher'; ?></h3>
            <button type="button" class="btn-icon-only" onclick="document.getElementById('teacherModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
          </div>
          <form role="form" method="POST" onsubmit="return validateTeacherForm(this)">
            <?php if ($openModal): ?>
            <input type="hidden" name="sid" value="<?php echo $tid; ?>">
            <?php endif; ?>
            <div class="dialog-body">
              <div id="validation-errors" style="margin-bottom: 20px;"></div>
              <div class="form-row">
                <div class="form-group-modern">
                    <label>Email Address</label>
                    <input name="email" type="email" class="modern-input" placeholder="email@example.com" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group-modern">
                  <label>First Name</label>
                  <input name="fname" type="text" class="modern-input" placeholder="John" value="<?php echo htmlspecialchars($fname); ?>" required>
                </div>
                <div class="form-group-modern">
                  <label>Last Name</label>
                  <input name="lname" type="text" class="modern-input" placeholder="Doe" value="<?php echo htmlspecialchars($lname); ?>" required>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group-modern">
                  <label>Date of Birth</label>
                  <input name="dob" type="date" class="modern-input" value="<?php echo $dob ? date('Y-m-d', strtotime($dob)) : ''; ?>" required>
                </div>
                <div class="form-group-modern">
                  <label>Gender</label>
                  <select name="gender" class="modern-input" required>
                    <option value="">Select Gender</option>
                    <option value="Male" <?php if ($gender == 'Male') echo 'selected'; ?>>Male</option>
                    <option value="Female" <?php if ($gender == 'Female') echo 'selected'; ?>>Female</option>
                  </select>
                </div>
              </div>

              <div class="form-group-modern">
                <label>Contact Number</label>
                <input name="contact" type="text" class="modern-input" placeholder="0771234567" value="<?php echo htmlspecialchars($contact); ?>" required>
              </div>

              <div class="form-group-modern">
                <label>Home Address</label>
                <textarea name="address" class="modern-input" rows="2" placeholder="Street, City" required><?php echo htmlspecialchars($address); ?></textarea>
              </div>

              <div class="form-group-modern">
                <label>Key Skills / Qualifications</label>
                <textarea name="skill" class="modern-input" rows="2" placeholder="Experience, Certifications..." required><?php echo htmlspecialchars($skill); ?></textarea>
              </div>

              <div class="form-group-modern">
                <label>Assigned Class</label>
                <select name="class_id" class="modern-input">
                  <option value="">No Class Assigned</option>
                  <?php 
                  $class_options = $conn->query("SELECT hno, title FROM classroom ORDER BY title ASC");
                  while ($co = $class_options->fetch_assoc()) {
                    $selected = ($co['hno'] == $class_id) ? 'selected' : '';
                    echo "<option value='{$co['hno']}' $selected>{$co['title']}</option>";
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="dialog-footer">
              <button type="button" class="btn-outline-secondary" onclick="document.getElementById('teacherModal').close()">Cancel</button>
              <button type="submit" name="<?php echo $openModal ? 'update_submit' : 'add_submit'; ?>" value="submit" class="btn-modern">
                <?php echo $openModal ? 'Save Changes' : 'Add Teacher'; ?>
              </button>
            </div>
          </form>
        </dialog>
        </main>

        <?php include_once 'footer.php'; ?>
      </div>

    <script src="dist/js/standard-actions.js"></script>
    <script>
        var r = document.getElementById("teacher");
        if (r) r.classList.add("active");

        function setAddMode() {
          document.getElementById('validation-errors').innerHTML = '';
          <?php if ($openModal): ?>
            // If currently in Edit mode, redirect to Add mode
            window.location.href = 'teacher.php?add=true';
          <?php else: ?>
            // Otherwise just open the modal
            document.getElementById('teacherModal').showModal();
          <?php endif; ?>
        }

        function validateTeacherForm(form) {
          const errorContainer = document.getElementById('validation-errors');
          errorContainer.innerHTML = '';
          let errors = [];

          const contactValue = form.contact.value.trim();
          if (!/^0[0-9]{9}$/.test(contactValue)) {
            errors.push("<strong>Contact Error:</strong> Must be 10 digits starting with '0'.");
          }
          const emailValue = form.email.value.trim();
          if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailValue)) {
            errors.push("<strong>Email Error:</strong> Please enter a valid email address.");
          }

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

        // Auto-open modal if update or add is set
        <?php if ($openModal || (isset($_GET['add']) && !isset($_POST['add_submit']))): ?>
            document.getElementById('teacherModal').showModal();
        <?php endif; ?>
    </script>
</body>
</html>