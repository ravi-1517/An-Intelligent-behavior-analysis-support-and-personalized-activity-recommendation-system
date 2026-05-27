<?php session_start();
include_once 'database.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
  header('Location:./logout.php');
}

$pid = $fname = $lname = $nic = $address = $contact = $occupation = $gender = $email = "";
$openModal = false;

if (isset($_GET['update'])) {
  $update = "SELECT * FROM parent WHERE pid=" . (int)$_GET['update'];
  $result = $conn->query($update);
  if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
      $pid = $row['pid'];
      $nic = $row['nic'];
      $fname = $row['fname'];
      $lname = $row['lname'];
      $contact = $row['contact'];
      $occupation = $row['job'];
      $gender = $row['gender'];
      $address = $row['address'];
      $email = $row['email'];
    }
    $openModal = true;
  }
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

// Handle Add
if (isset($_POST['submit'])) {
  $nic = $conn->real_escape_string($_POST['nic']);
  $fn = $conn->real_escape_string($_POST['fname']);
  $ln = $conn->real_escape_string($_POST['lname']);
  $gn = $conn->real_escape_string($_POST['gender']);
  $ad = $conn->real_escape_string($_POST['address']);
  $em = $conn->real_escape_string($_POST['email']);
  $jb = $conn->real_escape_string($_POST['job']);
  $ct = $conn->real_escape_string($_POST['contact']);
  try {
    $sql = "INSERT INTO parent (fname,lname,address,gender,job,contact,nic,email) VALUES ('$fn','$ln','$ad','$gn','$jb','$ct','$nic','$em')";
    if ($conn->query($sql) === TRUE) {
      $_SESSION['toast'] = ['message' => 'Parent added successfully!', 'type' => 'success'];
      header('Location: parent.php');
      exit;
    }
  } catch (Exception $e) {}
}

