<?php
session_start();
$errorMessage = "";
$loginRole = "teacher"; // Show teacher login by default

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  include 'connection.php';

  // Safely get POST data to prevent "Undefined array key" warnings
  $Password = $_POST['Password'] ?? '';
  $profession = $_POST['profession'] ?? '';
  $loginRole = $profession;

  if ($profession === 'student' || $profession === 'parent') {
    $table = 'TeacherDashBoard';
    $idField = $profession === 'student' ? 'StudentID' : 'ParentID';
    $id = $_POST[$idField] ?? '';

    if (!empty($id)) {
        $stmt = $con->prepare("SELECT * FROM $table WHERE $idField = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
          $row = $result->fetch_assoc();
          if ($Password === $row['Password']) {
            $_SESSION[$idField] = $id;
            header("Location: " . $profession . "_dashboard.php");
            exit();
          } else {
            $errorMessage = "Incorrect password.";
          }
        } else {
          $errorMessage = ucfirst($profession) . " ID not found.";
        }
    } else {
        $errorMessage = ucfirst($profession) . " ID cannot be empty.";
    }

  } elseif ($profession === 'teacher') {
    // This is the primary fix for the warning you saw
    $identifier = $_POST['identifier'] ?? '';
    
    if (!empty($identifier)) {
        $table = 'signupteacher';
        
        // Determine if the identifier is an email or a TeacherID
        $loginColumn = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'Email' : 'TeacherID';

        $stmt = $con->prepare("SELECT * FROM $table WHERE $loginColumn = ?");
        $stmt->bind_param("s", $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
          $row = $result->fetch_assoc();
          if ($Password === $row['Password']) {
            // Always store the TeacherID in the session
            $_SESSION['TeacherID'] = $row['TeacherID'];
            header("Location: teacher_dashboard.php");
            exit();
          } else {
            $errorMessage = "Incorrect password.";
          }
        } else {
          $errorMessage = "Teacher ID or Email not found.";
        }
    } else {
        $errorMessage = "Teacher ID or Email cannot be empty.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Sxplorer</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href='https://fonts.googleapis.com/css?family=Angkor' rel='stylesheet'>
  <link href='https://fonts.googleapis.com/css?family=Patua One' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <link rel="icon" type="image/png" href="front image .png">

  <style>
    html, body {
      height: 100%;
    }
    body {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      background-color: #333; /* Fallback color */
    }
    /* This pseudo-element creates the blurred background */
    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
        
        /* IMPORTANT: Replace with the path to your background image */
        background-image: url('path/to/your/background-image.jpg');
        background-size: cover;
        background-position: center;
        
        /* This applies the blur effect */
        filter: blur(8px);
        -webkit-filter: blur(8px);
        
        /* Prevents sharp edges from the blur showing */
        transform: scale(1.1);
    }
    /* This section grows to fill space and centers the login box */
    .main-content-section {
      flex: 1 0 auto;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    footer {
      flex-shrink: 0;
    }
    .toggle-password-icon {
      cursor: pointer;
    }
    /* Wrapper for the form for better readability */
    .form-wrapper {
        background: rgba(0, 0, 0, 0.3);
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
    }
  </style>
</head>

<body>

  <header class="header login-header">
    <h1 class="text-center mt-5" style="font-family: Angkor; color: black;">Login - Sxplorer</h1>
  </header>

  <div class="main-content-section">
    <div class="container text-center form-wrapper" style="max-width: 550px;">
      <div id="role-buttons" class="d-flex justify-content-center gap-3 mb-5" role="group" aria-label="Login Options">
        <button type="button" class="btn btn-primary login-role-btn" onclick="showForm('student')">Student</button>
        <button type="button" class="btn btn-success login-role-btn" onclick="showForm('teacher')">Teacher</button>
        <button type="button" class="btn btn-warning text-dark login-role-btn" onclick="showForm('parent')">Parent</button>
      </div>

      <!-- Student Login Form -->
      <div id="student" class="login-form" style="display:none;">
        <h2 style="font-family: Patua One; color: white;">Student Login</h2>
        <?php if (!empty($errorMessage) && $loginRole === 'student'): ?>
          <div class="alert alert-danger mx-auto" style="max-width: 400px;"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>
        <form class="d-flex flex-column align-items-center" method="post" action="">
          <input type="hidden" name="profession" value="student">
          <input type="text" class="form-control my-3" style="max-width: 400px;" name="StudentID" placeholder="Student ID" required>
          <div class="input-group my-3" style="max-width: 400px;">
            <input type="password" class="form-control" id="studentPassword" name="Password" placeholder="Password" required>
            <span class="input-group-text">
              <i class="fas fa-eye toggle-password-icon" id="toggleStudentPassword"></i>
            </span>
          </div>
          <p class="mt-3 text-light">Don't have an account? <a href="signup.php?role=student" class="text-primary">Sign Up</a></p>
          <button class="btn login-btn mt-2" type="submit">Login</button>
        </form>
      </div>

      <!-- Teacher Login Form -->
      <div id="teacher" class="login-form" style="display:block;">
        <h2 style="font-family: Patua One;color: white;">Teacher Login</h2>
        <?php if (!empty($errorMessage) && $loginRole === 'teacher'): ?>
          <div class="alert alert-danger mx-auto" style="max-width: 400px;"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>
        <form class="d-flex flex-column align-items-center" method="post" action="">
          <input type="hidden" name="profession" value="teacher">
          <input type="text" class="form-control my-3" style="max-width: 400px;" name="identifier" placeholder="Teacher ID or Email" required>
          <div class="input-group my-3" style="max-width: 400px;">
            <input type="password" class="form-control" id="teacherPassword" name="Password" placeholder="Password" required>
            <span class="input-group-text">
              <i class="fas fa-eye toggle-password-icon" id="toggleTeacherPassword"></i>
            </span>
          </div>
          <p class="mt-3 text-light">Don't have an account? <a href="signup.php?role=teacher" class="text-primary">Sign Up</a></p>
          <button class="btn login-btn mt-2" type="submit">Login</button>
        </form>
      </div>

      <!-- Parent Login Form -->
      <div id="parent" class="login-form" style="display:none;">
        <h2 style="font-family: Patua One;color: white;">Parent Login</h2>
        <?php if (!empty($errorMessage) && $loginRole === 'parent'): ?>
          <div class="alert alert-danger mx-auto" style="max-width: 400px;"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>
        <form class="d-flex flex-column align-items-center" method="post" action="">
          <input type="hidden" name="profession" value="parent">
          <input type="text" class="form-control my-3" style="max-width: 400px;" name="ParentID" placeholder="Parent ID" required>
          <div class="input-group my-3" style="max-width: 400px;">
            <input type="password" class="form-control" id="parentPassword" name="Password" placeholder="Password" required>
            <span class="input-group-text">
              <i class="fas fa-eye toggle-password-icon" id="toggleParentPassword"></i>
            </span>
          </div>
          <p class="mt-3 text-light">Don't have an account? <a href="signup.php?role=parent" class="text-primary">Sign Up</a></p>
          <button class="btn login-btn mt-2" type="submit">Login</button>
        </form>
      </div>
    </div>
  </div>

  <footer class="text-center text-white py-4" style="background-color: black;">
    <div class="container">
      <a href="index.php" class="text-white me-3">Home</a> |
      <a href="index.php#contact" class="text-white ms-3">Contact Us</a>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function showForm(role) {
      document.getElementById('student').style.display = 'none';
      document.getElementById('teacher').style.display = 'none';
      document.getElementById('parent').style.display = 'none';
      document.getElementById(role).style.display = 'block';
    }

    window.onload = function () {
      const role = "<?= $loginRole ?? 'teacher' ?>";
      if (role) {
        showForm(role);
      }
    }

    document.addEventListener('DOMContentLoaded', function () {
      function setupPasswordToggle(toggleId, passwordId) {
        const toggleIcon = document.getElementById(toggleId);
        const passwordInput = document.getElementById(passwordId);
        if (toggleIcon && passwordInput) {
          toggleIcon.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
            this.classList.toggle('fa-eye');
          });
        }
      }

      setupPasswordToggle('toggleStudentPassword', 'studentPassword');
      setupPasswordToggle('toggleTeacherPassword', 'teacherPassword');
      setupPasswordToggle('toggleParentPassword', 'parentPassword');
    });
  </script>

</body>
</html>