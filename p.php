<?php
$register = 0;
$userexsists = 0;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    include 'connection.php';
    $id = $_POST['Student ID'];
    $name = $_POST['Full Name'];
    $email = $_POST['email'];
    $phno = $_POST['Phno'];
    $Password = $_POST['Password'];

    $sql = "SELECT * FROM data WHERE name='$name'";
    $result = mysqli_query($con, $sql);
    if ($result) {
        $num = mysqli_num_rows($result);
        if ($num > 0) {
            $userexsists = 1;
        } else {
            $sql = "INSERT INTO data (name,password) 
            VALUES ('$name','$Password')";

            $result = mysqli_query($con, $sql);
            if ($result) {

                $registered = 1;
            } else {
                die(mysqli_error($con));
            }
        }
    }
}


?>


<?php
if ($userexsists) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
<strong>Error</strong> User already exist.
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>';
}
?>
<?php

if ($registered) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
<strong>Congrats</strong> You are successfully Signed In.
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>';
}
?>





