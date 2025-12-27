<?php
session_start();
require 'connection.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// --- Authentication and Initial Checks ---
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: attendance_management.php");
    exit();
}

$teacherId = $_SESSION['TeacherID'];

// --- File Upload and Processing Logic ---
if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] == UPLOAD_ERR_OK) {
    $file_tmp_path = $_FILES['import_file']['tmp_name'];

    try {
        $spreadsheet = IOFactory::load($file_tmp_path);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        // --- RE-WRITTEN: More robust logic for reading the grid headers ---
        $columnMap = [];
        $currentDay = 0;
        for ($col = 2; $col <= $highestColumnIndex; $col++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);

            // Get day from row 3. If it's a merged cell, it will have a value only on the first column of the merge.
            $dayValue = $sheet->getCell($colLetter . '3')->getValue();
            if ($dayValue !== null && is_numeric($dayValue)) {
                $currentDay = (int)$dayValue;
            }

            $subject = $sheet->getCell($colLetter . '4')->getValue();

            // We must have a valid day and subject to map the column
            if ($currentDay > 0 && !empty($subject)) {
                $columnMap[$col] = ['day' => $currentDay, 'subject' => $subject];
            }
        }

        // Prepare SQL statements
        $sql_find_student = "SELECT StudentID FROM teacherdashboard WHERE name = ? AND TeacherID = ? LIMIT 1";
        $stmt_find = mysqli_prepare($con, $sql_find_student);
        $sql_update = "INSERT INTO attendance (student_id, teacher_id, attendance_date, subject, status) 
                       VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)";
        $stmt_update = mysqli_prepare($con, $sql_update);

        $updated_count = 0;
        $title_text = $sheet->getCell('A1')->getValue();
        preg_match('/(\w+),\s*(\d{4})/', $title_text, $matches);
        $month = date('m', strtotime($matches[1] ?? 'now'));
        $year = $matches[2] ?? date('Y');

        // Loop through data rows (starting from row 5)
        for ($row = 5; $row <= $highestRow; $row++) {
            $studentName = trim($sheet->getCell('A' . $row)->getValue());
            if (empty($studentName)) continue;

            mysqli_stmt_bind_param($stmt_find, "ss", $studentName, $teacherId);
            mysqli_stmt_execute($stmt_find);
            $result_student = mysqli_stmt_get_result($stmt_find);

            if ($student_row = mysqli_fetch_assoc($result_student)) {
                $studentId = $student_row['StudentID'];

                // Loop through the columns for this student
                for ($col = 2; $col <= $highestColumnIndex; $col++) {
                    if (!isset($columnMap[$col])) continue;

                    $day = $columnMap[$col]['day'];
                    $subject = $columnMap[$col]['subject'];
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                    $statusValue = trim($sheet->getCell($colLetter . $row)->getValue());

                    $status = '';
                     $status = '';
                    if ($statusValue === 'P' || $statusValue === 'PRESENT') $status = 'Present';
                    elseif ($statusValue === 'A' || $statusValue === 'ABSENT') $status = 'Absent';
                    elseif (in_array(strtoupper($statusValue), ['L', 'LEAVE'])) $status = 'Leave';

                    if (!empty($status)) {
                        $date = "$year-$month-" . str_pad($day, 2, '0', STR_PAD_LEFT);

                        mysqli_stmt_bind_param($stmt_update, "sssss", $studentId, $teacherId, $date, $subject, $status);
                        mysqli_stmt_execute($stmt_update);
                        if (mysqli_stmt_affected_rows($stmt_update) > 0) {
                            $updated_count++;
                        }
                    }
                }
            }
        }
        mysqli_stmt_close($stmt_find);
        mysqli_stmt_close($stmt_update);

        $_SESSION['flash_message'] = "$updated_count attendance records were successfully imported/updated.";
        $_SESSION['flash_message_type'] = 'success';
    } catch (Exception $e) {
        // More specific error message
        $_SESSION['flash_message'] = "Error processing file: " . $e->getMessage();
        $_SESSION['flash_message_type'] = 'error';
    }
} else {
    $_SESSION['flash_message'] = "File upload error or no file was selected.";
    $_SESSION['flash_message_type'] = 'error';
}

// Redirect back to the attendance page
header("Location: attendance_management.php");
exit();
