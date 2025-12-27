<?php
session_start();
require 'connection.php';

// Authentication: Redirect if a parent is not logged in.
if (!isset($_SESSION['ParentID'])) {
    header("Location: login.php");
    exit();
}
$parentId = $_SESSION['ParentID'];

// Initialize variables for the modal
$js_trigger_modal = false;
$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $studentId = $_POST['student_id'];
    $name = trim($_POST['name']);
    $parent_phno = trim($_POST['ParentPhno']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($name) || empty($parent_phno)) {
        $js_trigger_modal = true; // Trigger modal for this error
        $message = "Name and Your Contact Number fields cannot be empty.";
        $message_type = 'error';
    } elseif (!empty($password) && ($password !== $confirm_password)) {
        $js_trigger_modal = true; // Trigger modal for this error
        $message = "Passwords do not match. Please try again.";
        $message_type = 'error';
    } else {
        // Database Update
        $update_password = !empty($password);

        if ($update_password) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql_update = "UPDATE teacherdashboard SET name = ?, ParentPhno = ?, Password = ? WHERE StudentID = ? AND ParentID = ?";
            $stmt_update = mysqli_prepare($con, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "sssss", $name, $parent_phno, $hashed_password, $studentId, $parentId);
        } else {
            $sql_update = "UPDATE teacherdashboard SET name = ?, ParentPhno = ? WHERE StudentID = ? AND ParentID = ?";
            $stmt_update = mysqli_prepare($con, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "ssss", $name, $parent_phno, $studentId, $parentId);
        }

        if (mysqli_stmt_execute($stmt_update)) {
            // Set session message and redirect
            $_SESSION['flash_message'] = "Settings have been updated successfully!";
            $_SESSION['flash_message_type'] = 'success';
            header("Location: parent_settings.php");
            exit();
        } else {
            // Handle a rare database execution error
            $js_trigger_modal = true;
            $message = "Error: Could not update settings. A server error occurred.";
            $message_type = 'error';
        }
        mysqli_stmt_close($stmt_update);
    }
}

// --- MODIFIED: This block now runs AFTER the POST handling to catch messages from redirects ---
if (isset($_SESSION['flash_message'])) {
    $js_trigger_modal = true; // Trigger modal
    $message = $_SESSION['flash_message'];
    $message_type = $_SESSION['flash_message_type'] ?? 'error';
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_message_type']);
}

// Fetch child's data for display
$sql_fetch = "SELECT StudentID, name, ParentPhno FROM teacherdashboard WHERE ParentID = ?";
$stmt_fetch = mysqli_prepare($con, $sql_fetch);
mysqli_stmt_bind_param($stmt_fetch, "s", $parentId);
mysqli_stmt_execute($stmt_fetch);
$result_fetch = mysqli_stmt_get_result($stmt_fetch);
$child_data = mysqli_fetch_assoc($result_fetch);
mysqli_stmt_close($stmt_fetch);

if (!$child_data) {
    // To prevent errors if the child data is somehow missing
    die("Error: Could not find student data for your account.");
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Account Settings - Sxplorer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Gugi&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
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
            display: flex;
            background-image: url('front 2.jpg');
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
        }

        .content-wrapper {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            max-width: 800px;
            margin: 0 auto;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .page-header p {
            font-size: 16px;
            color: #777;
        }

        .settings-form .form-group {
            margin-bottom: 20px;
        }

        .settings-form label {
            display: block;
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }

        .settings-form input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 15px;
        }

        .form-info {
            font-size: 13px;
            color: #888;
            margin-top: 5px;
        }

        .submit-btn {
            padding: 12px;
            background-color: var(--primary);
            border: none;
            color: white;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
            margin-top: 10px;
        }

        .submit-btn:hover {
            background-color: #16a085;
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
        <a href="parent_dashboard.php"><i class="fas fa-chart-line"></i>Dashboard</a>
        <a href="child_performance.php"><i class="fas fa-graduation-cap"></i>Child's Performance</a>
        <a href="parent_settings.php" class="active"><i class="fas fa-cog"></i>Settings</a>
        <a href="login.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>

    <main class="content-area">
        <div class="content-wrapper">
            <div class="page-header">
                <h1>Account Settings</h1>
                <p>Update your child's profile and your contact information.</p>
            </div>

            <form action="parent_settings.php" method="POST" class="settings-form">
                <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($child_data['StudentID']); ?>">

                <div class="form-group">
                    <label for="name">Child's Name</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($child_data['name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="ParentPhno">Your Contact Phone Number</label>
                    <input type="text" id="ParentPhno" name="ParentPhno" value="<?php echo htmlspecialchars($child_data['ParentPhno']); ?>" required>
                </div>

                <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

                <div class="form-group">
                    <label for="password">New Student Password</label>
                    <input type="password" id="password" name="password" placeholder="Leave blank to keep current password">
                    <p class="form-info">Enter a new password for your child's account if you wish to change it.</p>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                </div>

                <button type="submit" class="submit-btn">Save Changes</button>
            </form>
        </div>
    </main>

    <div id="alertModal" class="modal-overlay">
        <div class="modal-box">
            <div id="modalIcon" class="modal-icon"></div>
            <h3 id="modalTitle" class="modal-title"></h3>
            <p id="modalMessage" class="modal-message"></p>
            <button id="modalButton" class="modal-button">OK</button>
        </div>
    </div>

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
            // This PHP trigger will now work correctly for both redirects and same-page errors
            if ($js_trigger_modal) {
                $modal_title = ($message_type === 'success') ? 'Success!' : 'Alert';
                $message_escaped = addslashes($message);
                echo "showAlert('{$message_type}', '{$modal_title}', '{$message_escaped}');";
            }
            ?>
        });
    </script>
</body>

</html>