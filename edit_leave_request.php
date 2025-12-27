<?php
session_start();
require 'connection.php';

// Authenticate student and check for leave ID
if (!isset($_SESSION['StudentID']) || !isset($_GET['id'])) {
  header("Location: leave_management_student.php");
  exit();
}

$studentId = $_SESSION['StudentID'];
$leaveId = $_GET['id'];
$message = '';
// --- NEW: Add variables for modal ---
$js_trigger_modal = false;
$message_type = '';

// --- First, fetch the existing request to get the current document path ---
$sql_fetch = "SELECT * FROM leave_requests WHERE id = ? AND student_id = ? AND status = 'Pending'";
$stmt_fetch = mysqli_prepare($con, $sql_fetch);
mysqli_stmt_bind_param($stmt_fetch, "is", $leaveId, $studentId);
mysqli_stmt_execute($stmt_fetch);
$result = mysqli_stmt_get_result($stmt_fetch);
$request = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_fetch);

// If no pending request is found, redirect away.
if (!$request) {
  header("Location: leave_management_student.php");
  exit();
}

// --- Handle form submission for UPDATE ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Get Form Data
  $leave_type = $_POST['leave_type'];
  $start_date_str = $_POST['start_date'];
  $end_date_str = $_POST['end_date'];
  $total_days = (int)$_POST['total_days']; // Cast to integer
  $reason = $_POST['reason'];

  // --- Document Handling Logic ---
  $document_path = $request['document'];

  if (isset($_FILES['document']) && $_FILES['document']['error'] == UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) {
      mkdir($upload_dir, 0755, true);
    }
    if (!empty($document_path) && file_exists($document_path)) {
      unlink($document_path);
    }

    $file_extension = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
    $unique_filename = uniqid('doc_', true) . '.' . $file_extension;
    $new_document_path = $upload_dir . $unique_filename;

    if (move_uploaded_file($_FILES['document']['tmp_name'], $new_document_path)) {
      $document_path = $new_document_path;
    } else {
      $message = "Error: Could not upload the new document.";
      $message_type = 'error';
      $js_trigger_modal = true;
    }
  } elseif (isset($_POST['remove_document'])) {
    if (!empty($document_path) && file_exists($document_path)) {
      unlink($document_path);
    }
    $document_path = NULL;
  }

  if (empty($message)) {
    $sql_update = "UPDATE leave_requests SET 
                        leave_type = ?, start_date = ?, end_date = ?, total_days = ?, reason = ?, document = ?
                       WHERE id = ? AND student_id = ?";

    $stmt_update = mysqli_prepare($con, $sql_update);

    $types = "sssisisi";
    mysqli_stmt_bind_param(
      $stmt_update,
      $types,
      $leave_type,
      $start_date_str,
      $end_date_str,
      $total_days,
      $reason,
      $document_path,
      $leaveId,
      $studentId
    );

    if (mysqli_stmt_execute($stmt_update)) {
      $_SESSION['flash_message'] = "Your leave request has been updated successfully!";
      $_SESSION['flash_message_type'] = 'success';
      header("Location: leave_management_student.php");
      exit();
    } else {
      $message = "Error: Could not update the request. " . mysqli_stmt_error($stmt_update);
      $message_type = 'error';
      $js_trigger_modal = true;
    }
    mysqli_stmt_close($stmt_update);
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>Edit Leave Request - Sxplorer</title>
  <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Gugi&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
  <style>
    :root {
      --primary: #1abc9c;
      --text-dark: #34495e;
      --border-color: #e0e0e0;
      --shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
      --bg-dark: #1e272e;
      --text: #ecf0f1;
      --green: #2ecc71;
      --red: #e74c3c;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background-image: url('front 2.jpg');
      display: flex;
      background-size: cover;
      background-attachment: fixed;
      background-position: center;
      margin: 0;
    }

    .sidebar {
      width: 250px;
      background-color: #1ed497;
      height: 100vh;
      position: fixed;
      top: 0;
      left: 0;
      display: flex;
      flex-direction: column;
      padding-top: 30px;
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
      overflow-y: auto;
    }

    .content-wrapper {
      background-color: rgba(255, 255, 255, 0.9);
      padding: 30px 40px;
      border-radius: 12px;
      box-shadow: var(--shadow);
      width: 100%;
      max-width: 850px;
      margin: 0 auto;
    }

    .content-wrapper h1 {
      font-family: "Allerta Stencil", sans-serif;
      font-size: 28px;
      color: var(--text-dark);
      margin-bottom: 25px;
    }

    .leave-form .form-group {
      margin-bottom: 20px;
    }

    .leave-form .form-group label {
      display: block;
      font-size: 16px;
      font-weight: 500;
      color: #555;
      margin-bottom: 8px;
      text-align: left;
      font-family: "Gugi", sans-serif;
    }

    .leave-form .form-group input,
    .leave-form .form-group select,
    .leave-form .form-group textarea {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid var(--border-color);
      border-radius: 6px;
      font-family: 'Poppins', sans-serif;
      font-size: 15px;
    }

    .leave-form .form-group textarea {
      resize: vertical;
      min-height: 80px;
    }

    .form-row {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
    }

    .form-row .form-group {
      flex: 1;
      min-width: 200px;
    }

    .action-buttons {
      margin-top: 20px;
      display: flex;
      gap: 15px;
    }

    .submit-btn,
    .cancel-btn {
      padding: 12px 25px;
      border: none;
      color: white;
      font-size: 16px;
      border-radius: 6px;
      cursor: pointer;
      font-weight: 600;
      font-family: 'Braah One', sans-serif;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .submit-btn {
      background-color: var(--green);
      flex-grow: 1;
    }

    .submit-btn:hover {
      background-color: #27ae60;
    }

    .cancel-btn {
      background-color: #7f8c8d;
    }

    .cancel-btn:hover {
      background-color: #6c7a7d;
    }

    .document-section {
      background-color: #f9f9f9;
      border: 1px dashed #ccc;
      border-radius: 6px;
      padding: 15px;
    }

    .current-document {
      margin-bottom: 10px;
      font-size: 14px;
    }

    .current-document a {
      color: var(--primary);
      font-weight: 600;
      text-decoration: none;
    }

    .current-document a:hover {
      text-decoration: underline;
    }

    .remove-doc-label {
      font-size: 14px;
      color: var(--red);
      cursor: pointer;
    }

    .remove-doc-label input {
      margin-right: 5px;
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
  </style>

  <link rel="icon" type="image/png" href="front image .png">
</head>

<body>
  <div class="sidebar">
    <h2 style="text-align: center;">
      <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span>
    </h2>
    <a href="student_dashboard.php"><i class="fas fa-user-circle"></i>My Dashboard</a>
    <a href="monthly_attendance_report.php"><i class="fas fa-calendar-alt"></i>Monthly Report</a>
    <a href="leave_management_student.php" class="active"><i class="fas fa-history"></i>My Leave Requests</a>
    <a href="apply_leave.php"><i class="fas fa-calendar-plus"></i>Apply for Leave</a>
    <a href="student_settings.php"><i class="fas fa-cog"></i>Settings</a>
    <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
  </div>

  <main class="content-area">
    <div class="content-wrapper">
      <h1>Edit Your Leave Request</h1>

      <div class="leave-form">
        <!-- ########## THE ONLY CHANGE IS HERE ########## -->
        <form action="edit_leave_request.php?id=<?php echo $leaveId; ?>" method="POST" enctype="multipart/form-data">
          <div class="form-group">
            <label for="leave_type">Leave Type</label>
            <select id="leave_type" name="leave_type" required>
              <option value="Sick" <?php if ($request['leave_type'] == 'Sick') echo 'selected'; ?>>Sick Leave</option>
              <option value="Casual" <?php if ($request['leave_type'] == 'Casual') echo 'selected'; ?>>Casual Leave</option>
              <option value="On-Duty" <?php if ($request['leave_type'] == 'On-Duty') echo 'selected'; ?>>On Duty (OD)</option>
            </select>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="start_date">From Date</label>
              <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($request['start_date']); ?>" required />
            </div>
            <div class="form-group">
              <label for="end_date">To Date</label>
              <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($request['end_date']); ?>" required />
            </div>
          </div>

          <div class="form-group">
            <label for="total_days">Total Days</label>
            <input type="number" id="total_days" name="total_days" value="<?php echo htmlspecialchars($request['total_days']); ?>" min="1" required />
          </div>

          <div class="form-group">
            <label for="reason">Reason for Leave</label>
            <textarea id="reason" name="reason" rows="4" required><?php echo htmlspecialchars($request['reason']); ?></textarea>
          </div>

          <div class="form-group document-section">
            <label for="document">Update Supporting Document</label>
            <?php if (!empty($request['document'])): ?>
              <p class="current-document">
                Current Document:
                <a href="<?php echo htmlspecialchars($request['document']); ?>" target="_blank">
                  <i class="fas fa-file-alt"></i> View Document
                </a>
              </p>
              <label class="remove-doc-label">
                <input type="checkbox" name="remove_document" value="1">
                Remove current document
              </label>
              <hr style="margin: 10px 0;">
            <?php endif; ?>
            <input type="file" id="document" name="document">
          </div>

          <div class="action-buttons">
            <button class="submit-btn" type="submit"><i class="fas fa-save"></i> Update Leave Request</button>
            <a href="leave_management_student.php" class="cancel-btn"><i class="fas fa-times"></i> Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </main>

  <!-- Modal HTML (No changes needed here) -->
  <div id="alertModal" class="modal-overlay">
    <div class="modal-box">
      <div id="modalIcon" class="modal-icon"></div>
      <h3 id="modalTitle" class="modal-title"></h3>
      <p id="modalMessage" class="modal-message"></p>
      <button id="modalButton" class="modal-button">OK</button>
    </div>
  </div>

  <!-- Modal JavaScript (No changes needed here) -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const modalOverlay = document.getElementById('alertModal');
      const modalButton = document.getElementById('modalButton');

      function showAlert(type, title, message) {
        const modalIcon = document.getElementById('modalIcon');
        const modalTitle = document.getElementById('modalTitle');
        const modalMessage = document.getElementById('modalMessage');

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
        modalMessage.textContent = message;
        modalOverlay.classList.add('show');
      }

      if (modalButton) {
        modalButton.addEventListener('click', () => {
          modalOverlay.classList.remove('show');
        });
      }
      if (modalOverlay) {
        modalOverlay.addEventListener('click', (event) => {
          if (event.target === modalOverlay) {
            modalOverlay.classList.remove('show');
          }
        });
      }


      <?php
      if ($js_trigger_modal) {
        $modal_title = ($message_type === 'success') ? 'Success!' : 'Update Failed';
        $message_escaped = addslashes($message);
        echo "showAlert('{$message_type}', '{$modal_title}', '{$message_escaped}');";
      }
      ?>
    });
  </script>
</body>

</html>