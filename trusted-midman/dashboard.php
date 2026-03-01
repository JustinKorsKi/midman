<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get user stats based on role
$stats = [];

if($role == 'seller') {
    // Get product count
    $products = mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE seller_id = $user_id");
    $stats['products'] = mysqli_fetch_assoc($products)['count'];
    
    // Get sales data
    $sales = mysqli_query($conn, "SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total FROM transactions WHERE seller_id = $user_id");
    $stats['sales'] = mysqli_fetch_assoc($sales);
    
    // Get pending transactions
    $pending = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE seller_id = $user_id AND status = 'pending'");
    $stats['pending'] = mysqli_fetch_assoc($pending)['count'];
    
} elseif($role == 'buyer') {
    // Get purchase data
    $purchases = mysqli_query($conn, "SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total FROM transactions WHERE buyer_id = $user_id");
    $stats['purchases'] = mysqli_fetch_assoc($purchases);
    
    // Get pending purchases
    $pending = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE buyer_id = $user_id AND status = 'pending'");
    $stats['pending'] = mysqli_fetch_assoc($pending)['count'];
    
} elseif($role == 'midman') {
    // Get assigned transactions
    $assigned = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE midman_id = $user_id");
    $stats['assigned'] = mysqli_fetch_assoc($assigned)['count'];
    
    // Get earnings
    $earnings = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM earnings WHERE midman_id = $user_id");
    $stats['earnings'] = mysqli_fetch_assoc($earnings)['total'];
    
    // Get pending assignments
    $pending = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE midman_id = $user_id AND status = 'pending'");
    $stats['pending'] = mysqli_fetch_assoc($pending)['count'];
}

// Get recent transactions
$recent = mysqli_query($conn, "SELECT t.*, p.title as product_title 
                               FROM transactions t 
                               JOIN products p ON t.product_id = p.id 
                               WHERE t.buyer_id = $user_id OR t.seller_id = $user_id OR t.midman_id = $user_id 
                               ORDER BY t.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="profile.php">👤 Profile</a>
            <?php if($role == 'seller'): ?>
                <a href="add-product.php">➕ Add Product</a>
            <?php elseif($role == 'midman'): ?>
                <a href="midman-dashboard.php">🤝 Midman Panel</a>
                <a href="earnings.php">💰 Earnings</a>
            <?php endif; ?>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Welcome, <?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?>!</h1>
        <p>You are logged in as: <strong><?php echo ucfirst($role); ?></strong></p>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <?php if($role == 'seller'): ?>
                <div class="stat-card">
                    <h3><?php echo $stats['products']; ?></h3>
                    <p>📦 Products Listed</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['sales']['count'] ?? 0; ?></h3>
                    <p>💰 Total Sales</p>
                </div>
                <div class="stat-card">
                    <h3>$<?php echo number_format($stats['sales']['total'] ?? 0, 2); ?></h3>
                    <p>💵 Revenue</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>⏳ Pending</p>
                </div>
                
            <?php elseif($role == 'buyer'): ?>
                <div class="stat-card">
                    <h3><?php echo $stats['purchases']['count'] ?? 0; ?></h3>
                    <p>🛒 Purchases</p>
                </div>
                <div class="stat-card">
                    <h3>$<?php echo number_format($stats['purchases']['total'] ?? 0, 2); ?></h3>
                    <p>💵 Total Spent</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>⏳ Pending</p>
                </div>
                <div class="stat-card">
                    <h3>
                        <?php
                        $rating = mysqli_query($conn, "SELECT AVG(rating) as avg FROM ratings WHERE rated_user_id = $user_id");
                        $avg = mysqli_fetch_assoc($rating);
                        echo number_format($avg['avg'] ?? 0, 1);
                        ?>
                    </h3>
                    <p>⭐ Rating</p>
                </div>
                
            <?php elseif($role == 'midman'): ?>
                <div class="stat-card">
                    <h3><?php echo $stats['assigned']; ?></h3>
                    <p>🤝 Assigned</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>⏳ Pending</p>
                </div>
                <div class="stat-card">
                    <h3>$<?php echo number_format($stats['earnings'], 2); ?></h3>
                    <p>💰 Earnings</p>
                </div>
                <div class="stat-card">
                    <h3>
                        <?php
                        $completed = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE midman_id = $user_id AND status = 'completed'");
                        echo mysqli_fetch_assoc($completed)['count'];
                        ?>
                    </h3>
                    <p>✅ Completed</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="row">
            <div class="card">
                <h3>⚡ Quick Actions</h3>
                <ul>
                    <?php if($role == 'seller'): ?>
                        <li><a href="add-product.php">➕ Add New Product</a></li>
                        <li><a href="products.php?my=1">📋 View My Products</a></li>
                        <li><a href="my-transactions.php">💰 View Sales</a></li>
                    <?php elseif($role == 'buyer'): ?>
                        <li><a href="products.php">🛒 Browse Products</a></li>
                        <li><a href="my-transactions.php">📦 My Purchases</a></li>
                    <?php elseif($role == 'midman'): ?>
                        <li><a href="midman-dashboard.php">📋 Assigned Transactions</a></li>
                        <li><a href="earnings.php">💰 My Earnings</a></li>
                    <?php elseif($role == 'admin'): ?>
                        <li><a href="admin/dashboard.php">👑 Admin Panel</a></li>
                    <?php endif; ?>
                    <li><a href="profile.php">👤 Edit Profile</a></li>
                    <li><a href="apply-midman.php">🤝 Apply as Midman</a></li>
                </ul>
            </div>
            
            <!-- Recent Transactions -->
            <div class="card" style="grid-column: span 2;">
                <h3>📋 Recent Transactions</h3>
                <?php if(mysqli_num_rows($recent) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($trans = mysqli_fetch_assoc($recent)): ?>
                                <tr>
                                    <td><?php echo $trans['product_title']; ?></td>
                                    <td>$<?php echo number_format($trans['amount'], 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $trans['status']; ?>">
                                            <?php echo ucfirst($trans['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($trans['created_at'])); ?></td>
                                    <td>
                                        <a href="transaction-detail.php?id=<?php echo $trans['id']; ?>" class="btn">View</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No transactions yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>