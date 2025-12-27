<?php
session_start();

// Load the Composer autoloader. This is all we need.
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Security check: ensure a teacher is logged in.
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}

// --- Prevent accidental output before sending headers ---
ob_start();

try {
    // 1. Create a new, blank Spreadsheet object
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('New Student Template');

    // 2. Define the header row. This is the most important part.
    // The order must match what your add_students.php upload script expects.
    $headers = [
        'StudentID',
        'name',
        'ParentID',
        'Password',
        'StudentPhno',
        'ParentPhno',
        'eecMarks',
        'eecRemarks',
        'PTISMarks',
        'PTISRemarks',
        'CHEMMarks',
        'CHEMRemarks',
        'PPMarks',
        'PPRemarks'
    ];

    // 3. Write the headers to the first row of the sheet.
    $sheet->fromArray($headers, NULL, 'A1');

    // NOTE: All database fetching code has been removed.

    // Auto-size columns for a nicer looking template
    foreach (range('A', 'N') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Clear any accidental output
    ob_end_clean();

    // 4. Set Headers to force the browser to download the file
    $filename = 'student_upload_template.xlsx'; // A more descriptive filename

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');

    // 5. Create the writer and send the file to the browser
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
} catch (Exception $e) {
    ob_end_clean();
    die("An error occurred while generating the template file: " . $e->getMessage());
}

exit();
