<?php
session_start();
include 'db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_ID'] = $user['user_ID'];
            header("Location: main.php");
            exit();
        } else {
            echo "Invalid password.";
        }
    } else {
        echo "Email not found.";
    }

    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In Form</title>
    <link rel="stylesheet" href="logIn.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <div class="signup" style="background-image: url(./image/bac.png);">
        <div class="signup-box">
            <div class="image">
                <video autoplay loop muted width="300">
                    <source src="image/hi.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>

            <form method="post" action="login.php">
                <h3>Sign In</h3>

                <div class="inp">
                    <input type="text" placeholder="Enter your email" name="email" class="form-control" required>
                </div>

                <div class="inp">
                    <input type="password" placeholder="Password" name="password" class="form-control" required>
                </div>

                <button type="submit">Sign In</button>
                <p id="p">By clicking on sign In, you agree to our terms and services and privacy policy.</p>
                <p>Not yet a member? <a href="register.php">Signup now</a></p>
 

               <div class="icons">
                <i class="fa-brands fa-google"></i>
                <i class="fa-brands fa-twitter"></i>
                <i class="fa-brands fa-facebook-f"></i>
                <i class="fa-solid fa-envelope"></i>
                <i class="fa-brands fa-instagram"></i>
               </div>

               
            </form>

        </div>
    </div>

    
</body>
</html>