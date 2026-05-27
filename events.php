<?php session_start();
include_once 'database.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  header('Location:./logout.php');
}

$user = $_SESSION['user'];

// Handle Add/Update Event Submission
if (isset($_POST['submit_event'])) {
  $eid = isset($_POST['event_id']) ? $conn->real_escape_string($_POST['event_id']) : '';
  $title = $conn->real_escape_string($_POST['title']);
  $desc = $conn->real_escape_string($_POST['description']);
  $edate = $conn->real_escape_string($_POST['event_date']);
  $stime = $conn->real_escape_string($_POST['start_time']);
  $etime = $conn->real_escape_string($_POST['end_time']);

  if (!empty($eid)) {
    // Update
    $sql = "UPDATE events SET title='$title', description='$desc', event_date='$edate', start_time='$stime', end_time='$etime' WHERE id='$eid'";
    $msg = "Event updated successfully.";
  } else {
    // Insert
    $sql = "INSERT INTO events (title, description, event_date, start_time, end_time, created_by) VALUES ('$title', '$desc', '$edate', '$stime', '$etime', '$user')";
    $msg = "Event added successfully.";
  }

  if ($conn->query($sql) === TRUE) {
    echo "<script>alert('$msg'); window.location.href='events.php';</script>";
  } else {
    echo "<script>alert('Error saving event.');</script>";
  }
}

