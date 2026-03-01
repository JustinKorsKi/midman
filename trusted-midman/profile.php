<?php
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user data
$query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($query);

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    $update = "UPDATE users SET full_name='$full_name', phone='$phone', email='$email' WHERE id=$user_id";
    
    if(mysqli_query($conn, $update)) {
        $success = 'Profile updated successfully!';
        // Refresh user data
        $query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
        $user = mysqli_fetch_assoc($query);
        $_SESSION['full_name'] = $user['full_name'];
    } else {
        $error = 'Failed to update profile';
    }
}

// Handle password change
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    // Verify current password
    if($current != $user['password']) {
        $error = 'Current password is incorrect';
    } elseif($new != $confirm) {
        $error = 'New passwords do not match';
    } elseif(strlen($new) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $update = "UPDATE users SET password='$new' WHERE id=$user_id";
        if(mysqli_query($conn, $update)) {
            $success = 'Password changed successfully!';
        } else {
            $error = 'Failed to change password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>👤 My Profile</h1>
        
        <?php if($success): ?>
            <div class="alert alert-success">✅ <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        <?php if($user['role'] == 'midman'): ?>
    <div class="card">
        <h3>Midman Rating</h3>
        <p style="font-size: 24px;">
            <?php 
            $rating = $user['midman_rating'] ?? 0;
            for($i = 1; $i <= 5; $i++): 
                if($i <= round($rating)): 
            ?>⭐<?php else: ?>☆<?php endif; ?>
            <?php endfor; ?>
            (<?php echo number_format($rating, 1); ?>/5)
        </p>
        <p>Based on <?php echo $user['total_midman_ratings'] ?? 0; ?> ratings</p>
    </div>
<?php endif; ?>
        <div class="row">
            <!-- Profile Information -->
            <div class="card">
                <h3>Profile Information</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Username:</label>
                        <input type="text" value="<?php echo $user['username']; ?>" disabled>
                        <small>Username cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="full_name" value="<?php echo $user['full_name']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" value="<?php echo $user['email']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone:</label>
                        <input type="text" name="phone" value="<?php echo $user['phone']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Role:</label>
                        <input type="text" value="<?php echo ucfirst($user['role']); ?>" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label>Member Since:</label>
                        <input type="text" value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" disabled>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn">💾 Update Profile</button>
                </form>
            </div>
            
            <!-- Change Password -->
            <div class="card">
                <h3>Change Password</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Current Password:</label>
                        <input type="password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label>New Password:</label>
                        <input type="password" name="new_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm New Password:</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn">🔑 Change Password</button>
                </form>
            </div>
            
            <!-- Account Status -->
            <div class="card">
                <h3>Account Status</h3>
                <p><strong>Verification Status:</strong> 
                    <?php if(isset($user['is_verified']) && $user['is_verified'] == 1): ?>
                        <span style="color: green;">✅ Verified</span>
                    <?php else: ?>
                        <span style="color: orange;">⏳ Pending Verification</span>
                    <?php endif; ?>
                </p>
                
                <?php if($user['role'] == 'buyer' || $user['role'] == 'seller'): ?>
                 <a href="apply-midman.php" class="btn">🤝 Apply as Midman</a>
                <?php endif; ?>
                
                <?php if($user['role'] == 'midman'): ?>
                    <p><strong>Total Earnings:</strong> 
                        <?php
                        $earnings = mysqli_query($conn, "SELECT SUM(amount) as total FROM earnings WHERE midman_id = $user_id AND status = 'paid'");
                        $total = mysqli_fetch_assoc($earnings);
                        echo '$' . number_format($total['total'] ?? 0, 2);
                        ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>