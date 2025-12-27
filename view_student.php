<?php
session_start();
require 'connection.php';

// 1. AUTHENTICATION: Ensure a teacher is logged in.
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}
$teacherId = $_SESSION['TeacherID'];

// 2. VALIDATION: Check if a student ID was provided in the URL.
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['flash_message'] = "No student selected.";
    header("Location: student_management.php");
    exit();
}
$studentId = $_GET['id'];

// 3. DATA FETCHING PART 1: Get the student's main profile and academic details.
$student = null;
$sql_student = "
    SELECT
        td.*,
        (
            SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) * 100.0 /
            NULLIF(SUM(CASE WHEN a.status IN ('Present', 'Absent') THEN 1 ELSE 0 END), 0)
        ) as AttendancePercentage
    FROM
        teacherdashboard td
    LEFT JOIN
        attendance a ON td.StudentID = a.student_id
    WHERE
        td.StudentID = ? AND td.TeacherID = ?
    GROUP BY
        td.StudentID
";

$stmt_student = mysqli_prepare($con, $sql_student);
mysqli_stmt_bind_param($stmt_student, "ss", $studentId, $teacherId);
mysqli_stmt_execute($stmt_student);
$result_student = mysqli_stmt_get_result($stmt_student);
$student = mysqli_fetch_assoc($result_student);

// 4. SECURITY CHECK: If no student is found, it's either an invalid ID or not the teacher's student.
if (!$student) {
    $_SESSION['flash_message'] = "Error: Student not found or you do not have permission to view this profile.";
    header("Location: student_management.php");
    exit();
}

