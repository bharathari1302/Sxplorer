<?php
session_start();
require 'connection.php';

// Redirect to login if not logged in
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}
$teacherId = $_SESSION['TeacherID'];

// Handle flash messages from redirects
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

// --- QUERY to fetch leave limits for each student ---
$pending_requests = [];
$sql_pending = "SELECT lr.id, lr.student_id, lr.name, lr.leave_type, lr.start_date, lr.end_date, lr.total_days, lr.reason, lr.document, lr.status, lr.submitted_on,
                td.casual_leave_limit, td.sick_leave_limit, td.on_duty_leave_limit
                FROM leave_requests lr
                JOIN teacherdashboard td ON lr.student_id = td.StudentID
                WHERE td.TeacherID = ? AND lr.status = 'Pending'
                ORDER BY lr.submitted_on ASC";
$stmt_pending = mysqli_prepare($con, $sql_pending);
mysqli_stmt_bind_param($stmt_pending, "s", $teacherId);
mysqli_stmt_execute($stmt_pending);
$result_pending = mysqli_stmt_get_result($stmt_pending);
while ($row = mysqli_fetch_assoc($result_pending)) {
    $pending_requests[] = $row;
}
mysqli_stmt_close($stmt_pending);

// --- QUERY to fetch leave limits for each student ---
$history_requests = [];
$sql_history = "SELECT lr.id, lr.student_id, lr.name, lr.leave_type, lr.start_date, lr.end_date, lr.total_days, lr.status, lr.submitted_on,
                td.casual_leave_limit, td.sick_leave_limit, td.on_duty_leave_limit
                FROM leave_requests lr
                JOIN teacherdashboard td ON lr.student_id = td.StudentID
                WHERE td.TeacherID = ? AND lr.status != 'Pending'
                ORDER BY lr.submitted_on DESC";
$stmt_history = mysqli_prepare($con, $sql_history);
mysqli_stmt_bind_param($stmt_history, "s", $teacherId);
mysqli_stmt_execute($stmt_history);
$result_history = mysqli_stmt_get_result($stmt_history);
while ($row = mysqli_fetch_assoc($result_history)) {
    $history_requests[] = $row;
}
mysqli_stmt_close($stmt_history);

// --- Query for ALL students assigned to this teacher for the dropdown ---
$all_students = [];
$sql_students = "SELECT StudentID, name, casual_leave_limit, sick_leave_limit, on_duty_leave_limit 
                 FROM TeacherDashBoard 
                 WHERE TeacherID = ? 
                 ORDER BY name ASC";
