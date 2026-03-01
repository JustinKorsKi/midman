<?php
require_once 'includes/config.php';

// Get filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$game_filter = isset($_GET['game']) ? mysqli_real_escape_string($conn, $_GET['game']) : '';
$item_type_filter = isset($_GET['item_type']) ? mysqli_real_escape_string($conn, $_GET['item_type']) : '';
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : '';
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$my_products = isset($_GET['my']) && $_GET['my'] == 1 && isset($_SESSION['user_id']) && $_SESSION['role'] == 'seller';

// Build query - focus on gaming items only
$query = "SELECT p.*, u.username as seller_name, u.id as seller_id, 
          COALESCE(u.rating, 0) as seller_rating 
          FROM products p 
          JOIN users u ON p.seller_id = u.id 
          WHERE p.status = 'available'";

// Only show gaming items (you can remove this if you want all categories)
// $query .= " AND p.category = 'gaming'";

if($my_products) {
    $query .= " AND p.seller_id = " . $_SESSION['user_id'];
}

// Apply filters
if($search) {
    $query .= " AND (p.title LIKE '%$search%' OR p.description LIKE '%$search%')";
}

if($game_filter) {
    $query .= " AND p.game_name = '$game_filter'";
}

if($item_type_filter) {
    $query .= " AND p.item_type = '$item_type_filter'";
}

if($min_price !== '') {
    $query .= " AND p.price >= $min_price";
}

if($max_price !== '') {
    $query .= " AND p.price <= $max_price";
}

// Apply sorting
switch($sort) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'oldest':
        $query .= " ORDER BY p.created_at ASC";
        break;
    default: // newest
        $query .= " ORDER BY p.created_at DESC";
}

$result = mysqli_query($conn, $query);

