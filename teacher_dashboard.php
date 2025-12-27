<?php
// ... (Your PHP session and connection logic remains unchanged) ...
session_start();
require 'connection.php';
if (!isset($_SESSION['TeacherID'])) { header("Location: login.php"); exit(); }
$teacherId = $_SESSION['TeacherID'];
$welcomeName = "Teacher";
$nameSql = "SELECT name FROM signupteacher WHERE TeacherID = ?";
$stmt_name = mysqli_prepare($con, $nameSql);
if ($stmt_name) {
  mysqli_stmt_bind_param($stmt_name, "s", $teacherId);
  mysqli_stmt_execute($stmt_name);
  $resultName = mysqli_stmt_get_result($stmt_name);
  if ($rowName = mysqli_fetch_assoc($resultName)) {
    $fullName = htmlspecialchars($rowName['name']);
    $firstName = strtoupper(explode(' ', $fullName)[0]);
    $welcomeName = "Mr. " . $firstName;
  }
  mysqli_stmt_close($stmt_name);
}

// Stats query remains unchanged
$sql_stats = " SELECT COUNT(DISTINCT td.StudentID) as total_students, ( SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) / NULLIF(SUM(CASE WHEN a.status IN ('Present', 'Absent') THEN 1 ELSE 0 END), 0) ) * 100 as average_attendance, ( SELECT COUNT(student_id) FROM ( SELECT a2.student_id, (SUM(CASE WHEN a2.status = 'Present' THEN 1 ELSE 0 END) * 100.0) / NULLIF(SUM(CASE WHEN a2.status IN ('Present', 'Absent') THEN 1 ELSE 0 END), 0) as att_percent FROM attendance a2 WHERE a2.teacher_id = ? GROUP BY a2.student_id HAVING att_percent < 75 ) as low_att_students ) as low_attendance_count FROM teacherdashboard td LEFT JOIN attendance a ON td.StudentID = a.student_id AND a.teacher_id = td.TeacherID WHERE td.TeacherID = ? ";
$stmt_stats = mysqli_prepare($con, $sql_stats);
mysqli_stmt_bind_param($stmt_stats, "ss", $teacherId, $teacherId);
mysqli_stmt_execute($stmt_stats);
$result_stats = mysqli_stmt_get_result($stmt_stats);
$stats = mysqli_fetch_assoc($result_stats);
$totalStudents = $stats['total_students'] ?? 0;
$averageAttendance = $stats['average_attendance'] ?? 0;
$lowAttendanceCount = $stats['low_attendance_count'] ?? 0;

// --- MODIFIED: Updated Top Performers query to include all subjects ---
$topPerformers = [];
$sql_top = "SELECT name, (
                (
                    CAST(eecMarks AS UNSIGNED) +
                    CAST(PTISMarks AS UNSIGNED) +
                    CAST(CHEMMarks AS UNSIGNED) +
                    CAST(PPMarks AS UNSIGNED) +
                    CAST(`FAI Marks` AS UNSIGNED) +
                    CAST(`PP LAB Marks` AS UNSIGNED) +
                    CAST(`FAI LAB Marks` AS UNSIGNED)
                ) / 7
            ) as average_score
            FROM teacherdashboard
            WHERE TeacherID = ?
            ORDER BY average_score DESC
            LIMIT 5";
$stmt_top = mysqli_prepare($con, $sql_top);
mysqli_stmt_bind_param($stmt_top, "s", $teacherId);
mysqli_stmt_execute($stmt_top);
$result_top = mysqli_stmt_get_result($stmt_top);
if ($result_top) { while ($row = mysqli_fetch_assoc($result_top)) { $topPerformers[] = $row; } }

