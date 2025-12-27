<?php
session_start();
require 'connection.php';

// 1. AUTHENTICATION
if (!isset($_SESSION['ParentID'])) {
    header("Location: login.php");
    exit();
}
$parentId = $_SESSION['ParentID'];

// 2. GET CHILD'S FULL ACADEMIC INFO
$child_info = [];
$sql_child = "SELECT * FROM teacherdashboard WHERE ParentID = ? LIMIT 1";
$stmt_child = mysqli_prepare($con, $sql_child);
mysqli_stmt_bind_param($stmt_child, "s", $parentId);
mysqli_stmt_execute($stmt_child);
$result_child = mysqli_stmt_get_result($stmt_child);
$child_info = mysqli_fetch_assoc($result_child);
mysqli_stmt_close($stmt_child);

if (!$child_info) {
    die("Error: No student data is associated with your parent account.");
}
$studentId = $child_info['StudentID'];
$overall_average_score = (($child_info['eecMarks'] ?? 0) + ($child_info['PTISMarks'] ?? 0) + ($child_info['CHEMMarks'] ?? 0) + ($child_info['PPMarks'] ?? 0)) / 4;

// 3. CALCULATE ATTENDANCE PERCENTAGES
$attendance_summary = [];
$subjects = ['EEC', 'PTIS', 'CHEM', 'PP'];
$total_present = 0;
$total_sessions = 0;

$sql_attendance = "SELECT 
                        subject, 
                        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days,
                        COUNT(*) as total_days
                   FROM attendance
                   WHERE student_id = ? AND status IN ('Present', 'Absent')
                   GROUP BY subject";

$stmt_attendance = mysqli_prepare($con, $sql_attendance);
mysqli_stmt_bind_param($stmt_attendance, "s", $studentId);
mysqli_stmt_execute($stmt_attendance);
$result_attendance = mysqli_stmt_get_result($stmt_attendance);

foreach ($subjects as $subject) {
    $attendance_summary[$subject] = ['percentage' => 0, 'present' => 0, 'total' => 0];
}

while ($row = mysqli_fetch_assoc($result_attendance)) {
    $subject = $row['subject'];
    if (in_array($subject, $subjects)) {
        $percentage = ($row['total_days'] > 0) ? ($row['present_days'] / $row['total_days']) * 100 : 0;
        $attendance_summary[$subject] = [
            'percentage' => round($percentage, 2),
            'present' => $row['present_days'],
            'total' => $row['total_days']
        ];
        $total_present += $row['present_days'];
        $total_sessions += $row['total_days'];
    }
}
mysqli_stmt_close($stmt_attendance);

$overall_attendance_percentage = ($total_sessions > 0) ? round(($total_present / $total_sessions) * 100, 2) : 0;

