<?php session_start();
include_once 'database.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  header('Location:./logout.php');
}
$isAdmin = $_SESSION['role'] === 'Admin';

$chno = $ctitle = $ccapacity = "";
$openModal = false;

if (isset($_GET['update'])) {
  $uid = $conn->real_escape_string($_GET['update']);
  // Changed query to safely quote the uid
  $res = $conn->query("SELECT * FROM classroom WHERE hno='$uid'");
  if ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $chno = $row['hno'];
    $ctitle = $row['title'];
    $ccapacity = $row['capacity'];
    $openModal = true;
  }
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

// Handle Add
if (isset($_POST['submit'])) {
  if (!$isAdmin) {
    $_SESSION['toast'] = ['message' => 'Access denied. Only administrators can add classes.', 'type' => 'error'];
    header('Location: class.php');
    exit;
  }
  $title = $conn->real_escape_string($_POST['title']);
  $capacity = (int)$_POST['capacity'];
  try {
    $sql = "INSERT INTO classroom(title, capacity) VALUES ('$title', $capacity)";
    if ($conn->query($sql) === TRUE) {
      $_SESSION['toast'] = ['message' => 'Class room added successfully!', 'type' => 'success'];
      header('Location: class.php');
      exit;
    }
  } catch (Exception $e) {}
}

