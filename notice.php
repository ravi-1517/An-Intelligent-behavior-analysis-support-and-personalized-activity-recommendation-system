<?php session_start();


include_once 'database.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  # code...
  header('Location:./logout.php');
}
?>
<?php


//include_once 'database.php';

?><?php
  if (isset($_GET['delete'])) {

    $sql = "DELETE FROM notice WHERE id='" . $_GET['delete'] . "'";
    $conn->query($sql);
    # code...
  } ?>


<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Notices | TechAid</title>
  <link rel="icon" href="../img/favicon2.png">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <style>
    .grid-layout { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; }
    @media (max-width: 900px) { .grid-layout { grid-template-columns: 1fr; } }
  </style>
</head>

<body class="app-body">
  <div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
      <div class="grid-layout">

        <!-- New Notice Form -->
        <div class="card">
          <div class="card-header"><h2 class="card-title">New Notice</h2></div>
          <div class="card-body">
            <div class="alert alert-success" style="display:none;" id="truemsg">
              <button onclick="this.parentElement.style.display='none'" style="float:right;background:none;border:none;font-size:18px;cursor:pointer;">&times;</button>
              <strong>Success!</strong> New Notice Successfully added
            </div>

            <form role="form" method="POST">
              <div class="form-group-modern">
                <label for="notice-text">Notice</label>
                <textarea name="notice" class="modern-input" id="notice-text" rows="8" style="resize:vertical;" required></textarea>
              </div>
              <div class="form-group-modern">
                <label>Audience</label>
                <select class="modern-input" name="odience" required>
                  <option value="">Select Audience</option>
                  <option value="All">All</option>
                  <option value="Student">Student</option>
                  <option value="Parent">Parent</option>
                </select>
              </div>
              <div style="margin-top: 20px;">
                <button type="submit" name="submit" value="submit" class="btn-modern" style="width:100%;">Add Notice</button>
              </div>
            </form>

              <?php

              if (isset($_POST['submit'])) {
                $notice = $_POST['notice'];
                $odience = $_POST['odience'];


                // $date = date_format(new DateTime($_POST['date']),'Y-m-d');
                //echo $dob;
                // $day = $_POST['day'];
                // $stime = $_POST['stime'];
                //  $grade = $_POST['grade'];






                try {




                  $sql = "INSERT INTO notice(notice,odience,`date`) VALUES ('" . $notice . "', '" . $odience . "', now())";

                  if ($conn->query($sql) === TRUE) {
                    echo "<script type='text/javascript'> var x = document.getElementById('truemsg');
x.style.display='block';</script>";
                  } else {
                  }
                } catch (Exception $e) {
                }

              }

              ?>



          </div>
        </div>

        <!-- All Notices Table -->
        <div class="card">
          <div class="card-header"><h2 class="card-title">All Notices</h2></div>
          <div class="card-body">
            <table class="modern-table">
              <thead>
                <tr>
                  <th>Notice ID</th>
                  <th>Notice</th>
                  <th>Date and Time</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $sql = "SELECT * FROM notice ORDER BY id DESC";
                $result = $conn->query($sql);
                if ($result && $result->num_rows > 0) {
                  while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                      <td> " . $row["id"] . " </td>
                      <td style='max-width:300px;word-break:break-word;'> " . htmlspecialchars($row["notice"]) . " </td>
                      <td> " . $row["date"] . " </td>
                      <td>
                        <a href='notice.php?delete=" . $row["id"] . "' class='btn-danger-sm' onclick=\"return confirm('Delete this notice?')\">
                          <i class='fa fa-trash'></i> Delete
                        </a>
                      </td>
                    </tr>";
                  }
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </main>

    <?php include_once 'footer.php'; ?>
  </div>

  <script>
    var r = document.getElementById("notice");
    if (r) r.classList.add("active");
  </script>
</body>
</html>