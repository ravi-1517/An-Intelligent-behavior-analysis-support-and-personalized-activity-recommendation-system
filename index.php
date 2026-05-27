<?php 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start(); 



include_once 'database.php';
if (!isset($_SESSION['user'])) {
  # code...
  header('Location:./login.php');
}
?>
<?php


//include_once 'database.php';

?>


<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Dashboard | TechAid</title>
  <link rel="icon" href="../img/favicon2.png">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  
  <!-- Modern Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Custom Modern Design System -->
  <link rel="stylesheet" href="css/style.css">
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .dashboard-charts {
      margin-top: 30px;
      display: grid;
      grid-template-columns: 1fr;
      gap: 25px;
    }
    @media (min-width: 1024px) {
      .dashboard-charts {
        grid-template-columns: 1.2fr 1fr;
      }
    }
    .chart-card {
      background: #fff;
      border-radius: 16px;
      padding: 25px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.05);
      border: 1px solid #edf2f7;
    }
    .chart-header {
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .chart-title {
      font-size: 1.1rem;
      font-weight: 700;
      color: #2d3748;
    }
    .chart-container {
      position: relative;
      height: 300px;
      width: 100%;
      display: flex;
      justify-content: center;
    }
    .quick-actions-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 15px;
      margin-top: 20px;
    }
    .quick-action-card {
      background: #fff;
      padding: 20px;
      border-radius: 12px;
      text-align: center;
      text-decoration: none;
      color: #2d3748;
      border: 1px solid #edf2f7;
      transition: all 0.2s;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 10px;
    }
    .quick-action-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
      border-color: var(--primary-color);
      color: var(--primary-color);
    }
    .quick-action-card i {
      font-size: 1.5rem;
      color: var(--primary-color);
    }
    .quick-action-card span {
      font-weight: 600;
      font-size: 0.9rem;
    }
  </style>
</head>

<body class="app-body">
<div class="app-container">
  <?php include_once 'sidebar.php'; ?>
  <?php include_once 'header.php'; ?>

  <main class="app-main">
 <div class="grid-4-col">
  <!-- Students -->
  <div class="metric-card">
    <div class="metric-icon indigo">
      <i class="fa fa-users"></i>
    </div>
    <div class="metric-info">
      <?php 
      $sql1="SELECT count(*) as a from student"; 
      $result = $conn->query($sql1);
      $students = ($result->num_rows > 0) ? $result->fetch_assoc()['a'] : 0;
      ?>
      <h3><?php echo $students; ?></h3>
      <p>Total Students</p>
    </div>
  </div>

  <!-- Teachers -->
  <div class="metric-card">
    <div class="metric-icon emerald">
      <i class="fa fa-black-tie"></i>
    </div>
    <div class="metric-info">
      <?php 
      $sql2="SELECT count(*) as a from teacher"; 
      $result = $conn->query($sql2);
      $teachers = ($result->num_rows > 0) ? $result->fetch_assoc()['a'] : 0;
      ?>
      <h3><?php echo $teachers; ?></h3>
      <p>Total Teachers</p>
    </div>
  </div>

  <!-- Subjects -->
  <div class="metric-card">
    <div class="metric-icon amber">
      <i class="fa fa-book"></i>
    </div>
    <div class="metric-info">
      <?php 
      $sql3="SELECT count(*) as a from subjects"; 
      $result = $conn->query($sql3);
      $subjects = ($result->num_rows > 0) ? $result->fetch_assoc()['a'] : 0;
      ?>
      <h3><?php echo $subjects; ?></h3>
      <p>Total Subjects</p>
    </div>
  </div>

  <!-- Parents -->
  <div class="metric-card">
    <div class="metric-icon rose">
      <i class="fa fa-female"></i>
    </div>
    <div class="metric-info">
      <?php 
      $sql4="SELECT count(*) as a from parent"; 
      $result = $conn->query($sql4);
      $parents = ($result->num_rows > 0) ? $result->fetch_assoc()['a'] : 0;
      ?>
      <h3><?php echo $parents; ?></h3>
      <p>Registered Parents</p>
    </div>
  </div>
