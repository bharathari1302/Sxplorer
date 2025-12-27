<?php
session_start();
require 'connection.php';

// Redirect if not logged in
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}
$teacherId = $_SESSION['TeacherID'];

// Fetch student list for the dropdown
$students = [];
$sql_students = "SELECT StudentID, name FROM teacherdashboard WHERE TeacherID = ? ORDER BY name ASC";
$stmt_students = mysqli_prepare($con, $sql_students);
mysqli_stmt_bind_param($stmt_students, "s", $teacherId);
mysqli_stmt_execute($stmt_students);
$result_students = mysqli_stmt_get_result($stmt_students);
while ($row = mysqli_fetch_assoc($result_students)) {
    $students[] = $row;
}
mysqli_stmt_close($stmt_students);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Leave Export Options - Sxplorer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <!-- Fonts and icons from leave_management.php for consistency -->
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Gugi&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* CSS from leave_management.php, adapted for this page */
        :root {
            --text-dark: #34495e;
            --border-color: #e0e0e0;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --green: #2ecc71;
            --blue: #3498db;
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
            background-position: center;
            background-attachment: fixed;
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
        }

        .content-wrapper {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .content-wrapper h1 {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 10px;
        }

        .subtitle {
            font-size: 16px;
            color: #777;
            margin-bottom: 30px;
        }
        
        .report-section {
            margin-bottom: 40px;
        }

        .section-header {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-color);
        }

        .section-header .section-title {
            margin: 0;
            padding: 0;
            border: none;
            font-size: 20px;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-group input, .form-group select {
            width: 100%;
            max-width: 450px;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
        }
        
        .date-range {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .date-range .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        
        .form-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            color: white;
            transition: opacity 0.3s;
        }
        .form-btn:hover {
            opacity: 0.9;
        }
    </style>
    <link rel="icon" type="image/png" href="front image .png">
</head>
<body>
    <div class="sidebar">
        <h2 style="text-align: center;">
            <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span>
        </h2>
        <a href="teacher_dashboard.php"><i class="fas fa-home"></i>Home</a>
        <a href="student_management.php"><i class="fas fa-user-graduate"></i>Student Management</a>
        <a href="attendance_management.php"><i class="fas fa-user-check"></i>Attendance</a>
        <a href="review_achievements.php"><i class="fas fa-check-double"></i>Review Achievements</a>
        <a href="leave_management.php" class="active"><i class="fas fa-calendar-alt"></i>Leave Management</a>
        <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
        <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>

    <main class="content-area">
        <div class="content-wrapper">
            <h1>Leave History Export Options</h1>
            <p class="subtitle">Select the criteria to generate a PDF report of student leave history.</p>

            <!-- Individual Student Report Section -->
            <div class="report-section">
                <div class="section-header">
                    <h2 class="section-title">Individual Student Report</h2>
                </div>
                <form action="generate_leave_pdf.php" method="POST" target="_blank">
                    <input type="hidden" name="report_type" value="individual">
                    <div class="form-group">
                        <label for="student_id_select">Select Student:</label>
                        <select name="student_id" id="student_id_select" required>
                            <option value="">-- Choose a student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo htmlspecialchars($student['StudentID']); ?>">
                                    <?php echo htmlspecialchars($student['name']) . ' (' . htmlspecialchars($student['StudentID']) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="form-btn" style="background-color: var(--blue);"><i class="fas fa-user-circle"></i> Generate Individual Report</button>
                </form>
            </div>

            <!-- Bulk Report Section -->
            <div class="report-section">
                <div class="section-header">
                    <h2 class="section-title">Bulk Report (All Students)</h2>
                </div>
                <form action="generate_leave_pdf.php" method="POST" target="_blank">
                    <input type="hidden" name="report_type" value="bulk">
                    <div class="form-group">
                        <label>Select Date Range (Optional):</label>
                        <div class="date-range">
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" name="start_date" id="start_date">
                            </div>
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="date" name="end_date" id="end_date">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="form-btn" style="background-color: var(--green);"><i class="fas fa-users"></i> Generate Report for All Students</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>