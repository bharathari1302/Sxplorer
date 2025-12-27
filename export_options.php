<?php
session_start();
require 'connection.php';

// Redirect if not logged in
if (!isset($_SESSION['TeacherID'])) {
    header("Location: login.php");
    exit();
}

// Define all possible fields that can be exported.
$available_fields = [
    'StudentID' => 'Student ID',
    'name' => 'Student Name',
    'ParentID' => 'Parent ID',
    'StudentPhno' => 'Student Phone',
    'ParentPhno' => 'Parent Phone',
    'eecMarks' => 'EEC Marks',
    'eecRemarks' => 'EEC Remarks',
    'PTISMarks' => 'PTIS Marks',
    'PTISRemarks' => 'PTIS Remarks',
    'CHEMMarks' => 'CHEM Marks',
    'CHEMRemarks' => 'CHEM Remarks',
    'PPMarks' => 'PP Marks',
    'PPRemarks' => 'PP Remarks',
];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Export Student Data - Sxplorer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Gugi&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --text-dark: #34495e;
            --border-color: #e0e0e0;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --green: #2ecc71;
            --blue: #3498db;
            --red: #e74c3c;
            --primary: #16a085;
            --bg-dark: #1e272e;
            --text: #ecf0f1;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            display: flex;
            background-image: url('front 2.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        .sidebar {
            width: 250px;
            background-color: #1ed497;
            height: 100vh;
            position: fixed;
            padding-top: 30px;
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }

        .sidebar h2 {
            font-family: "Bagel Fat One", cursive;
            color: var(--text);
            text-align: center;
            margin-bottom: 30px;
            font-size: 26px;
            letter-spacing: 1px;
        }

        .sidebar a {
            color: var(--text);
            padding: 15px 25px;
            text-decoration: none;
            font-size: 16px;
            font-family: "Gugi", sans-serif;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .sidebar a i {
            margin-right: 12px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: #34495e;
            border-left: 4px solid var(--bg-dark);
        }

        .content-area {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 30px;
            height: 100vh;
            overflow-y: auto;
        }

        .content-box {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .content-box h1 {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 25px;
        }

        .form-container {
            max-width: 700px;
        }

        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            background: #f9f9f9;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #eee;
        }

        .checkbox-group input {
            margin-right: 10px;
            width: 18px;
            height: 18px;
        }

        .checkbox-group label {
            font-size: 16px;
            color: var(--text-dark);
            cursor: pointer;
        }

        .form-actions {
            margin-top: 30px;
        }

        .form-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            padding: 12px 25px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
        }

        .export-pdf-btn {
            background-color: var(--red);
        }

        .export-pdf-btn:hover {
            background-color: #c0392b;
        }

        .select-all-btn {
            background-color: var(--blue);
            margin-bottom: 20px;
        }

        .select-all-btn:hover {
            background-color: #2980b9;
        }
    </style>
    <link rel="icon" type="image/png" href="front image .png">
</head>

<body>
    <!-- === PASTED SIDEBAR HTML === -->
    <div class="sidebar">
        <h2 style="text-align: center;">
            <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span>
        </h2>
        <a href="teacher_dashboard.php"><i class="fas fa-home"></i>Home</a>
        <a href="student_management.php" class="active"><i class="fas fa-user-graduate"></i>Student Management</a>
        <a href="attendance_management.php"><i class="fas fa-user-check"></i>Attendance</a>
        <a href="review_achievements.php"><i class="fas fa-check-double"></i>Review Achievements</a>
        <a href="leave_management.php"><i class="fas fa-calendar-alt"></i>Leave Management</a>
        <a href="settings.php"><i class="fas fa-cog"></i>Settings</a>
        <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>

    <main class="content-area">
        <div class="content-box">
            <h1>Export Student Data to PDF</h1>
            <p>Select the fields you want to include in the PDF report.</p>
            <br>
            <div class="form-container">
                <form action="generate_pdf.php" method="POST" target="_blank">

                    <button type="button" id="selectAll" class="form-btn select-all-btn"><i class="fas fa-check-square"></i> Select All</button>

                    <div class="checkbox-grid">
                        <?php foreach ($available_fields as $field_key => $field_label): ?>
                            <div class="checkbox-group">
                                <input type="checkbox" name="fields[]" value="<?php echo $field_key; ?>" id="<?php echo $field_key; ?>" checked>
                                <label for="<?php echo $field_key; ?>"><?php echo htmlspecialchars($field_label); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="form-btn export-pdf-btn"><i class="fas fa-file-pdf"></i> Generate PDF</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('selectAll').addEventListener('click', function() {
            var checkboxes = document.querySelectorAll('input[name="fields[]"]');
            var isAnyUnchecked = false;
            // Check if at least one box is unchecked
            for (var i = 0; i < checkboxes.length; i++) {
                if (!checkboxes[i].checked) {
                    isAnyUnchecked = true;
                    break;
                }
            }

            // If any were unchecked, check all. Otherwise, uncheck all.
            for (var i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = isAnyUnchecked;
            }

            this.innerHTML = isAnyUnchecked ? '<i class="fas fa-check-square"></i> Unselect All' : '<i class="far fa-square"></i> Select All';
        });

        // Initialize the button text on page load
        (function() {
            var checkboxes = document.querySelectorAll('input[name="fields[]"]');
            var allChecked = true;
            for (var i = 0; i < checkboxes.length; i++) {
                if (!checkboxes[i].checked) {
                    allChecked = false;
                    break;
                }
            }
            document.getElementById('selectAll').innerHTML = allChecked ? '<i class="fas fa-check-square"></i> Unselect All' : '<i class="far fa-square"></i> Select All';
        })();
    </script>
</body>

</html>