$stmt_students = mysqli_prepare($con, $sql_students);
mysqli_stmt_bind_param($stmt_students, "s", $teacherId);
mysqli_stmt_execute($stmt_students);
$result_students = mysqli_stmt_get_result($stmt_students);
while ($row = mysqli_fetch_assoc($result_students)) {
    $all_students[] = $row;
}
mysqli_stmt_close($stmt_students);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Leave Management - Sxplorer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Gugi&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --text-dark: #34495e;
            --border-color: #e0e0e0;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --green: #2ecc71;
            --red: #e74c3c;
            --orange: #f39c12;
            --blue: #3498db;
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
            margin-bottom: 25px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .export-history-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 6px;
            background-color: var(--red);
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: opacity 0.3s;
            white-space: nowrap;
        }

        .export-history-btn:hover {
            opacity: 0.9;
        }

        .pending-requests-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .leave-card {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background-color: #fdfdfd;
            display: flex;
            flex-direction: column;
        }

        .leave-card-header {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
        }

        .leave-card-header strong {
            font-size: 16px;
            color: var(--text-dark);
        }

        .leave-card-header small {
            color: #777;
        }

        .leave-card-body {
            padding: 15px;
            flex-grow: 1;
            font-size: 14px;
        }

        .leave-card-body p {
            margin-bottom: 10px;
        }

        .leave-card-footer {
            padding: 15px;
            border-top: 1px solid var(--border-color);
            background-color: #f9f9f9;
            text-align: right;
        }

        .no-requests-message {
            text-align: center;
            padding: 30px;
            background-color: #f9f9f9;
            border-radius: 8px;
            color: #777;
            font-size: 16px;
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
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        thead th {
            background-color: var(--text-dark);
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        tbody td {
            font-size: 14px;
            color: #555;
        }

        tbody tr:nth-of-type(even) {
            background-color: #f9f9f9;
        }

        .status-tag {
            padding: 4px 10px;
            border-radius: 15px;
            color: white;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-approved {
            background-color: var(--green);
        }

        .status-declined {
            background-color: var(--red);
        }

        .status-pending {
            background-color: var(--orange);
        }

        .action-buttons a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: none;
            cursor: pointer;
            border-radius: 5px;
            margin-right: 5px;
            color: white;
            text-decoration: none;
            font-size: 13px;
            transition: opacity 0.3s;
        }

        .action-buttons a:hover {
            opacity: 0.8;
        }

        .approve-btn {
            background-color: var(--green);
        }

        .decline-btn {
            background-color: var(--red);
        }

        .view-doc-btn {
            background-color: var(--blue);
        }

        .allow-edit-btn {
            background-color: var(--orange);
        }

        .manage-limits-btn {
            background-color: #5D6D7E;
        }

        .modal-form-group {
            margin-bottom: 15px;
            text-align: left;
        }

        .modal-form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }

        .modal-form-group input {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }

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

        .modal-icon.confirm {
            color: var(--orange);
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

        .manage-limits-section {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid var(--border-color);
        }

        .manage-limits-form {
            max-width: 600px;
            margin-top: 20px;
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }

        .manage-limits-form .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }

        .manage-limits-form .form-group {
            flex: 1;
        }

        .manage-limits-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }

        .manage-limits-form input,
        .manage-limits-form select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }

        .manage-limits-form .save-btn {
            display: block;
            width: 100%;
            padding: 10px;
            background-color: var(--green);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
        }

        .manage-limits-form .save-btn:hover {
            opacity: 0.9;
        }

        .select-wrapper {
            position: relative;
            width: 100%;
            max-width: 600px;
            /* Match the form width */
        }

        .select-wrapper::after {
            content: '\f078';
            /* Font Awesome chevron-down icon */
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            /* Required for solid icons */
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            pointer-events: none;
            /* Allows clicks to pass through to the select element */
            color: var(--text-dark);
            transition: color 0.3s;
        }

        #studentSelector {
            /* Remove default browser appearance */
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;

            /* Match other input styles */
            width: 100%;
            padding: 10px 35px 10px 12px;
            /* Add padding on the right for the arrow */
            background-color: #fff;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            color: var(--text-dark);
            cursor: pointer;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        #studentSelector:hover {
            border-color: #a0a0a0;
        }

        #studentSelector:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.25);
            /* A subtle glow */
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
            <h1>Student Leave Requests</h1>

            <div class="section-header">
                <h2 class="section-title">Pending Requests for Review</h2>
            </div>
            <div class="pending-requests-container">
                <?php if (!empty($pending_requests)): ?>
                    <?php foreach ($pending_requests as $request): ?>
                        <div class="leave-card">
                            <div class="leave-card-header"><strong><?php echo htmlspecialchars($request['name']); ?></strong><br><small><?php echo htmlspecialchars($request['student_id']); ?></small></div>
                            <div class="leave-card-body">
                                <p><strong>Leave Type:</strong> <?php echo htmlspecialchars($request['leave_type']); ?></p>
                                <p><strong>Duration:</strong> <?php echo htmlspecialchars($request['total_days']); ?> day(s)</p>
                                <p><strong>Dates:</strong> <?php echo date('M d, Y', strtotime($request['start_date'])); ?> to <?php echo date('M d, Y', strtotime($request['end_date'])); ?></p>
                                <p><strong>Reason:</strong> <?php echo htmlspecialchars($request['reason']); ?></p>
                            </div>
                            <div class="leave-card-footer action-buttons">
                                <?php if (!empty($request['document'])): ?>
                                    <a href="<?php echo htmlspecialchars($request['document']); ?>" target="_blank" class="view-doc-btn"><i class="fas fa-file-alt"></i> View Doc</a>
                                <?php endif; ?>
                                <a href="update_leave_status.php?id=<?php echo $request['id']; ?>&status=Approved" class="approve-btn confirm-action" data-action="approve">Approve</a>
                                <a href="update_leave_status.php?id=<?php echo $request['id']; ?>&status=Declined" class="decline-btn confirm-action" data-action="decline">Decline</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-requests-message">No pending leave requests available to review.</div>
                <?php endif; ?>
            </div>

            <div class="section-header">
                <h2 class="section-title">Leave History</h2>
                <a href="export_leave_options.php" class="export-history-btn">
                    <i class="fas fa-file-pdf"></i> Export History to PDF
                </a>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Dates</th>
                            <th>Total Days</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($history_requests)): ?>
                            <?php foreach ($history_requests as $row): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['name']); ?></strong><br><small><?php echo htmlspecialchars($row['student_id']); ?></small></td>
                                    <td><?php echo date('M d, Y', strtotime($row['start_date'])); ?> to <?php echo date('M d, Y', strtotime($row['end_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['total_days']); ?></td>
                                    <td><span class="status-tag status-<?php echo strtolower(htmlspecialchars($row['status'])); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                    <td class="action-buttons">
                                        <a href="enable_editing.php?id=<?php echo $row['id']; ?>" class="allow-edit-btn confirm-action" data-action="allow edit" title="Allow Student to Edit">
                                            <i class="fas fa-undo"></i> Allow Edit
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align:center;">No leave request history available.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- --- NEW MANAGE LIMITS SECTION --- -->
            <div class="manage-limits-section">
                <h2 class="section-title">Manage Student Leave Limits</h2>
                <?php if (!empty($all_students)): ?>
                    <div class="form-group">
                        <label for="studentSelector">Select a student to manage their limits:</label>
                        <!-- Added a wrapper div for styling -->
                        <div class="select-wrapper">
                            <select id="studentSelector">
                                <option value="">-- Choose a Student --</option>
                                <?php foreach ($all_students as $student): ?>
                                    <option value="<?php echo $student['StudentID']; ?>"
                                        data-casual="<?php echo $student['casual_leave_limit']; ?>"
                                        data-sick="<?php echo $student['sick_leave_limit']; ?>"
                                        data-onduty="<?php echo $student['on_duty_leave_limit']; ?>">
                                        <?php echo htmlspecialchars($student['name']) . ' (' . htmlspecialchars($student['StudentID']) . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <form id="limitManagementForm" action="update_student_limits.php" method="POST" class="manage-limits-form" style="display: none;">
                        <input type="hidden" name="student_id" id="limitStudentIdInput">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="casual_limit">Casual Leave</label>
                                <input type="number" id="casual_limit" name="casual_limit" min="0" required>
                            </div>
                            <div class="form-group">
                                <label for="sick_limit">Sick Leave</label>
                                <input type="number" id="sick_limit" name="sick_limit" min="0" required>
                            </div>
                            <div class="form-group">
                                <label for="on_duty_limit">On-Duty Leave</label>
                                <input type="number" id="on_duty_limit" name="on_duty_limit" min="0" required>
                            </div>
                        </div>
                        <button type="submit" class="save-btn"><i class="fas fa-save"></i> Save Changes</button>
                    </form>

                <?php else: ?>
                    <p>No students are assigned to you.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Alert Modal (for success/error messages) -->
    <div id="alertModal" class="modal-overlay">
        <div class="modal-box">
            <div id="alertModalIcon" class="modal-icon"></div>
            <h3 id="alertModalTitle" class="modal-title"></h3>
            <p id="alertModalMessage" class="modal-message"></p>
            <button id="alertModalButton" class="modal-button">OK</button>
        </div>
    </div>

    <!-- === NEW: Confirmation Modal (for actions) === -->
    <div id="confirmActionModal" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-icon confirm"><i class="fas fa-exclamation-triangle"></i></div>
            <h3 class="modal-title">Confirm Action</h3>
            <p id="confirmActionMessage" class="modal-message"></p>
            <div class="modal-button-container">
                <button id="cancelActionBtn" class="modal-button cancel">Cancel</button>
                <button id="confirmActionBtn" class="modal-button">Confirm</button>
            </div>
        </div>
    </div>

    <!--- Manage Limits Modal  --->
    <div id="manageLimitsModal" class="modal-overlay">
        <div class="modal-box">
            <h3 class="modal-title">Manage Leave Limits for <span id="limitStudentName"></span></h3>
            <form action="update_student_limits.php" method="POST">
                <input type="hidden" name="student_id" id="limitStudentIdInput">
                <div class="modal-form-group">
                    <label for="casual_limit">Casual Leave Limit</label>
                    <input type="number" id="casual_limit" name="casual_limit" min="0" required>
                </div>
                <div class="modal-form-group">
                    <label for="sick_limit">Sick Leave Limit</label>
                    <input type="number" id="sick_limit" name="sick_limit" min="0" required>
                </div>
                <div class="modal-form-group">
                    <label for="on_duty_limit">On-Duty Leave Limit</label>
                    <input type="number" id="on_duty_limit" name="on_duty_limit" min="0" required>
                </div>
                <div class="modal-button-container">
                    <button type="button" id="cancelLimitsBtn" class="modal-button cancel">Cancel</button>
                    <button type="submit" class="modal-button success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- Alert Modal Logic (for flash messages) ---
            const alertModal = document.getElementById('alertModal');
            const alertModalButton = document.getElementById('alertModalButton');

            function showAlert(type, title, message) {
                const modalIcon = document.getElementById('alertModalIcon');
                const modalTitle = document.getElementById('alertModalTitle');
                const modalMessage = document.getElementById('alertModalMessage');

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

            if (alertModalButton) {
                alertModalButton.addEventListener('click', () => alertModal.classList.remove('show'));
            }
            if (alertModal) {
                alertModal.addEventListener('click', (event) => {
                    if (event.target === alertModal) alertModal.classList.remove('show');
                });
            }

            <?php
            if ($js_trigger_modal) {
                $modal_title = ($message_type === 'success') ? 'Action Complete!' : 'Alert';
                $message_escaped = addslashes($message);
                echo "showAlert('{$message_type}', '{$modal_title}', '{$message_escaped}');";
            }
            ?>

            // --- Confirmation Modal Logic (for Approve/Decline/Allow Edit) ---
            const confirmModal = document.getElementById('confirmActionModal');
            const confirmMsg = document.getElementById('confirmActionMessage');
            const confirmBtn = document.getElementById('confirmActionBtn');
            const cancelBtn = document.getElementById('cancelActionBtn');
            const actionLinks = document.querySelectorAll('.confirm-action');
            let actionUrl = '';

            actionLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    actionUrl = this.href;
                    const actionType = this.dataset.action;

                    confirmBtn.className = 'modal-button'; // Reset class

                    if (actionType === 'approve') {
                        confirmMsg.textContent = 'Are you sure you want to approve this request?';
                        confirmBtn.classList.add('success');
                    } else if (actionType === 'decline') {
                        confirmMsg.textContent = 'Are you sure you want to decline this request?';
                        confirmBtn.classList.add('error');
                    } else if (actionType === 'allow edit') {
                        confirmMsg.textContent = 'This will reset the status to Pending and allow the student to edit. Are you sure?';
                        confirmBtn.classList.add('allow-edit-btn');
                    }

                    confirmModal.classList.add('show');
                });
            });

            if (confirmBtn) {
                confirmBtn.addEventListener('click', () => {
                    window.location.href = actionUrl;
                });
            }
            if (cancelBtn) {
                cancelBtn.addEventListener('click', () => {
                    confirmModal.classList.remove('show');
                });
            }
            if (confirmModal) {
                confirmModal.addEventListener('click', (event) => {
                    if (event.target === confirmModal) {
                        confirmModal.classList.remove('show');
                    }
                });
            }

            // --- Manage Limits Modal Logic ---
            const manageLimitsModal = document.getElementById('manageLimitsModal');
            const manageLimitsBtns = document.querySelectorAll('.manage-limits-btn');
            const cancelLimitsBtn = document.getElementById('cancelLimitsBtn');

            manageLimitsBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Get data from the clicked button
                    const studentId = this.dataset.studentid;
                    const studentName = this.dataset.studentname;
                    const casualLimit = this.dataset.casual;
                    const sickLimit = this.dataset.sick;
                    const ondutyLimit = this.dataset.onduty;

                    // Populate the modal
                    document.getElementById('limitStudentName').textContent = studentName;
                    document.getElementById('limitStudentIdInput').value = studentId;
                    document.getElementById('casual_limit').value = casualLimit;
                    document.getElementById('sick_limit').value = sickLimit;
                    document.getElementById('on_duty_limit').value = ondutyLimit;

                    // Show the modal
                    manageLimitsModal.classList.add('show');
                });
            });

            if (cancelLimitsBtn) {
                cancelLimitsBtn.addEventListener('click', () => {
                    manageLimitsModal.classList.remove('show');
                });
            }

            if (manageLimitsModal) {
                manageLimitsModal.addEventListener('click', (event) => {
                    if (event.target === manageLimitsModal) {
                        manageLimitsModal.classList.remove('show');
                    }
                });
            }

            const studentSelector = document.getElementById('studentSelector');
            const limitForm = document.getElementById('limitManagementForm');

            if (studentSelector) {
                studentSelector.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];

                    if (selectedOption.value) {
                        // A student is selected
                        const studentId = selectedOption.value;
                        const casualLimit = selectedOption.dataset.casual;
                        const sickLimit = selectedOption.dataset.sick;
                        const ondutyLimit = selectedOption.dataset.onduty;

                        // Populate the form fields
                        document.getElementById('limitStudentIdInput').value = studentId;
                        document.getElementById('casual_limit').value = casualLimit;
                        document.getElementById('sick_limit').value = sickLimit;
                        document.getElementById('on_duty_limit').value = ondutyLimit;

                        // Show the form
                        limitForm.style.display = 'block';
                    } else {
                        // The "-- Choose a Student --" option is selected
                        limitForm.style.display = 'none';
                    }
                });
            }


        });
    </script>
</body>

</html>