// Handle Update
if (isset($_POST['submit_update'])) {
  $uid = (int)$_POST['pid'];
  $nic = $conn->real_escape_string($_POST['nic']);
  $fn = $conn->real_escape_string($_POST['fname']);
  $ln = $conn->real_escape_string($_POST['lname']);
  $gn = $conn->real_escape_string($_POST['gender']);
  $ad = $conn->real_escape_string($_POST['address']);
  $em = $conn->real_escape_string($_POST['email']);
  $jb = $conn->real_escape_string($_POST['job']);
  $ct = $conn->real_escape_string($_POST['contact']);
  try {
    $sql = "UPDATE parent SET fname='$fn', lname='$ln', address='$ad', gender='$gn', job='$jb', contact='$ct', email='$em', nic='$nic' WHERE pid=$uid";
    if ($conn->query($sql) === TRUE) {
      $_SESSION['toast'] = ['message' => 'Parent updated successfully!', 'type' => 'success'];
      header('Location: parent.php');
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
  <title>Parent Management | TechAid</title>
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
          <h2 class="card-title">All Parents</h2>
          <div style="display: flex; gap: 15px; align-items: center;">
            <form method="GET" action="parent.php" style="display: flex; align-items: center; gap: 8px; margin: 0;">
              <input type="text" class="modern-input" name="search" placeholder="Search parents..." value="<?php echo htmlspecialchars($search); ?>" style="width: 200px; padding: 8px 12px; height: 38px;">
              <button class="btn-icon-only" type="submit" style="height: 38px; width: 38px;"><i class="fa fa-search"></i></button>
              <?php if ($search): ?>
                <a href="parent.php" class="btn-icon-only" style="height: 38px; width: 38px; display: flex; align-items: center; justify-content: center;"><i class="fa fa-times"></i></a>
              <?php endif; ?>
            </form>
            <button class="btn-modern" onclick="setAddMode(); document.getElementById('parentModal').showModal();" style="white-space: nowrap;">
              <i class="fa fa-plus"></i> Add Parent
            </button>
          </div>
        </div>
        <div class="card-body">
        <div class="card-body">
        <div class="table-responsive-modern">
                <table class="modern-table">
                  <thead>
                    <tr>
                      <th>Parent ID</th>
                      <th>Full Name</th>
                      <th>NIC</th>
                      <th>Gender</th>
                      <th>Address</th>
                      <th>Contact</th>
                      <th>Occupation</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                    <?php
                    if ($search != '') {
                      $sql = "SELECT * FROM parent WHERE fname LIKE '%$search%' OR lname LIKE '%$search%' OR CONCAT(fname,' ',lname) LIKE '%$search%'";
                    } else {
                      $sql = "SELECT * FROM parent";
                    }
                    $result = $conn->query($sql);
                    if ($result->num_rows > 0) {
                      while ($row = $result->fetch_assoc()) {
                        echo "<tr>
                          <td>" . $row["pid"] . "</td>
                          <td>" . htmlspecialchars($row["fname"] . " " . $row["lname"]) . "</td>
                          <td>" . htmlspecialchars($row["nic"]) . "</td>
                          <td>" . $row["gender"] . "</td>
                          <td>" . htmlspecialchars($row["address"]) . "</td>
                          <td>" . $row["contact"] . "</td>
                          <td>" . htmlspecialchars($row["job"]) . "</td>
                          <td>
                             <div class='dropdown-dots'>
                                <button class='btn-dots' type='button'><i class='fa fa-ellipsis-v'></i></button>
                                <div class='dropdown-menu-custom'>
                                    <a href='parent.php?update={$row["pid"]}'><i class='fa fa-pencil text-warning'></i> Edit</a>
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
        </div>
      </div>
    </main>

    <!-- Parent Modal -->
    <dialog id="parentModal" class="modern-dialog">
      <div class="dialog-header">
        <h3 id="parentModalLabel">
          <?php echo $openModal ? "Update Parent" : "Add Parent"; ?>
        </h3>
        <button type="button" class="btn-icon-only" onclick="document.getElementById('parentModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
      </div>
      <form role="form" method="POST" onsubmit="return validateParentForm(this)">
        <div class="dialog-body">
          <div id="validation-errors" style="margin-bottom: 20px;"></div>
          <input type="hidden" name="pid" value="<?php echo (int)$pid; ?>">
          
          <div class="form-row">
              <div class="form-group-modern">
                <label>First Name</label>
                <input name="fname" id="modal_fname" type="text" class="modern-input" placeholder="Enter First Name" required value="<?php echo htmlspecialchars($fname); ?>">
              </div>
              <div class="form-group-modern">
                <label>Last Name</label>
                <input name="lname" id="modal_lname" type="text" class="modern-input" placeholder="Enter Last Name" required value="<?php echo htmlspecialchars($lname); ?>">
              </div>
          </div>
          <div class="form-row">
              <div class="form-group-modern">
                <label>National Identity Card</label>
                <input name="nic" id="modal_nic" type="text" class="modern-input" placeholder="Enter NIC" required value="<?php echo htmlspecialchars($nic); ?>">
              </div>
              <div class="form-group-modern">
                <label>Gender</label>
                <div class="radio-group" style="padding-top:10px;">
                  <label><input type="radio" name="gender" value="Male" <?php if ($gender == 'Male' || !$openModal) echo 'checked'; ?>> Male</label>
                  <label><input type="radio" name="gender" value="Female" <?php if ($gender == 'Female') echo 'checked'; ?>> Female</label>
                </div>
              </div>
          </div>
          <div class="form-row">
              <div class="form-group-modern">
                <label>Email Address</label>
                <input name="email" id="modal_email" type="email" class="modern-input" placeholder="Enter Email" required value="<?php echo htmlspecialchars($email); ?>">
              </div>
              <div class="form-group-modern">
                <label>Contact</label>
                <input name="contact" id="modal_contact" type="text" class="modern-input" placeholder="Enter Contact No" required value="<?php echo htmlspecialchars($contact); ?>">
              </div>
          </div>
          <div class="form-group-modern">
            <label>Address</label>
            <textarea name="address" id="modal_address" class="modern-input" rows="2"><?php echo htmlspecialchars($address); ?></textarea>
          </div>
          <div class="form-group-modern">
            <label>Occupation</label>
            <input name="job" id="modal_job" type="text" class="modern-input" placeholder="Enter Occupation" required value="<?php echo htmlspecialchars($occupation); ?>">
          </div>
        </div>
        <div class="dialog-footer">
          <button type="button" class="btn-outline-secondary" onclick="document.getElementById('parentModal').close()">Cancel</button>
          <?php if ($openModal): ?>
            <button type="submit" name="submit_update" value="submit" class="btn-modern">Update Parent</button>
          <?php else: ?>
            <button type="submit" name="submit" value="submit" class="btn-modern">Add Parent</button>
          <?php endif; ?>
        </div>
      </form>
    </dialog>

    <?php include_once 'footer.php'; ?>
  </div>


  <script>
    var r = document.getElementById("parent");
    if (r) r.classList.add("active");

    function toggleDropdown(btn) {
      btn.parentElement.classList.toggle('open');
    }
    document.addEventListener('click', function(e) {
      if (!e.target.closest('.dropdown-dots')) {
        document.querySelectorAll('.dropdown-dots').forEach(d => d.classList.remove('open'));
      }
    });

    function setAddMode() {
      document.getElementById('parentModalLabel').innerText = 'Add Parent';
      document.getElementById('modal_fname').value = '';
      document.getElementById('modal_lname').value = '';
      document.getElementById('modal_nic').value = '';
      document.getElementById('modal_email').value = '';
      document.getElementById('modal_address').value = '';
      document.getElementById('modal_contact').value = '';
      document.getElementById('modal_job').value = '';
      document.querySelector('input[name="gender"][value="Male"]').checked = true;
      document.getElementById('validation-errors').innerHTML = '';
    }

    <?php if ($openModal): ?>
    document.addEventListener('DOMContentLoaded', function() { document.getElementById('parentModal').showModal(); });
    <?php endif; ?>

    function validateParentForm(form) {
      const errorContainer = document.getElementById('validation-errors');
      errorContainer.innerHTML = '';
      let errors = [];

      const nicValue = form.nic.value.trim();
      if (!/^([0-9]{9}[vV]|[0-9]{12})$/.test(nicValue)) {
        errors.push("<strong>NIC Error:</strong> Use 9 digits + 'V' or exactly 12 digits.");
      }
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
      </script>
    </main>
    <?php include_once 'footer.php'; ?>
  </div>
  <script src="dist/js/standard-actions.js"></script>
</body>
</html>