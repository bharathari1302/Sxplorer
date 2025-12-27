<?php
session_start();
require 'connection.php';

// Ensure a teacher is logged in and the required parameters are set
if (!isset($_SESSION['TeacherID']) || !isset($_GET['id'])) {
    header("Location: leave_management.php");
    exit();
}

$leaveId = $_GET['id'];
$teacherId = $_SESSION['TeacherID'];

// Update the leave request status to 'Pending'
// We also join with teacherdashboard to ensure a teacher can only modify requests for their own students.
$sql = "UPDATE leave_requests lr
        JOIN teacherdashboard td ON lr.student_id = td.StudentID
        SET lr.status = 'Pending'
        WHERE lr.id = ? AND td.TeacherID = ?";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "is", $leaveId, $teacherId);

if (mysqli_stmt_execute($stmt)) {
    // Check if any row was actually updated
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['flash_message'] = "The leave request is now pending and can be re-edited by the student.";
        $_SESSION['flash_message_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Could not modify the leave request. It may not belong to one of your students.";
        $_SESSION['flash_message_type'] = 'error';
    }
} else {
    $_SESSION['flash_message'] = "An error occurred. Please try again.";
    $_SESSION['flash_message_type'] = 'error';
}

mysqli_stmt_close($stmt);
header("Location: leave_management.php");
exit();