// Handle Update
if (isset($_POST['update_submit'])) {
  if (!$isAdmin) {
    $_SESSION['toast'] = ['message' => 'Access denied. Only administrators can edit classes.', 'type' => 'error'];
    header('Location: class.php');
    exit;
  }
  $orig_hno = $conn->real_escape_string($_POST['orig_hno']);
  $title = $conn->real_escape_string($_POST['title']);
  $capacity = (int)$_POST['capacity'];
  try {
    $sql = "UPDATE classroom SET title='$title', capacity=$capacity WHERE hno='$orig_hno'";
    if ($conn->query($sql) === TRUE) {
      $_SESSION['toast'] = ['message' => 'Class room updated successfully!', 'type' => 'success'];
      header('Location: class.php');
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
  <title>Class Room Management | TechAid</title>
  <link rel="icon" href="../img/favicon2.png">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="css/style.css">
</head>

<body class="app-body">
  <div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">All Class Rooms</h2>
          <div style="display: flex; gap: 15px; align-items: center;">
            <!-- Search -->
            <form method="GET" action="class.php" style="display: flex; align-items: center; gap: 8px; margin: 0;">
              <input type="text" class="modern-input" name="search" placeholder="Search by class title..." value="<?php echo htmlspecialchars($search); ?>" style="width: 200px; padding: 8px 12px; height: 38px;">
              <button class="btn-icon-only" type="submit" style="height: 38px; width: 38px;"><i class="fa fa-search"></i></button>
              <?php if ($search): ?>
                <a href="class.php" class="btn-icon-only" style="height: 38px; width: 38px; display: flex; align-items: center; justify-content: center;"><i class="fa fa-times"></i></a>
              <?php endif; ?>
            </form>

            <?php if ($isAdmin): ?>
            <button class="btn-modern" onclick="setAddMode(); document.getElementById('classModal').showModal();" style="white-space: nowrap;">
              <i class="fa fa-plus"></i> Add Class Room
            </button>
            <?php endif; ?>
          </div>
        </div>
        <div class="card-body">

          <div class="table-responsive-modern">
            <table class="modern-table">
              <thead>
                <tr>
                  <th>Class Room ID</th>
                  <th>Title</th>
                  <th>Capacity</th>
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
                  $whereSql = "WHERE title LIKE '%$search%' OR hno LIKE '%$search%'";
                }

                // Count total for pagination
                $countSql = "SELECT COUNT(*) as total FROM classroom $whereSql";
                $countRes = $conn->query($countSql);
                $totalRows = $countRes->fetch_assoc()['total'];
                $totalPages = ceil($totalRows / $limit);

                $sql = "SELECT * FROM classroom $whereSql LIMIT $offset, $limit";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                  while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                      <td>" . htmlspecialchars($row["hno"]) . "</td>
                      <td>" . htmlspecialchars($row["title"]) . "</td>
                      <td>" . $row["capacity"] . "</td>
                      <td>
                        <div class='dropdown-dots'>
                          <button class='btn-dots' type='button'><i class='fa fa-ellipsis-v'></i></button>
                          <div class='dropdown-menu-custom'>
                              <button type='button' class='update-level-btn' data-id='" . $row["hno"] . "'>
                                <i class='fa fa-refresh text-info'></i> Update Level
                              </button>
                              <a href='class.php?update=" . $row["hno"] . "'><i class='fa fa-pencil text-warning'></i> Update</a>
                          </div>
                        </div>
                      </td>
                    </tr>";
                  }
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
                echo "Showing $start-$end of $totalRows classes";
              } else {
                echo "No classes found";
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
      </div>
    </main>


    <!-- Class Room Modal -->
    <dialog id="classModal" class="modern-dialog">
      <div class="dialog-header">
        <h3 id="classModalLabel">
          <?php echo $openModal ? "Update Class Room" : "Add Class Room"; ?>
        </h3>
        <button type="button" class="btn-icon-only" onclick="document.getElementById('classModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
      </div>
      <form role="form" method="POST">
        <div class="dialog-body">
          <input type="hidden" name="orig_hno" value="<?php echo htmlspecialchars($chno); ?>">
          <div class="form-row">
            <?php if ($openModal): ?>
            <div class="form-group-modern">
              <label>Class Room ID</label>
              <input name="hno" id="modal_hno" type="text" class="modern-input readonly-input" value="<?php echo htmlspecialchars($chno); ?>" readonly>
            </div>
            <?php endif; ?>
            <div class="form-group-modern">
              <label>Class Room Title</label>
              <input name="title" id="modal_title" type="text" class="modern-input" placeholder="Enter Class Room Title" required value="<?php echo htmlspecialchars($ctitle); ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group-modern">
              <label>Capacity</label>
              <input name="capacity" id="modal_capacity" type="number" class="modern-input" placeholder="Enter Capacity" required value="<?php echo htmlspecialchars($ccapacity); ?>" min="1">
            </div>
          </div>
        </div>
        <div class="dialog-footer">
          <button type="button" class="btn-outline-secondary" onclick="document.getElementById('classModal').close()">Cancel</button>
          <?php if ($openModal): ?>
            <button type="submit" name="update_submit" class="btn-modern">Update Class Room</button>
          <?php else: ?>
            <button type="submit" name="submit" class="btn-modern">Add Class Room</button>
          <?php endif; ?>
        </div>
      </form>
    </dialog>


    <?php include_once 'footer.php'; ?>
  </div>


  <script src="bower_components/jquery/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    var r = document.getElementById("class");
    if (r) r.classList.add("active");
    
    function setAddMode() {
      document.getElementById('classModalLabel').innerText = 'Add Class Room';
      // If modal_hno exists (it might not if not in $openModal), clear it
      var hnoInput = document.getElementById('modal_hno');
      if (hnoInput) hnoInput.value = '';
      document.getElementById('modal_title').value = '';
      document.getElementById('modal_capacity').value = '';
    }


    <?php if ($openModal || (isset($_GET['add']) && $_GET['add'] == 'true')): ?>
    document.addEventListener('DOMContentLoaded', function() { document.getElementById('classModal').showModal(); });
    <?php endif; ?>

    $(document).on('click', '.update-level-btn', function() {
      var classId = $(this).data('id');
      var btn = $(this);
      btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
      $.ajax({
        url: 'bulk_update_level.php',
        method: 'POST',
        data: { class_id: classId },
        success: function(response) {
          var res = JSON.parse(response);
          if (res.status === 'success') {
            Swal.fire('Success', 'Updated levels for ' + res.updated + ' students.', 'success');
          } else {
            Swal.fire('Error', res.message, 'error');
          }
        },
        error: function() { Swal.fire('Error', 'Server communication failed.', 'error'); },
        complete: function() { btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Update Level'); }
      });
    });
  </script>
  <script src="dist/js/standard-actions.js"></script>
</body>
</html>