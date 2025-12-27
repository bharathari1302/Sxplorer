<?php
$userExists = 0;
$registered = 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  include 'connection.php';

  $id = $_POST['TeacherID'];
  $name = $_POST['name'];
  $email = $_POST['email'];
  $phone = $_POST['Phno'];
  $password = $_POST['Password'];

  $table = "signupteacher";
  $idField = "TeacherID";

  // Check if teacher exists by email or phone
  $stmt = $con->prepare("SELECT * FROM $table WHERE email = ? OR Phno = ?");
  $stmt->bind_param("ss", $email, $phone);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $userExists = 1;
  } else {
    // Insert new teacher record
    $stmt = $con->prepare("INSERT INTO $table ($idField, name, email, Phno, Password) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $id, $name, $email, $phone, $password);

    if ($stmt->execute()) {
      $registered = 1;
    } else {
      // It's better to show a generic error than the raw SQL error to the user
      echo "<div class='alert alert-danger'>An error occurred. Please try again.</div>";
    }
  }
  $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Teacher Signup - Sxplorer</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href='https://fonts.googleapis.com/css?family=Angkor' rel='stylesheet'>
  <link href='https://fonts.googleapis.com/css?family=Patua One' rel='stylesheet'>
  <link rel="stylesheet" href="style.css" />
  <link rel="icon" type="image/png" href="front image .png" />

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
        
        filter: blur(8px);
        -webkit-filter: blur(8px);
        transform: scale(1.1);
    }
    /* This section grows to fill space and centers the form box */
    .main-content-section {
      flex: 1 0 auto;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem 0; /* Add some padding for smaller screens */
    }
    footer {
      flex-shrink: 0;
    }
    /* Wrapper for the form for better readability */
    .form-wrapper {
        background: rgba(0, 0, 0, 0.3);
        padding: 60px;
        border-radius: 20px;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        margin-top: 120px;
    }
  </style>
</head>

<body>

  <header class="header signup-header">
    <h1 class="text-center mt-5" style="font-family: Angkor; color: black;">Teacher Signup - Sxplorer</h1>
  </header>

  <div class="main-content-section">
    <div class="container text-center form-wrapper" style="max-width: 550px;">

        <h2 style="font-family: Patua One; color: white;">Signup</h2>

        <?php if ($userExists): ?>
          <div class="alert alert-danger alert-dismissible fade show mx-auto" style="max-width: 400px;" role="alert">
            <strong>Error:</strong> A user with that Email or Phone already exists.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <?php if ($registered): ?>
          <div class="alert alert-success alert-dismissible fade show mx-auto" style="max-width: 400px;" role="alert">
            <strong>Success!</strong> You are registered. You can now <a href="login.php" class="alert-link">Login</a>.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <form class="d-flex flex-column align-items-center" method="post" action="">
          <input type="text" name="TeacherID" class="form-control my-2" style="max-width: 400px;" placeholder="Teacher ID" required />
          <input type="text" name="name" class="form-control my-2" style="max-width: 400px;" placeholder="Full Name" required />
          <input type="email" name="email" class="form-control my-2" style="max-width: 400px;" placeholder="Email Address" required />
          <input type="tel" name="Phno" class="form-control my-2" style="max-width: 400px;" placeholder="Phone Number" required />
          <input type="password" name="Password" class="form-control my-2" style="max-width: 400px;" placeholder="Password" required />
          <button class="btn signup-btn mt-4" type="submit" style="padding: 12px 50px;">Sign Up</button>
        </form>
        <p class="mt-3 text-light">Already have an account? <a href="login.php" class="text-primary">Login</a></p>

    </div>
  </div>

  <footer class="text-center text-white py-4" style="background-color: black;">
    <div class="container">
      <a href="index.php" class="text-white me-3">Home</a> |
      <a href="index.php#contact" class="text-white ms-3">Contact Us</a>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>