<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_ID'])) {
    echo "<script>alert('Please log in to view feedback.'); window.location.href='login.php';</script>";
    exit();
}

$user_ID = $_SESSION['user_ID'];

// Fetch messages from contact_messages
$stmt = $conn->prepare("
    SELECT name, email, phone, message, created_at
    FROM contact_messages
    ORDER BY created_at DESC
");
$stmt->execute();
$result = $stmt->get_result();
$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Feedback - SWCR^I</title>
    <link rel="stylesheet" href="front page.css" />
    <link rel="shortcut icon" type="image" href="./image/logo.png" />
    <!-- Bootstrap CSS -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css"
      integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm"
      crossorigin="anonymous"
    />
    <!-- jQuery and Bootstrap JS -->
    <script
      src="https://code.jquery.com/jquery-3.6.0.min.js"
      integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4="
      crossorigin="anonymous"
    ></script>
    <script
      src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js"
      integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q"
      crossorigin="anonymous"
    ></script>
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js"
      integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl"
      crossorigin="anonymous"
    ></script>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Anek+Malayalam:wght@500&display=swap"
      rel="stylesheet"
    />
    <!-- Icons -->
    <link
      href="https://unpkg.com/boxicons@2.1.2/css/boxicons.min.css"
      rel="stylesheet"
    />
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" />
    <style>
      html {
        scroll-behavior: smooth;
      }
      body {
        font-family: 'Anek Malayalam', sans-serif;
        background-color: #f4f4f4;
      }
      #navbar-color {
        background-color: #f7f9fc;
      }
      #logo span {
        font-weight: bold;
        font-size: 1.3rem;
        margin-left: 8px;
        color: #0052cc;
      }
      .container {
        max-width: 800px;
        margin: 50px auto;
      }
      h1 {
        text-align: center;
        margin-bottom: 30px;
        color: #333;
      }
      .message-card {
        background: #fff;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      }
      .message-card h5 {
        margin-bottom: 10px;
        color: #007bff;
      }
      .message-card p {
        margin: 5px 0;
        color: #555;
      }
      .message-card .timestamp {
        font-size: 0.9em;
        color: #999;
        text-align: right;
      }
      .no-messages {
        text-align: center;
        color: #777;
        font-size: 1.2em;
      }
      .alert-dismissible {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1050;
        max-width: 300px;
      }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-md" id="navbar-color" data-aos="fade-down" data-aos-easing="linear" data-aos-duration="1500">
        <div class="container">
            <a class="navbar-brand" href="buy.php"><img src="./image/logo.png" alt="" width="30px" /><span>SWCR^I</span></a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar">
                <span><img src="./image/menu.png" alt="" /></span>
            </button>
            <div class="collapse navbar-collapse" id="collapsibleNavbar">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="buy.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="buy.php#gallary">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="buy.php#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="buy.php#contact">Contact</a></li>
                    <li class="nav-item"><a class="nav-link active" href="feedback.php">Feedback</a></li>
                    <li class="nav-item"><a class="nav-link" href="sell.php">Sell Waste</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Feedback Content -->
    <div class="container" data-aos="fade-up" data-aos-duration="1500">
        <h1>Feedback Messages</h1>
        <?php if (empty($messages)): ?>
            <p class="no-messages">No feedback messages available.</p>
        <?php else: ?>
            <?php foreach ($messages as $message): ?>
                <div class="message-card" data-aos="fade-up" data-aos-duration="1000">
                    <h5><?php echo htmlspecialchars($message['name']); ?></h5>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($message['email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($message['phone']); ?></p>
                    <p><strong>Message:</strong> <?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                    <p class="timestamp"><?php echo date('F j, Y, g:i a', strtotime($message['created_at'])); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer id="footer" style="margin-top: 50px;" data-aos="fade-up" data-aos-duration="1500">
        <div class="footer-top">
            <div class="container">
                <div class="row">
                    <div class="col-lg-3 col-md-6 footer-contact">
                        <h3>SWCR^I</h3>
                        <p>Colombo<br />Trincomalee<br />Nuwaraliya<br /></p>
                        <strong>Phone: <strong>+94 756160070</strong></strong><br />
                        <strong>Email: <strong>SWCR^I@gmail.com</strong></strong>
                    </div>
                    <div class="col-lg-3 col-md-6 footer-links">
                        <h4>Useful Links</h4>
                        <ul>
                            <li><i class="bx bx-chevron-right"></i><a href="buy.php">Home</a></li>
                            <li><i class="bx bx-chevron-right"></i><a href="buy.php#about">About</a></li>
                            <li><i class="bx bx-chevron-right"></i><a href="buy.php#contact">Contact</a></li>
                            <li><i class="bx bx-chevron-right"></i><a href="#">Services</a></li>
                            <li><i class="bx bx-chevron-right"></i><a href="#">Privacy Policy</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6 footer-links">
                        <h4>Our Social Network</h4>
                        <div class="socail-links mt-3">
                            <a href="#" class="twitter"><i class="bx bxl-twitter"></i></a>
                            <a href="#" class="facebook"><i class="bx bxl-facebook"></i></a>
                            <a href="#" class="instagram"><i class="bx bxl-instagram"></i></a>
                            <a href="#" class="google-plus"><i class="bx bxl-google-plus"></i></a>
                            <a href="#" class="linkedin"><i class="bx bxl-linkedin"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="container py-4">
            <div class="copyright">© Copyright <strong><span>SWCR^I</span></strong>. All Rights Reserved</div>
            <div class="credits">Designed By <a href="#">GANG OF RATHEES SIR</a></div>
        </div>
    </footer>

    <a href="#" class="arrow"><i><img src="./image/up-arrow.png" alt="" width="50px" /></i></a>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init();
    </script>
</body>
</html>
<?php
$conn->close();
?>