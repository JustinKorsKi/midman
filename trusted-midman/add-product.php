<?php
require_once 'includes/config.php';

// Check if user is logged in and is a seller
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if($_SESSION['role'] != 'seller') {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

// Create uploads directory if it doesn't exist
$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// List of popular games
$games = [
    'League of Legends',
    'Valorant',
    'Mobile Legends',
    'PUBG Mobile',
    'Call of Duty Mobile',
    'Genshin Impact',
    'Dota 2',
    'CS:GO',
    'Fortnite',
    'Apex Legends',
    'Roblox',
    'Minecraft',
    'FIFA Mobile',
    'Other'
];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $game_name = mysqli_real_escape_string($conn, $_POST['game_name']);
    $item_type = mysqli_real_escape_string($conn, $_POST['item_type']);
    $account_level = !empty($_POST['account_level']) ? intval($_POST['account_level']) : 'NULL';
    $account_rank = mysqli_real_escape_string($conn, $_POST['account_rank']);
    $server_region = mysqli_real_escape_string($conn, $_POST['server_region']);
    $seller_id = $_SESSION['user_id'];
    
    // Validate inputs
    if(empty($title) || empty($description) || empty($price) || empty($game_name) || empty($item_type)) {
        $error = 'All fields are required';
    } elseif(!is_numeric($price) || $price <= 0) {
        $error = 'Please enter a valid price';
    } else {
        // Handle image upload
        $image_path = '';
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if(in_array($ext, $allowed)) {
                $new_filename = time() . '_' . uniqid() . '.' . $ext;
                $target_file = $upload_dir . $new_filename;
                
                if(move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image_path = $target_file;
                } else {
                    $error = 'Failed to upload image';
                }
            } else {
                $error = 'Only JPG, PNG, and GIF files are allowed';
            }
        }
        
        if(empty($error)) {
            // Handle NULL for account_level
            if($account_level == 'NULL') {
                $query = "INSERT INTO products (seller_id, title, description, price, game_name, item_type, 
                          account_rank, server_region, image_path, category) 
                          VALUES ($seller_id, '$title', '$description', $price, '$game_name', '$item_type', 
                          '$account_rank', '$server_region', '$image_path', 'gaming')";
            } else {
                $query = "INSERT INTO products (seller_id, title, description, price, game_name, item_type, 
                          account_level, account_rank, server_region, image_path, category) 
                          VALUES ($seller_id, '$title', '$description', $price, '$game_name', '$item_type', 
                          $account_level, '$account_rank', '$server_region', '$image_path', 'gaming')";
            }
            
            if(mysqli_query($conn, $query)) {
                $success = 'Gaming item listed successfully!';
                // Clear form
                $_POST = array();
            } else {
                $error = 'Failed to list item: ' . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Gaming Item - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Gaming Items</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="add-gaming-product.php">➕ List Item</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <h1>🎮 List Gaming Item</h1>
            
            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Game <span style="color: red;">*</span>:</label>
                    <select name="game_name" required>
                        <option value="">Select Game</option>
                        <?php foreach($games as $game): ?>
                            <option value="<?php echo $game; ?>" <?php echo (isset($_POST['game_name']) && $_POST['game_name'] == $game) ? 'selected' : ''; ?>>
                                <?php echo $game; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Item Type <span style="color: red;">*</span>:</label>
                    <select name="item_type" required>
                        <option value="">Select Type</option>
                        <option value="account" <?php echo (isset($_POST['item_type']) && $_POST['item_type'] == 'account') ? 'selected' : ''; ?>>🎮 Game Account</option>
                        <option value="currency" <?php echo (isset($_POST['item_type']) && $_POST['item_type'] == 'currency') ? 'selected' : ''; ?>>💰 In-game Currency</option>
                        <option value="item" <?php echo (isset($_POST['item_type']) && $_POST['item_type'] == 'item') ? 'selected' : ''; ?>>📦 In-game Item/Skin</option>
                        <option value="service" <?php echo (isset($_POST['item_type']) && $_POST['item_type'] == 'service') ? 'selected' : ''; ?>>🛠️ Boosting Service</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Title <span style="color: red;">*</span>:</label>
                    <input type="text" name="title" value="<?php echo $_POST['title'] ?? ''; ?>" required placeholder="e.g., Level 30 League of Legends Account">
                </div>
                
                <div class="form-group">
                    <label>Description <span style="color: red;">*</span>:</label>
                    <textarea name="description" rows="5" required placeholder="Describe the account/item in detail..."><?php echo $_POST['description'] ?? ''; ?></textarea>
                </div>
                
                <div class="row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="form-group">
                        <label>Account Level (optional):</label>
                        <input type="number" name="account_level" value="<?php echo $_POST['account_level'] ?? ''; ?>" placeholder="e.g., 30">
                    </div>
                    
                    <div class="form-group">
                        <label>Rank (optional):</label>
                        <input type="text" name="account_rank" value="<?php echo $_POST['account_rank'] ?? ''; ?>" placeholder="e.g., Diamond, Legend">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Server/Region (optional):</label>
                    <input type="text" name="server_region" value="<?php echo $_POST['server_region'] ?? ''; ?>" placeholder="e.g., NA, EU, Asia">
                </div>
                
                <div class="form-group">
                    <label>Price ($) <span style="color: red;">*</span>:</label>
                    <input type="number" name="price" step="0.01" min="0.01" value="<?php echo $_POST['price'] ?? ''; ?>" required placeholder="99.99">
                </div>
                
                <div class="form-group">
                    <label>Screenshot/Image (optional):</label>
                    <input type="file" name="image" accept="image/*">
                    <small>Allowed: JPG, PNG, GIF. Max size: 2MB</small>
                </div>
                
                <button type="submit" class="btn btn-success">📦 List Item</button>
                <a href="dashboard.php" class="btn">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>