// Get unique games for filter
$games = mysqli_query($conn, "SELECT DISTINCT game_name FROM products 
                              WHERE game_name IS NOT NULL AND game_name != '' 
                              ORDER BY game_name");

// Get unique item types
$item_types = [
    'account' => '🎮 Game Account',
    'currency' => '💰 In-game Currency',
    'item' => '📦 In-game Item/Skin',
    'service' => '🛠️ Boosting Service'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $my_products ? 'My Gaming Items' : 'Gaming Items'; ?> - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .game-badge {
            display: inline-block;
            padding: 3px 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            font-size: 0.8em;
            margin-right: 5px;
            margin-bottom: 5px;
        }
        
        .type-badge {
            display: inline-block;
            padding: 3px 10px;
            background: #e74c3c;
            color: white;
            border-radius: 20px;
            font-size: 0.8em;
        }
        
        .spec-tag {
            display: inline-block;
            background: #f0f0f0;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            margin-right: 5px;
            color: #555;
        }
        
        .product-card {
            transition: transform 0.2s;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .no-items {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">🎮 Gaming Items</a>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php">📊 Dashboard</a>
                <?php if($_SESSION['role'] == 'seller'): ?>
                    <a href="add-gaming-product.php">➕ List Item</a>
                    <a href="products.php?my=1">📋 My Items</a>
                <?php endif; ?>
                <a href="profile.php">👤 Profile</a>
                <a href="logout.php">🚪 Logout</a>
            <?php else: ?>
                <a href="login.php">🔑 Login</a>
                <a href="register.php">📝 Register</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <h1><?php echo $my_products ? '📋 My Gaming Items' : '🎮 Gaming Items Marketplace'; ?></h1>
        
        <?php if($my_products): ?>
            <p><a href="add-gaming-product.php" class="btn">➕ List New Gaming Item</a></p>
        <?php endif; ?>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="">
                <?php if($my_products): ?>
                    <input type="hidden" name="my" value="1">
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                    <div class="form-group">
                        <label>🔍 Search:</label>
                        <input type="text" name="search" value="<?php echo $search; ?>" placeholder="Search items...">
                    </div>
                    
                    <div class="form-group">
                        <label>🎮 Game:</label>
                        <select name="game">
                            <option value="">All Games</option>
                            <?php 
                            if($games && mysqli_num_rows($games) > 0) {
                                while($game = mysqli_fetch_assoc($games)): 
                            ?>
                                <option value="<?php echo $game['game_name']; ?>" <?php echo $game_filter == $game['game_name'] ? 'selected' : ''; ?>>
                                    <?php echo $game['game_name']; ?>
                                </option>
                            <?php 
                                endwhile;
                            } 
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>📱 Item Type:</label>
                        <select name="item_type">
                            <option value="">All Types</option>
                            <?php foreach($item_types as $key => $label): ?>
                                <option value="<?php echo $key; ?>" <?php echo $item_type_filter == $key ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>💰 Min Price:</label>
                        <input type="number" name="min_price" value="<?php echo $min_price; ?>" step="0.01" placeholder="0">
                    </div>
                    
                    <div class="form-group">
                        <label>💰 Max Price:</label>
                        <input type="number" name="max_price" value="<?php echo $max_price; ?>" step="0.01" placeholder="1000">
                    </div>
                    
                    <div class="form-group">
                        <label>📊 Sort by:</label>
                        <select name="sort">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </div>
                </div>
                
                <div style="margin-top: 15px; text-align: center;">
                    <button type="submit" class="btn">🔍 Apply Filters</button>
                    <a href="products.php<?php echo $my_products ? '?my=1' : ''; ?>" class="btn">🔄 Clear Filters</a>
                </div>
            </form>
        </div>
        
        <!-- Products Grid -->
        <?php if(mysqli_num_rows($result) > 0): ?>
            <div class="row">
                <?php while($product = mysqli_fetch_assoc($result)): ?>
                    <div class="product-card">
                        <!-- Product Image -->
                        <?php if($product['image_path']): ?>
                            <img src="<?php echo $product['image_path']; ?>" alt="<?php echo $product['title']; ?>" style="width: 100%; height: 150px; object-fit: cover; border-radius: 5px;">
                        <?php else: ?>
                            <div style="height: 150px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; border-radius: 5px; color: white; font-size: 3rem;">
                                🎮
                            </div>
                        <?php endif; ?>
                        
                        <!-- Title -->
                        <h3 style="margin: 10px 0; font-size: 1.1rem;"><?php echo htmlspecialchars($product['title']); ?></h3>
                        
                        <!-- Game and Type Badges -->
                        <div style="margin: 10px 0;">
                            <?php if(!empty($product['game_name'])): ?>
                                <span class="game-badge">🎮 <?php echo htmlspecialchars($product['game_name']); ?></span>
                            <?php endif; ?>
                            
                            <?php if(!empty($product['item_type']) && isset($item_types[$product['item_type']])): ?>
                                <span class="type-badge"><?php echo $item_types[$product['item_type']]; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Gaming Specs -->
                        <div style="margin: 10px 0;">
                            <?php if(!empty($product['account_level'])): ?>
                                <span class="spec-tag">📊 Lvl <?php echo $product['account_level']; ?></span>
                            <?php endif; ?>
                            
                            <?php if(!empty($product['account_rank'])): ?>
                                <span class="spec-tag">🏆 <?php echo htmlspecialchars($product['account_rank']); ?></span>
                            <?php endif; ?>
                            
                            <?php if(!empty($product['server_region'])): ?>
                                <span class="spec-tag">🌍 <?php echo htmlspecialchars($product['server_region']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Price -->
                        <p style="font-size: 1.5rem; color: #27ae60; font-weight: bold; margin: 10px 0;">
                            $<?php echo number_format($product['price'], 2); ?>
                        </p>
                        
                        <!-- Seller Info -->
                        <p style="font-size: 0.9em; color: #666; margin: 5px 0;">
                            👤 <?php echo $product['seller_name']; ?>
                            <?php if($product['seller_rating'] > 0): ?> ⭐ <?php echo number_format($product['seller_rating'], 1); ?><?php endif; ?>
                        </p>
                        
                        <!-- Actions -->
                        <div style="display: flex; gap: 5px; margin-top: 15px;">
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn" style="flex: 1;">View Details</a>
                            
                            <?php if($my_products): ?>
                                <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn" style="flex: 1;">✏️ Edit</a>
                                <a href="delete-product.php?id=<?php echo $product['id']; ?>" class="btn btn-danger" style="flex: 1;" onclick="return confirm('Delete this item?')">🗑️</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-items">
                <div style="font-size: 5rem; margin-bottom: 20px;">🎮</div>
                <h2>No Gaming Items Found</h2>
                <p style="margin: 20px 0; color: #666;">
                    <?php if($my_products): ?>
                        You haven't listed any gaming items yet. Start selling now!
                    <?php else: ?>
                        No items match your current filters. Try adjusting your search criteria.
                    <?php endif; ?>
                </p>
                <?php if(!$my_products): ?>
                    <a href="products.php" class="btn">View All Items</a>
                <?php else: ?>
                    <a href="add-gaming-product.php" class="btn">➕ List Your First Item</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>