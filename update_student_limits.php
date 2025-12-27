<?php
session_start();
require 'connection.php';

// Check if a teacher is logged in and the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['TeacherID'])) {

    // Sanitize and retrieve POST data
    $student_id = mysqli_real_escape_string($con, $_POST['student_id']);
    $casual_limit = (int)$_POST['casual_limit'];
    $sick_limit = (int)$_POST['sick_limit'];
    $on_duty_limit = (int)$_POST['on_duty_limit'];
    
    // Ensure limits are not negative
    if ($casual_limit < 0 || $sick_limit < 0 || $on_duty_limit < 0) {
        $_SESSION['flash_message'] = "Leave limits cannot be negative.";
        $_SESSION['flash_message_type'] = 'error';
        header("Location: leave_management.php");
        exit();
    }

    // Prepare the update statement
    $sql = "UPDATE TeacherDashBoard 
            SET casual_leave_limit = ?, sick_leave_limit = ?, on_duty_leave_limit = ? 
            WHERE StudentID = ?";

    $stmt = mysqli_prepare($con, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iiis", $casual_limit, $sick_limit, $on_duty_limit, $student_id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash_message'] = "Leave limits for student " . htmlspecialchars($student_id) . " have been updated successfully.";
            $_SESSION['flash_message_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = "Error: Could not update the leave limits. " . mysqli_stmt_error($stmt);
            $_SESSION['flash_message_type'] = 'error';
        }
        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['flash_message'] = "Error preparing the update statement.";
        $_SESSION['flash_message_type'] = 'error';
    }

    header("Location: leave_management.php");
    exit();

} else {
    // If not a POST request or not logged in as a teacher, redirect
    header("Location: login.php");
    exit();
}
?>