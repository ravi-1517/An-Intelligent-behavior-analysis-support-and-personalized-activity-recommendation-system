<?php session_start();
header('Location: attendance.php');
exit();
?>
<?php


//include_once 'database.php';

?>


<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Attendance Report | TechAid</title>
  <link rel="icon" href="../img/favicon2.png">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="css/style.css">
  <style>
    .grid-layout {
      display: grid;
      grid-template-columns: 1fr 2fr;
      gap: 20px;
    }
    @media (max-width: 900px) {
      .grid-layout { grid-template-columns: 1fr; }
    }
  </style>
</head>

<body class="app-body">
  <div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
      <div class="grid-layout">
        
        <!-- Session Form -->
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">Session Details</h2>
          </div>
          <div class="card-body">
            <div class="alert alert-success alert-dismissible" style="display: none;" id="truemsg">
              <button type="button" class="close" data-dismiss="alert" aria-hidden="true" onclick="this.parentElement.style.display='none';">&times;</button>
              <h4><i class="icon fa fa-check"></i> Success!</h4>
              New Attendance Report Successfully added
            </div>

            <form role="form" method="POST">
              <div class="form-group-modern">
                <label>Attendance ID</label>
                <input name="sid" type="text" class="modern-input readonly-input" disabled="disabled" value=<?php echo "'" . htmlspecialchars($_GET['aid']) . "'"; ?>>
              </div>
              <div class="form-group-modern">
                <label>Date</label>
                <input name="date" type="text" class="modern-input readonly-input" disabled="disabled" value=<?php echo "'" . htmlspecialchars($_GET['date']) . "'"; ?>>
              </div>
              <div class="form-group-modern">
                <label>Subject ID</label>
                <input name="subject" type="text" class="modern-input readonly-input" disabled="disabled" value=<?php echo "'" . htmlspecialchars($_GET['subject']) . "'"; ?>>
              </div>
              <div class="form-group-modern">
                <label>Start Time</label>
                <input name="stime" type="text" class="modern-input readonly-input" disabled="disabled" value=<?php echo "'" . htmlspecialchars($_GET['stime']) . "'"; ?>>
              </div>
              
              <div style="margin-top: 20px;">

                  <?php
                  $sql = "SELECT * from attendancereport where aid =" . (int)$_GET['aid'];
                  $result = $conn->query($sql);

                  if ($result->num_rows > 0) {
                    echo ' <a href="attendancelist.php?view=' . htmlspecialchars($_GET['aid']) . '&aid=' . htmlspecialchars($_GET['aid']) . '&date=' . htmlspecialchars($_GET['date']) . '&subject=' . htmlspecialchars($_GET['subject']) . '&stime=' . htmlspecialchars($_GET['stime']) . '" class="btn-modern" style="width:100%;text-align:center;display:inline-block;">View Attendance</a>';
                  } else {
                    echo '<a href="attendancelist.php?mark=' . htmlspecialchars($_GET['aid']) . '&class=' . htmlspecialchars($_GET['class']) . '&aid=' . htmlspecialchars($_GET['aid']) . '&date=' . htmlspecialchars($_GET['date']) . '&subject=' . htmlspecialchars($_GET['subject']) . '&stime=' . htmlspecialchars($_GET['stime']) . '" class="btn-modern" style="width:100%;text-align:center;display:inline-block;">Mark Attendance</a>';
                  }
                  ?>
              </div>
            </form>

              if (isset($_POST['submit'])) {

                $sid = $_POST['schedule'];


                $date = date_format(new DateTime($_POST['date']), 'Y-m-d');


                try {

                  $sql = "INSERT INTO attendance Report (`date`,sid) VALUES ('" . $date . "', '" . $sid . "')";

                  if ($conn->query($sql) === TRUE) {
                    echo "<script type='text/javascript'> var x = document.getElementById('truemsg');
x.style.display='block';</script>";
                  } else {
                  }
                } catch (Exception $e) {
                }






                # code...
              }

              ?>



            </div>
          </div>

          </div>
        </div>

        <!-- Student Attendance Section -->
        <div>
          <?php if (isset($_GET['mark'])) { ?>
            <div class="card">
              <div class="card-header">
                <h2 class="card-title">Students Attendance</h2>
              </div>
              <div class="card-body">
                <form action="" method="post">
                  <table class="modern-table">
                    <thead>
                      <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Attendance</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $class = $conn->real_escape_string($_GET['class']);
                      $sql = "SELECT * FROM student WHERE classroom='$class'";
                      $result = $conn->query($sql);

                      if ($result->num_rows > 0) {
                        $x = 0;
                        while ($row = $result->fetch_assoc()) {
                          echo "<tr>
                            <td> " . $row["sid"] . " </td>
                            <td> " . htmlspecialchars($row["fname"] . " " . $row["lname"]) . " </td>
                            <td>
                              <input type='hidden' name='sid[]' value='" . $row["sid"] . "' />
                              <input type='hidden' name='aid[]' value='" . (int)$_GET["aid"] . "' />
                              <div class='radio-group' style='justify-content: flex-start;'>
                                <label><input type='radio' name='att[" . $x . "]' value='Present' checked> Present</label>
                                <label><input type='radio' name='att[" . $x . "]' value='Absent'> Absent</label>
                              </div>
                            </td>
                          </tr>";
                          $x++;
                        }
                      }
                      ?>
                    </tbody>
                  </table>
                  <div style="margin-top: 20px;">
                    <button type="submit" name="submitatt" value="submit" class="btn-modern">Submit</button>
                  </div>
                </form>
              </div>
            </div>

          <?php } elseif (isset($_GET['view'])) { ?>
            <div class="card">
              <div class="card-header">
                <h2 class="card-title">Students Attendance</h2>
              </div>
              <div class="card-body">
                  <table class="modern-table">
                    <thead>
                      <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Attendance</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $aid = (int)$_GET['aid'];
                      $sql = "SELECT * FROM attendancereport JOIN student ON attendancereport.sid = student.sid WHERE aid=$aid";
                      $result = $conn->query($sql);

                      if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                          $statusClass = $row["status"] == 'Present' ? 'text-success' : 'text-danger';
                          echo "<tr>
                            <td> " . $row["sid"] . " </td>
                            <td> " . htmlspecialchars($row["fname"] . " " . $row["lname"]) . " </td>
                            <td class='{$statusClass}' style='font-weight: 600;'> " . htmlspecialchars($row["status"]) . " </td>
                          </tr>";
                        }
                      }
                      ?>
                    </tbody>
                  </table>
              </div>
            </div>
          <?php } ?>
        </div>
      </div>
    </main>

    <?php include_once 'footer.php'; ?>
  </div>
  <script>
    var r = document.getElementById("attendance");
    if (r) r.classList.add("active");
  </script>
</body>
</html>

<?php

if (isset($_POST['submitatt'])) {
  foreach ($_POST['att'] as $id => $att) {


    $sid = $_POST['sid'][$id];
    $aid = $_POST['aid'][$id];


    $attendance = $conn->prepare("INSERT INTO attendancereport (aid,sid,status) VALUES (?, ?, ?)");
    $attendance->bind_param("iss", $aid, $sid, $att);
    $attendance->execute();

    echo "<script type='text/javascript'> var x = document.getElementById('truemsg');
x.style.display='block';</script>";
  }

  if ($conn->affected_rows > 0) {
    $msg = "Attendance has been added successfully";
  }
} ?>