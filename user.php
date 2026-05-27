<?php session_start();
include_once 'database.php';
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'Admin') {
  header('Location:./logout.php');
}

// Handle delete
if (isset($_GET['delete'])) {
  $del = $conn->real_escape_string($_GET['delete']);
  if ($conn->query("DELETE FROM user WHERE email='$del'")) {
    $_SESSION['toast'] = ['message' => 'User deleted successfully!', 'type' => 'success'];
  }
  header('Location: user.php');
  exit;
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

// Handle Add
if (isset($_POST['submit'])) {
  $email    = $conn->real_escape_string($_POST['email']);
  $password = $conn->real_escape_string($_POST['password']);
  $role     = $conn->real_escape_string($_POST['role']);
  try {
    $sql = "INSERT INTO user(email,password,role) VALUES ('$email','$password','$role')";
    if ($conn->query($sql) === TRUE) {
      $_SESSION['toast'] = ['message' => 'User added successfully!', 'type' => 'success'];
      header('Location: user.php');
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
  <title>User Management | TechAid</title>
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
          <h2 class="card-title">All Users</h2>
          <div style="display: flex; gap: 15px; align-items: center;">
            <form method="GET" action="user.php" style="display: flex; align-items: center; gap: 8px; margin: 0;">
              <input type="text" class="modern-input" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>" style="width: 200px; padding: 8px 12px; height: 38px;">
              <button class="btn-icon-only" type="submit" style="height: 38px; width: 38px;"><i class="fa fa-search"></i></button>
              <?php if ($search): ?>
                <a href="user.php" class="btn-icon-only" style="height: 38px; width: 38px; display: flex; align-items: center; justify-content: center;"><i class="fa fa-times"></i></a>
              <?php endif; ?>
            </form>
            <button class="btn-modern" onclick="document.getElementById('userModal').showModal();" style="white-space: nowrap;">
              <i class="fa fa-plus"></i> Add User
            </button>
          </div>
        </div>
        <div class="card-body">
        <div class="card-body">
        <div class="table-responsive-modern">
          <table class="modern-table">
            <thead>
              <tr>
                <th>Email</th>
                <th>Permission Role</th>
                <th>Action</th>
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
                $whereSql = "WHERE email LIKE '%$search%' OR role LIKE '%$search%'";
              }

              // Count total for pagination
              $countSql = "SELECT COUNT(*) as total FROM user $whereSql";
              $countRes = $conn->query($countSql);
              $totalRows = $countRes->fetch_assoc()['total'];
              $totalPages = ceil($totalRows / $limit);

              $sql = "SELECT email, role FROM user $whereSql LIMIT $offset, $limit";
              $result = $conn->query($sql);
              if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                  echo "<tr>
                    <td>" . htmlspecialchars($row["email"]) . "</td>
                    <td>" . htmlspecialchars($row["role"]) . "</td>
                    <td>
                      <div class='dropdown-dots'>
                        <button class='btn-dots' type='button'><i class='fa fa-ellipsis-v'></i></button>
                        <div class='dropdown-menu-custom'>
                          <a href='user.php?delete=" . urlencode($row["email"]) . "'
                             class='confirm-action'
                             data-confirm-title='Delete User'
                             data-confirm-message='Are you sure you want to delete this user? This action cannot be undone.'
                             data-confirm-text='Yes, Delete'
                             data-confirm-icon='trash'>
                            <i class='fa fa-trash text-danger'></i> Delete
                          </a>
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
              echo "Showing $start-$end of $totalRows users";
            } else {
              echo "No users found";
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
      </div>
    </main>

    <!-- User Modal -->
    <dialog id="userModal" class="modern-dialog">
      <div class="dialog-header">
        <h3>Add User</h3>
        <button type="button" class="btn-icon-only" onclick="document.getElementById('userModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
      </div>
      <form role="form" method="POST">
        <div class="dialog-body">
          <div class="form-group-modern">
            <label>Email (from Teacher / Parent)</label>
            <select class="modern-input" name="email" required>
              <option value="">Select Email</option>
              <?php
              $sql = "SELECT email FROM (SELECT email FROM parent UNION SELECT email FROM teacher) AS t ORDER BY email";
              $result = $conn->query($sql);
              while ($row = $result->fetch_assoc()) {
                echo "<option value='" . htmlspecialchars($row["email"]) . "'>" . htmlspecialchars($row["email"]) . "</option>";
              }
              ?>
            </select>
          </div>
          <div class="form-group-modern">
            <label>Password</label>
            <input name="password" type="text" class="modern-input" placeholder="Enter Password" required>
          </div>
          <div class="form-group-modern">
            <label>Permission Role</label>
            <select class="modern-input" name="role" required>
              <option value="">Select Role</option>
              <option value="Teacher">Teacher</option>
              <option value="Admin">Admin</option>
              <option value="Parent">Parent</option>
            </select>
          </div>
        </div>
        <div class="dialog-footer">
          <button type="button" class="btn-outline-secondary" onclick="document.getElementById('userModal').close()">Cancel</button>
          <button type="submit" name="submit" value="submit" class="btn-modern">Add User</button>
        </div>
      </form>
    </dialog>

    <?php include_once 'footer.php'; ?>
  </div>

  <script>
    var r = document.getElementById("user");
    if (r) r.classList.add("active");
  </script>
    <script src="dist/js/standard-actions.js"></script>
</body>
</html>