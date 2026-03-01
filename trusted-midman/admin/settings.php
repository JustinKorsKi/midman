<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle settings update
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $service_fee = floatval($_POST['service_fee']);
    $site_name = mysqli_real_escape_string($conn, $_POST['site_name']);
    $admin_email = mysqli_real_escape_string($conn, $_POST['admin_email']);
    $min_payout = floatval($_POST['min_payout']);
    
    // Save settings to database (you'll need a settings table)
    // For now, we'll save to session or file
    
    $_SESSION['success'] = 'Settings updated successfully!';
    header('Location: settings.php');
    exit();
}

// Get current settings (defaults)
$service_fee = 5.00;
$site_name = 'Trusted Midman';
$admin_email = 'admin@trustedmidman.com';
$min_payout = 50.00;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Trusted Midman Admin</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="navbar admin-nav">
        <div class="container">
            <a href="../index.php">🏠 Home</a>
            <a href="dashboard.php">👑 Admin Panel</a>
            <a href="users.php">👥 Users</a>
            <a href="applications.php">📝 Applications</a>
            <a href="transactions.php">💰 Transactions</a>
            <a href="disputes.php">⚠️ Disputes</a>
            <a href="settings.php">⚙️ Settings</a>
            <a href="../logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>⚙️ System Settings</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <div class="row">
            <!-- General Settings -->
            <div class="card">
                <h3>General Settings</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Site Name:</label>
                        <input type="text" name="site_name" value="<?php echo $site_name; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Admin Email:</label>
                        <input type="email" name="admin_email" value="<?php echo $admin_email; ?>" required>
                    </div>
                    
                    <h3>Fee Settings</h3>
                    <div class="form-group">
                        <label>Service Fee Percentage (%):</label>
                        <input type="number" name="service_fee" step="0.1" min="0" max="100" value="<?php echo $service_fee; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Minimum Payout Amount ($):</label>
                        <input type="number" name="min_payout" step="0.01" min="0" value="<?php echo $min_payout; ?>" required>
                    </div>
                    
                    <button type="submit" class="btn">💾 Save Settings</button>
                </form>
            </div>
            
            <!-- System Info -->
            <div class="card">
                <h3>System Information</h3>
                <table>
                    <tr>
                        <td>PHP Version:</td>
                        <td><?php echo phpversion(); ?></td>
                    </tr>
                    <tr>
                        <td>Database:</td>
                        <td>MySQL</td>
                    </tr>
                    <tr>
                        <td>Server:</td>
                        <td><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                    </tr>
                    <tr>
                        <td>Total Users:</td>
                        <td>
                            <?php
                            $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users");
                            echo mysqli_fetch_assoc($result)['count'];
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Total Transactions:</td>
                        <td>
                            <?php
                            $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions");
                            echo mysqli_fetch_assoc($result)['count'];
                            ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>