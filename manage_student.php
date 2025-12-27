<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include("connection.php");

    $action = $_POST['action'];
    $student_id = $_POST['StudentID'];

    // Prepare all fields; default to null if missing (for update flexibility)
    $name = $_POST['name'] ?? null;
    $parent_id = $_POST['ParentID'] ?? null;
    $student_password = $_POST['Password'];
    $eec_marks = $_POST['eecMarks'] ?? null;
    $eec_remarks = $_POST['eecRemarks'] ?? null;
    $ptis_marks = $_POST['PTISMarks'] ?? null;
    $ptis_remarks = $_POST['PTISRemarks'] ?? null;
    $chem_marks = $_POST['CHEMMarks'] ?? null;
    $chem_remarks = $_POST['CHEMRemarks'] ?? null;
    $pp_marks = $_POST['PPMarks'] ?? null;
    $pp_remarks = $_POST['PPRemarks'] ?? null;
    $attendance = $_POST['Attendance'] ?? null;
    // ❗ Plain-text, no hashing


    // === ADD ===
    if ($action === 'add') {
        $stmt = $con->prepare("INSERT INTO TeacherDashBoard (
            StudentID, name, ParentID, Password,
            eecMarks, eecRemarks, PTISMarks, PTISRemarks,
            CHEMMarks, CHEMRemarks, PPMarks, PPRemarks, Attendance
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "ssssissssssss",
            $student_id,
            $name,
            $parent_id,
            $student_password,
            $eec_marks,
            $eec_remarks,
            $ptis_marks,
            $ptis_remarks,
            $chem_marks,
            $chem_remarks,
            $pp_marks,
            $pp_remarks,
            $attendance
        );

        $stmt->execute();
        $stmt->close();
    }

    // === UPDATE ===
    if ($action === 'update') {
        $sql = "UPDATE TeacherDashBoard SET 
            name=?, ParentID=?,
            eecMarks=?, eecRemarks=?,
            PTISMarks=?, PTISRemarks=?,
            CHEMMarks=?, CHEMRemarks=?,
            PPMarks=?, PPRemarks=?, 
            Attendance=?
            WHERE StudentID=?";

        $stmt = $con->prepare($sql);
        $stmt->bind_param(
            "sississsssss",
            $name,
            $parent_id,
            $eec_marks,
            $eec_remarks,
            $ptis_marks,
            $ptis_remarks,
            $chem_marks,
            $chem_remarks,
            $pp_marks,
            $pp_remarks,
            $attendance,
            $student_id
        );
        $stmt->execute();
        $stmt->close();
    }

    // === DELETE ===
    if ($action === 'delete') {
        $stmt = $con->prepare("DELETE FROM TeacherDashBoard WHERE StudentID=?");
        $stmt->bind_param("s", $student_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: teacher_dashboard.php");
    exit();
} else {
    header("Location: teacher_dashboard.php");
    exit();
}
