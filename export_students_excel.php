<?php
session_start();
require 'connection.php';

// Load the PhpSpreadsheet library
// This assumes you have a standard Composer installation.
// If your vendor directory is elsewhere, adjust the path.
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;

// 1. Security Check: Ensure the teacher is logged in
if (!isset($_SESSION['TeacherID'])) {
    die("Access Denied. Please log in.");
}

$teacherId = $_SESSION['TeacherID'];

// 2. Create a new Spreadsheet object
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Student Data');

// 3. Set the Header Row and Style it
$sheet->setCellValue('A1', 'Student ID');
$sheet->setCellValue('B1', 'Name');
$sheet->setCellValue('C1', 'Student Phone');
$sheet->setCellValue('D1', 'Parent Phone');
$sheet->setCellValue('E1', 'Attendance (%)');

// Apply bold styling to the header row
$headerStyle = [
    'font' => [
        'bold' => true,
    ],
];
$sheet->getStyle('A1:E1')->applyFromArray($headerStyle);


// 4. Fetch the student data from the database
$sql = "
    SELECT
        td.StudentID,
        td.name,
        td.StudentPhno,
        td.ParentPhno,
        (
            SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) * 100.0 /
            NULLIF(SUM(CASE WHEN a.status IN ('Present', 'Absent') THEN 1 ELSE 0 END), 0)
        ) as AttendancePercentage
    FROM teacherdashboard td
    LEFT JOIN attendance a ON td.StudentID = a.student_id AND a.teacher_id = td.TeacherID
    WHERE td.TeacherID = ?
    GROUP BY td.StudentID, td.name, td.StudentPhno, td.ParentPhno
    ORDER BY td.name ASC
";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "s", $teacherId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// 5. Populate the spreadsheet with data from the database
$rowNumber = 2; // Start from row 2 (after the header)
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $sheet->setCellValue('A' . $rowNumber, $row['StudentID']);
        $sheet->setCellValue('B' . $rowNumber, $row['name']);
        $sheet->setCellValue('C' . $rowNumber, $row['StudentPhno'] ?? 'N/A');
        $sheet->setCellValue('D' . $rowNumber, $row['ParentPhno']);
        
        // Format attendance as a number
        $attendance = $row['AttendancePercentage'] ?? 0;
        $sheet->setCellValue('E' . $rowNumber, number_format($attendance, 2));

        $rowNumber++;
    }
}

// 6. Set Column Widths to Auto-Size for better readability
foreach (range('A', 'E') as $columnID) {
    $sheet->getColumnDimension($columnID)->setAutoSize(true);
}


// 7. Set headers to force download the file
$filename = "student_data_" . date('Y-m-d') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// 8. Create the writer and save the file to the browser's output stream
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

// 9. End script execution
exit();
?>