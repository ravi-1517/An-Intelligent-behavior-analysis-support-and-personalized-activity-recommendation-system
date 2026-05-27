<?php session_start();
include_once 'database.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  header('Location:./logout.php');
}

$id = $title = $description = "";
$openModal = false;

// Fetch data for update
if (isset($_GET['update'])) {
  $update_id = $conn->real_escape_string($_GET['update']);
  $res = $conn->query("SELECT * FROM subjects WHERE id='$update_id'");
  if ($res && $row = $res->fetch_assoc()) {
    $id = $row['id'];
    $title = $row['title'];
    $description = $row['description'];
    $openModal = true;
  }
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

// Handle Submit
if (isset($_POST['submit'])) {
  $title = $conn->real_escape_string($_POST['title']);
  $description = $conn->real_escape_string($_POST['description']);
  $id = isset($_POST['id']) ? $conn->real_escape_string($_POST['id']) : '';

  if ($id != '') {
    $sql = "UPDATE subjects SET title='$title', description='$description' WHERE id='$id'";
  } else {
    $sql = "INSERT INTO subjects (title, description) VALUES ('$title', '$description')";
  }

  if ($conn->query($sql) === TRUE) {
    $_SESSION['toast'] = ['message' => 'Subject action completed successfully.', 'type' => 'success'];
    header('Location: subject.php');
    exit;
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Subject Management | TechAid</title>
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
          <h2 class="card-title">All Behavioral Metrics</h2>
          <div style="display: flex; gap: 15px; align-items: center;">
            <form method="GET" action="subject.php" style="display: flex; align-items: center; gap: 8px; margin: 0;">
              <input type="text" class="modern-input" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>" style="width: 200px; padding: 8px 12px; height: 38px;">
              <button class="btn-icon-only" type="submit" style="height: 38px; width: 38px;"><i class="fa fa-search"></i></button>
              <?php if ($search): ?>
                <a href="subject.php" class="btn-icon-only" style="height: 38px; width: 38px; display: flex; align-items: center; justify-content: center;"><i class="fa fa-times"></i></a>
              <?php endif; ?>
            </form>
            <button class="btn-modern" onclick="setAddMode(); document.getElementById('subjectModal').showModal();" style="white-space: nowrap;">
              <i class="fa fa-plus"></i> Add Metric
            </button>
          </div>
        </div>
        <div class="card-body">
        <div class="card-body">
          <div class="table-responsive-modern">
            <table class="modern-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Title</th>
                  <th>Description</th>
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
                  $whereSql = "WHERE title LIKE '%$search%'";
                }

                // Count total for pagination
                $countSql = "SELECT COUNT(*) as total FROM subjects $whereSql";
                $countRes = $conn->query($countSql);
                $totalRows = $countRes->fetch_assoc()['total'];
                $totalPages = ceil($totalRows / $limit);

                $sql = "SELECT * FROM subjects $whereSql ORDER BY id ASC LIMIT $offset, $limit";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                  while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                      <td>" . htmlspecialchars($row["id"]) . "</td>
                      <td>" . htmlspecialchars($row["title"]) . "</td>
                      <td>" . htmlspecialchars($row["description"]) . "</td>
                      <td>
                        <div class='dropdown-dots'>
                          <button class='btn-dots' type='button'><i class='fa fa-ellipsis-v'></i></button>
                          <div class='dropdown-menu-custom'>
                            <a href='subject.php?update=" . urlencode($row["id"]) . "'><i class='fa fa-pencil text-warning'></i> Update</a>
                          </div>
                        </div>
                      </td>
                    </tr>";
                  }
                } else {
                  echo "<tr><td colspan='4' class='text-center'>No metrics found.</td></tr>";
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
                echo "Showing $start-$end of $totalRows metrics";
              } else {
                echo "No metrics found";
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


    <!-- Subject Modal -->
    <dialog id="subjectModal" class="modern-dialog">
      <div class="dialog-header">
        <h3 id="subjectModalLabel">
          <?php echo $openModal ? "Update Metric" : "Add Metric"; ?>
        </h3>
        <button type="button" class="btn-icon-only" onclick="document.getElementById('subjectModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
      </div>
      <form role="form" method="POST">
        <div class="dialog-body">
          <input type="hidden" name="id" id="modal_id" value="<?php echo htmlspecialchars($id); ?>">
          
          <div class="form-group-modern">
            <label>Title</label>
            <input name="title" id="modal_title" type="text" class="modern-input" placeholder="Enter Title" required value="<?php echo htmlspecialchars($title); ?>">
          </div>
          
          <div class="form-group-modern">
            <label>Metric Description</label>
            <textarea name="description" id="modal_description" class="modern-input" rows="5" placeholder="Enter Description" required><?php echo htmlspecialchars($description); ?></textarea>
          </div>
        </div>
        <div class="dialog-footer">
          <button type="button" class="btn-outline-secondary" onclick="document.getElementById('subjectModal').close()">Cancel</button>
          <button type="submit" name="submit" class="btn-modern">
            <?php echo $openModal ? "Update Metric" : "Add Metric"; ?>
          </button>
        </div>
      </form>
    </dialog>

    <?php include_once 'footer.php'; ?>
  </div>


  <?php if ($openModal): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() { document.getElementById('subjectModal').showModal(); });
  </script>
  <?php endif; ?>

  <script src="dist/js/standard-actions.js"></script>
</body>
</html>