</div>
 


  <!-- Attendance Chart Section -->
  <div class="dashboard-charts">
    <div class="chart-card">
      <div class="chart-header">
        <h3 class="chart-title">Today's Attendance Overview</h3>
        <span class="badge" style="background: #ebf8ff; color: #3182ce; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
          <?php echo date('M d, Y'); ?>
        </span>
      </div>
      
      <?php
      $isAdmin = ($_SESSION['role'] === 'Admin');
      $teacher_uid = $_SESSION['uid'] ?? 0;
      $today = date('Y-m-d');
      
      // 1. Determine Target Classrooms
      $targetClasses = [];
      if ($isAdmin) {
          $c_res = $conn->query("SELECT hno FROM classroom");
          while($row = $c_res->fetch_assoc()) $targetClasses[] = $row['hno'];
      } else {
          $t_res = $conn->query("SELECT class_id FROM teacher WHERE tid = '$teacher_uid'");
          if ($row = $t_res->fetch_assoc()) $targetClasses[] = $row['class_id'];
      }
      
      $presentCount = 0;
      $absentCount = 0;
      $notMarkedCount = 0;
      
      if (!empty($targetClasses)) {
          $classListId = implode(',', array_map('intval', $targetClasses));
          
          // Total students in these classes
          $total_res = $conn->query("SELECT sid FROM student WHERE classroom IN ($classListId)");
          $studentIds = [];
          while($row = $total_res->fetch_assoc()) $studentIds[] = $row['sid'];
          
          if (!empty($studentIds)) {
              $studentList = implode(',', $studentIds);
              
              // Get marked records for today
              $marked_sql = "SELECT r.student_id, r.status 
                            FROM attendance_record r
                            JOIN attendance_session s ON r.session_id = s.id
                            WHERE s.date = '$today' AND r.student_id IN ($studentList)";
              $marked_res = $conn->query($marked_sql);
              
              $markedIds = [];
              while($row = $marked_res->fetch_assoc()) {
                  $markedIds[] = $row['student_id'];
                  if ($row['status'] === 'Present' || $row['status'] === 'Late') {
                      $presentCount++;
                  } else {
                      $absentCount++;
                  }
              }
              
              $notMarkedCount = count($studentIds) - count($markedIds);
          }
      }
      ?>

      <div class="chart-container">
        <canvas id="attendanceChart"></canvas>
      </div>
    </div>

    <?php if ($isAdmin): ?>
    <!-- Quick Actions for Admin -->
    <div class="chart-card">
      <div class="chart-header">
        <h3 class="chart-title"><i class="fa fa-bolt" style="color:var(--primary-color);"></i> Quick Access</h3>
      </div>
      <div class="quick-actions-grid">
        <a href="student.php?add=true" class="quick-action-card">
          <i class="fa fa-user-plus"></i>
          <span>Add Student</span>
        </a>
        <a href="teacher.php?add=true" class="quick-action-card">
          <i class="fa fa-black-tie"></i>
          <span>Add Teacher</span>
        </a>
        <a href="class.php?add=true" class="quick-action-card">
          <i class="fa fa-bank"></i>
          <span>Add Class</span>
        </a>
      </div>
    </div>
    <?php endif; ?>

    <!-- Today's Schedule (Visible only to Teachers) -->
    <?php if (!$isAdmin): ?>
    <div class="chart-card">
      <div class="chart-header">
        <h3 class="chart-title">Today's Schedule</h3>
        <a href="schedule.php" class="badge" style="background: #f0fff4; color: #2f855a; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; text-decoration: none; border: 1px solid #dcfce7;">
          View All <i class="fa fa-arrow-right" style="margin-left: 5px;"></i>
        </a>
      </div>

      <div class="schedule-list" style="margin-top: 10px; max-height: 300px; overflow-y: auto;">
        <?php
        $dayName = date('l'); // Current day
        
        // Find schedule items
        // Get teacher's class
        $t_res = $conn->query("SELECT class_id FROM teacher WHERE tid = '$teacher_uid'");
        $t_row = $t_res->fetch_assoc();
        $t_class = $t_row['class_id'] ?? 0;
        
        $sched_sql = "SELECT s.*, c.title as class_name 
                     FROM schedule s 
                     JOIN classroom c ON s.class = c.hno 
                     WHERE s.day = '$dayName' AND s.class = '$t_class' 
                     ORDER BY s.stime ASC";
        
        $sched_res = $conn->query($sched_sql);
        if ($sched_res && $sched_res->num_rows > 0):
            while($item = $sched_res->fetch_assoc()):
                $startTime = date('h:i A', strtotime($item['stime']));
                $endTime = date('h:i A', strtotime($item['etime']));
        ?>
            <div class="schedule-item-row" style="display: flex; align-items: flex-start; gap: 15px; padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                <div class="time-box" style="min-width: 80px; text-align: center;">
                    <div style="font-size: 0.85rem; font-weight: 700; color: #2d3748;"><?php echo $startTime; ?></div>
                    <div style="font-size: 0.75rem; color: #718096;"><?php echo $endTime; ?></div>
                </div>
                <div class="item-content" style="flex: 1;">
                    <div style="font-weight: 600; color: #2d3748; margin-bottom: 2px;"><?php echo htmlspecialchars($item['subject']); ?></div>
                    <div style="font-size: 0.8rem; color: #718096; display: flex; align-items: center; gap: 5px;">
                        <i class="fa fa-bank" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($item['class_name']); ?>
                    </div>
                </div>
                <div class="item-icon" style="color: #cbd5e1;">
                    <i class="fa fa-chevron-right" style="font-size: 0.8rem;"></i>
                </div>
            </div>
        <?php 
            endwhile;
        else:
        ?>
            <div style="text-align: center; padding: 40px 20px; color: #a0aec0;">
                <div style="margin-bottom: 15px; opacity: 0.2;">
                    <i class="fa fa-calendar-o" style="font-size: 3rem;"></i>
                </div>
                <p style="font-size: 0.95rem; font-weight: 500;">No sessions scheduled for today.</p>
                <p style="font-size: 0.8rem; margin-top: 5px;">Enjoy your free time!</p>
            </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  
  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Present/Late', 'Absent', 'Not Marked Yet'],
                datasets: [{
                    data: [<?php echo $presentCount; ?>, <?php echo $absentCount; ?>, <?php echo $notMarkedCount; ?>],
                    backgroundColor: [
                        '#10b981', // Emerald
                        '#ef4444', // Red
                        '#cbd5e1'  // Slate 300
                    ],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 20,
                            font: {
                                family: "'DM Sans', sans-serif",
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) label += ': ';
                                label += context.raw;
                                return label;
                            }
                        }
                    }
                }
            }
        });
    });
  </script>
    </main>

  <!-- Main Footer -->
   <?php include_once 'footer.php'; ?>

</div>
<!-- ./app-container -->

<script>
    var r = document.getElementById("stat"); 
    if (r) r.classList.add("active"); 
</script>

</body>
</html>