<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_ID'])) {
    echo "<script>alert('Please log in to view your cart.'); window.location.href='login.php';</script>";
    exit();
}

$user_ID = $_SESSION['user_ID'];

// Fetch cart items
$cart_items = $conn->prepare("
    SELECT c.id, c.quantity, p.name, p.price, p.image
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_ID = ?
");
$cart_items->bind_param("i", $user_ID);
$cart_items->execute();
$result = $cart_items->get_result();
$cart_data = [];
$total_cost = 0;
while ($row = $result->fetch_assoc()) {
    $cart_data[] = $row;
    $total_cost += $row['quantity'] * $row['price'];
}
$cart_items->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cart</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" />
    <style>
        .cart-item img {
            max-width: 100px;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1>Your Cart</h1>
        <?php if (!empty($cart_data)): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_data as $item): ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" /></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>$<?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                            <td>
                                <a href="remove_from_cart.php?id=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm">Remove</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <h3>Total: $<?php echo number_format($total_cost, 2); ?></h3>
            <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
        <?php else: ?>
            <p>Your cart is empty.</p>
        <?php endif; ?>
        <a href="buy.php" class="btn btn-secondary">Continue Shopping</a>
    </div>
</body>
</html>
<?php
$conn->close();
?>