// 5. DATA FETCHING PART 2: Get all achievements for this student.
$achievements = [];
$sql_achievements = "SELECT * FROM student_achievements WHERE student_id = ? ORDER BY submission_date DESC";
$stmt_achievements = mysqli_prepare($con, $sql_achievements);
mysqli_stmt_bind_param($stmt_achievements, "s", $studentId);
mysqli_stmt_execute($stmt_achievements);
$result_achievements = mysqli_stmt_get_result($stmt_achievements);
while ($row = mysqli_fetch_assoc($result_achievements)) {
    $achievements[] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>View Student Details - Sxplorer</title>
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
            --red: #e74c3c;
            --orange: #f39c12;
            --bg-dark: #1e272e;
            --text: #ecf0f1;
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
        }

        .sidebar {
            width: 250px;
            background-color: #1ed497;
            height: 100vh;
            position: fixed;
            padding-top: 30px;
            display: flex;
            flex-direction: column;
        }

        .sidebar h2 {
            font-family: "Bagel Fat One", cursive;
            color: var(--text);
            text-align: center;
            margin-bottom: 30px;
            font-size: 26px;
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
        }

        .content-box {
            background-color: white;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .back-btn {
            background-color: #7f8c8d;
            color: white;
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        .card {
            background: #f9f9f9;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .card h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
            border-bottom: 2px solid var(--blue);
            padding-bottom: 10px;
        }

        .profile-info-item {
            display: flex;
            margin-bottom: 15px;
        }

        .profile-info-item i {
            color: var(--blue);
            margin-right: 12px;
            width: 20px;
            text-align: center;
            margin-top: 3px;
        }

        .profile-info-item .label {
            font-weight: 600;
            color: #555;
        }

        .profile-info-item .value {
            color: var(--text-dark);
        }

        /* === START: CODE CHANGE === */
        .marks-list .subject {
            display: grid;
            /* Use Grid for columns */
            grid-template-columns: 100px 80px 1fr;
            /* Define 3 columns */
            gap: 20px;
            /* Space between columns */
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        /* === END: CODE CHANGE === */

        .marks-list .subject .name {
            font-weight: 500;
        }

        .marks-list .subject .score {
            font-weight: 600;
            font-size: 18px;
            color: var(--blue);
            text-align: justify;
        }

        .marks-list .subject .remarks {
            font-style: italic;
            color: #666;
            text-align: right;
        }

        .marks-list .subject:last-child {
            border-bottom: none;
        }

        .achievement-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .achievement-item:last-child {
            border-bottom: none;
        }

        .achievement-item i {
            color: #f1c40f;
            font-size: 20px;
            margin-top: 4px;
        }

        .achievement-details h4 {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .achievement-details .date {
            font-size: 13px;
            color: #888;
            margin-bottom: 6px;
        }

        .achievement-details .description {
            font-size: 14px;
            color: #666;
        }

        .status-tag {
            padding: 3px 10px;
            border-radius: 12px;
            color: white;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 10px;
        }

        .status-approved {
            background-color: var(--green);
        }

        .status-rejected {
            background-color: var(--red);
        }

        .status-pending {
            background-color: var(--orange);
        }

        @media (max-width: 1200px) {
            .details-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2 style="text-align: center;">
            <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span>
        </h2>
        <a href="teacher_dashboard.php"><i class="fas fa-home"></i>Home</a>
        <a href="student_management.php" class="active"><i class="fas fa-user-graduate"></i>Student Management</a>
        <a href="attendance_management.php"><i class="fas fa-user-check"></i>Attendance</a>
        <a href="review_achievements.php"><i class="fas fa-check-double"></i>Review Achievements</a>
        <a href="leave_management.php"><i class="fas fa-calendar-alt"></i>Leave Management</a>
        <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
        <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>

    <main class="content-area">
        <div class="content-box">
            <div class="page-header">
                <h1>Student Profile: <?php echo htmlspecialchars($student['name']); ?></h1>
                <a href="student_management.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to List</a>
            </div>

            <div class="details-grid">
                <!-- Left Column: Profile Card -->
                <div class="card">
                    <h3>Student Information</h3>
                    <div class="profile-info-item"><i class="fas fa-id-card"></i>
                        <div>
                            <div class="label">Student ID</div>
                            <div class="value"><?php echo htmlspecialchars($student['StudentID']); ?></div>
                        </div>
                    </div>
                    <div class="profile-info-item"><i class="fas fa-user-shield"></i>
                        <div>
                            <div class="label">Parent ID</div>
                            <div class="value"><?php echo htmlspecialchars($student['ParentID']); ?></div>
                        </div>
                    </div>
                    <div class="profile-info-item"><i class="fas fa-phone"></i>
                        <div>
                            <div class="label">Student Phone</div>
                            <div class="value"><?php echo htmlspecialchars($student['StudentPhno'] ?? 'N/A'); ?></div>
                        </div>
                    </div>
                    <div class="profile-info-item"><i class="fas fa-mobile-alt"></i>
                        <div>
                            <div class="label">Parent Phone</div>
                            <div class="value"><?php echo htmlspecialchars($student['ParentPhno']); ?></div>
                        </div>
                    </div>
                    <div class="profile-info-item"><i class="fas fa-chart-pie"></i>
                        <div>
                            <div class="label">Overall Attendance</div>
                            <div class="value"><?php echo number_format($student['AttendancePercentage'] ?? 0, 2); ?>%</div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Academic & Achievements -->
                <div>
                    <div class="card" style="margin-bottom: 30px;">
                        <h3>Academic Performance</h3>
                        <div class="marks-list">
                            <div class="subject">
                                <span class="name">EEC</span>
                                <span class="score"><?php echo htmlspecialchars($student['eecMarks']); ?></span>
                                <span class="remarks">"<?php echo htmlspecialchars($student['eecRemarks']); ?>"</span>
                            </div>
                            <div class="subject">
                                <span class="name">PTIS</span>
                                <span class="score"><?php echo htmlspecialchars($student['PTISMarks']); ?></span>
                                <span class="remarks">"<?php echo htmlspecialchars($student['PTISRemarks']); ?>"</span>
                            </div>
                            <div class="subject">
                                <span class="name">CHEM</span>
                                <span class="score"><?php echo htmlspecialchars($student['CHEMMarks']); ?></span>
                                <span class="remarks">"<?php echo htmlspecialchars($student['CHEMRemarks']); ?>"</span>
                            </div>
                            <div class="subject">
                                <span class="name">PP</span>
                                <span class="score"><?php echo htmlspecialchars($student['PPMarks']); ?></span>
                                <span class="remarks">"<?php echo htmlspecialchars($student['PPRemarks']); ?>"</span>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h3>Submitted Achievements</h3>
                        <?php if (empty($achievements)): ?>
                            <p style="text-align: center; color: #777;">This student has not submitted any achievements.</p>
                        <?php else: ?>
                            <?php foreach ($achievements as $item): ?>
                                <div class="achievement-item">
                                    <i class="fas fa-trophy"></i>
                                    <div class="achievement-details">
                                        <h4>
                                            <?php echo htmlspecialchars($item['achievement_title']); ?>
                                            <span class="status-tag status-<?php echo strtolower(htmlspecialchars($item['status'])); ?>"><?php echo htmlspecialchars($item['status']); ?></span>
                                        </h4>
                                        <p class="date">Submitted on: <?php echo date("M d, Y", strtotime($item['submission_date'])); ?></p>
                                        <p class="description"><?php echo htmlspecialchars($item['achievement_description']); ?></p>
                                        <?php if ($item['file_path']): ?>
                                            <a href="<?php echo htmlspecialchars($item['file_path']); ?>" target="_blank" style="font-size:13px;"><i class="fas fa-paperclip"></i> View Attachment</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>

</html>