// Low attendance query remains unchanged
$lowAttendanceStudents = [];
$sql_low_att = " SELECT td.name, ( SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN a.status IN ('Present', 'Absent') THEN 1 ELSE 0 END), 0) ) as Attendance FROM teacherdashboard td JOIN attendance a ON td.StudentID = a.student_id WHERE td.TeacherID = ? GROUP BY td.StudentID, td.name HAVING Attendance < 75 ORDER BY Attendance ASC LIMIT 5 ";
$stmt_low_att = mysqli_prepare($con, $sql_low_att);
mysqli_stmt_bind_param($stmt_low_att, "s", $teacherId);
mysqli_stmt_execute($stmt_low_att);
$result_low_att = mysqli_stmt_get_result($stmt_low_att);
if ($result_low_att) { while ($row = mysqli_fetch_assoc($result_low_att)) { $lowAttendanceStudents[] = $row; } }

// --- MODIFIED: Updated Subject Averages query to include all subjects ---
$sql_subjects = "SELECT
                    AVG(CAST(eecMarks AS UNSIGNED)) as avg_eec,
                    AVG(CAST(PTISMarks AS UNSIGNED)) as avg_ptis,
                    AVG(CAST(CHEMMarks AS UNSIGNED)) as avg_chem,
                    AVG(CAST(PPMarks AS UNSIGNED)) as avg_pp,
                    AVG(CAST(`FAI Marks` AS UNSIGNED)) as avg_fai,
                    AVG(CAST(`PP LAB Marks` AS UNSIGNED)) as avg_pp_lab,
                    AVG(CAST(`FAI LAB Marks` AS UNSIGNED)) as avg_fai_lab
                 FROM teacherdashboard WHERE TeacherID = ?";
