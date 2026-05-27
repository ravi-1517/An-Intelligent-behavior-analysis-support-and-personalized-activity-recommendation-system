<?php
session_start();
include_once 'database.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$email = $_SESSION['email'];
$role = $_SESSION['role'];
$user_name = $_SESSION['user'];

// Fetch User Data based on role
$userData = [];
if ($role === 'Teacher' || $role === 'Admin') {
    $res = $conn->query("SELECT * FROM teacher WHERE email = '$email'");
    if ($res && $row = $res->fetch_assoc()) {
        $userData = $row;
    }
} elseif ($role === 'Parent') {
    $res = $conn->query("SELECT * FROM parent WHERE email = '$email'");
    if ($res && $row = $res->fetch_assoc()) {
        $userData = $row;
    }
}

// Handle Profile Update
if (isset($_POST['update_profile'])) {
    $fname = $conn->real_escape_string($_POST['fname']);
    $lname = $conn->real_escape_string($_POST['lname']);
    $contact = $conn->real_escape_string($_POST['contact']);
    $address = $conn->real_escape_string($_POST['address']);

    if ($role === 'Teacher' || $role === 'Admin') {
        $sql = "UPDATE teacher SET fname='$fname', lname='$lname', contact='$contact', address='$address' WHERE email='$email'";
    } else {
        $sql = "UPDATE parent SET fname='$fname', lname='$lname', contact='$contact', address='$address' WHERE email='$email'";
    }

    if ($conn->query($sql)) {
        $_SESSION['user'] = $fname . " " . $lname;
        $_SESSION['toast'] = ['message' => 'Profile updated successfully!', 'type' => 'success'];
    } else {
        $_SESSION['toast'] = ['message' => 'Error updating profile: ' . $conn->error, 'type' => 'error'];
    }
    header('Location: settings.php');
    exit;
}

// Handle Password Change
if (isset($_POST['change_password'])) {
    $current_pw = $_POST['current_password'];
    $new_pw = $_POST['new_password'];
    $confirm_pw = $_POST['confirm_password'];

    // Verify current password
    $res = $conn->query("SELECT password FROM user WHERE email = '$email'");
    $user = $res->fetch_assoc();

    if ($user['password'] !== $current_pw) {
        $_SESSION['toast'] = ['message' => 'Current password is incorrect.', 'type' => 'error'];
    } elseif ($new_pw !== $confirm_pw) {
        $_SESSION['toast'] = ['message' => 'New passwords do not match.', 'type' => 'error'];
    } else {
        $sql = "UPDATE user SET password='$new_pw' WHERE email='$email'";
        if ($conn->query($sql)) {
            $_SESSION['toast'] = ['message' => 'Password changed successfully!', 'type' => 'success'];
        } else {
            $_SESSION['toast'] = ['message' => 'Error changing password.', 'type' => 'error'];
        }
    }
    header('Location: settings.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Account Settings | TechAid</title>
    <link rel="icon" href="../img/favicon2.png">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .settings-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .settings-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            border: 1px solid #edf2f7;
            overflow: hidden;
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 500px;
        }
        .settings-sidebar {
            background: #f8fafc;
            border-right: 1px solid #edf2f7;
            padding: 20px 0;
        }
        .settings-nav-item {
            padding: 12px 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
            cursor: pointer;
            border-left: 3px solid transparent;
        }
        .settings-nav-item i {
            font-size: 1.1rem;
            width: 20px;
        }
        .settings-nav-item.active {
            color: var(--primary-color);
            background: #eff6ff;
            border-left-color: var(--primary-color);
        }
        .settings-nav-item:hover:not(.active) {
            background: #f1f5f9;
            color: #1e293b;
        }
        .settings-content {
            padding: 40px;
        }
        .section-pane {
            display: none;
        }
        .section-pane.active {
            display: block;
            animation: fadeIn 0.3s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .settings-header {
            margin-bottom: 30px;
        }
        .settings-header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: #0f172a;
        }
        .settings-header p {
            margin: 5px 0 0;
            color: #64748b;
            font-size: 0.9rem;
        }
        .profile-preview {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid #f1f5f9;
        }
        .avatar-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--primary-color);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 700;
        }
        @media (max-width: 768px) {
            .settings-card {
                grid-template-columns: 1fr;
            }
            .settings-sidebar {
                border-right: none;
                border-bottom: 1px solid #edf2f7;
                display: flex;
                padding: 10px;
                overflow-x: auto;
            }
            .settings-nav-item {
                border-left: none;
                border-bottom: 3px solid transparent;
                padding: 10px 20px;
                white-space: nowrap;
            }
            .settings-nav-item.active {
                border-bottom-color: var(--primary-color);
            }
            .settings-content {
                padding: 25px;
            }
        }
    </style>
