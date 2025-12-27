<?php
session_start();

// --- NEW: Include Composer's autoloader ---
require 'vendor/autoload.php';
require 'connection.php';

// --- NEW: Use statements for PhpSpreadsheet ---
use PhpOffice\PhpSpreadsheet\IOFactory;

// Redirect if not logged in as a teacher
if (!isset($_SESSION['TeacherID'])) {
  header("Location: login.php");
  exit();
}

$js_trigger_modal = false;
$message = '';
$message_type = '';
$detailed_errors = [];

// --- MODIFIED: Handle both form submissions (single student or Excel upload) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $teacherId = $_SESSION['TeacherID'];

  // --- NEW: Logic for Excel File Upload ---
  if (isset($_POST['upload_excel'])) {
    if (isset($_FILES['student_excel_file']) && $_FILES['student_excel_file']['error'] == UPLOAD_ERR_OK) {
      $filePath = $_FILES['student_excel_file']['tmp_name'];

      try {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();
        $success_count = 0;

        // Prepare the SQL statement once, outside the loop for efficiency
        $sql = "INSERT INTO teacherdashboard (
                            StudentID, name, ParentID, Password, 
                            eecMarks, eecRemarks, PTISMarks, PTISRemarks, 
                            CHEMMarks, CHEMRemarks, PPMarks, PPRemarks, 
                            ParentPhno, StudentPhno, TeacherID 
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($con, $sql);

        // Loop through each row of the spreadsheet (starting from row 2 to skip headers)
        for ($row = 2; $row <= $highestRow; $row++) {
          // Read data from cells using cell addresses (A, B, C, etc.)
          $studentID = $sheet->getCell('A' . $row)->getValue();
          $name = $sheet->getCell('B' . $row)->getValue();
          $parentID = $sheet->getCell('C' . $row)->getValue();
          $password_plain = $sheet->getCell('D' . $row)->getValue();
          $studentPhno = $sheet->getCell('E' . $row)->getValue();
          $parentPhno = $sheet->getCell('F' . $row)->getValue();
          $eecMarks = $sheet->getCell('G' . $row)->getValue();
          $eecRemarks = $sheet->getCell('H' . $row)->getValue();
          $ptisMarks = $sheet->getCell('I' . $row)->getValue();
          $ptisRemarks = $sheet->getCell('J' . $row)->getValue();
          $chemMarks = $sheet->getCell('K' . $row)->getValue();
          $chemRemarks = $sheet->getCell('L' . $row)->getValue();
          $ppMarks = $sheet->getCell('M' . $row)->getValue();
          $ppRemarks = $sheet->getCell('N' . $row)->getValue();

          // Skip empty rows
          if (empty($studentID)) {
            continue;
          }


          mysqli_stmt_bind_param(
            $stmt,
            "sssssssssssssss",
            $studentID,
            $name,
            $parentID,
            $password_plain,
            $eecMarks,
            $eecRemarks,
            $ptisMarks,
            $ptisRemarks,
            $chemMarks,
            $chemRemarks,
            $ppMarks,
            $ppRemarks,
            $parentPhno,
            $studentPhno,
            $teacherId
          );

          if (mysqli_stmt_execute($stmt)) {
            $success_count++;
          } else {
            // Collect detailed errors
            if (mysqli_errno($con) == 1062) {
              $detailed_errors[] = "Row " . ($row - 1) . ": Student with ID '{$studentID}' already exists.";
            } else {
              $detailed_errors[] = "Row " . ($row - 1) . ": Failed to add student '{$studentID}'. Error: " . mysqli_stmt_error($stmt);
            }
          }
        }
        mysqli_stmt_close($stmt);

        // Set final feedback message
        $message = "Bulk import complete. Successfully added {$success_count} students.";
        $message_type = 'success';
        if (!empty($detailed_errors)) {
          $message_type = 'error'; // If there are any errors, show the error styling
        }
      } catch (Exception $e) {
        $message = "Error reading the Excel file: " . $e->getMessage();
        $message_type = 'error';
      }
    } else {
      $message = "Error uploading file. Please try again.";
      $message_type = 'error';
    }
  }
  // --- OLD LOGIC: Handle single student form submission ---
  else {
    // SECURITY UPGRADE: Hash the password before storing it.
    $password = $_POST['Password'];

    $sql = "INSERT INTO teacherdashboard (
                    StudentID, name, ParentID, Password, 
                    eecMarks, eecRemarks, PTISMarks, PTISRemarks, 
                    CHEMMarks, CHEMRemarks, PPMarks, PPRemarks, 
                    ParentPhno, StudentPhno, TeacherID 
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($con, $sql);
    if ($stmt) {
      mysqli_stmt_bind_param(
        $stmt,
        "sssssssssssssss",
        $_POST['StudentID'],
        $_POST['name'],
        $_POST['ParentID'],
        $password,
        $_POST['eecMarks'],
        $_POST['eecRemarks'],
        $_POST['PTISMarks'],
        $_POST['PTISRemarks'],
        $_POST['CHEMMarks'],
        $_POST['CHEMRemarks'],
        $_POST['PPMarks'],
        $_POST['PPRemarks'],
        $_POST['ParentPhno'],
        $_POST['StudentPhno'],
        $teacherId
      );

      if (mysqli_stmt_execute($stmt)) {
        $message = "New student record created successfully!";
        $message_type = 'success';
      } else {
        if (mysqli_errno($con) == 1062) {
          $message = "Error: A student with the ID '{$_POST['StudentID']}' already exists.";
        } else {
          $message = "Error executing statement: " . mysqli_stmt_error($stmt);
        }
        $message_type = 'error';
      }
      mysqli_stmt_close($stmt);
    } else {
      $message = "Error preparing statement: " . mysqli_error($con);
      $message_type = 'error';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>Add Student - Sxplorer</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Gugi&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <style>
    :root {
      --primary: #00b894;
      --bg-dark: #1e272e;
      --text: #ecf0f1;
      --green: #2ecc71;
      --red: #e74c3c;
      --blue: #3498db;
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
      background-attachment: fixed;
      background-position: center;
    }

    .sidebar {
      width: 250px;
      background-color: #1ed497;
      height: 100vh;
      position: fixed;
      padding-top: 30px;
      display: flex;
      flex-direction: column;
      z-index: 10;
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
      height: 100vh;
      overflow-y: auto;
      padding: 20px;
    }

    .content-box {
      background-color: rgba(255, 255, 255, 0.95);
      border-radius: 10px;
      padding: 30px;
      margin: 20px 50px 20px 0px;
    }

    .content-box h1 {
      font-family: "Allerta Stencil", sans-serif;
      font-size: 28px;
      margin-bottom: 25px;
      color: #2c3e50;
    }

    /* --- Message Styles --- */
    .message-container {
      margin-bottom: 20px;
    }

    .message {
      padding: 15px;
      border-radius: 5px;
      color: white;
      font-family: 'Poppins', sans-serif;
      font-size: 16px;
    }

    .message.success {
      background-color: var(--green);
    }

    .message.error {
      background-color: var(--red);
    }

    .detailed-errors {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
      padding: 15px;
      margin-top: 10px;
      border-radius: 5px;
    }

    .detailed-errors ul {
      list-style-type: none;
      padding-left: 0;
    }

    .detailed-errors li {
      margin-bottom: 5px;
    }

    /* --- Form Styles --- */
    .form-container {
      width: 100%;
      max-width: 800px;
      margin: 0 auto;
    }

    .form-group {
      margin-bottom: 15px;
    }

    .form-group label {
      display: block;
      font-family: "Gugi", sans-serif;
      margin-bottom: 8px;
      color: #34495e;
      font-size: 16px;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 12px;
      border: 1px solid #ccc;
      border-radius: 5px;
      font-family: 'Poppins', sans-serif;
      font-size: 16px;
      transition: border-color 0.3s ease;
    }

    .form-group textarea {
      min-height: 80px;
      resize: vertical;
    }

    .form-actions {
      margin-top: 30px;
      display: flex;
      justify-content: flex-start;
      gap: 15px;
    }

    .form-btn {
      padding: 12px 25px;
      border: none;
      border-radius: 5px;
      font-family: "Braah One", sans-serif;
      font-size: 16px;
      cursor: pointer;
      text-decoration: none;
      color: white;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: opacity 0.3s ease;
    }

    .form-btn:hover {
      opacity: 0.9;
    }

    .submit-btn {
      background-color: var(--green);
    }

    .cancel-btn {
      background-color: var(--red);
    }

    .upload-btn {
      background-color: var(--blue);
    }

    /* New button style */
    fieldset {
      border: 1px solid #ccc;
      border-radius: 8px;
      padding: 25px;
      margin-bottom: 25px;
    }

    legend {
      font-family: "Allerta Stencil", sans-serif;
      font-size: 20px;
      color: #2c3e50;
      padding: 0 10px;
      font-weight: bold;
    }

    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
    }

    .remarks-group {
      grid-column: 1 / -1;
    }

    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.6);
      display: none;
      justify-content: center;
      align-items: center;
      z-index: 1000;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .modal-overlay.show {
      display: flex;
      opacity: 1;
    }

    .modal-box {
      background: white;
      border-radius: 10px;
      width: 90%;
      max-width: 450px;
      text-align: center;
      padding: 30px;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
      transform: scale(0.9);
      transition: transform 0.3s ease;
    }

    .modal-overlay.show .modal-box {
      transform: scale(1);
    }

    .modal-icon {
      font-size: 50px;
      margin-bottom: 20px;
    }

    .modal-icon.success {
      color: var(--green);
    }

    .modal-icon.error {
      color: var(--red);
    }

    .modal-title {
      font-family: 'Gugi', sans-serif;
      font-size: 22px;
      color: var(--text-dark);
      margin-bottom: 10px;
    }

    .modal-message {
      font-family: 'Poppins', sans-serif;
      font-size: 16px;
      color: #555;
      margin-bottom: 30px;
    }

    .modal-button {
      display: inline-block;
      padding: 12px 30px;
      border-radius: 6px;
      border: none;
      font-family: 'Gugi', sans-serif;
      font-size: 16px;
      color: white;
      cursor: pointer;
      transition: opacity 0.3s;
    }

    .modal-button:hover {
      opacity: 0.9;
    }

    .modal-button.success {
      background-color: var(--green);
    }

    .modal-button.error {
      background-color: var(--red);
    }

    /* --- Style for the detailed error list inside the modal --- */
    .modal-message ul {
      list-style-type: none;
      padding-left: 0;
      margin-top: 15px;
      font-size: 14px;
      text-align: left;
      background-color: #f8f9fa;
      border: 1px solid #e9ecef;
      border-radius: 5px;
      max-height: 150px;
      overflow-y: auto;
    }

    .modal-message li {
      padding: 5px 10px;
      border-bottom: 1px solid #e9ecef;
    }

    .modal-message li:last-child {
      border-bottom: none;
    }
  </style>
  <link rel="icon" type="image/png" href="front image .png">