$stmt_subjects = mysqli_prepare($con, $sql_subjects);
mysqli_stmt_bind_param($stmt_subjects, "s", $teacherId);
mysqli_stmt_execute($stmt_subjects);
$result_subjects = mysqli_stmt_get_result($stmt_subjects);
$subjectAverages = mysqli_fetch_assoc($result_subjects);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Teacher Dashboard - Sxplorer</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Caveat+Brush&family=Gugi&family=Grandstander&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <style>
    /* All CSS remains unchanged */
    :root {
      --bg-dark: #1e272e;
      --primary: #1abc9c;
      --text: #ecf0f1;
      --text-dark: #2c3e50;
      --text-light: #7f8c8d;
      --blue: #3498db;
      --red: #e74c3c;
      --border-color: #ecf0f1;
      --accent-yellow: #f1c40f;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { background-image: url('front 2.jpg'); display: flex; font-family: "Poppins", sans-serif; background-size: cover; background-attachment: fixed; background-position: center; margin: 0; }
    .sidebar { width: 250px; background-color: #1ed497; height: 100vh; position: fixed; padding-top: 30px; display: flex; flex-direction: column; }
    .sidebar h2 { font-family: "Bagel Fat One", cursive; color: var(--text); text-align: center; margin-bottom: 30px; font-size: 26px; letter-spacing: 1px; }
    .sidebar a { color: var(--text); padding: 15px 25px; text-decoration: none; font-size: 16px; font-family: "Gugi", sans-serif; display: flex; align-items: center; transition: all 0.3s ease; border-left: 4px solid transparent; }
    .sidebar a i { margin-right: 12px; font-size: 18px; width: 20px; text-align: center; }
    .sidebar a:hover, .sidebar a.active { background-color: #34495e; border-left: 4px solid var(--bg-dark); }
    .main-content { margin: 20px 20px 20px 270px; padding: 30px; flex: 1; background-color: rgba(255, 255, 255, 0.95); border-radius: 10px; overflow-y: auto; height: calc(100vh - 40px); }
    hr { border: 0; height: 1px; background-color: #ddd; margin: 25px 0; }
    .main-content h1 { font-family: "Poppins", sans-serif; font-size: 24px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px; }
    .main-content p { font-family: "Poppins", sans-serif; font-size: 16px; color: var(--text-light); }
    .stats-container { display: flex; gap: 25px; margin-top: 25px; margin-bottom: 25px; }
    .stat-card { background-color: #fff; padding: 20px; border-radius: 12px; text-align: center; flex: 1; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); border: 1px solid var(--border-color); }
    .stat-card i { font-size: 28px; margin-bottom: 12px; }
    .stat-card .icon-students { color: var(--blue); }
    .stat-card .icon-attendance { color: var(--primary); }
    .stat-card .icon-warning { color: var(--red); }
    .stat-card .number { font-family: "Poppins", sans-serif; font-size: 32px; font-weight: 700; color: var(--text-dark); }
    .stat-card .label { font-family: "Poppins", sans-serif; font-size: 14px; color: var(--text-light); margin-top: 5px; }
    .tables-container { display: flex; gap: 30px; margin-bottom: 30px; }
    .data-table-container { flex: 1; background-color: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); border: 1px solid var(--border-color); }
    .data-table-container h3 { font-family: 'Poppins', sans-serif; font-size: 18px; font-weight: 600; color: var(--text-dark); margin: 0 0 15px 0; padding-bottom: 10px; border-bottom: 2px solid var(--primary); display: inline-block; }
    .data-table-container h3 i { margin-right: 8px; }
    .data-table { width: 100%; border-collapse: collapse; font-family: "Poppins", sans-serif; font-size: 14px; }
    .data-table th, .data-table td { padding: 10px 5px; text-align: left; border-bottom: 1px solid var(--border-color); }
    .data-table tr:last-child td { border-bottom: none; }
    .data-table th { font-weight: 600; color: var(--text-light); }
    .data-table .score, .data-table .attendance { font-weight: 600; }
    .data-table .score { color: var(--primary); }
    .data-table .attendance { color: var(--red); }
    .progress-bars-container { background-color: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); border: 1px solid var(--border-color); }
    .progress-bars-container h3 { font-family: 'Poppins', sans-serif; font-size: 18px; font-weight: 600; color: var(--text-dark); margin: 0 0 20px 0; }
    .progress-bar-group { margin-bottom: 15px; }
    .progress-bar-group label { display: block; font-weight: 500; font-size: 14px; margin-bottom: 8px; color: var(--text-dark); }
    .progress-bar-bg { background-color: var(--border-color); border-radius: 20px; height: 10px; }
    .progress-bar-fg { height: 100%; background-color: var(--primary); border-radius: 20px; text-align: right; color: white; font-size: 10px; line-height: 10px; position: relative; }
    .progress-bar-fg span { position: absolute; right: 8px; top: 0; font-weight: 600; }
  </style>
  <link rel="icon" type="image/png" href="front image .png">
</head>

<body>
  <div class="sidebar">
    <h2 style="text-align: center;">
      <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span>
    </h2>
    <a href="teacher_dashboard.php" class="active"><i class="fas fa-home"></i>Home</a>
    <a href="student_management.php"><i class="fas fa-user-graduate"></i>Student Management</a>
    <a href="attendance_management.php"><i class="fas fa-user-check"></i>Attendance</a>
    <a href="review_achievements.php"><i class="fas fa-check-double"></i>Review Achievements</a>
    <a href="leave_management.php"><i class="fas fa-calendar-alt"></i>Leave Management</a>
    <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
    <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
  </div>

  <div class="main-content">
    <h1>Welcome, <?php echo $welcomeName; ?>!</h1>
    <p>This is your central hub for managing your classes and students. Here is a quick overview of your class statistics.</p>
    
    <div class="stats-container">
      <div class="stat-card">
        <i class="fas fa-users icon-students"></i>
        <div class="number"><?php echo $totalStudents; ?></div>
        <div class="label">Your Total Students</div>
      </div>
      <div class="stat-card">
        <i class="fas fa-chart-line icon-attendance"></i>
        <div class="number"><?php echo number_format($averageAttendance, 2); ?>%</div>
        <div class="label">Class Average Attendance</div>
      </div>
      <div class="stat-card">
        <i class="fas fa-exclamation-triangle icon-warning"></i>
        <div class="number"><?php echo $lowAttendanceCount; ?></div>
        <div class="label">Low Attendance (<75%)</div>
      </div>
    </div>

    <div class="tables-container">
      <div class="data-table-container">
        <h3><i class="fas fa-star" style="color: var(--accent-yellow);"></i> Top 5 Performers</h3>
        <table class="data-table">
          <thead><tr><th>Student Name</th><th>Average Score</th></tr></thead>
          <tbody>
            <?php if (!empty($topPerformers)): ?>
              <?php foreach ($topPerformers as $student): ?>
                <tr><td><?php echo htmlspecialchars($student['name']); ?></td><td class="score"><?php echo number_format($student['average_score'], 2); ?></td></tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="2">No student data to rank.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="data-table-container">
        <h3><i class="fas fa-user-clock" style="color: var(--red);"></i> Low Attendance Watchlist</h3>
        <table class="data-table">
          <thead><tr><th>Student Name</th><th>Attendance</th></tr></thead>
          <tbody>
            <?php if (!empty($lowAttendanceStudents)): ?>
              <?php foreach ($lowAttendanceStudents as $student): ?>
                <tr><td><?php echo htmlspecialchars($student['name']); ?></td><td class="attendance"><?php echo number_format($student['Attendance'], 2); ?>%</td></tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="2">No students with low attendance.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="progress-bars-container">
      <h3>Class Performance by Subject</h3>
      <div class="progress-bar-group">
        <label>EEC Average</label>
        <div class="progress-bar-bg"><div class="progress-bar-fg" style="width: <?php echo $subjectAverages['avg_eec'] ?? 0; ?>%;"><span><?php echo number_format($subjectAverages['avg_eec'] ?? 0, 1); ?>%</span></div></div>
      </div>
      <div class="progress-bar-group">
        <label>PTIS Average</label>
        <div class="progress-bar-bg"><div class="progress-bar-fg" style="width: <?php echo $subjectAverages['avg_ptis'] ?? 0; ?>%;"><span><?php echo number_format($subjectAverages['avg_ptis'] ?? 0, 1); ?>%</span></div></div>
      </div>
      <div class="progress-bar-group">
        <label>CHEM Average</label>
        <div class="progress-bar-bg"><div class="progress-bar-fg" style="width: <?php echo $subjectAverages['avg_chem'] ?? 0; ?>%;"><span><?php echo number_format($subjectAverages['avg_chem'] ?? 0, 1); ?>%</span></div></div>
      </div>
      <div class="progress-bar-group">
        <label>PP Average</label>
        <div class="progress-bar-bg"><div class="progress-bar-fg" style="width: <?php echo $subjectAverages['avg_pp'] ?? 0; ?>%;"><span><?php echo number_format($subjectAverages['avg_pp'] ?? 0, 1); ?>%</span></div></div>
      </div>
      <!-- --- MODIFIED: Added progress bars for new subjects --- -->
      <div class="progress-bar-group">
        <label>FAI Average</label>
        <div class="progress-bar-bg"><div class="progress-bar-fg" style="width: <?php echo $subjectAverages['avg_fai'] ?? 0; ?>%;"><span><?php echo number_format($subjectAverages['avg_fai'] ?? 0, 1); ?>%</span></div></div>
      </div>
      <div class="progress-bar-group">
        <label>PP LAB Average</label>
        <div class="progress-bar-bg"><div class="progress-bar-fg" style="width: <?php echo $subjectAverages['avg_pp_lab'] ?? 0; ?>%;"><span><?php echo number_format($subjectAverages['avg_pp_lab'] ?? 0, 1); ?>%</span></div></div>
      </div>
      <div class="progress-bar-group">
        <label>FAI LAB Average</label>
        <div class="progress-bar-bg"><div class="progress-bar-fg" style="width: <?php echo $subjectAverages['avg_fai_lab'] ?? 0; ?>%;"><span><?php echo number_format($subjectAverages['avg_fai_lab'] ?? 0, 1); ?>%</span></div></div>
      </div>
    </div>
  </div>
</body>
</html>