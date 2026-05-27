<aside class="app-sidebar">
  <a href="./" class="sidebar-brand">
    <span style="color: var(--primary-color);">TECH</span>AID
  </a>

  <ul class="nav-menu">
    <?php 
    $currentPage = basename($_SERVER['PHP_SELF']); 
    ?>
    <li class="nav-item <?php echo ($currentPage == 'index.php' || $currentPage == '') ? 'active' : ''; ?>" id="stat">
      <a href="./" class="nav-link"><i class="fa fa-bar-chart-o"></i> Statistics</a>
    </li>

    <?php if(isset($_SESSION['role']) && in_array($_SESSION['role'], ['Teacher', 'Admin'])): ?>
      <li class="nav-item <?php echo ($currentPage == 'student.php') ? 'active' : ''; ?>" id="new">
        <a href="./student.php" class="nav-link"><i class="fa fa-users"></i> Student</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'teacher.php') ? 'active' : ''; ?>" id="teacher">
        <a href="./teacher.php" class="nav-link"><i class="fa fa-black-tie"></i> Teacher</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'parent.php') ? 'active' : ''; ?>" id="parent">
        <a href="./parent.php" class="nav-link"><i class="fa fa-female"></i> Parents</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'subject.php') ? 'active' : ''; ?>" id="subject">
        <a href="./subject.php" class="nav-link"><i class="fa fa-book"></i> Metrics</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'class.php') ? 'active' : ''; ?>" id="class">
        <a href="./class.php" class="nav-link"><i class="fa fa-bank"></i> Class Room</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'schedule.php') ? 'active' : ''; ?>" id="schedule">
        <a href="./schedule.php" class="nav-link"><i class="fa fa-calendar-o"></i> Schedule</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'attendance.php') ? 'active' : ''; ?>" id="attendance">
        <a href="./attendance.php" class="nav-link"><i class="fa fa-check"></i> Attendance</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'progress-hub.php') ? 'active' : ''; ?>" id="examresults">
        <a href="./progress-hub.php" class="nav-link"><i class="fa fa-graduation-cap"></i> Progress Hub</a>
      </li>
      <?php if ($_SESSION['role'] === 'Admin'): ?>
      <li class="nav-item <?php echo ($currentPage == 'user.php') ? 'active' : ''; ?>" id="user">
        <a href="./user.php" class="nav-link"><i class="fa fa-user-plus"></i> Users</a>
      </li>
      <?php endif; ?>
      <li class="nav-item <?php echo ($currentPage == 'notice.php') ? 'active' : ''; ?>" id="notice">
        <a href="./notice.php" class="nav-link"><i class="fa fa-envelope-o"></i> Notice</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'resources.php') ? 'active' : ''; ?>" id="resources">
        <a href="./resources.php" class="nav-link"><i class="fa fa-book"></i> Resource Hub</a>
      </li>
    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] == 'Parent'): ?>
      <li class="nav-item <?php echo ($currentPage == 'student-par.php') ? 'active' : ''; ?>" id="student-par">
        <a href="./student-par.php" class="nav-link"><i class="fa fa-users"></i> Student</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'notice-role.php') ? 'active' : ''; ?>" id="notice-role">
        <a href="./notice-role.php" class="nav-link"><i class="fa fa-envelope-o"></i> Notice</a>
      </li>
      <li class="nav-item <?php echo ($currentPage == 'examresults-par.php') ? 'active' : ''; ?>" id="examresults-par">
        <a href="./examresults-par.php" class="nav-link"><i class="fa fa-graduation-cap"></i> Exam Results</a>
      </li>
    <?php endif; ?>
    
    <li class="nav-item <?php echo ($currentPage == 'settings.php') ? 'active' : ''; ?>" id="settings">
      <a href="./settings.php" class="nav-link"><i class="fa fa-cog"></i> Settings</a>
    </li>
  </ul>
</aside>