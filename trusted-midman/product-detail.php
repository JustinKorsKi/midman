<?php
require_once 'includes/config.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if(!$product_id) {
    header('Location: products.php');
    exit();
}

// Get product details with gaming fields
$query = "SELECT p.*, u.username as seller_name, u.id as seller_id, u.email as seller_email, 
          u.phone as seller_phone, u.rating as seller_rating, u.midman_rating, u.total_midman_ratings
          FROM products p 
          JOIN users u ON p.seller_id = u.id 
          WHERE p.id = $product_id";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    header('Location: products.php');
    exit();
}

$product = mysqli_fetch_assoc($result);

// Check if seller is viewing their own product
$is_owner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $product['seller_id'];

// Get seller's other products
$other_products = mysqli_query($conn, "SELECT id, title, price, image_path 
                                       FROM products 
                                       WHERE seller_id = {$product['seller_id']} 
                                       AND id != $product_id 
                                       AND status = 'available'
                                       LIMIT 4");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['title']; ?> - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .gaming-badge {
            display: inline-block;
            padding: 5px 10px;
            background: #3498db;
            color: white;
            border-radius: 5px;
            font-size: 0.9em;
            margin-right: 5px;
        }
        .specs-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin: 15px 0;
        }
        .spec-item {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }
        .spec-label {
            font-size: 0.9em;
            color: #666;
        }
        .spec-value {
            font-size: 1.1em;
            font-weight: bold;
            color: #2c3e50;
        }
        .seller-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
        }
        .seller-card a {
            color: white;
            text-decoration: underline;
        }
        .other-products {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        .other-product-item {
            background: white;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .other-product-item img {
            width: 100%;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
        }
        @media (max-width: 768px) {
            .other-products {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Gaming Items</a>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="profile.php">👤 Profile</a>
                <a href="logout.php">🚪 Logout</a>
            <?php else: ?>
                <a href="login.php">🔑 Login</a>
                <a href="register.php">📝 Register</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <a href="products.php" class="btn">← Back to Gaming Items</a>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 20px;">
                <!-- Product Image -->
                <div>
                    <?php if($product['image_path']): ?>
                        <img src="<?php echo $product['image_path']; ?>" alt="<?php echo $product['title']; ?>" style="width: 100%; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.2);">
                    <?php else: ?>
                        <div style="height: 400px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; border-radius: 10px;">
                            <span style="font-size: 5rem; color: white;">🎮</span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Gaming Badges -->
                    <div style="margin-top: 15px;">
                        <?php if($product['game_name']): ?>
                            <span class="gaming-badge">🎮 <?php echo $product['game_name']; ?></span>
                        <?php endif; ?>
                        <?php if($product['item_type']): ?>
                            <span class="gaming-badge" style="background: #e74c3c;">
                                <?php 
                                $type_icons = [
                                    'account' => '👤 Account',
                                    'currency' => '💰 Currency',
                                    'item' => '📦 Item',
                                    'service' => '🛠️ Service'
                                ];
                                echo $type_icons[$product['item_type']] ?? $product['item_type'];
                                ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Product Details -->
                <div>
                    <h1><?php echo htmlspecialchars($product['title']); ?></h1>
                    
                    <p style="font-size: 2.5rem; color: #27ae60; font-weight: bold;">
                        $<?php echo number_format($product['price'], 2); ?>
                    </p>
                    
                    <!-- Gaming Specifications -->
                    <?php if($product['game_name'] || $product['account_level'] || $product['account_rank'] || $product['server_region']): ?>
                        <div class="specs-grid">
                            <?php if($product['game_name']): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Game</div>
                                    <div class="spec-value"><?php echo $product['game_name']; ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if($product['account_level']): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Level</div>
                                    <div class="spec-value"><?php echo $product['account_level']; ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if($product['account_rank']): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Rank</div>
                                    <div class="spec-value"><?php echo $product['account_rank']; ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if($product['server_region']): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Server</div>
                                    <div class="spec-value"><?php echo $product['server_region']; ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Seller Information - Enhanced -->
                    <div class="seller-card">
                        <h3 style="color: white; margin-bottom: 15px;">👤 Seller Information</h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div>
                                <p><strong>Seller:</strong> <?php echo $product['seller_name']; ?></p>
                                <p><strong>Rating:</strong> ⭐ <?php echo number_format($product['seller_rating'] ?? 0, 1); ?></p>
                            </div>
                            <div>
                                <p><strong>Member since:</strong> <?php echo date('M Y', strtotime($product['created_at'])); ?></p>
                                <?php if(isset($_SESSION['user_id']) && !$is_owner): ?>
                                    <p><strong>Contact:</strong> <a href="mailto:<?php echo $product['seller_email']; ?>"><?php echo $product['seller_email']; ?></a></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Seller's Midman Rating (if they are also a midman) -->
                        <?php if($product['total_midman_ratings'] > 0): ?>
                            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.3);">
                                <p><strong>As a Midman:</strong> 
                                    <?php 
                                    $mid_rating = $product['midman_rating'] ?? 0;
                                    for($i = 1; $i <= 5; $i++): 
                                        if($i <= round($mid_rating)): 
                                    ?>⭐<?php else: ?>☆<?php endif; ?>
                                    <?php endfor; ?>
                                    (<?php echo number_format($mid_rating, 1); ?>/5 from <?php echo $product['total_midman_ratings']; ?> reviews)
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Product Description -->
                    <div class="card">
                        <h3>📝 Description</h3>
                        <p style="white-space: pre-line; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>
                    
                    <!-- Additional Details -->
                    <div class="card">
                        <h3>📋 Additional Details</h3>
                        <table style="width: 100%;">
                            <tr>
                                <td><strong>Category:</strong></td>
                                <td><?php echo $product['category']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Listed:</strong></td>
                                <td><?php echo date('F j, Y', strtotime($product['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Item ID:</strong></td>
                                <td>#<?php echo $product['id']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td><span style="color: green;">Available</span></td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Action Buttons -->
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($is_owner): ?>
                            <div style="display: flex; gap: 10px; margin-top: 20px;">
                                <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn" style="flex: 1;">✏️ Edit Product</a>
                                <a href="delete-product.php?id=<?php echo $product['id']; ?>" class="btn btn-danger" style="flex: 1;" onclick="return confirm('Are you sure you want to delete this product?')">🗑️ Delete Product</a>
                            </div>
                        <?php elseif($_SESSION['role'] == 'buyer'): ?>
                            <div style="margin-top: 20px;">
                                <a href="buy-product.php?id=<?php echo $product['id']; ?>" class="btn btn-success" style="font-size: 1.3rem; padding: 1rem 2rem; width: 100%; text-align: center;">
                                    🛒 Buy Now with Midman Protection
                                </a>
                                <p style="font-size: 0.9em; color: #666; margin-top: 10px; text-align: center;">
                                    ✓ Secure payment held by midman<br>
                                    ✓ Full protection for both buyer and seller<br>
                                    ✓ Dispute resolution if needed
                                </p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-info" style="margin-top: 20px;">
                            <p style="text-align: center;">
                                Please <a href="login.php">login</a> or <a href="register.php">register</a> to purchase this item with Midman protection.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Other Products from Same Seller -->
            <?php if(mysqli_num_rows($other_products) > 0): ?>
                <div style="margin-top: 40px;">
                    <h3>More from <?php echo $product['seller_name']; ?></h3>
                    <div class="other-products">
                        <?php while($other = mysqli_fetch_assoc($other_products)): ?>
                            <div class="other-product-item">
                                <a href="product-detail.php?id=<?php echo $other['id']; ?>" style="text-decoration: none; color: inherit;">
                                    <?php if($other['image_path']): ?>
                                        <img src="<?php echo $other['image_path']; ?>" alt="<?php echo $other['title']; ?>">
                                    <?php else: ?>
                                        <div style="height: 100px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 5px;">
                                            🎮
                                        </div>
                                    <?php endif; ?>
                                    <p style="font-weight: bold; margin: 10px 0 5px;"><?php echo htmlspecialchars(substr($other['title'], 0, 30)); ?>...</p>
                                    <p style="color: #27ae60; font-weight: bold;">$<?php echo number_format($other['price'], 2); ?></p>
                                </a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>