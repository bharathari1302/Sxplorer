<?php
// ... (Your PHP logic at the top remains exactly the same as the last version) ...
session_start(); require 'connection.php';
if (!isset($_SESSION['StudentID'])) { header("Location: login.php"); exit(); }
$studentId = $_SESSION['StudentID'];
$js_trigger_modal = false; $message = ''; $message_type = '';
if (isset($_SESSION['flash_message'])) { $js_trigger_modal = true; $message = $_SESSION['flash_message']; $message_type = $_SESSION['flash_message_type'] ?? 'success'; unset($_SESSION['flash_message']); unset($_SESSION['flash_message_type']); }
$attendance = 0;
$sql_att = "SELECT (SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN status IN ('Present', 'Absent') THEN 1 ELSE 0 END), 0)) as AttendancePercentage FROM attendance WHERE student_id = ?";
$stmt_att = mysqli_prepare($con, $sql_att);
if ($stmt_att) { mysqli_stmt_bind_param($stmt_att, "s", $studentId); mysqli_stmt_execute($stmt_att); $result_att = mysqli_stmt_get_result($stmt_att); if ($att_data = mysqli_fetch_assoc($result_att)) { $attendance = $att_data['AttendancePercentage'] ?? 0; } mysqli_stmt_close($stmt_att); }
$leave_balances = [ 'Casual' => ['taken' => 0, 'total' => 10], 'Sick' => ['taken' => 0, 'total' => 5], 'On-Duty' => ['taken' => 0, 'total' => 15] ];
$sql_balance = "SELECT leave_type, SUM(total_days) as days_taken FROM leave_requests WHERE student_id = ? AND status = 'Approved' GROUP BY leave_type";
$stmt_balance = mysqli_prepare($con, $sql_balance);
if ($stmt_balance) {
    mysqli_stmt_bind_param($stmt_balance, "s", $studentId);
    mysqli_stmt_execute($stmt_balance);
    $result_balance = mysqli_stmt_get_result($stmt_balance);
    while ($row = mysqli_fetch_assoc($result_balance)) {
        $db_leave_type = $row['leave_type'];
        if ($db_leave_type === 'Personal Reason' && isset($leave_balances['Casual'])) {
            $leave_balances['Casual']['taken'] += (int)$row['days_taken'];
        } elseif (isset($leave_balances[$db_leave_type])) {
            $leave_balances[$db_leave_type]['taken'] += (int)$row['days_taken'];
        }
    }
    mysqli_stmt_close($stmt_balance);
}
$leave_history = [];
$sql_history = "SELECT id, leave_type, start_date, end_date, total_days, reason, status FROM leave_requests WHERE student_id = ? ORDER BY submitted_on DESC";
$stmt_history = mysqli_prepare($con, $sql_history);
if ($stmt_history) { mysqli_stmt_bind_param($stmt_history, "s", $studentId); mysqli_stmt_execute($stmt_history); $result_history = mysqli_stmt_get_result($stmt_history); while ($row = mysqli_fetch_assoc($result_history)) { $leave_history[] = $row; } mysqli_stmt_close($stmt_history); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>My Leave History - Sxplorer</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Braah+One&family=Allerta+Stencil&family=Gugi&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
  <style>
    /* ... (Your original CSS for the page layout remains here) ... */
    :root { --primary: #1abc9c; --text: #ecf0f1; --percentage: <?php echo $attendance; ?>; --green: #2ecc71; --red: #e74c3c; --orange: #f39c12; --bg-dark: #1e272e; --text-dark: #34495e; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { background-image: url("front 2.jpg"); font-family: "Poppins", sans-serif; background-size: cover; background-attachment: fixed; background-position: center; display: flex; }
    .sidebar { width: 250px; background-color: #1ed497; height: 100vh; position: fixed; padding-top: 30px; display: flex; flex-direction: column; }
    .sidebar h2 { font-family: "Bagel Fat One", cursive; color: var(--text); text-align: center; margin-bottom: 30px; font-size: 26px; letter-spacing: 1px; }
    .sidebar a { color: var(--text); padding: 15px 25px; text-decoration: none; font-size: 16px; font-family: "Gugi", sans-serif; display: flex; align-items: center; transition: 0.3s; border-left: 4px solid transparent; }
    .sidebar a i { margin-right: 12px; font-size: 18px; width: 20px; text-align: center; }
    .sidebar a:hover, .sidebar a.active { background-color: #34495e; border-left: 4px solid var(--bg-dark); }
    .main-content { margin: 20px 20px 20px 270px; padding: 40px; flex: 1; background-color: rgba(255, 255, 255, 0.9); border-radius: 10px; overflow-y: auto; height: calc(100vh - 40px); }
    .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; }
    .page-header h1 { font-family: "Allerta Stencil", sans-serif; font-size: 28px; color: #2c3e50; }
    .circular-progress { width: 110px; height: 110px; border-radius: 50%; background: conic-gradient(var(--primary) calc(var(--percentage) * 1%), #e0e0e0 0); display: inline-flex; align-items: center; justify-content: center; position: relative; }
    .circular-progress::before { content: ""; position: absolute; width: 85px; height: 85px; border-radius: 50%; background-color: #fff; z-index: 1; }
    .progress-value { position: relative; color: #34495e; font-family: "Allerta Stencil", sans-serif; font-size: 26px; z-index: 2; }
    .progress-label { font-family: "Gugi", sans-serif; font-size: 12px; color: #555; }
    .leave-balances { margin-bottom: 30px; }
    .leave-balances h2 { font-size: 20px; margin-bottom: 15px; color: #2c3e50; font-family: 'Allerta Stencil', sans-serif; }
    .progress-bar-group { margin-bottom: 10px; }
    .progress-bar-group label { font-family: 'Gugi', sans-serif; font-size: 14px; display: block; margin-bottom: 5px; }
    .progress-bar { background-color: #dfe6e9; border-radius: 20px; overflow: hidden; height: 20px; }
    .progress-bar-fill { height: 100%; text-align: center; color: white; line-height: 20px; font-size: 13px; font-family: sans-serif; transition: width 0.5s ease, background-color 0.5s ease; }
    .progress-bar-fill.normal { background-color: var(--primary); }
    .progress-bar-fill.warning { background-color: var(--orange); }
    .progress-bar-fill.critical { background-color: var(--red); }
    .leave-history h2 { font-size: 20px; margin-bottom: 15px; color: #2c3e50; font-family: 'Allerta Stencil', sans-serif; }
    .table-container { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-family: sans-serif; }
    th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; vertical-align: middle; }
    .status-cell, .action-cell { text-align: center; }
    .status-tag { display: inline-block; padding: 5px 15px; border-radius: 15px; color: white; font-size: 12px; font-weight: 600; text-transform: uppercase; min-width: 95px; text-align: center; }
    thead th { background-color: #34495e; color: white; }
    tbody tr:nth-of-type(even) { background-color: #f3f3f3; }
    .status-approved { background-color: var(--green); }
    .status-declined { background-color: var(--red); }
    .status-pending { background-color: var(--orange); }
    .action-buttons { display: inline-flex; gap: 8px; }
    .action-buttons a, .action-buttons button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 6px 12px; border: none; cursor: pointer; border-radius: 5px; color: white; text-decoration: none; font-size: 13px; transition: opacity 0.3s; font-family: 'Poppins', sans-serif; }
    .action-buttons a:hover, .action-buttons button:hover { opacity: 0.8; }
    .edit-btn { background-color: var(--primary); }
    .delete-btn { background-color: var(--red); }

    /* --- STYLES FOR BOTH MODALS --- */
    .modal-overlay {
      position: fixed; top: 0; left: 0; width: 100%; height: 100%;
      background-color: rgba(0, 0, 0, 0.6);
      display: none; justify-content: center; align-items: center;
      z-index: 1000; opacity: 0; transition: opacity 0.3s ease;
    }
    .modal-overlay.show { display: flex; opacity: 1; }
    .modal-box {
      background: white; border-radius: 10px; width: 90%; max-width: 450px;
      text-align: center; padding: 30px;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
      transform: scale(0.9); transition: transform 0.3s ease;
    }
    .modal-overlay.show .modal-box { transform: scale(1); }
    
    /* Styles for the Alert Modal (Checkmark/Cross) */
    .modal-icon { font-size: 50px; margin-bottom: 20px; }
    .modal-icon.success { color: var(--green); }
    .modal-icon.error { color: var(--red); }
    .modal-title { font-family: 'Gugi', sans-serif; font-size: 22px; color: var(--text-dark); margin-bottom: 10px; }
    .modal-message { font-family: 'Poppins', sans-serif; font-size: 16px; color: #555; margin-bottom: 30px; }
    .modal-button { display: inline-block; padding: 12px 30px; border-radius: 6px; border: none; font-family: 'Gugi', sans-serif; font-size: 16px; color: white; cursor: pointer; transition: opacity 0.3s; }
    .modal-button:hover { opacity: 0.9; }
    .modal-button.success { background-color: var(--green); }
    .modal-button.error { background-color: var(--red); }
    
    /* --- NEW: Styles for the Confirmation Modal --- */
    .confirm-modal-icon { font-size: 50px; margin-bottom: 20px; color: var(--orange); }
    .confirm-modal-buttons { display: flex; justify-content: center; gap: 15px; }
    .confirm-modal-button {
      padding: 10px 25px; border-radius: 6px; border: 2px solid;
      font-family: 'Gugi', sans-serif; font-size: 16px; cursor: pointer;
      transition: all 0.3s;
    }
    .confirm-btn-yes {
      background-color: var(--red); color: white; border-color: var(--red);
    }
    .confirm-btn-yes:hover { background-color: white; color: var(--red); }
    .confirm-btn-no {
      background-color: #bdc3c7; color: white; border-color: #bdc3c7;
    }
    .confirm-btn-no:hover { background-color: white; color: #bdc3c7; }
  </style>

  <link rel="icon" type="image/png" href="front image .png">
</head>
<body>
  <!-- ... (Sidebar HTML is unchanged) ... -->
  <div class="sidebar"> <h2 style="text-align: center;"> <span style="font-family: 'Copperplate', 'Papyrus', fantasy; color: red;">S</span><span style="font-family: 'Bagel Fat One', cursive; color: #34495e;">xplorer</span> </h2> <a href="student_dashboard.php"><i class="fas fa-user-circle"></i>My Dashboard</a> <a href="add_achievement.php"><i class="fas fa-trophy"></i>My Achievements</a> <a href="leave_management_student.php" class="active"><i class="fas fa-history"></i>My Leave Requests</a> <a href="monthly_attendance_report.php"><i class="fas fa-calendar-alt"></i>Monthly Report</a> <a href="apply_leave.php"><i class="fas fa-calendar-plus"></i>Apply for Leave</a> <a href="student_settings.php"><i class="fas fa-cog"></i>Settings</a> <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a> </div>

  <div class="main-content">
    <!-- ... (Page Header and Leave Balances HTML are unchanged) ... -->
    <div class="page-header"> <h1>My Leave Requests</h1> <div class="progress-wrapper"> <div class="circular-progress"><span class="progress-value"><?php echo number_format($attendance, 1); ?>%</span></div> <p class="progress-label">Your Attendance</p> </div> </div>
    <div class="leave-balances"> <h2>Leave Balances</h2> <?php foreach ($leave_balances as $type => $balance): ?> <?php $taken_percent = ($balance['total'] > 0) ? (($balance['taken'] / $balance['total']) * 100) : 0; $color_class = 'normal'; if ($taken_percent >= 90) { $color_class = 'critical'; } elseif ($taken_percent >= 75) { $color_class = 'warning'; } ?> <div class="progress-bar-group"> <label><?php echo htmlspecialchars($type); ?> Leave</label> <div class="progress-bar"><div class="progress-bar-fill <?php echo $color_class; ?>" style="width: <?php echo $taken_percent; ?>%"> <?php echo (int)$balance['taken']; ?> / <?php echo $balance['total']; ?> Taken </div></div> </div> <?php endforeach; ?> </div>

    <div class="leave-history">
      <h2>Request History</h2>
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>Leave Type</th><th>Dates</th><th>Total Days</th><th>Reason</th>
              <th class="status-cell">Status</th><th class="action-cell">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($leave_history)): ?>
              <?php foreach ($leave_history as $request): ?>
                <tr>
                  <td><?php echo htmlspecialchars($request['leave_type']); ?></td>
                  <td><?php echo date('M d, Y', strtotime($request['start_date'])); ?> to <?php echo date('M d, Y', strtotime($request['end_date'])); ?></td>
                  <td><?php echo htmlspecialchars($request['total_days']); ?></td>
                  <td><?php echo htmlspecialchars($request['reason']); ?></td>
                  <td class="status-cell"><span class="status-tag status-<?php echo strtolower(htmlspecialchars($request['status'])); ?>"><?php echo htmlspecialchars($request['status']); ?></span></td>
                  <td class="action-cell">
                    <div class="action-buttons">
                    <?php if ($request['status'] == 'Pending'): ?>
                      <a href="edit_leave_request.php?id=<?php echo $request['id']; ?>" class="edit-btn"><i class="fas fa-edit"></i> Edit</a>
                      <!-- MODIFIED: Use a button tag and data attribute -->
                      <button type="button" class="delete-btn" data-delete-url="delete_leave_request.php?id=<?php echo $request['id']; ?>">
                          <i class="fas fa-trash-alt"></i> Delete
                      </button>
                    <?php else: ?>
                      <span>-</span>
                    <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="6" style="text-align:center;">You have not submitted any leave requests yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Alert Modal (unchanged) -->
  <div id="alertModal" class="modal-overlay">
    <div class="modal-box"><div id="alertModalIcon" class="modal-icon"></div><h3 id="alertModalTitle" class="modal-title"></h3><p id="alertModalMessage" class="modal-message"></p><button id="alertModalButton" class="modal-button">OK</button></div>
  </div>

  <!-- NEW: Confirmation Modal HTML -->
  <div id="confirmModal" class="modal-overlay">
    <div class="modal-box">
      <div class="confirm-modal-icon"><i class="fas fa-exclamation-triangle"></i></div>
      <h3 class="modal-title">Confirm Deletion</h3>
      <p class="modal-message">Are you sure you want to delete this leave request? This action cannot be undone.</p>
      <div class="confirm-modal-buttons">
        <button id="confirmBtnNo" class="confirm-modal-button confirm-btn-no">Cancel</button>
        <a href="#" id="confirmBtnYes" class="confirm-modal-button confirm-btn-yes">Yes, Delete</a>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // --- Alert Modal Logic (unchanged) ---
      const alertModal = document.getElementById('alertModal');
      const alertModalButton = document.getElementById('alertModalButton');
      function showAlert(type, title, message) { /* ... same as before ... */ const modalIcon=document.getElementById('alertModalIcon');const modalTitle=document.getElementById('alertModalTitle');const modalMessage=document.getElementById('alertModalMessage');modalIcon.className='modal-icon';alertModalButton.className='modal-button';if(type==='success'){modalIcon.innerHTML='<i class="fas fa-check-circle"></i>';modalIcon.classList.add('success');alertModalButton.classList.add('success')}else{modalIcon.innerHTML='<i class="fas fa-times-circle"></i>';modalIcon.classList.add('error');alertModalButton.classList.add('error')}modalTitle.textContent=title;modalMessage.textContent=message;alertModal.classList.add('show')}
      if (alertModalButton) { alertModalButton.addEventListener('click', () => alertModal.classList.remove('show')); }
      if (alertModal) { alertModal.addEventListener('click', (event) => { if (event.target === alertModal) alertModal.classList.remove('show'); }); }
      <?php if ($js_trigger_modal) { $modal_title = ($message_type === 'success') ? 'Action Complete!' : 'Alert'; $message_escaped = addslashes($message); echo "showAlert('{$message_type}', '{$modal_title}', '{$message_escaped}');"; } ?>

      // --- NEW: Confirmation Modal Logic ---
      const confirmModal = document.getElementById('confirmModal');
      const confirmBtnYes = document.getElementById('confirmBtnYes');
      const confirmBtnNo = document.getElementById('confirmBtnNo');
      const deleteButtons = document.querySelectorAll('.delete-btn');

      deleteButtons.forEach(button => {
        button.addEventListener('click', function(event) {
          event.preventDefault(); // Stop the form submission
          const deleteUrl = this.dataset.deleteUrl;
          confirmBtnYes.href = deleteUrl; // Set the URL for the 'Yes' button
          confirmModal.classList.add('show');
        });
      });

      function closeConfirmModal() {
        confirmModal.classList.remove('show');
      }

      confirmBtnNo.addEventListener('click', closeConfirmModal);
      confirmModal.addEventListener('click', (event) => {
        if (event.target === confirmModal) {
          closeConfirmModal();
        }
      });
    });
  </script>
</body>
</html>