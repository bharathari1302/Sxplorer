<?php
session_start();
require 'connection.php';
require_once 'send_sms.php';

// Check if a teacher is logged in
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}

// Check if the required parameters are in the URL
if (isset($_GET['id']) && isset($_GET['status'])) {
    
    $leaveId = $_GET['id'];
    $newStatus = $_GET['status'];

    // 1. Fetch all necessary info for update AND attendance logic
    $sql_get_info = "SELECT lr.student_id, lr.name, lr.leave_type, lr.start_date, lr.end_date, td.StudentPhno, td.ParentPhno
                     FROM leave_requests lr
                     JOIN teacherdashboard td ON lr.student_id = td.StudentID
                     WHERE lr.id = ?";
    
    $stmt_get_info = mysqli_prepare($con, $sql_get_info);
    mysqli_stmt_bind_param($stmt_get_info, "i", $leaveId);
    mysqli_stmt_execute($stmt_get_info);
    $result_info = mysqli_stmt_get_result($stmt_get_info);
    $info = mysqli_fetch_assoc($result_info);
    mysqli_stmt_close($stmt_get_info);

    if ($info && ($newStatus == 'Approved' || $newStatus == 'Declined')) {
        
        // 2. Update the leave request status
        $sql_update = "UPDATE leave_requests SET status = ? WHERE id = ?";
        $stmt_update = mysqli_prepare($con, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "si", $newStatus, $leaveId);
            
        if (mysqli_stmt_execute($stmt_update)) {
            
            // --- 3. CORRECTED LOGIC: If approved AND "On-Duty", update only 'Absent' records ---
            if ($newStatus == 'Approved' && $info['leave_type'] == 'On-Duty') {
                
                // This query now ONLY targets records marked as 'Absent'.
                $sql_update_attendance = "UPDATE attendance 
                                          SET status = 'Present' 
                                          WHERE student_id = ? 
                                          AND attendance_date BETWEEN ? AND ?
                                          AND status = 'Absent'";
                
                $stmt_att = mysqli_prepare($con, $sql_update_attendance);
                mysqli_stmt_bind_param($stmt_att, "sss", $info['student_id'], $info['start_date'], $info['end_date']);
                mysqli_stmt_execute($stmt_att);
                mysqli_stmt_close($stmt_att);
            }
            // --- END OF CORRECTED LOGIC ---

            // 4. Send SMS notifications
            $studentMessage = "Sxplorer Update: Your leave request (ID: $leaveId) has been $newStatus.";
            $parentMessage = "Sxplorer Update: The leave request for your child, {$info['name']}, (ID: $leaveId) has been $newStatus.";

            if (!empty($info['StudentPhno'])) {
                sendNotificationSms($info['StudentPhno'], $studentMessage);
            }
            if (!empty($info['ParentPhno'])) {
                sendNotificationSms($info['ParentPhno'], $parentMessage);
            }
            
            $_SESSION['flash_message'] = "Leave request has been " . strtolower($newStatus) . " and notifications were sent.";
            $_SESSION['flash_message_type'] = 'success';

        } else {
            $_SESSION['flash_message'] = "Error updating leave status.";
            $_SESSION['flash_message_type'] = 'error';
        }
        mysqli_stmt_close($stmt_update);

    } else {
        $_SESSION['flash_message'] = "An invalid status or leave ID was provided.";
        $_SESSION['flash_message_type'] = 'error';
    }
} else {
    $_SESSION['flash_message'] = "Required information is missing to update status.";
    $_SESSION['flash_message_type'] = 'error';
}

// Redirect back to the management page
header("Location: leave_management.php");
exit();
?>