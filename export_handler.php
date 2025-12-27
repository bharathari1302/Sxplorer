<?php
session_start();
require 'connection.php';
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate; // Make sure this is included
use TCPDF;

// --- Authentication and Parameter Checks (Unchanged) ---
if (!isset($_SESSION['TeacherID'])) {
    die("Access Denied.");
}
if (!isset($_GET['month'], $_GET['year'], $_GET['format'])) {
    die("Missing parameters.");
}

$teacherId = $_SESSION['TeacherID'];
$month = (int)$_GET['month'];
$year = (int)$_GET['year'];
$format = $_GET['format'];

// --- START: DYNAMICALLY FETCH SUBJECTS (This is the crucial fix) ---
$subjects = [];
$sql_cols = "SHOW COLUMNS FROM teacherdashboard";
$result_cols = mysqli_query($con, $sql_cols);
if ($result_cols) {
    while ($col = mysqli_fetch_assoc($result_cols)) {
        // Find columns that end with 'Marks' to identify them as subjects
        if (substr($col['Field'], -5) === 'Marks') {
            // Remove 'Marks' from the end and use the clean subject name
            $subjects[] = substr($col['Field'], 0, -5);
        }
    }
}
// --- END: DYNAMICALLY FETCH SUBJECTS ---


// --- Data Fetching Logic (Unchanged) ---
$students = [];
// ... (Your student fetching logic is correct)
$sql_students = "SELECT StudentID, name FROM teacherdashboard WHERE TeacherID = ? ORDER BY name ASC";
$stmt_students = mysqli_prepare($con, $sql_students);
mysqli_stmt_bind_param($stmt_students, "s", $teacherId);
mysqli_stmt_execute($stmt_students);
$result_students = mysqli_stmt_get_result($stmt_students);
while ($row = mysqli_fetch_assoc($result_students)) { $students[$row['StudentID']] = $row['name']; }
mysqli_stmt_close($stmt_students);

$attendanceData = [];
// ... (Your attendance data fetching logic is correct)
$studentIds = array_keys($students);
if (!empty($studentIds)) {
    $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
    $sql_attendance = "SELECT student_id, DAY(attendance_date) as day, subject, status FROM attendance WHERE YEAR(attendance_date) = ? AND MONTH(attendance_date) = ? AND student_id IN ($placeholders)";
    $stmt_attendance = mysqli_prepare($con, $sql_attendance);
    $types = 'ii' . str_repeat('s', count($studentIds));
    $params = array_merge([$year, $month], $studentIds);
    mysqli_stmt_bind_param($stmt_attendance, $types, ...$params);
    mysqli_stmt_execute($stmt_attendance);
    $result_attendance = mysqli_stmt_get_result($stmt_attendance);
    while ($row = mysqli_fetch_assoc($result_attendance)) { $attendanceData[$row['student_id']][$row['day']][$row['subject']] = $row['status']; }
    mysqli_stmt_close($stmt_attendance);
}

$monthName = date('F', mktime(0, 0, 0, $month, 1, $year));
$daysInMonth = date('t', mktime(0, 0, 0, $month, 1, $year));
// The hardcoded $subjects array is now gone and replaced by the dynamic one above.

