<?php
session_start();
require 'connection.php';
require 'vendor/autoload.php';

use TCPDF;

if (!isset($_SESSION['TeacherID'])) {
    die("Access Denied.");
}
if (!isset($_POST['student_id'], $_POST['month'], $_POST['year']) || empty($_POST['student_id'])) {
    die("Missing parameters.");
}

$teacherId = $_SESSION['TeacherID'];
$studentId = $_POST['student_id'];
$month = (int)$_POST['month'];
$year = (int)$_POST['year'];

// Fetch student's name
$student_name = '';
$sql_name = "SELECT name FROM teacherdashboard WHERE StudentID = ? AND TeacherID = ?";
$stmt_name = mysqli_prepare($con, $sql_name);
mysqli_stmt_bind_param($stmt_name, "ss", $studentId, $teacherId);
mysqli_stmt_execute($stmt_name);
$result_name = mysqli_stmt_get_result($stmt_name);
if ($row_name = mysqli_fetch_assoc($result_name)) {
    $student_name = $row_name['name'];
} else {
    die("Student not found or you do not have permission.");
}
mysqli_stmt_close($stmt_name);

// Fetch attendance data for the student
$attendanceData = [];
$sql_att = "SELECT DAY(attendance_date) as day, subject, status 
            FROM attendance 
            WHERE student_id = ? AND YEAR(attendance_date) = ? AND MONTH(attendance_date) = ?";
$stmt_att = mysqli_prepare($con, $sql_att);
mysqli_stmt_bind_param($stmt_att, "sii", $studentId, $year, $month);
mysqli_stmt_execute($stmt_att);
$result_att = mysqli_stmt_get_result($stmt_att);
while ($row = mysqli_fetch_assoc($result_att)) {
    $attendanceData[$row['day']][$row['subject']] = $row['status'];
}
mysqli_stmt_close($stmt_att);


// --- PDF Generation ---
ob_clean();
$pdf = new TCPDF('P', PDF_UNIT, 'A4', true, 'UTF-8', false);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Sxplorer');
$pdf->SetTitle('Attendance Report - ' . $student_name);
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 15);

$pdf->AddPage();

// --- Report Header ---
$monthName = date('F', mktime(0, 0, 0, $month, 1, $year));
$pdf->SetFont('helvetica', 'B', 18);
$pdf->Cell(0, 12, 'Monthly Attendance Report', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 14);
$pdf->Cell(0, 10, htmlspecialchars($student_name) . ' (' . htmlspecialchars($studentId) . ')', 0, 1, 'C');
$pdf->SetFont('helvetica', 'I', 12);
$pdf->Cell(0, 8, $monthName . ', ' . $year, 0, 1, 'C');
$pdf->Ln(10);

// --- Attendance Calendar ---
$daysInMonth = date('t', mktime(0, 0, 0, $month, 1, $year));
$subjects = ['EEC', 'PTIS', 'CHEM', 'PP'];

$html_calendar = '<table border="1" cellpadding="4" cellspacing="0">';
// Header
$html_calendar .= '<tr style="background-color:#34495e; color:white; font-weight:bold;">';
$day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
foreach ($day_names as $day_name) {
    $html_calendar .= '<th align="center" width="14.28%">' . $day_name . '</th>';
}
$html_calendar .= '</tr><tr>';

$first_day_of_week = date('N', mktime(0, 0, 0, $month, 1, $year));
for ($i = 1; $i < $first_day_of_week; $i++) {
    $html_calendar .= '<td style="background-color:#f2f2f2;"></td>';
}

$current_day_of_week = $first_day_of_week;
for ($day = 1; $day <= $daysInMonth; $day++) {
    $status_html = '<span style="font-size: 10pt; font-weight:bold;">' . $day . '</span><br>';
    $status_html .= '<span style="font-size: 7pt;">';
    foreach ($subjects as $subject) {
        $status = $attendanceData[$day][$subject] ?? '-';
        $statusChar = substr($status, 0, 1);
        $color = ($statusChar === 'A') ? '#c0392b' : (($statusChar === 'P') ? '#27ae60' : 'grey');
        $status_html .= '<span style="color:' . $color . ';">' . substr($subject, 0, 1) . ':' . $statusChar . '</span> ';
    }
    $status_html .= '</span>';
    $html_calendar .= '<td height="50">' . $status_html . '</td>';
    if ($current_day_of_week == 7) {
        $html_calendar .= '</tr><tr>';
        $current_day_of_week = 0;
    }
    $current_day_of_week++;
}

while ($current_day_of_week > 1 && $current_day_of_week <= 7) {
    $html_calendar .= '<td style="background-color:#f2f2f2;"></td>';
    $current_day_of_week++;
}
$html_calendar .= '</tr></table>';

$pdf->SetFont('helvetica', '', 9);
$pdf->writeHTML($html_calendar, true, false, true, false, '');

// --- Legend ---
$pdf->Ln(5);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 5, 'Legend:', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 5, 'E: EEC, T: PTIS, C: CHEM, P: PP', 0, 1, 'L');
$pdf->Cell(0, 5, 'P: Present (Green), A: Absent (Red), -: Not Marked (Grey)', 0, 1, 'L');

$filename = 'Attendance_' . str_replace(' ', '_', $student_name) . '_' . $monthName . '.pdf';
$pdf->Output($filename, 'I');
exit();