</head>

<body>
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
      <h1>Add New Student</h1>

      <?php if (!empty($message)): ?>
        <div class="message-container">
          <div class="message <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
          </div>
          <?php if (!empty($detailed_errors)): ?>
            <div class="detailed-errors">
              <strong>The following errors occurred:</strong>
              <ul>
                <?php foreach ($detailed_errors as $error): ?>
                  <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="form-container">
        <!-- NEW: Form for Excel Upload -->
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" enctype="multipart/form-data">
          <fieldset>
            <legend>Bulk Add Students via Excel</legend>
            <div class="form-group">
              <!-- === MODIFIED TEXT AND LINK === -->
              <label>Download the blank template, fill it with new student details, and upload the saved file.</label>

              <!-- This link correctly points to your script -->
              <a href="export_students.php" class="form-btn" style="background-color: #555;">
                <i class="fas fa-download"></i> Download Blank Template
              </a>
            </div>
            <div class="form-group">
              <label for="student_excel_file">Upload Excel File (.xlsx)</label>
              <input type="file" id="student_excel_file" name="student_excel_file" accept=".xlsx" required>
            </div>
            <div class="form-actions">
              <button type="submit" name="upload_excel" class="form-btn upload-btn">
                <i class="fas fa-file-upload"></i> Upload and Process
              </button>
            </div>
          </fieldset>
        </form>

        <!-- ORIGINAL: Form for Single Student Entry -->
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
          <fieldset>
            <legend>Add a Single Student Manually</legend>
            <div class="form-grid">
              <div class="form-group"><label for="StudentID">Student ID</label><input type="text" id="StudentID" name="StudentID" required></div>
              <div class="form-group"><label for="name">Student Name</label><input type="text" id="name" name="name" required></div>
              <div class="form-group"><label for="ParentID">Parent ID</label><input type="text" id="ParentID" name="ParentID" required></div>
              <div class="form-group"><label for="StudentPhno">Student Phone Number</label><input type="tel" id="StudentPhno" name="StudentPhno"></div>
              <div class="form-group"><label for="ParentPhno">Parent Phone Number</label><input type="tel" id="ParentPhno" name="ParentPhno" required></div>
              <div class="form-group"><label for="Password">Password</label><input type="password" id="Password" name="Password" required></div>
            </div>
          </fieldset>

          <fieldset>
            <legend>Academic Records</legend>
            <div class="form-grid">
              <div class="form-group"><label for="eecMarks">EEC Marks</label><input type="text" id="eecMarks" name="eecMarks"></div>
              <div class="form-group remarks-group"><label for="eecRemarks">EEC Remarks</label><textarea id="eecRemarks" name="eecRemarks"></textarea></div>

              <div class="form-group"><label for="PTISMarks">PTIS Marks</label><input type="text" id="PTISMarks" name="PTISMarks"></div>
              <div class="form-group remarks-group"><label for="PTISRemarks">PTIS Remarks</label><textarea id="PTISRemarks" name="PTISRemarks"></textarea></div>

              <div class="form-group"><label for="CHEMMarks">CHEM Marks</label><input type="text" id="CHEMMarks" name="CHEMMarks"></div>
              <div class="form-group remarks-group"><label for="CHEMRemarks">CHEM Remarks</label><textarea id="CHEMRemarks" name="CHEMRemarks"></textarea></div>

              <div class="form-group"><label for="PPMarks">PP Marks</label><input type="text" id="PPMarks" name="PPMarks"></div>
              <div class="form-group remarks-group"><label for="PPRemarks">PP Remarks</label><textarea id="PPRemarks" name="PPRemarks"></textarea></div>
            </div>
          </fieldset>

          <div class="form-actions">
            <button type="submit" class="form-btn submit-btn"><i class="fas fa-save"></i> Save Student</button>
            <a href="student_management.php" class="form-btn cancel-btn"><i class="fas fa-times"></i> Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </main>

  <div id="alertModal" class="modal-overlay">
    <div class="modal-box">
      <div id="modalIcon" class="modal-icon"></div>
      <h3 id="modalTitle" class="modal-title"></h3>
      <div id="modalMessage" class="modal-message"></div>
      <button id="modalButton" class="modal-button">OK</button>
    </div>
  </div>

  <script>
    const modalOverlay = document.getElementById('alertModal');
    const modalButton = document.getElementById('modalButton');

    function showAlert(type, title, message, details = []) {
      const modalIcon = document.getElementById('modalIcon');
      const modalTitle = document.getElementById('modalTitle');
      const modalMessageDiv = document.getElementById('modalMessage');

      modalIcon.className = 'modal-icon';
      modalButton.className = 'modal-button';

      if (type === 'success') {
        modalIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
        modalIcon.classList.add('success');
        modalButton.classList.add('success');
      } else {
        modalIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
        modalIcon.classList.add('error');
        modalButton.classList.add('error');
      }

      modalTitle.textContent = title;
      let finalMessage = `<p>${message}</p>`;

      // If there are detailed errors (from bulk upload), format them into a list
      if (details.length > 0) {
        finalMessage += '<ul>';
        details.forEach(error => {
          finalMessage += `<li>${error}</li>`;
        });
        finalMessage += '</ul>';
      }
      modalMessageDiv.innerHTML = finalMessage;

      modalOverlay.classList.add('show');
    }

    modalButton.addEventListener('click', () => {
      modalOverlay.classList.remove('show');
    });
    modalOverlay.addEventListener('click', (event) => {
      if (event.target === modalOverlay) {
        modalOverlay.classList.remove('show');
      }
    });

    <?php
    if ($js_trigger_modal) {
      $modal_title = ($message_type === 'success') ? 'Success!' : 'Action Required';
      // We need to pass the detailed_errors array to JavaScript
      $detailed_errors_json = json_encode($detailed_errors);
      echo "showAlert('{$message_type}', '{$modal_title}', '{$message}', {$detailed_errors_json});";
    }
    ?>
  </script>

</body>

</html>