// 4. GET CHILD'S APPROVED ACHIEVEMENTS
$achievements = [];
$sql_achievements = "SELECT * FROM student_achievements WHERE student_id = ? AND status = 'Approved' ORDER BY achievement_date DESC";
$stmt_achievements = mysqli_prepare($con, $sql_achievements);
mysqli_stmt_bind_param($stmt_achievements, "s", $studentId);
mysqli_stmt_execute($stmt_achievements);
$result_achievements = mysqli_stmt_get_result($stmt_achievements);
while ($row = mysqli_fetch_assoc($result_achievements)) {
    $achievements[] = $row;
}
mysqli_stmt_close($stmt_achievements);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Child's Performance - Sxplorer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Gugi&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --text-dark: #34495e;
            --border-color: #e0e0e0;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --green: #2ecc71;
            --blue: #3498db;
            --bg-dark: #1e272e;
            --text: #ecf0f1;
            --orange: #f39c12;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            display: flex;
            background-image: url('front 2.jpg');
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            margin: 0;
        }

        .sidebar {
            width: 250px;
            background-color: #1ed497;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding-top: 30px;
        }

        .sidebar h2 {
            font-family: "Bagel Fat One", cursive;
            color: var(--text);
            text-align: center;
            margin-bottom: 30px;
            font-size: 26px;
            letter-spacing: 1px;
        }

        .sidebar a {
            color: var(--text);
            padding: 15px 25px;
            text-decoration: none;
            font-size: 16px;
            font-family: "Gugi", sans-serif;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .sidebar a i {
            margin-right: 12px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: #34495e;
            border-left: 4px solid var(--bg-dark);
        }

        .content-area {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 30px;
            height: 100vh;
            overflow-y: auto;
        }

        .content-wrapper {
            background: rgba(255, 255, 255, 0.9);
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .content-wrapper h1 {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        /* ACADEMICS */
        .subject-item {
            display: grid;
            grid-template-columns: 100px 80px 1fr;
            gap: 20px;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .subject-item:last-child {
            border-bottom: none;
        }

        .subject-item .name {
            font-weight: 500;
        }

        .subject-item .score {
            font-weight: 600;
            font-size: 18px;
            color: var(--blue);
        }

        .subject-item .remarks {
            font-style: italic;
            color: #666;
            font-size: 14px;
        }

        /* ATTENDANCE */
        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .attendance-subject-item h4 {
            font-size: 16px;
            margin-bottom: 8px;
            color: #555;
        }

        .progress-bar-label {
            font-size: 12px;
            color: #777;
            text-align: right;
        }

        /* SHARED FOOTER & PROGRESS BAR STYLES */
        .summary-footer {
            padding-top: 20px;
            margin-top: 20px;
            border-top: 2px solid var(--border-color);
        }

        .progress-bar-bg {
            background-color: #ecf0f1;
            border-radius: 5px;
            height: 25px;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 10px;
        }

        .progress-bar-fg {
            height: 100%;
            border-radius: 5px;
            text-align: center;
            color: white;
            line-height: 25px;
            font-weight: 600;
            white-space: nowrap;
            transition: width 0.5s ease-in-out;
        }

        /* ACHIEVEMENTS */
        .achievement-item {
            display: flex;
            gap: 20px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .achievement-item:last-child {
            border-bottom: none;
        }

        .achievement-icon {
            font-size: 24px;
            color: #f1c40f;
            margin-top: 4px;
        }

        .achievement-details h4 {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--text-dark);
        }

        .achievement-details p {
            font-size: 14px;
            color: #666;
            margin: 0;
        }

        .achievement-details .date {
            font-size: 13px;
            color: #888;
            margin-bottom: 8px;
        }
    </style>
    <link rel="icon" type="image/png" href="front image .png">
</head>

<body>

    <div class="sidebar">
        <h2 style="text-align: center;">
            <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span>
        </h2>
        <a href="parent_dashboard.php"><i class="fas fa-chart-line"></i>Dashboard</a>
        <a href="child_performance.php" class="active"><i class="fas fa-graduation-cap"></i>Child's Performance</a>
        <a href="parent_settings.php"><i class="fas fa-cog"></i>Settings</a>
        <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>

    <main class="content-area">
        <div class="content-wrapper">
            <h1>Detailed Performance: <?php echo htmlspecialchars($child_info['name']); ?></h1>

            <div class="card">
                <h2 class="section-title">Attendance Summary</h2>
                <div class="attendance-grid">
                    <?php foreach ($subjects as $subject):
                        $att_data = $attendance_summary[$subject];
                    ?>
                        <div class="attendance-subject-item">
                            <h4><?php echo $subject; ?></h4>
                            <div class="progress-bar-bg">
                                <div class="progress-bar-fg" style="width: <?php echo $att_data['percentage']; ?>%; background-color: var(--green);">
                                    <?php echo $att_data['percentage']; ?>%
                                </div>
                            </div>
                            <div class="progress-bar-label">
                                Attended <?php echo $att_data['present']; ?> of <?php echo $att_data['total']; ?> classes
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-footer">
                    <h3 style="font-size: 16px; margin-bottom: 10px;">Overall Attendance</h3>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fg" style="width: <?php echo $overall_attendance_percentage; ?>%; background-color: var(--orange);">
                            <?php echo $overall_attendance_percentage; ?>%
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2 class="section-title">Academic Details</h2>
                <div class="subject-item"><span class="name">EEC</span> <span class="score"><?php echo htmlspecialchars($child_info['eecMarks']); ?></span> <span class="remarks">"<?php echo htmlspecialchars($child_info['eecRemarks']); ?>"</span></div>
                <div class="subject-item"><span class="name">PTIS</span> <span class="score"><?php echo htmlspecialchars($child_info['PTISMarks']); ?></span> <span class="remarks">"<?php echo htmlspecialchars($child_info['PTISRemarks']); ?>"</span></div>
                <div class="subject-item"><span class="name">CHEM</span> <span class="score"><?php echo htmlspecialchars($child_info['CHEMMarks']); ?></span> <span class="remarks">"<?php echo htmlspecialchars($child_info['CHEMRemarks']); ?>"</span></div>
                <div class="subject-item"><span class="name">PP</span> <span class="score"><?php echo htmlspecialchars($child_info['PPMarks']); ?></span> <span class="remarks">"<?php echo htmlspecialchars($child_info['PPRemarks']); ?>"</span></div>

                <div class="summary-footer">
                    <h3 style="font-size: 16px; margin-bottom: 10px;">Overall Average Score</h3>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fg" style="width: <?php echo $overall_average_score; ?>%; background-color: var(--green);">
                            <?php echo number_format($overall_average_score, 1); ?>%
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2 class="section-title">Approved Achievements</h2>
                <?php if (empty($achievements)): ?>
                    <p style="text-align: center; color: #777; padding-top: 15px;">No approved achievements to display.</p>
                <?php else: ?>
                    <?php foreach ($achievements as $item): ?>
                        <div class="achievement-item">
                            <div class="achievement-icon"><i class="fas fa-trophy"></i></div>
                            <div class="achievement-details">
                                <h4><?php echo htmlspecialchars($item['achievement_title']); ?></h4>
                                <p class="date">Achieved on: <?php echo date("F j, Y", strtotime($item['achievement_date'])); ?></p>
                                <p><?php echo htmlspecialchars($item['achievement_description']); ?></p>
                                <?php if ($item['file_path']): ?>
                                    <a href="<?php echo htmlspecialchars($item['file_path']); ?>" target="_blank" style="font-size: 14px; text-decoration: none; color: var(--blue);"><i class="fas fa-paperclip"></i> View Certificate</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>

</html>