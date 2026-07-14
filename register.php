<?php
require "db.php"; // Ensure this file connects to your database
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST['Username']);
    $email = trim($_POST['email']);
    $mobile_no = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);
    
    // Validate inputs
    if (empty($first_name)) {
        $errors[] = "Username is required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    if (empty($mobile_no) || !preg_match('/^[0-9]{10,15}$/', $mobile_no)) {
        $errors[] = "Enter a valid mobile number.";
    }
    if (empty($address)) {
        $errors[] = "Address is required.";
    }
    
    // If no errors, insert data into the database
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $errors[] = "This email address is already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (Username, email, phone, address, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $first_name, $email, $mobile_no, $address, $hashed_password);

            if ($stmt->execute()) {
                echo "<script>alert('Created successful!'); window.location.href='login.php';</script>";
            } else {
                echo "<script>alert('Error: " . $stmt->error . "');</script>";
            }
            $stmt->close();
        }
    }
}

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up Form</title>

    <!-- STYLE LINK -->
    <link rel="stylesheet" href="register.css">
    <!-- STYLE LINK -->

    <!-- FONT AWESOME CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- FONT AWESOME CDN -->
</head>
<body>


    <div class="signup" style="background-image: url(./image/bac.png);">
        <div class="signup-box">
            <div class="image">
                <video autoplay loop muted width="100%" height="100%">
                    <source src="image/lo.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>

            <form method="post" action="register.php">
                <h3>Sign up</h3>
                

                <div class="inp">
                    <input type="text"  id="Username" name="Username" placeholder="Name"class="form-control" required>
                </div>

                <div class="inp">
                    <input type="email" id="email" name="email" placeholder="Email"class="form-control" required>
                </div>

                <div class="inp">
                    <input type="text"  id="phone" name="phone" placeholder="Phone"class="form-control" required>
                </div>

                <div class="inp">
                    <input type="text"  id="address" name="address" placeholder="Address"class="form-control" required>
                </div>

                <div class="inp">
                    <input type="password"  id="password" name="password" placeholder="Password"class="form-control" required>
                </div>

                <button type="submit">Sign up</button> <!-- Added type="submit" -->
                <p id="p">By clicking on sign up, you agree to our terms and services and privacy policy.</p>
                <h3 id="h3">Sign up With!</h3>

               <div class="icons">
                <i class="fa-brands fa-google"></i>
                <i class="fa-brands fa-twitter"></i>
                <i class="fa-brands fa-facebook-f"></i>
                <i class="fa-solid fa-envelope"></i>
                <i class="fa-brands fa-instagram"></i>
               </div>

               
            </form>
            <?php if (!empty($errors)): ?>
                  <div class="error">
                     <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                     <?php endforeach; ?>
                  </div>
               <?php endif; ?>
        
        </div>
    </div>

    
</body>
</html>