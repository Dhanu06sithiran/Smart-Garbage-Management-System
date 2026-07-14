<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_ID'])) {
    echo "<script>alert('Please log in to add items to your cart or submit messages.'); window.location.href='login.php';</script>";
    exit();
}

$user_ID = $_SESSION['user_ID'];

// Generate CSRF token if not set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
error_log("Session ID: " . session_id());
error_log("Generated CSRF Token: " . $_SESSION['csrf_token']);

// Fetch cart summary (total items and cost)
$cart_summary = $conn->prepare("
    SELECT SUM(c.quantity) as total_items, SUM(c.quantity * p.price) as total_cost
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_ID = ?
");
$cart_summary->bind_param("i", $user_ID);
$cart_summary->execute();
$cart_result = $cart_summary->get_result();
$cart_data = $cart_result->fetch_assoc();
$total_items = $cart_data['total_items'] ?? 0;
$total_cost = $cart_data['total_cost'] ?? 0;
$cart_summary->close();

// Handle Add to Cart (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    error_log("Received CSRF Token (Cart): " . ($_POST['csrf_token'] ?? 'Not set'));
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $response = ['status' => 'error', 'message' => 'Invalid request!'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    $product_id = intval($_POST['product_id']);
    $quantity = isset($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;

    // Verify product exists
    $check_product = $conn->prepare("SELECT id, price FROM products WHERE id = ?");
    $check_product->bind_param("i", $product_id);
    $check_product->execute();
    $product_result = $check_product->get_result();

    if ($product_result->num_rows === 0) {
        $response = ['status' => 'error', 'message' => 'Invalid product!'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    $check_product->close();

    // Check if product already in cart
    $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_ID = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_ID, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Update quantity
        $row = $result->fetch_assoc();
        $new_quantity = $row['quantity'] + $quantity;
        $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $update->bind_param("ii", $new_quantity, $row['id']);
        $update->execute();
        $update->close();
    } else {
        // Insert new product to cart
        $insert = $conn->prepare("INSERT INTO cart (user_ID, product_id, quantity) VALUES (?, ?, ?)");
        $insert->bind_param("iii", $user_ID, $product_id, $quantity);
        $insert->execute();
        $insert->close();
    }

    $stmt->close();

    // Recalculate cart summary
    $cart_summary = $conn->prepare("
        SELECT SUM(c.quantity) as total_items, SUM(c.quantity * p.price) as total_cost
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_ID = ?
    ");
    $cart_summary->bind_param("i", $user_ID);
    $cart_summary->execute();
    $cart_result = $cart_summary->get_result();
    $cart_data = $cart_result->fetch_assoc();
    $total_items = $cart_data['total_items'] ?? 0;
    $total_cost = $cart_data['total_cost'] ?? 0;
    $cart_summary->close();

    $response = [
        'status' => 'success',
        'message' => 'Cart updated successfully!',
        'total_items' => $total_items,
        'total_cost' => number_format($total_cost, 2)
    ];
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Handle Contact Form Submission (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_form'])) {
    error_log("Contact Form POST Data: " . print_r($_POST, true));
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $response = ['status' => 'error', 'message' => 'Invalid request!'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validate inputs
    if (empty($name) || empty($email) || empty($phone) || empty($message)) {
        $response = ['status' => 'error', 'message' => 'All fields are required.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response = ['status' => 'error', 'message' => 'Invalid email format.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    if (!preg_match('/^[0-9]{9,12}$/', $phone)) {
        $response = ['status' => 'error', 'message' => 'Phone number must be 9-12 digits.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    // Insert into database
    $stmt = $conn->prepare("
        INSERT INTO contact_messages (user_ID, name, email, phone, message)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        $response = ['status' => 'error', 'message' => 'Database error. Please try again.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    $stmt->bind_param("issss", $user_ID, $name, $email, $phone, $message);
    if ($stmt->execute()) {
        error_log("Contact message saved: user_ID=$user_ID, name=$name");
        $response = ['status' => 'success', 'message' => 'Your message has been sent successfully!'];
    } else {
        error_log("Contact form insertion failed: " . $stmt->error);
        $response = ['status' => 'error', 'message' => 'Failed to send message. Please try again.'];
    }
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Fetch products
$result = $conn->query("SELECT * FROM products");
$products = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FrontPage</title>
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
      }
      .checked {
        color: #f39c12;
      }
      #logo span {
        font-weight: bold;
        font-size: 1.3rem;
        margin-left: 8px;
        color: #0052cc;
      }
      #navbar-color {
        background-color: #f7f9fc;
      }
      .add-to-cart-btn {
        background-color: #28a745;
        color: white;
        border: none;
        padding: 5px 10px;
        cursor: pointer;
        border-radius: 5px;
      }
      .add-to-cart-btn:hover {
        background-color: #218838;
      }
      .cart-icon {
        position: relative;
        margin-left: 15px;
      }
      .cart-icon .badge {
        position: absolute;
        top: -10px;
        right: -10px;
        background-color: #dc3545;
        color: white;
        border-radius: 50%;
        padding: 5px 8px;
        font-size: 12px;
      }
      .alert-dismissible {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1050;
        max-width: 300px;
      }
      #contact .form-control {
        margin-bottom: 15px;
        border-radius: 5px;
      }
      #btntable button {
        background-color: #007bff;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
      }
      #btntable button:hover {
        background-color: #0056b3;
      }
    </style>
</head>
<body>
  <div class="main-content" data-aos="fade-down" data-aos-easing="linear" data-aos-duration="1500">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-md" id="navbar-color" data-aos="fade-down" data-aos-easing="linear" data-aos-duration="1500">
      <div class="container">
        <a class="navbar-brand" href="#"><img src="./image/logo.png" alt="" width="30px" /><span>SWCR^I</span></a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar">
          <span><img src="./image/menu.png" alt="" /></span>
        </button>
        <div class="collapse navbar-collapse" id="collapsibleNavbar">
          <ul class="navbar-nav">
            <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
            <li class="nav-item"><a class="nav-link" href="#gallary">Gallery</a></li>
            <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
            <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
            <li class="nav-item"><a class="nav-link" href="feedback.php">Feedback</a></li>
            <li class="nav-item"><a class="nav-link" href="sell.php">Sell Waste</a></li>
          </ul>
          <!-- Cart Icon -->
          <ul class="navbar-nav ml-auto">
            <li class="nav-item">
              <a class="nav-link cart-icon" href="cart.php">
                <i class="bx bxs-cart"></i>
                <span class="badge" id="cart-count"><?php echo $total_items; ?></span>
              </a>
            </li>
            <li class="nav-item">
              <span class="nav-link">$<span id="cart-cost"><?php echo number_format($total_cost, 2); ?></span></span>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Dishes Content -->
    <div class="container" id="dishe" data-aos="fade-up" data-aos-duration="1500" style="margin-top: 50px;">
      <h1 class="text-center">DISHES</h1>
      <div class="row" data-aos="fade-up" data-aos-duration="3000" style="margin-top: 50px;">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $index => $product): ?>
                <?php if ($index % 4 == 0 && $index != 0): ?>
                    </div><div class="row" data-aos="fade-up" data-aos-duration="1500" style="margin-top: 50px;">
                <?php endif; ?>
                <div class="col-md-3 py-3 py-md-0">
                    <div class="card">
                        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" />
                        <div class="card-body">
                            <h3 class="text-center"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="star text-center">
                                <i class="bx bxs-star checked"></i>
                                <i class="bx bxs-star checked"></i>
                                <i class="bx bxs-star checked"></i>
                                <i class="bx bxs-star checked"></i>
                                <i class="bx bxs-star checked"></i>
                            </div>
                            <h6>
                                $<?php echo number_format($product['price'], 2); ?>
                                <form class="add-to-cart-form" style="display: inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="number" name="quantity" min="1" value="1" style="width: 60px; margin-right: 5px;">
                                    <button type="submit" class="add-to-cart-btn">Add to Cart</button>
                                </form>
                            </h6>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-center">No products available.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Gallery -->
    <div class="container" id="gallary" data-aos="fade-up" data-aos-duration="1500" style="margin-top: 60px;">
      <h1 class="text-center">GALLERY</h1>
      <div class="row">
        <div class="col-md-4 py-3 py-md-0"><div class="card"><img src="./image/r1.png" alt="" /></div></div>
        <div class="col-md-4 py-3 py-md-0"><div class="card"><img src="./image/r2.png" alt="" /></div></div>
        <div class="col-md-4 py-3 py-md-0"><div class="card"><img src="./image/r3.png" alt="" /></div></div>
      </div>
    </div>

    <!-- About -->
    <div class="container" id="about" data-aos="fade-up" data-aos-duration="1500" style="margin-top: 60px;">
      <h1 class="text-center">ABOUT US</h1>
      <div class="row">
        <div class="col-md-6 py-3 py-md-0"><div class="card"><img src="./image/about.png" alt="" /></div></div>
        <div class="col-md-6 py-3 py-md-0">
          <p>Lorem ipsum dolor sit amet consectetur adipisicing elit...</p>
          <div id="btnrd"><button>Read More...</button></div>
        </div>
      </div>
    </div>

    <!-- Contact Us -->
    <div class="container" id="contact" data-aos="fade-up" data-aos-duration="1500" style="margin-top: 60px;">
      <h1 class="text-center">CONTACT US</h1>
      <form id="contactForm">
        <input type="hidden" name="contact_form" value="1">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="row">
          <div class="col-md-4 py-3 py-md-0">
            <input type="text" class="form-control" name="name" placeholder="Name" required />
          </div>
          <div class="col-md-4 py-3 py-md-0">
            <input type="email" class="form-control" name="email" placeholder="Email" required />
          </div>
          <div class="col-md-4 py-3 py-md-0">
            <input type="text" class="form-control" name="phone" placeholder="Phone" required />
          </div>
        </div>
        <div class="form-group" style="margin-top: 30px">
          <textarea class="form-control" name="message" rows="5" placeholder="Message" required></textarea>
        </div>
        <div id="btntable" class="text-center">
          <button type="submit">Send Message</button>
        </div>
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
                <li><i class="bx bx-chevron-right"></i><a href="#">Home</a></li>
                <li><i class="bx bx-chevron-right"></i><a href="#about">About</a></li>
                <li><i class="bx bx-chevron-right"></i><a href="#contact">Contact</a></li>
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
        // AJAX for Add to Cart
        $('.add-to-cart-form').on('submit', function(e) {
          e.preventDefault();
          const formData = $(this).serialize();
          console.log('Cart Form Data:', formData);
          $.ajax({
            url: 'buy.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
              console.log('Cart Response:', response);
              if (response.status === 'success') {
                $('#cart-count').text(response.total_items);
                $('#cart-cost').text(response.total_cost);
                const alertHtml = `
                  <div class="alert alert-success alert-dismissible fade show" role="alert">
                    ${response.message}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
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
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                `;
                $('body').append(alertHtml);
                setTimeout(() => $('.alert').alert('close'), 3000);
              }
            },
            error: function(xhr, status, error) {
              console.log('Cart AJAX Error:', status, error);
              const alertHtml = `
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                  An error occurred. Please try again.
                  <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
              `;
              $('body').append(alertHtml);
              setTimeout(() => $('.alert').alert('close'), 3000);
            }
          });
        });

        // AJAX for Contact Form
        $('#contactForm').on('submit', function(e) {
          e.preventDefault();
          const formData = $(this).serialize();
          console.log('Contact Form Data:', formData);
          $.ajax({
            url: 'buy.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
              console.log('Contact Response:', response);
              if (response.status === 'success') {
                $('#contactForm')[0].reset();
                const alertHtml = `
                  <div class="alert alert-success alert-dismissible fade show" role="alert">
                    ${response.message}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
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
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                `;
                $('body').append(alertHtml);
                setTimeout(() => $('.alert').alert('close'), 3000);
              }
            },
            error: function(xhr, status, error) {
              console.log('Contact AJAX Error:', status, error);
              const alertHtml = `
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                  An error occurred. Please try again.
                  <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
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