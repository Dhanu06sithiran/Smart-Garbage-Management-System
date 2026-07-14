<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_ID'])) {
    echo "<script>alert('Please log in to access the admin panel.'); window.location.href='login.php';</script>";
    exit();
}

$user_ID = $_SESSION['user_ID'];

// Check if user is admin (using role)
$stmt = $conn->prepare("SELECT role FROM users WHERE user_ID = ?");
$stmt->bind_param("i", $user_ID);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($user['role'] !== 'admin') {
    echo "<script>alert('Access denied. Admins only.'); window.location.href='buy.php';</script>";
    exit();
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
error_log("Admin Session ID: " . session_id());
error_log("Generated CSRF Token: " . $_SESSION['csrf_token']);

// Handle Product Insertion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    error_log("Product Form POST Data: " . print_r($_POST, true));
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $response = ['status' => 'error', 'message' => 'Invalid request!'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $image_url = trim($_POST['image_url'] ?? '');

    // Validate inputs
    if (empty($name) || $price <= 0 || empty($image_url)) {
        $response = ['status' => 'error', 'message' => 'Name, price, and image URL are required.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    // Handle file upload
    $image = $image_url;
    if (!empty($_FILES['image_file']['name'])) {
        $target_dir = "image/";
        $target_file = $target_dir . basename($_FILES['image_file']['name']);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($imageFileType, $allowed_types)) {
            $response = ['status' => 'error', 'message' => 'Only JPG, JPEG, PNG, GIF, WEBP files are allowed.'];
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
        }

        if ($_FILES['image_file']['size'] > 5000000) {
            $response = ['status' => 'error', 'message' => 'Image file is too large.'];
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
        }

        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
            $image = $target_file;
        } else {
            $response = ['status' => 'error', 'message' => 'Failed to upload image.'];
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
        }
    }

    // Insert product (no description)
    $stmt = $conn->prepare("
        INSERT INTO products (name, price, image)
        VALUES (?, ?, ?)
    ");
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        $response = ['status' => 'error', 'message' => 'Database error. Please try again.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    $stmt->bind_param("sds", $name, $price, $image);
    if ($stmt->execute()) {
        error_log("Product added: name=$name, price=$price");
        $response = ['status' => 'success', 'message' => 'Product added successfully!'];
    } else {
        error_log("Product insertion failed: " . $stmt->error);
        $response = ['status' => 'error', 'message' => 'Failed to add product. Please try again.'];
    }
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Panel - SWCR^I</title>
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
      href="https://fonts.googleapis.com/css2?family=Anek+Malayalam:wght@500&display=stylesheet"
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
            max-width: 600px;
            margin: 50px auto;
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        .form-group label {
            font-weight: bold;
            color: #555;
        }
        .form-control {
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .btn-submit {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover {
            background-color: #218838;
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
                    <li class="nav-item"><a class="nav-link" href="feedback.php">Feedback</a></li>
                    <li class="nav-item"><a class="nav-link" href="sell.php">Sell Waste</a></li>
                    <li class="nav-item"><a class="nav-link active" href="admin.php">Admin Panel</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Admin Panel Content -->
    <div class="container" data-aos="fade-up" data-aos-duration="1500">
        <h1>Add New Product</h1>
        <form id="productForm" enctype="multipart/form-data">
            <input type="hidden" name="add_product" value="1">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="form-group">
                <label for="name">Product Name</label>
                <input type="text" class="form-control" id="name" name="name" placeholder="Enter product name" required>
            </div>
            <div class="form-group">
                <label for="price">Price ($)</label>
                <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" placeholder="Enter price" required>
            </div>
            <div class="form-group">
                <label for="image_url">Image URL</label>
                <input type="url" class="form-control" id="image_url" name="image_url" placeholder="Enter image URL">
            </div>
            <div class="form-group">
                <label for="image_file">Or Upload Image</label>
                <input type="file" class="form-control-file" id="image_file" name="image_file" accept="image/*">
            </div>
            <button type="submit" class="btn-submit">Add Product</button>
        </form>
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

        $(document).ready(function() {
            $('#productForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                console.log('Product Form Data:', [...formData.entries()]);
                $.ajax({
                    url: 'admin.php',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        console.log('Product Response:', response);
                        if (response.status === 'success') {
                            $('#productForm')[0].reset();
                            const alertHtml = `
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    ${response.message}
                                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                        <span aria-hidden="true">×</span>
                                    </button>
                                </div>
                            `;
                            $('body').append(alertHtml);
                            setTimeout(() => $('.alert').alert('close'), 3000);
                        } else {
                            const alertHtml = `
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    ${response.message}
                                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                        <span aria-hidden="true">×</span>
                                    </button>
                                </div>
                            `;
                            $('body').append(alertHtml);
                            setTimeout(() => $('.alert').alert('close'), 3000);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('Product AJAX Error:', status, error);
                        const alertHtml = `
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                An error occurred. Please try again.
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">×</span>
                                </button>
                            </div>
                        `;
                        $('body').append(alertHtml);
                        setTimeout(() => $('.alert').alert('close'), 3000);
                    }
                });
            });
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>