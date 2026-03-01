<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trusted Midman System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="profile.php">👤 Profile</a>
                <a href="logout.php">🚪 Logout (<?php echo $_SESSION['username']; ?>)</a>
            <?php else: ?>
                <a href="login.php">🔑 Login</a>
                <a href="register.php">📝 Register</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <h1>Welcome to Trusted Midman System</h1>
        <p>Safe peer-to-peer transactions with verified intermediaries</p>

        <div class="row">
            <div class="card">
                <h3>🛒 For Buyers</h3>
                <p>Shop with confidence! Your payment is held safely until you receive your item.</p>
                <a href="products.php" class="btn">Browse Products</a>
            </div>

            <div class="card">
                <h3>💰 For Sellers</h3>
                <p>Sell securely with payment protection and dispute resolution.</p>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="add-product.php" class="btn">Add Product</a>
                <?php else: ?>
                    <a href="register.php" class="btn">Register as Seller</a>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>🤝 Become a Midman</h3>
                <p>Earn money by facilitating secure transactions as a verified intermediary.</p>
                <a href="apply-midman.php" class="btn">Apply Now</a>
            </div>
        </div>
        
        <div class="card">
            <h3>How It Works</h3>
            <ol>
                <li><strong>Buyer finds a product</strong> - Browse products and choose what you want</li>
                <li><strong>Midman holds payment</strong> - A verified Midman secures your payment</li>
                <li><strong>Seller ships item</strong> - Seller sends the item to buyer</li>
                <li><strong>Buyer confirms receipt</strong> - Once you receive the item, confirm delivery</li>
                <li><strong>Midman releases payment</strong> - Seller gets paid, Midman earns a fee</li>
            </ol>
        </div>
    </div>
</body>
</html>