</head>
<body class="app-body">
<div class="app-container">
    <?php include_once 'sidebar.php'; ?>
    <?php include_once 'header.php'; ?>

    <main class="app-main">
        <div class="settings-container">
            <div class="settings-card">
                <div class="settings-sidebar">
                    <div class="settings-nav-item active" onclick="switchPane('profile', this)">
                        <i class="fa fa-user-circle"></i> Profile
                    </div>
                    <div class="settings-nav-item" onclick="switchPane('security', this)">
                        <i class="fa fa-shield"></i> Security
                    </div>
                </div>

                <div class="settings-content">
                    <!-- Profile Pane -->
                    <div id="profile-pane" class="section-pane active">
                        <div class="settings-header">
                            <h2>Profile Information</h2>
                            <p>Update your personal details and contact information.</p>
                        </div>
                        
                        <div class="profile-preview">
                            <div class="avatar-large">
                                <?php 
                                $initials = strtoupper(substr($userData['fname'] ?? 'U', 0, 1) . substr($userData['lname'] ?? '', 0, 1));
                                echo $initials;
                                ?>
                            </div>
                            <div>
                                <h3 style="margin:0;"><?php echo htmlspecialchars($user_name); ?></h3>
                                <p style="margin:5px 0 0; color:#64748b; font-size:0.9rem;"><?php echo htmlspecialchars($email); ?></p>
                            </div>
                        </div>

                        <form method="POST" class="modern-form">
                            <div class="form-row">
                                <div class="form-group-modern">
                                    <label>First Name</label>
                                    <input type="text" name="fname" class="modern-input" value="<?php echo htmlspecialchars($userData['fname'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group-modern">
                                    <label>Last Name</label>
                                    <input type="text" name="lname" class="modern-input" value="<?php echo htmlspecialchars($userData['lname'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="form-group-modern">
                                <label>Contact Number</label>
                                <input type="text" name="contact" class="modern-input" value="<?php echo htmlspecialchars($userData['contact'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group-modern">
                                <label>Home Address</label>
                                <textarea name="address" class="modern-input" rows="3" required><?php echo htmlspecialchars($userData['address'] ?? ''); ?></textarea>
                            </div>
                            <div style="margin-top: 20px;">
                                <button type="submit" name="update_profile" class="btn-modern">Save Changes</button>
                            </div>
                        </form>
                    </div>

                    <!-- Security Pane -->
                    <div id="security-pane" class="section-pane">
                        <div class="settings-header">
                            <h2>Security Settings</h2>
                            <p>Manage your account password and security preferences.</p>
                        </div>

                        <form method="POST" class="modern-form">
                            <div class="form-group-modern" style="margin-bottom: 25px;">
                                <label>Current Password</label>
                                <input type="password" name="current_password" class="modern-input" required placeholder="••••••••">
                            </div>
                            
                            <div style="padding-top: 15px; border-top: 1px solid #f1f5f9; margin-top: 15px;">
                                <div class="form-group-modern">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" class="modern-input" required placeholder="••••••••">
                                </div>
                                <div class="form-group-modern">
                                    <label>Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="modern-input" required placeholder="••••••••">
                                </div>
                            </div>

                            <div style="margin-top: 25px;">
                                <button type="submit" name="change_password" class="btn-modern" style="background: #1e293b; border-color: #1e293b;">Update Password</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include_once 'footer.php'; ?>
</div>

<script>
    function switchPane(paneId, element) {
        // Update Nav
        document.querySelectorAll('.settings-nav-item').forEach(item => {
            item.classList.remove('active');
        });
        element.classList.add('active');

        // Update Panes
        document.querySelectorAll('.section-pane').forEach(pane => {
            pane.classList.remove('active');
        });
        document.getElementById(paneId + '-pane').classList.add('active');
    }
</script>
</body>
</html>