// Handle Delete Event
if (isset($_GET['delete'])) {
  $del_id = $conn->real_escape_string($_GET['delete']);
  $conn->query("DELETE FROM events WHERE id='$del_id'");
  echo "<script>window.location.href='events.php';</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Events | TechAid</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  
  <!-- Premium Styles -->
  <link rel="stylesheet" href="dist/css/premium.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
  
  <style>
    .page-header-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    .page-header-actions h2 { margin: 0; font-weight: 700; color: var(--text-main); font-size: 1.8rem; }
    
    .filter-bar {
      display: flex;
      gap: 15px;
      margin-bottom: 20px;
    }
    
    .event-passed td { opacity: 0.5; }
    
    .date-block {
      background: #f8fafc;
      border-radius: var(--border-radius-md);
      padding: 8px 12px;
      display: inline-block;
      text-align: center;
      border: 1px solid var(--border-color);
    }
    .date-block .month { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--danger-color); display: block; }
    .date-block .day { font-size: 1.25rem; font-weight: 700; color: var(--text-main); display: block; line-height: 1; margin-top: 2px;}
  </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
  <div class="wrapper">
    <?php include_once 'header.php'; ?>
    <?php include_once 'sidebar.php'; ?>

    <div class="content-wrapper">
      <section class="content">
        
        <div class="page-header-actions">
          <h2>School Events</h2>
          <button class="btn btn-primary" onclick="openAddModal()">
            <span class="material-symbols-outlined" style="vertical-align: middle; font-size: 18px;">event</span> Add New Event
          </button>
        </div>

        <div class="box">
          <div class="box-header">
            <div class="filter-bar">
              <div class="input-group" style="width: 300px;">
                <span class="input-group-addon" style="background: transparent; border-right: none;"><i class="fa fa-search text-muted"></i></span>
                <input type="text" id="searchEvent" class="form-control" placeholder="Search events..." style="border-left: none;" onkeyup="filterTable()">
              </div>
            </div>
          </div>
          
          <div class="box-body table-responsive no-padding">
            <table id="eventsTable" class="table table-hover">
              <thead>
                <tr>
                  <th width="80">Date</th>
                  <th>Event Details</th>
                  <th>Timings</th>
                  <th>Organizer</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $today = date('Y-m-d');
                $result = $conn->query("SELECT * FROM events ORDER BY event_date ASC");
                while ($row = $result->fetch_assoc()) {
                  $rowData = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                  $rowClass = ($row['event_date'] < $today) ? 'event-passed' : '';
                  
                  $eDate = new DateTime($row['event_date']);
                  $month = strtoupper($eDate->format('M'));
                  $day = $eDate->format('d');
                  
                  $timeFormatted = date('h:i A', strtotime($row['start_time'])) . ' - ' . date('h:i A', strtotime($row['end_time']));
                  
                  echo "<tr class='$rowClass'>
                          <td>
                            <div class='date-block'>
                                <span class='month'>$month</span>
                                <span class='day'>$day</span>
                            </div>
                          </td>
                          <td>
                            <strong style='font-size: 1.05rem; color: var(--text-main);'>" . $row["title"] . "</strong><br>
                            <span class='text-muted' style='font-size: 0.9rem;'>" . substr($row["description"], 0, 60) . (strlen($row["description"])>60?'...':'') . "</span>
                          </td>
                          <td style='font-weight: 500;'>$timeFormatted</td>
                          <td><span class='label label-default' style='font-size: 0.8rem;'>" . $row["created_by"] . "</span></td>
                          <td class='text-right'>
                            <div class='dropdown'>
                              <button class='action-btn-dropdown' data-toggle='dropdown'>
                                <span class='material-symbols-outlined'>more_vert</span>
                              </button>
                              <ul class='dropdown-menu dropdown-menu-right dropdown-menu-custom'>
                                <li><a href='#' onclick='openEditModal($rowData)'><span class='material-symbols-outlined'>edit</span> Edit Event</a></li>
                                <li><a href='#' onclick='confirmDelete(\"" . $row["id"] . "\")' style='color: var(--danger-color);'><span class='material-symbols-outlined'>delete</span> Cancel Event</a></li>
                              </ul>
                            </div>
                          </td>
                        </tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

      </section>
    </div>
    
    <!-- Add/Edit Event Modal -->
    <div class="modal fade" id="eventFormModal" tabindex="-1" role="dialog">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="formModalTitle">Add New Event</h4>
          </div>
          <form role="form" method="POST" id="eventForm" onsubmit="return validateEventForm(this)">
            <div class="modal-body">
              <div id="validation-errors"></div>
              <input type="hidden" name="event_id" id="modal_event_id" value="">
              
              <div class="form-group">
                <label>Event Title</label>
                <input name="title" id="modal_title" type="text" class="form-control" required placeholder="Workshop, Parent Meeting, etc.">
              </div>

              <div class="form-group">
                <label>Event Date</label>
                <input name="event_date" id="modal_date" type="date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
              </div>

              <div class="row">
                <div class="col-md-6 form-group">
                  <label>Start Time</label>
                  <input name="start_time" id="modal_stime" type="time" class="form-control" required>
                </div>
                <div class="col-md-6 form-group">
                  <label>End Time</label>
                  <input name="end_time" id="modal_etime" type="time" class="form-control" required>
                </div>
              </div>

              <div class="form-group">
                <label>Description & Notes</label>
                <textarea name="description" id="modal_desc" class="form-control" rows="3"></textarea>
              </div>

            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
              <button type="submit" name="submit_event" class="btn btn-primary">Save Event</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <?php include_once 'footer.php'; ?>
  </div>

  <script src="bower_components/jquery/dist/jquery.min.js"></script>
  <script src="bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
  <script src="dist/js/adminlte.min.js"></script>

  <script>
    function filterTable() {
      var input, filter, table, tr, td, i, txtValue;
      input = document.getElementById("searchEvent");
      filter = input.value.toUpperCase();
      table = document.getElementById("eventsTable");
      tr = table.getElementsByTagName("tr");

      for (i = 1; i < tr.length; i++) {
        td = tr[i].getElementsByTagName("td")[1]; // Title & desc col
        if (td) {
          txtValue = td.textContent || td.innerText;
          if (txtValue.toUpperCase().indexOf(filter) > -1) {
            tr[i].style.display = "";
          } else {
            tr[i].style.display = "none";
          }
        }       
      }
    }

    function validateEventForm(form) {
      document.getElementById('validation-errors').innerHTML = '';
      let errors = [];

      let stime = form.start_time.value;
      let etime = form.end_time.value;

      if (stime >= etime) {
        errors.push("End time must be after start time.");
      }

      const formDate = new Date(form.event_date.value);
      const today = new Date();
      today.setHours(0,0,0,0);
      
      // Allow editing past events nominally but add warning if trying to create past. 
      // Handled primarily by the HTML `min` attribute, but kept here as fallback.
      if (!form.event_id.value && formDate < today) {
         errors.push("Cannot create new events in the past.");
      }

      if (errors.length > 0) {
        let errorHtml = `<div class="alert alert-danger alert-dismissible" style="border-radius: var(--border-radius-md);">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4 style="margin-bottom: 10px;"><i class="icon fa fa-ban"></i> Error</h4>
            <ul style="padding-left: 20px; margin: 0;">${errors.map(err => `<li>${err}</li>`).join('')}</ul>
        </div>`;
        document.getElementById('validation-errors').innerHTML = errorHtml;
        return false;
      }
      return true;
    }

    function openAddModal() {
      $('#formModalTitle').text('Add New Event');
      $('#eventForm')[0].reset();
      $('#modal_event_id').val('');
      $('#eventFormModal').modal('show');
    }

    function openEditModal(data) {
      $('#formModalTitle').text('Update Event');
      $('#modal_event_id').val(data.id);
      $('#modal_title').val(data.title);
      $('#modal_date').val(data.event_date);
      $('#modal_stime').val(data.start_time);
      $('#modal_etime').val(data.end_time);
      $('#modal_desc').val(data.description);
      $('#eventFormModal').modal('show');
    }

    function confirmDelete(id) {
      if(confirm('Are you sure you want to cancel and delete this event?')) {
        window.location.href = 'events.php?delete=' + id;
      }
    }

    var r = document.getElementById("events");
    if (r) r.className += " active";
  </script>
</body>
</html>
