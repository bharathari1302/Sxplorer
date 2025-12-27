<?php
// ... (Your entire PHP block at the top is correct and remains unchanged) ...
session_start();
require 'connection.php';
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}
$teacherId = $_SESSION['TeacherID'];
$show_flash_modal = false;
$flash_message = '';
$flash_type = '';
if (isset($_SESSION['flash_message'])) {
    $show_flash_modal = true;
    $flash_message = $_SESSION['flash_message'];
    $flash_type = $_SESSION['flash_message_type'] ?? 'info';
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_message_type']);
}
$sql = " SELECT td.StudentID, td.name, td.StudentPhno, td.ParentPhno, ( SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN a.status IN ('Present', 'Absent') THEN 1 ELSE 0 END), 0) ) as AttendancePercentage FROM teacherdashboard td LEFT JOIN attendance a ON td.StudentID = a.student_id AND a.teacher_id = td.TeacherID WHERE td.TeacherID = ? GROUP BY td.StudentID, td.name, td.StudentPhno, td.ParentPhno ORDER BY td.name ASC";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "s", $teacherId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Student Management - Sxplorer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Caveat+Brush&family=Gugi&family=Grandstander&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --text-dark: #34495e;
            --border-color: #e0e0e0;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --green: #2ecc71;
            --blue: #3498db;
            --red: #e74c3c;
            --primary: #16a085;
            --bg-dark: #1e272e;
            --text: #ecf0f1;
            --neutral-grey: #95a5a6;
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

        .content-box {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .content-box h1 {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
        }

        .action-bar {
            display: flex;
            justify-content: flex-start;
            gap: 15px;
            margin-bottom: 25px;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .action-btn i {
            margin-right: 8px;
        }

        .add-btn {
            background-color: var(--green);
        }

        .add-btn:hover {
            background-color: #27ae60;
        }

        .export-btn {
            background-color: var(--orange);
        }

        .export-btn:hover {
            background-color: #e67e22;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            font-size: 15px;
        }

        thead th {
            background-color: var(--text-dark);
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .action-buttons a {
            display: inline-block;
            padding: 7px 12px;
            border: none;
            cursor: pointer;
            border-radius: 5px;
            margin-right: 5px;
            color: white;
            text-decoration: none;
            font-size: 15px;
        }

        /* --- START OF MODIFICATION --- */
        .phone-numbers {
            font-size: 16px;
            /* MODIFIED: Increased font size */
            color: #555;
            line-height: 1.5;
        }

        /* --- END OF MODIFICATION --- */

        tbody tr:nth-of-type(even) {
            background-color: #f9f9f9;
        }

        tbody tr:hover {
            background-color: #f1f1f1;
        }

        .view-btn {
            background-color: var(--blue);
        }

        .edit-btn {
            background-color: var(--primary);
        }

        .delete-btn {
            background-color: var(--red);
        }

        .phone-numbers strong {
            color: #333;
        }

        /* ... (The rest of your CSS for modals etc. is unchanged) ... */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.show {
            display: flex;
            opacity: 1;
        }

        .modal-box {
            background: white;
            border-radius: 10px;
            width: 90%;
            max-width: 450px;
            text-align: center;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }

        .modal-overlay.show .modal-box {
            transform: scale(1);
        }

        .modal-icon {
            font-size: 50px;
            margin-bottom: 20px;
        }

        .modal-icon.success {
            color: var(--green);
        }

        .modal-icon.error {
            color: var(--red);
        }

        .modal-title {
            font-family: 'Gugi', sans-serif;
            font-size: 22px;
            color: var(--text-dark);
            margin-bottom: 10px;
        }

        .modal-message {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            color: #555;
            margin-bottom: 30px;
        }

        .modal-button-container {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .modal-button {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 6px;
            border: none;
            font-family: 'Gugi', sans-serif;
            font-size: 16px;
            color: white;
            cursor: pointer;
            transition: opacity 0.3s;
        }

        .modal-button:hover {
            opacity: 0.9;
        }

        .modal-button.success {
            background-color: var(--green);
        }

        .modal-button.error {
            background-color: var(--red);
        }

        .modal-button.cancel {
            background-color: var(--neutral-grey);
        }
    </style>
    <link rel="icon" type="image/png" href="front image .png">
</head>

<body>
    <!-- The HTML Body and JavaScript are unchanged -->
    <div class="sidebar">
        <h2 style="text-align: center;"> <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span> </h2> <a href="teacher_dashboard.php"><i class="fas fa-home"></i>Home</a> <a href="student_management.php" class="active"><i class="fas fa-user-graduate"></i>Student Management</a> <a href="attendance_management.php"><i class="fas fa-user-check"></i>Attendance</a> <a href="review_achievements.php"><i class="fas fa-check-double"></i>Review Achievements</a> <a href="leave_management.php"><i class="fas fa-calendar-alt"></i>Leave Management</a> <a href="settings.php"><i class="fas fa-cog"></i>Settings</a> <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>
    <main class="content-area">
        <div class="content-box">
            <h1>Student Management</h1>
            <div class="action-bar"> <a href="add_students.php" class="action-btn add-btn"><i class="fas fa-user-plus"></i> Add / Upload Students</a> <a href="export_students_excel.php" class="action-btn" style="background-color:#16a085;"><i class="fas fa-file-excel"></i> Export to Excel</a> <a href="export_options.php" class="action-btn" style="background-color:#c0392b;"><i class="fas fa-file-pdf"></i> Export to PDF</a> </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Phone Numbers</th>
                            <th>Attendance (%)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody> <?php if ($result && mysqli_num_rows($result) > 0): ?> <?php while ($row = mysqli_fetch_assoc($result)): ?> <tr>
                                    <td><?php echo htmlspecialchars($row['StudentID']); ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td>
                                        <div class="phone-numbers"> <strong>Parent:</strong> <?php echo htmlspecialchars($row['ParentPhno']); ?><br> <strong>Student:</strong> <?php echo htmlspecialchars($row['StudentPhno'] ?? 'N/A'); ?> </div>
                                    </td>
                                    <td><?php echo number_format($row['AttendancePercentage'] ?? 0, 2); ?></td>
                                    <td class="action-buttons"> <a href="view_student.php?id=<?php echo urlencode($row['StudentID']); ?>" class="view-btn" title="View Details"><i class="fas fa-eye"></i></a> <a href="edit_student.php?id=<?php echo urlencode($row['StudentID']); ?>" class="edit-btn" title="Edit"><i class="fas fa-edit"></i></a> <a href="delete_student.php?id=<?php echo urlencode($row['StudentID']); ?>" class="delete-btn" title="Delete"><i class="fas fa-trash"></i></a> </td>
                                </tr> <?php endwhile; ?> <?php else: ?> <tr>
                                <td colspan="5" style="text-align:center;">No students found for your account.</td>
                            </tr> <?php endif; ?> </tbody>
                </table>
            </div>
        </div>
    </main>
    <div id="alertModal" class="modal-overlay">
        <div class="modal-box">
            <div id="modalIcon" class="modal-icon"></div>
            <h3 id="modalTitle" class="modal-title"></h3>
            <p id="modalMessage" class="modal-message"></p> <button id="modalButton" class="modal-button">OK</button>
        </div>
    </div>
    <div id="confirmDeleteModal" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-icon error"><i class="fas fa-exclamation-triangle"></i></div>
            <h3 class="modal-title">Confirm Deletion</h3>
            <p class="modal-message">Are you sure you want to delete this student? This action cannot be undone.</p>
            <div class="modal-button-container"> <button id="confirmDeleteBtn" class="modal-button error">Delete</button> <button id="cancelDeleteBtn" class="modal-button cancel">Cancel</button> </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const alertModal = document.getElementById('alertModal');
            const alertModalButton = document.getElementById('modalButton');
            window.showAlert = function(type, title, message) {
                const modalIcon = document.getElementById('modalIcon');
                const modalTitle = document.getElementById('modalTitle');
                const modalMessage = document.getElementById('modalMessage');
                modalIcon.className = 'modal-icon';
                alertModalButton.className = 'modal-button';
                if (type === 'success') {
                    modalIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
                    modalIcon.classList.add('success');
                    alertModalButton.classList.add('success');
                } else {
                    modalIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
                    modalIcon.classList.add('error');
                    alertModalButton.classList.add('error');
                }
                modalTitle.textContent = title;
                modalMessage.textContent = message;
                alertModal.classList.add('show');
            }
            if (alertModal) {
                alertModalButton.addEventListener('click', () => alertModal.classList.remove('show'));
                alertModal.addEventListener('click', (event) => {
                    if (event.target === alertModal) {
                        alertModal.classList.remove('show');
                    }
                });
            }
            const confirmModal = document.getElementById('confirmDeleteModal');
            const confirmBtn = document.getElementById('confirmDeleteBtn');
            const cancelBtn = document.getElementById('cancelDeleteBtn');
            const deleteLinks = document.querySelectorAll('.delete-btn');
            let deleteUrl = '';
            if (confirmModal) {
                deleteLinks.forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        deleteUrl = this.href;
                        confirmModal.classList.add('show');
                    });
                });
                cancelBtn.addEventListener('click', () => {
                    confirmModal.classList.remove('show');
                });
                confirmBtn.addEventListener('click', () => {
                    window.location.href = deleteUrl;
                });
                confirmModal.addEventListener('click', (event) => {
                    if (event.target === confirmModal) {
                        confirmModal.classList.remove('show');
                    }
                });
            }
            <?php if ($show_flash_modal) {
                $modal_title = ($flash_type === 'success') ? 'Success!' : 'Alert';
                $message_escaped = addslashes($flash_message);
                echo "showAlert('{$flash_type}', '{$modal_title}', '{$message_escaped}');";
            } ?>
        });
    </script>
</body>

</html>