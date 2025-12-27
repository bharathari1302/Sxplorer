<?php
session_start();
require 'connection.php';
require_once 'send_sms.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['StudentID'])) {

    $student_id = $_POST['student_id'];
    $studentName = $_POST['name']; // Assuming this is passed from the form
    $leave_type = $_POST['leave_type'];
    $start_date_str = $_POST['start_date'];
    $end_date_str = $_POST['end_date'];
    $total_days = $_POST['total_days'];
    $reason = $_POST['reason'];
    $document_path = NULL; // Initialize as NULL

    // ---  DOCUMENT VALIDATION FOR SICK/MEDICAL LEAVE ---
    // UPLOAD_ERR_NO_FILE is the constant for when no file was uploaded.
    if (($leave_type === 'Sick' || $leave_type === 'Medical') && (!isset($_FILES['document']) || $_FILES['document']['error'] == UPLOAD_ERR_NO_FILE)) {
        $_SESSION['flash_message'] = "A supporting document is mandatory for Sick and Medical leave requests.";
        $_SESSION['flash_message_type'] = 'error';
        header("Location: apply_leave.php");
        exit();
    }

    // --- NEW: OVERLAP VALIDATION LOGIC ---
    $sql_check = "SELECT COUNT(*) as count 
                  FROM leave_requests 
                  WHERE student_id = ? 
                  AND status IN ('Pending', 'Approved') 
                  AND (? <= end_date AND ? >= start_date)";

    $stmt_check = mysqli_prepare($con, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "sss", $student_id, $start_date_str, $end_date_str);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);
    $overlap = mysqli_fetch_assoc($result_check);

    if ($overlap['count'] > 0) {
        // --- Overlap found, set error message and redirect back ---
        $_SESSION['flash_message'] = "A leave is applied for this day already. Please check your existing requests.";
        // The user's other file used `flash_message_type`, so we use it here for consistency.
        $_SESSION['flash_message_type'] = 'error'; 
        header("Location: apply_leave.php");
        exit();
    }
    // --- END OF NEW VALIDATION ---


    // If validation passes, continue with the original logic...
    if (isset($_FILES['document']) && $_FILES['document']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/leave_documents/'; // More specific directory
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
        $file_extension = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
        $unique_filename = uniqid('doc_', true) . '.' . $file_extension;
        $document_path = $upload_dir . $unique_filename;
        if (!move_uploaded_file($_FILES['document']['tmp_name'], $document_path)) {
            $document_path = NULL; // Reset to NULL on upload failure
        }
    }

    // Find the assigned teacher's phone number
    $teacherPhoneNumber = null;
    $teacherId = null; // Also fetch teacher ID for the insert
    $sql_find_teacher = "SELECT st.Phno, td.TeacherID 
                         FROM teacherdashboard td
                         JOIN signupteacher st ON td.TeacherID = st.TeacherID
                         WHERE td.StudentID = ?";
    
    $stmt_find_teacher = mysqli_prepare($con, $sql_find_teacher);
    mysqli_stmt_bind_param($stmt_find_teacher, "s", $student_id);
    mysqli_stmt_execute($stmt_find_teacher);
    $result_teacher = mysqli_stmt_get_result($stmt_find_teacher);
    if($row_teacher = mysqli_fetch_assoc($result_teacher)){
        $teacherPhoneNumber = $row_teacher['Phno'];
        $teacherId = $row_teacher['TeacherID']; // Store teacher ID
    }
    mysqli_stmt_close($stmt_find_teacher);

    // Insert the leave request into the database
    // CORRECTED: Using a more robust table structure. Your old one had a 'name' column which is redundant.
    // Assuming 'leave_requests' has columns: student_id, teacher_id, leave_type, etc.
    $sql_leave = "INSERT INTO leave_requests (student_id, teacher_id, name, leave_type, start_date, end_date, total_days, reason, document) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                  
    $stmt_leave = mysqli_prepare($con, $sql_leave);
    
    // Bind parameters for the corrected INSERT statement
    mysqli_stmt_bind_param($stmt_leave, "ssssssiss", 
        $student_id, $teacherId, $studentName, $leave_type, $start_date_str, $end_date_str, 
        $total_days, $reason, $document_path
    );

    if (mysqli_stmt_execute($stmt_leave)) {
        // If DB insert is successful, send the SMS Notification to the Teacher
        if ($teacherPhoneNumber) {
            $smsMessage = "Sxplorer Alert: New leave request from " . $studentName . " (" . $student_id . "). Please log in to review.";
            sendNotificationSms($teacherPhoneNumber, $smsMessage);
            
            $_SESSION['flash_message'] = "Your leave request has been submitted successfully and the teacher has been notified.";
            $_SESSION['flash_message_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = "Your leave request was submitted, but the assigned teacher could not be notified via SMS.";
            $_SESSION['flash_message_type'] = 'warning';
        }
        
        // On success, redirect to the leave history page.
        header("Location: apply_leave.php"); 
        exit();

    } else {
        $_SESSION['flash_message'] = "Error: Could not submit your leave request. Please try again. " . mysqli_stmt_error($stmt_leave);
        $_SESSION['flash_message_type'] = 'error';
        header("Location: apply_leave.php");
        exit();
    }
} else {
    // If accessed directly or without logging in, redirect to apply page.
    header("Location: apply_leave.php");
    exit();
}
?>
