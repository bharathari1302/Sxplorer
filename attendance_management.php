<?php
// --- The entire PHP block at the top remains unchanged ---
session_start();
require 'connection.php';
require_once 'send_sms.php';
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}
$teacherId = $_SESSION['TeacherID'];
$attendanceDate = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$js_trigger_modal = false;
$message = '';
$message_type = '';
if (isset($_SESSION['flash_message'])) {
    $js_trigger_modal = true;
    $message = $_SESSION['flash_message'];
    $message_type = $_SESSION['flash_message_type'] ?? 'success';
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_message_type']);
}
$subjects = [];
$sql_cols = "SHOW COLUMNS FROM teacherdashboard";
$result_cols = mysqli_query($con, $sql_cols);
if ($result_cols) {
    while ($col = mysqli_fetch_assoc($result_cols)) {
        if (substr($col['Field'], -5) === 'Marks') {
            $subjects[] = substr($col['Field'], 0, -5);
        }
    }
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'mark_daily') {
    $submittedDate = $_POST['attendance_date'];
    $student_ids_on_form = $_POST['student_ids'] ?? [];
    $all_subjects_on_form = $_POST['all_subjects'] ?? [];
    $sql_insert_att = "INSERT INTO attendance (student_id, teacher_id, attendance_date, subject, status) 
                       VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)";
    $stmt_insert = mysqli_prepare($con, $sql_insert_att);
    $absent_notifications = [];
    foreach ($student_ids_on_form as $studentId) {
        foreach ($all_subjects_on_form as $subject) {
            $status = isset($_POST['attendance'][$studentId][$subject]) ? 'Present' : 'Absent';
            mysqli_stmt_bind_param($stmt_insert, "sssss", $studentId, $teacherId, $submittedDate, $subject, $status);
            mysqli_stmt_execute($stmt_insert);
            if ($status === 'Absent') {
                if (!isset($absent_notifications[$studentId])) {
                    $absent_notifications[$studentId] = ['subjects' => []];
                }
                $absent_notifications[$studentId]['subjects'][] = $subject;
            }
        }
    }
    mysqli_stmt_close($stmt_insert);
    if (!empty($absent_notifications)) {
        $sql_info = "SELECT name, StudentPhno, ParentPhno FROM teacherdashboard WHERE StudentID = ?";
        $stmt_info = mysqli_prepare($con, $sql_info);
        foreach ($absent_notifications as $studentId => $data) {
            mysqli_stmt_bind_param($stmt_info, "s", $studentId);
            mysqli_stmt_execute($stmt_info);
            $result_info = mysqli_stmt_get_result($stmt_info);
            if ($info = mysqli_fetch_assoc($result_info)) {
                $studentName = $info['name'];
                $studentPhoneNumber = $info['StudentPhno'];
                $parentPhoneNumber = $info['ParentPhno'];
                $absentSubjects = implode(', ', $data['subjects']);
                $dateFormatted = date('d-M-Y', strtotime($submittedDate));
                $parentMessage = "Sxplorer Alert: Your child, $studentName, was marked absent today ($dateFormatted) for: $absentSubjects.";
                $studentMessage = "Sxplorer Alert: You were marked absent today ($dateFormatted) for: $absentSubjects.";
                if (!empty($parentPhoneNumber)) {
                    sendNotificationSms($parentPhoneNumber, $parentMessage);
                }
                if (!empty($studentPhoneNumber)) {
                    sendNotificationSms($studentPhoneNumber, $studentMessage);
                }
            }
        }
        mysqli_stmt_close($stmt_info);
    }
    $_SESSION['flash_message'] = "Attendance for " . date('M d, Y', strtotime($submittedDate)) . " has been saved successfully!";
    $_SESSION['flash_message_type'] = 'success';
    header("Location: attendance_management.php?date=" . $submittedDate);
    exit();
}
$students_on_leave = [];
$sql_leaves = "SELECT lr.student_id FROM leave_requests lr JOIN teacherdashboard td ON lr.student_id = td.StudentID WHERE td.TeacherID = ? AND lr.status = 'Approved' AND ? BETWEEN lr.start_date AND lr.end_date";
$stmt_leaves = mysqli_prepare($con, $sql_leaves);
mysqli_stmt_bind_param($stmt_leaves, "ss", $teacherId, $attendanceDate);
mysqli_stmt_execute($stmt_leaves);
$result_leaves = mysqli_stmt_get_result($stmt_leaves);
while ($row_leave = mysqli_fetch_assoc($result_leaves)) {
    $students_on_leave[] = $row_leave['student_id'];
}
mysqli_stmt_close($stmt_leaves);
$students = [];
$sql_students = "SELECT StudentID, name FROM teacherdashboard WHERE TeacherID = ?";
$stmt_students = mysqli_prepare($con, $sql_students);
mysqli_stmt_bind_param($stmt_students, "s", $teacherId);
mysqli_stmt_execute($stmt_students);
$result_students = mysqli_stmt_get_result($stmt_students);
while ($row = mysqli_fetch_assoc($result_students)) {
    $students[] = $row;
}
mysqli_stmt_close($stmt_students);
$existing_attendance = [];
$sql_existing = "SELECT student_id, subject, status FROM attendance WHERE teacher_id = ? AND attendance_date = ?";
$stmt_existing = mysqli_prepare($con, $sql_existing);
mysqli_stmt_bind_param($stmt_existing, "ss", $teacherId, $attendanceDate);
mysqli_stmt_execute($stmt_existing);
$result_existing = mysqli_stmt_get_result($stmt_existing);
while ($row = mysqli_fetch_assoc($result_existing)) {
    $existing_attendance[$row['student_id']][$row['subject']] = $row['status'];
}
mysqli_stmt_close($stmt_existing);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Attendance Management - Sxplorer</title>
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Gugi&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary: #00b894;
            --text-dark: #34495e;
            --text: #ecf0f1;
            --bg-dark: #1e272e;
            --green: #2ecc71;
            --red: #e74c3c;
            --orange: #f39c12;
        }
        /* All other CSS is unchanged... */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', sans-serif; display: flex; background-image: url('front 2.jpg'); background-size: cover; background-attachment: fixed; }
        .sidebar { width: 250px; background-color: #1ed497; height: 100vh; position: fixed; padding-top: 30px; display: flex; flex-direction: column; }
        .sidebar h2 { font-family: "Bagel Fat One", cursive; color: var(--text); text-align: center; margin-bottom: 30px; font-size: 26px; letter-spacing: 1px; }
        .sidebar a { color: var(--text); padding: 15px 25px; text-decoration: none; font-size: 16px; font-family: "Gugi", sans-serif; display: flex; align-items: center; transition: 0.3s; border-left: 4px solid transparent; }
        .sidebar a i { margin-right: 12px; font-size: 18px; width: 20px; text-align: center; }
        .sidebar a:hover, .sidebar a.active { background-color: #34495e; border-left: 4px solid var(--bg-dark); }
        .main-content { margin: 20px 20px 20px 270px; padding: 40px; flex: 1; background-color: rgba(255, 255, 255, 0.9); border-radius: 10px; overflow-y: auto; height: calc(100vh - 40px); }
        .main-content h1, .import-section h2 { font-family: "Allerta Stencil", sans-serif; color: #2c3e50; }
        .main-content h1 { font-size: 28px; margin-bottom: 25px; }
        .controls-container { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; margin-bottom: 25px; }
        .date-selector { display: flex; align-items: center; gap: 15px; }
        .date-selector label { font-size: 18px; font-family: "Gugi", sans-serif; }
        .date-selector input[type="date"] { padding: 8px; font-size: 16px; border: 1px solid #ccc; border-radius: 5px; }
        .date-selector button { padding: 9px 20px; font-size: 16px; background-color: var(--primary); color: white; border: none; border-radius: 5px; cursor: pointer; }
        .export-buttons { display: flex; gap: 10px; }
        .export-btn { padding: 9px 20px; font-size: 16px; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .excel-btn { background-color: #217346; }
        .pdf-btn { background-color: #F40F02; }
        .attendance-table { width: 100%; border-collapse: collapse; font-family: 'Poppins', sans-serif; }
        .attendance-table th, .attendance-table td { padding: 12px; text-align: center; border: 1px solid #ddd; vertical-align: middle; }
        .attendance-table th:first-child, .attendance-table td:first-child { text-align: left; }
        .attendance-table thead { background-color: #f2f2f2; }
        .attendance-table th { font-weight: 600; color: var(--text-dark); }
        .attendance-table .student-name { font-weight: 500; }
        .status-leave { font-weight: bold; color: var(--orange); padding: 5px 10px; background-color: #fef5e7; border-radius: 4px; }
        
        /* --- START: MODIFIED Toggle Switch CSS --- */
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--red); /* Absent color by default */
            transition: .4s;
            border-radius: 24px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        /* Style for the text inside the slider */
        .slider:after {
            content: 'A'; /* Absent text */
            color: white;
            display: block;
            position: absolute;
            transform: translate(-50%, -50%);
            top: 50%;
            left: 70%; /* Position for 'A' */
            font-size: 12px;
            font-weight: bold;
            font-family: sans-serif;
        }
        input:checked + .slider {
            background-color: var(--green); /* Present color */
        }
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        input:checked + .slider:after {
            content: 'P'; /* Present text */
            left: 30%; /* Position for 'P' */
        }
        /* --- END: MODIFIED Toggle Switch CSS --- */

        .save-button { display: block; width: 100%; padding: 15px; margin-top: 25px; font-size: 18px; background-color: var(--green); color: white; border: none; border-radius: 5px; cursor: pointer; font-family: 'Gugi', sans-serif; }
        
        /* Modal and Import Section CSS (Unchanged) */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); display: none; justify-content: center; align-items: center; z-index: 1000; opacity: 0; transition: opacity 0.3s ease; }
        .modal-overlay.show { display: flex; opacity: 1; }
        .modal-box { background: white; border-radius: 10px; width: 90%; max-width: 450px; text-align: center; padding: 30px; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2); transform: scale(0.9); transition: transform 0.3s ease; }
        .modal-overlay.show .modal-box { transform: scale(1); }
        .modal-icon { font-size: 50px; margin-bottom: 20px; }
        .modal-icon.success { color: var(--green); }
        .modal-icon.error { color: var(--red); }
        .modal-title { font-family: 'Gugi', sans-serif; font-size: 22px; color: var(--text-dark); margin-bottom: 10px; }
        .modal-message { font-family: 'Poppins', sans-serif; font-size: 16px; color: #555; margin-bottom: 30px; }
        .modal-button { display: inline-block; padding: 12px 30px; border-radius: 6px; border: none; font-family: 'Gugi', sans-serif; font-size: 16px; color: white; cursor: pointer; transition: opacity 0.3s; }
        .modal-button:hover { opacity: 0.9; }
        .modal-button.success { background-color: var(--green); }
        .modal-button.error { background-color: var(--red); }
        .import-section { margin-top: 40px; padding-top: 30px; border-top: 2px solid #eee; }
        .import-section h2 { font-size: 22px; margin-bottom: 15px; }
        .import-section p { font-size: 14px; margin-bottom: 15px; color: #555; }
        .import-form-container { display: flex; align-items: center; gap: 15px; background-color: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px dashed #ccc; }
        .import-form { flex-grow: 1; }
        .import-form input[type="file"] { border: 1px solid #ccc; padding: 8px; border-radius: 5px; font-family: 'Poppins', sans-serif; }
        .import-btn { padding: 9px 20px; font-size: 16px; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; background-color: var(--primary); }
    </style>
    <link rel="icon" type="image/png" href="front image .png">
</head>

<body>
    <!-- The Sidebar HTML remains completely unchanged -->
    <div class="sidebar">
        <h2 style="text-align: center;">
            <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span>
        </h2>
        <a href="teacher_dashboard.php"><i class="fas fa-home"></i>Home</a>
        <a href="student_management.php"><i class="fas fa-user-graduate"></i>Student Management</a>
        <a href="attendance_management.php" class="active"><i class="fas fa-user-check"></i>Attendance</a>
        <a href="review_achievements.php"><i class="fas fa-check-double"></i>Review Achievements</a>
        <a href="leave_management.php"><i class="fas fa-calendar-alt"></i>Leave Management</a>
        <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
        <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>

    <div class="main-content">
        <!-- The Main Content area, including the form and table, is identical to the previous response. -->
        <!-- The only change is within the `<td>` for the attendance toggle, which is handled by the new CSS. -->
        <h1>Mark Student Attendance</h1>

        <div class="controls-container">
            <form action="attendance_management.php" method="GET" class="date-selector">
                <label for="date">Select Date:</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($attendanceDate); ?>" required>
                <button type="submit">Load Students</button>
            </form>

            <div class="export-buttons">
                <a href="export_handler.php?month=<?php echo date('m', strtotime($attendanceDate)); ?>&year=<?php echo date('Y', strtotime($attendanceDate)); ?>&format=xlsx" class="export-btn excel-btn" target="_blank"><i class="fas fa-file-excel"></i> Export to Excel</a>
                <a href="export_attendance_options.php?month=<?php echo date('m', strtotime($attendanceDate)); ?>&year=<?php echo date('Y', strtotime($attendanceDate)); ?>" class="export-btn pdf-btn" target="_blank"><i class="fas fa-file-pdf"></i> Export to PDF</a>
            </div>
        </div>

        <form action="attendance_management.php" method="POST">
            <input type="hidden" name="action" value="mark_daily">
            <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($attendanceDate); ?>">
            
            <?php foreach ($subjects as $subject): ?>
                <input type="hidden" name="all_subjects[]" value="<?php echo htmlspecialchars($subject); ?>">
            <?php endforeach; ?>

            <table class="attendance-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                         <?php foreach ($subjects as $subject): ?>
                            <th><?php echo strtoupper(htmlspecialchars($subject)); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="<?php echo count($subjects) + 1; ?>" style="text-align:center;">You have no students assigned.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $student):
                            $studentId = $student['StudentID'];
                            $isOnLeave = in_array($studentId, $students_on_leave);
                        ?>
                            <tr>
                                <td class="student-name">
                                    <?php echo htmlspecialchars($student['name']); ?>
                                    <?php if (!$isOnLeave): ?>
                                        <input type="hidden" name="student_ids[]" value="<?php echo htmlspecialchars($studentId); ?>">
                                    <?php endif; ?>
                                </td>
                                <?php foreach ($subjects as $subject):
                                    $current_status = $existing_attendance[$studentId][$subject] ?? '';
                                ?>
                                    <td>
                                        <?php if ($isOnLeave): ?>
                                            <span class="status-leave">ON LEAVE</span>
                                        <?php else: ?>
                                            <label class="switch">
                                                <input type="checkbox" name="attendance[<?php echo $studentId; ?>][<?php echo $subject; ?>]" value="Present" <?php if ($current_status !== 'Absent') echo 'checked'; ?>>
                                                <span class="slider"></span>
                                            </label>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php if (!empty($students)): ?>
                <button type="submit" class="save-button"><i class="fas fa-save"></i> Save Attendance</button>
            <?php endif; ?>
        </form>

        <div class="import-section">
            <h2>Import & Bulk Edit</h2>
            <p>To bulk edit, export the monthly report to Excel, make your changes (use P or A), and upload the same file here.</p>
            <div class="import-form-container">
                <form action="import_handler.php" method="POST" enctype="multipart/form-data" class="import-form">
                    <input type="file" name="import_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                    <button type="submit" class="import-btn"><i class="fas fa-upload"></i> Upload & Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <!-- The Modal HTML and JavaScript remain completely unchanged -->
    <div id="alertModal" class="modal-overlay">
        <div class="modal-box">
            <div id="modalIcon" class="modal-icon"></div>
            <h3 id="modalTitle" class="modal-title"></h3>
            <p id="modalMessage" class="modal-message"></p>
            <button id="modalButton" class="modal-button">OK</button>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalOverlay = document.getElementById('alertModal');
            const modalButton = document.getElementById('modalButton');
            function showAlert(type, title, message) {
                const modalIcon = document.getElementById('modalIcon');
                const modalTitle = document.getElementById('modalTitle');
                const modalMessage = document.getElementById('modalMessage');
                modalIcon.className = 'modal-icon';
                modalButton.className = 'modal-button';
                if (type === 'success') {
                    modalIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
                    modalIcon.classList.add('success');
                    modalButton.classList.add('success');
                } else {
                    modalIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
                    modalIcon.classList.add('error');
                    modalButton.classList.add('error');
                }
                modalTitle.textContent = title;
                modalMessage.textContent = message;
                modalOverlay.classList.add('show');
            }
            if (modalButton) {
                modalButton.addEventListener('click', () => modalOverlay.classList.remove('show'));
            }
            if (modalOverlay) {
                modalOverlay.addEventListener('click', (event) => {
                    if (event.target === modalOverlay) modalOverlay.classList.remove('show');
                });
            }
            <?php
            if ($js_trigger_modal) {
                $modal_title = ($message_type === 'success') ? 'Success!' : 'Alert';
                $message_escaped = addslashes($message);
                echo "showAlert('{$message_type}', '{$modal_title}', '{$message_escaped}');";
            }
            ?>
        });
    </script>
</body>

</html>