<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_ID'])) {
    echo "<script>alert('Please log in to sell waste.'); window.location.href='login.php';</script>";
    exit();
}

$user_ID = $_SESSION['user_ID'];

// Fetch user data (address and phone)
$stmt = $conn->prepare("SELECT address, phone FROM users WHERE user_ID = ?");
$stmt->bind_param("i", $user_ID);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

$address = $user_data['address'] ?? '';
$phone = $user_data['phone'] ?? '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST Data: " . print_r($_POST, true)); // Debug POST data
    $waste_category = $_POST['waste_category'] ?? '';
    $weight_kg = floatval($_POST['weight_kg'] ?? 0);

    // Validate inputs
    $valid_categories = ['Biodegradable', 'Non Biodegradable', 'Both'];
    if (!in_array($waste_category, $valid_categories, true)) {
        error_log("Invalid waste category: $waste_category");
        $response = ['status' => 'error', 'message' => 'Invalid waste category.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    if ($weight_kg <= 0) {
        error_log("Invalid weight: $weight_kg");
        $response = ['status' => 'error', 'message' => 'Weight must be greater than 0.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    if (empty($address) || empty($phone)) {
        error_log("Missing address or phone: address=$address, phone=$phone");
        $response = ['status' => 'error', 'message' => 'Please update your address and phone in your profile.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    // Calculate amount based on category
    $rates = [
        'Biodegradable' => 50.00, // LKR per kg
        'Non Biodegradable' => 100.00,
        'Both' => 75.00
    ];
    $amount_lkr = $weight_kg * $rates[$waste_category];

    // Save to database
    $stmt = $conn->prepare("
        INSERT INTO waste_submissions (user_ID, waste_category, weight_kg, amount_lkr, address, phone_number)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        $response = ['status' => 'error', 'message' => 'Database error. Please try again.'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    $stmt->bind_param("isddss", $user_ID, $waste_category, $weight_kg, $amount_lkr, $address, $phone);
    if ($stmt->execute()) {
        error_log("Submission saved: user_ID=$user_ID, category=$waste_category, weight=$weight_kg, amount=$amount_lkr");
        $response = ['status' => 'success', 'message' => 'Your information successfully submitted!', 'amount_lkr' => number_format($amount_lkr, 2)];
    } else {
        error_log("Execute failed: " . $stmt->error);
        $response = ['status' => 'error', 'message' => 'Failed to save submission. Please try again.'];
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SWCR - Sell Waste</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="hi.css">
    <!-- Bootstrap CSS for alerts -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        #main-wrapper {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        #app-title {
            text-align: center;
            font-size: 24px;
            margin-bottom: 20px;
            color: #333;
        }
        .card {
            padding: 15px;
            margin-bottom: 20px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        .custom-select-field {
            display: flex;
            flex-direction: column;
        }
        .custom-select-label {
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .custom-select-dd {
            padding: 10px;
            font-size: 16px;
            border-radius: 5px;
            border: 1px solid #ccc;
            background: #fff;
            width: 100%;
            -webkit-appearance: menulist; /* Ensure dropdown renders */
            -moz-appearance: menulist;
            appearance: menulist;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .input-wrapper {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        .input-wrapper label {
            width: 100px;
            font-weight: bold;
            color: #333;
        }
        .input-wrapper input {
            padding: 8px;
            font-size: 16px;
            border-radius: 5px;
            border: 1px solid #ccc;
            width: 100%;
            max-width: 200px;
        }
        #popupButton {
            display: block;
            margin: 20px auto;
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        #popupButton:hover {
            background-color: #218838;
        }
        #popupButton:disabled {
            background-color: #6c757d;
            cursor: not-allowed;
        }
        .popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
            z-index: 1000;
            text-align: center;
        }
        .popup button {
            margin-top: 10px;
            padding: 8px 16px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .popup button:hover {
            background-color: #0056b3;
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
    <?php if (empty($address) || empty($phone)): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            Please update your <a href="profile.php" class="alert-link">profile</a> with your address and phone to proceed.
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div id="main-wrapper">
        <div id="app-title">Select the Type of Waste</div>
        <form id="wasteForm">
            <div class="card">
                <div class="custom-select-field">
                    <label for="waste_category" class="custom-select-label">Select waste</label>
                    <select name="waste_category" id="waste_category" class="custom-select-dd" required>
                        <option value="" disabled selected>Select a category</option>
                        <option value="Biodegradable">Biodegradable</option>
                        <option value="Non Biodegradable">Non Biodegradable</option>
                        <option value="Both">Both</option>
                    </select>
                </div>
            </div>
            <div class="container">
                <h2>Weight Converter</h2>
                <div class="input-wrapper">
                    <label for="weight_kg">Kilogram:</label>
                    <input type="number" id="weight_kg" name="weight_kg" value="0" min="0" step="0.01" required />
                </div>
                <div class="input-wrapper">
                    <label for="amount_lkr">LKR:</label>
                    <input type="number" id="amount_lkr" name="amount_lkr" readonly />
                </div>
            </div>
            <button type="submit" id="popupButton" <?php echo (empty($address) || empty($phone)) ? 'disabled' : ''; ?>>Submit</button>
        </form>
    </div>

    <div id="popupMessage" class="popup">
        <button id="closeButton">Your Information Successfully Submitted</button>
    </div>

    <script>
        $(document).ready(function() {
            const rates = {
                'Biodegradable': 50.00,
                'Non Biodegradable': 100.00,
                'Both': 75.00
            };

            // Calculate LKR amount when category or weight changes
            function updateAmount() {
                const category = $('#waste_category').val();
                const weight = parseFloat($('#weight_kg').val()) || 0;
                const amount = category && rates[category] ? weight * rates[category] : 0;
                $('#amount_lkr').val(amount.toFixed(2));
            }

            $('#waste_category, #weight_kg').on('change input', updateAmount);
            updateAmount(); // Initial calculation

            // Handle form submission
            $('#wasteForm').on('submit', function(e) {
                e.preventDefault();
                const formData = $(this).serialize();
                console.log('Form Data:', formData); // Debug

                $.ajax({
                    url: 'sell.php',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Response:', response); // Debug
                        if (response.status === 'success') {
                            $('#amount_lkr').val(response.amount_lkr);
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
                        console.log('AJAX Error:', status, error); // Debug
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

            // Popup handling
            $('#closeButton').on('click', function() {
                $('#popupMessage').hide();
            });

            // Debug dropdown
            console.log('Dropdown options:', $('#waste_category').find('option').length);
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>