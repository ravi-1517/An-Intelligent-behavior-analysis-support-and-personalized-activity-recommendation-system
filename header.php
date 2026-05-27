<header class="app-header">
  <div class="header-title-section">
    <h1 class="header-page-title">
      <?php 
      // Dynamic Title Support
      $pageName = basename($_SERVER['PHP_SELF'], ".php");
      $titleMap = [
        'index' => 'Statistics',
        'student' => 'Student Directory',
        'teacher' => 'Teacher Directory',
        'parent' => 'Parent Directory',
        'subject' => 'Metrics',
        'class' => 'Class Room',
        'schedule' => 'Schedule',
        'attendance' => 'Attendance Management',
        'progress-hub' => 'Progress Hub',
        'exam' => 'Evaluation',
        'examresults' => 'Evaluation Results',
        'user' => 'User Operations',
        'notice' => 'System Notices',
        'resources' => 'Resource Hub'
      ];
      echo isset($titleMap[$pageName]) ? $titleMap[$pageName] : ucfirst($pageName);
      ?>
    </h1>
    <span class="header-breadcrumb">Pages / <?php echo isset($titleMap[$pageName]) ? $titleMap[$pageName] : ucfirst($pageName); ?></span>
  </div>

  <div class="header-actions">
    <!-- Notification Icon Placeholder -->
    <a href="#" style="color: var(--text-secondary); text-decoration: none;">
      <i class="fa fa-bell-o" style="font-size: 20px;"></i>
    </a>
    
    <!-- User Profile Link -->
    <a href="settings.php" style="text-decoration: none; color: inherit;">
      <div class="user-profile">
        <div class="user-info">
          <span class="user-name"><?php echo htmlspecialchars($_SESSION['user'] ?? 'User'); ?></span>
          <span class="user-role"><?php echo htmlspecialchars($_SESSION['role'] ?? 'Role'); ?></span>
        </div>
        <img src="dist/img/avatar5.png" alt="User Image">
      </div>
    </a>

    <!-- Logout -->
    <a href="logout.php" id="logout-btn" style="color: var(--error-color); margin-left: 10px; text-decoration: none;" title="Logout">
      <i class="fa fa-sign-out" style="font-size: 20px;"></i>
    </a>
  </div>
</header>

<script src="js/ui-utils.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Logout Confirmation
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            Confirm.show(
                'Sign Out', 
                'Are you sure you want to log out of TechAid?', 
                () => { window.location.href = 'logout.php'; },
                { confirmText: 'Yes, Sign Out', icon: 'sign-out' }
            );
        });
    }

    // 2. Session-based Toasts
    <?php if (isset($_SESSION['toast'])): ?>
        <?php 
        $toast = $_SESSION['toast'];
        $msg = is_array($toast) ? ($toast['message'] ?? $toast[0]) : $toast;
        $type = is_array($toast) ? ($toast['type'] ?? 'success') : 'success';
        unset($_SESSION['toast']); 
        ?>
        Toast.show("<?php echo addslashes($msg); ?>", "<?php echo $type; ?>");
    <?php endif; ?>
});
</script>