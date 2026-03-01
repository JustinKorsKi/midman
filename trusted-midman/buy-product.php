<?php
require_once 'includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'buyer') {
    header('Location: login.php');
    exit();
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get product details
$query = "SELECT p.*, u.username as seller_name, u.id as seller_id 
          FROM products p 
          JOIN users u ON p.seller_id = u.id 
          WHERE p.id = $product_id AND p.status = 'available'";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    header('Location: products.php');
    exit();
}

$product = mysqli_fetch_assoc($result);

// Get available midmen
$midmen = mysqli_query($conn, "SELECT id, username, rating FROM users WHERE role = 'midman' AND is_verified = 1");

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $midman_id = intval($_POST['midman_id']);
    
    // Calculate service fee (5%)
    $service_fee = $product['price'] * 0.05;
    
    // Create transaction
    $query = "INSERT INTO transactions (product_id, buyer_id, seller_id, midman_id, amount, service_fee, status) 
              VALUES ($product_id, {$_SESSION['user_id']}, {$product['seller_id']}, $midman_id, {$product['price']}, $service_fee, 'pending')";
    
    if(mysqli_query($conn, $query)) {
        $transaction_id = mysqli_insert_id($conn);
        
        // Update product status
        mysqli_query($conn, "UPDATE products SET status = 'sold' WHERE id = $product_id");
        
        $_SESSION['success'] = 'Transaction created! You can now discuss with the midman and seller in the group chat.';
        header("Location: transaction-chat.php?id=$transaction_id");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Gaming Item - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Gaming Items</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <h1>🛒 Purchase Gaming Item</h1>
            
            <div class="card" style="background: #f8f9fa;">
                <h3>Item Details</h3>
                <p><strong><?php echo htmlspecialchars($product['title']); ?></strong></p>
                <p>Game: <?php echo $product['game_name']; ?></p>
                <p>Type: <?php echo ucfirst($product['item_type']); ?></p>
                <p>Price: $<?php echo number_format($product['price'], 2); ?></p>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Choose a Midman:</label>
                    <select name="midman_id" required>
                        <option value="">Select a midman</option>
                        <?php while($midman = mysqli_fetch_assoc($midmen)): ?>
                            <option value="<?php echo $midman['id']; ?>">
                                <?php echo $midman['username']; ?> 
                                (⭐ <?php echo number_format($midman['rating'] ?? 0, 1); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="card">
                    <h4>Price Breakdown</h4>
                    <table style="width: 100%;">
                        <tr>
                            <td>Item Price:</td>
                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                        </tr>
                        <tr>
                            <td>Midman Fee (5%):</td>
                            <td>$<?php echo number_format($product['price'] * 0.05, 2); ?></td>
                        </tr>
                        <tr style="font-weight: bold;">
                            <td>Total:</td>
                            <td>$<?php echo number_format($product['price'] * 1.05, 2); ?></td>
                        </tr>
                    </table>
                </div>
                
                <div class="alert alert-info">
                    <strong>📋 Next Steps:</strong>
                    <ol>
                        <li>After purchase, you'll be added to a group chat with the seller and midman</li>
                        <li>Discuss the item details in the group chat</li>
                        <li>Send payment to the midman via agreed method (PayPal, GCash, etc.)</li>
                        <li>Midman confirms payment and seller delivers the item</li>
                        <li>Verify the item and instruct midman to release payment</li>
                        <li>Rate the midman after successful transaction</li>
                    </ol>
                </div>
                
                <button type="submit" class="btn btn-success">Start Transaction</button>
                <a href="product-detail.php?id=<?php echo $product_id; ?>" class="btn">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>