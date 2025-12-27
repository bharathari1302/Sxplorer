<?php
// Include the database connection
require 'connection.php';

// Check if an ID is provided in the URL and it's not empty
if (isset($_GET['id']) && !empty($_GET['id'])) {

    // Sanitize the ID to be safe
    $studentID = $_GET['id'];

    // Prepare the DELETE statement to prevent SQL injection
    $sql = "DELETE FROM teacherdashboard WHERE StudentID = ?";

    $stmt = mysqli_prepare($con, $sql);

    if ($stmt) {
        // Bind the student ID to the prepared statement
        mysqli_stmt_bind_param($stmt, "s", $studentID);

        // Execute the statement
        if (mysqli_stmt_execute($stmt)) {
            // If deletion is successful, redirect with a success message
            header("Location: student_management.php?delete_status=success");
            exit();
        } else {
            // If deletion fails, redirect with an error message
            header("Location: student_management.php?delete_status=error");
            exit();
        }
        mysqli_stmt_close($stmt);
    } else {
        // If preparing the statement fails
        header("Location: student_management.php?delete_status=error");
        exit();
    }
    mysqli_close($con);
} else {
    // If no ID was provided in the URL
    header("Location: student_management.php?delete_status=no_id");
    exit();
}
