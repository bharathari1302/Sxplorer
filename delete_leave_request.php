<?php
session_start();
require 'connection.php';

// 1. Security Check: Ensure the user is logged in
if (!isset($_SESSION['StudentID'])) {
    header("Location: login.php");
    exit();
}

// 2. Security Check: Ensure an ID is provided via GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['id'])) {
    $_SESSION['flash_message'] = "Invalid request.";
    $_SESSION['flash_message_type'] = 'error';
    header("Location: leave_management_student.php");
    exit();
}

$request_id = (int)$_GET['id']; // Cast to integer for security
$student_id = $_SESSION['StudentID'];

// 3. Find the request to get the document path before deleting
$document_path = null;
$sql_find = "SELECT document FROM leave_requests WHERE id = ? AND student_id = ? AND status = 'Pending'";
$stmt_find = mysqli_prepare($con, $sql_find);
mysqli_stmt_bind_param($stmt_find, "is", $request_id, $student_id);
mysqli_stmt_execute($stmt_find);
$result_find = mysqli_stmt_get_result($stmt_find);
if ($row = mysqli_fetch_assoc($result_find)) {
    $document_path = $row['document'];
}
mysqli_stmt_close($stmt_find);


// 4. Core Logic: Delete the request from the database
// This query is very specific to ensure a student can only delete their OWN PENDING requests.
$sql_delete = "DELETE FROM leave_requests WHERE id = ? AND student_id = ? AND status = 'Pending'";

$stmt_delete = mysqli_prepare($con, $sql_delete);
mysqli_stmt_bind_param($stmt_delete, "is", $request_id, $student_id);
mysqli_stmt_execute($stmt_delete);

// 5. Check if the deletion was successful and provide feedback
if (mysqli_stmt_affected_rows($stmt_delete) > 0) {
    // If a document was associated with the request, delete it from the server
    if ($document_path && file_exists($document_path)) {
        unlink($document_path);
    }
    
    $_SESSION['flash_message'] = "Your leave request has been successfully deleted.";
    $_SESSION['flash_message_type'] = 'success';
} else {
    // This happens if the request was not found, didn't belong to the user, or was not pending
    $_SESSION['flash_message'] = "Could not delete the request. It may have already been processed or does not exist.";
    $_SESSION['flash_message_type'] = 'error';
}

mysqli_stmt_close($stmt_delete);
mysqli_close($con);

// 6. Redirect back to the leave history page
header("Location: leave_management_student.php");
exit();
?>