if ($format == 'xlsx') {
    ob_clean();
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle("$monthName $year");

    // Title
    $sheet->mergeCells('A1:F1');
    $sheet->setCellValue('A1', "Attendance Report for $monthName, $year");
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Headers
    $sheet->setCellValue('A3', 'Student Name');
    $sheet->mergeCells('A3:A4');
    $sheet->getStyle('A3:A4')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A3:A4')->getFont()->setBold(true);

    $columnIndex = 2;
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $startCol = Coordinate::stringFromColumnIndex($columnIndex);
        $endCol = Coordinate::stringFromColumnIndex($columnIndex + count($subjects) - 1);
        $sheet->mergeCells($startCol . '3:' . $endCol . '3');
        $sheet->setCellValue($startCol . '3', $day);
        $sheet->getStyle($startCol . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($startCol . '3')->getFont()->setBold(true);

        $subColIndex = $columnIndex;
        // THIS LOOP IS NOW DYNAMIC
        foreach ($subjects as $subject) {
            $colLetter = Coordinate::stringFromColumnIndex($subColIndex);
            // Use strtoupper for consistency
            $sheet->setCellValue($colLetter . '4', strtoupper($subject));
            $sheet->getColumnDimension($colLetter)->setWidth(7);
            $sheet->getStyle($colLetter . '4')->getFont()->setBold(true);
            $sheet->getStyle($colLetter . '4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $subColIndex++;
        }
        $columnIndex = $subColIndex;
    }

    // Data Rows
    $rowNum = 5;
    foreach ($students as $studentId => $studentName) {
        $sheet->setCellValue('A' . $rowNum, $studentName);
        $columnIndex = 2;
        for ($day = 1; $day <= $daysInMonth; $day++) {
            // THIS LOOP IS NOW DYNAMIC
            foreach ($subjects as $subject) {
                $colLetter = Coordinate::stringFromColumnIndex($columnIndex);
                $status = $attendanceData[$studentId][$day][$subject] ?? '';
                $statusChar = !empty($status) ? strtoupper(substr($status, 0, 1)) : '';
                $sheet->setCellValue($colLetter . $rowNum, $statusChar);
                $sheet->getStyle($colLetter . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $columnIndex++;
            }
        }
        $rowNum++;
    }
    $sheet->getColumnDimension('A')->setAutoSize(true);

    $filename = "Attendance_Sheet_{$monthName}_{$year}.xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
} elseif ($format == 'pdf') {
    ob_clean();

    // --- NEW: Custom PDF Class with a Footer for the Legend ---
    class AttendancePDF extends TCPDF
    {
        // Page footer
         public function Footer() {
            $this->SetY(-15);
            $this->SetFont('helvetica', 'B', 8);
            // Dynamic legend
            $legend_text = '';
            global $subjects; // Make subjects array available inside the method
            foreach($subjects as $s) {
                $legend_text .= strtoupper(substr($s, 0, 1)) . ': ' . strtoupper($s) . ', ';
            }
            $legend_text .= ' |  P: Present, A: Absent, -: Not Marked';
            $this->MultiCell(0, 5, 'Legend: ' . $legend_text, 0, 'L');

            // Page number
            $this->SetY(-15);
            $this->SetFont('helvetica', 'I', 8);
            $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
        }
    }

    // --- Use our new custom class ---
    $pdf = new AttendancePDF('P', PDF_UNIT, 'A4', true, 'UTF-8', false);

    // Set document info
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Sxplorer');
    $pdf->SetTitle("Attendance Report - $monthName $year");
    $pdf->setPrintHeader(false); // We create a custom header on each page
    $pdf->setPrintFooter(true);  // Make sure the footer is enabled

    // Set margins and auto page breaks
    $pdf->SetAutoPageBreak(TRUE, 20); // Increased bottom margin to fit footer
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetFont('helvetica', '', 9);

    // Loop through the month in weekly chunks
    $day_counter = 1;
    while ($day_counter <= $daysInMonth) {
        $pdf->AddPage();

        // Custom Header for each page
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'Sxplorer - Monthly Attendance Report', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 8, "$monthName, $year", 0, 1, 'C');
        $pdf->Ln(5);

        // Build the table for the current week
        $html = '<table border="1" cellpadding="3" cellspacing="0">';

        // Build header row for the week
        $html .= '<tr style="background-color:#34495e; color:white; font-weight:bold;">';
        $html .= '<th width="25%" align="center">Student Name</th>';

        $week_days = [];
        for ($i = 0; $i < 7 && $day_counter + $i <= $daysInMonth; $i++) {
            $current_day = $day_counter + $i;
            $day_name = date('D', mktime(0, 0, 0, $month, $current_day, $year));
            $html .= '<th width="10.7%" align="center">' . $day_name . '<br>' . $current_day . '</th>';
            $week_days[] = $current_day;
        }
        $html .= '</tr>';

        // Build data rows for the week
        foreach ($students as $studentId => $studentName) {
            $html .= '<tr>';
            $html .= '<td width="25%">' . htmlspecialchars($studentName) . '</td>';
            foreach ($week_days as $day) {
                $html .= '<td>';
                // Using a smaller font for the daily status to prevent wrapping issues
                $html .= '<span style="font-size: 7pt;">';
                foreach ($subjects as $subject) {
                    $status = $attendanceData[$studentId][$day][$subject] ?? '-';
                    $statusChar = substr($status, 0, 1);
                    $color = 'black';
                    if ($statusChar === 'A') $color = '#c0392b'; // Red
                    if ($statusChar === 'P') $color = '#27ae60'; // Green
                    $html .= '<span style="color:' . $color . ';">' . substr($subject, 0, 1) . ':' . $statusChar . '</span> ';
                }
                $html .= '</span>';
                $html .= '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        $day_counter += 7;
    }

    // The legend is now in the footer, so we can remove it from here.

    $filename = "Attendance_Report_{$monthName}_{$year}.pdf";
    $pdf->Output($filename, 'I');
    exit();
} else {
    die("Invalid format specified.");
}
