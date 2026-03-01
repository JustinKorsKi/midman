<?php
require_once 'includes/config.php';

// Check if user is logged in and is a midman
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'midman') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get earnings summary
$summary = [];

// Total earned
$total = mysqli_query($conn, "SELECT SUM(amount) as total FROM earnings WHERE midman_id = $user_id AND status = 'paid'");
$summary['total'] = mysqli_fetch_assoc($total)['total'] ?? 0;

// Pending earnings
$pending = mysqli_query($conn, "SELECT SUM(amount) as total FROM earnings WHERE midman_id = $user_id AND status = 'pending'");
$summary['pending'] = mysqli_fetch_assoc($pending)['total'] ?? 0;

// This month
$month = mysqli_query($conn, "SELECT SUM(amount) as total FROM earnings 
                              WHERE midman_id = $user_id AND status = 'paid' 
                              AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
                              AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$summary['month'] = mysqli_fetch_assoc($month)['total'] ?? 0;

// Total transactions handled
$count = mysqli_query($conn, "SELECT COUNT(*) as count FROM earnings WHERE midman_id = $user_id");
$summary['count'] = mysqli_fetch_assoc($count)['count'] ?? 0;

// Get earnings history with transaction details
$earnings = mysqli_query($conn, "SELECT e.*, t.amount as transaction_amount, t.status as transaction_status,
                                 p.title as product_title, b.username as buyer_name, s.username as seller_name
                                 FROM earnings e
                                 JOIN transactions t ON e.transaction_id = t.id
                                 JOIN products p ON t.product_id = p.id
                                 JOIN users b ON t.buyer_id = b.id
                                 JOIN users s ON t.seller_id = s.id
                                 WHERE e.midman_id = $user_id
                                 ORDER BY e.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Earnings - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="midman-dashboard.php">🤝 Midman Panel</a>
            <a href="earnings.php">💰 Earnings</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>💰 My Earnings</h1>
        
        <!-- Earnings Summary -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>$<?php echo number_format($summary['total'], 2); ?></h3>
                <p>💰 Total Earned</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($summary['pending'], 2); ?></h3>
                <p>⏳ Pending</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($summary['month'], 2); ?></h3>
                <p>📅 This Month</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $summary['count']; ?></h3>
                <p>📋 Transactions</p>
            </div>
        </div>
        
        <!-- Earnings History -->
        <div class="card">
            <h2>📋 Earnings History</h2>
            
            <?php if(mysqli_num_rows($earnings) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Buyer</th>
                            <th>Seller</th>
                            <th>Transaction Amount</th>
                            <th>Your Fee</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($earning = mysqli_fetch_assoc($earnings)): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($earning['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($earning['product_title']); ?></td>
                                <td><?php echo $earning['buyer_name']; ?></td>
                                <td><?php echo $earning['seller_name']; ?></td>
                                <td>$<?php echo number_format($earning['transaction_amount'], 2); ?></td>
                                <td><strong>$<?php echo number_format($earning['amount'], 2); ?></strong></td>
                                <td>
                                    <?php if($earning['status'] == 'paid'): ?>
                                        <span class="badge badge-completed">✅ Paid</span>
                                    <?php else: ?>
                                        <span class="badge badge-pending">⏳ Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No earnings yet. Start handling transactions to earn fees!</p>
            <?php endif; ?>
        </div>
        
        <!-- Fee Information -->
        <div class="card">
            <h3>💰 How Earnings Work</h3>
            <div class="row">
                <div class="card" style="background: #f8f9fa;">
                    <h4>Service Fee</h4>
                    <p>You earn a 5% service fee on every transaction you handle.</p>
                    <p><strong>Example:</strong> $100 transaction = $5 earnings</p>
                </div>
                <div class="card" style="background: #f8f9fa;">
                    <h4>Payment Schedule</h4>
                    <p>Earnings are marked as "pending" until the transaction is completed.</p>
                    <p>Once the buyer confirms receipt, your fee becomes "paid".</p>
                </div>
                <div class="card" style="background: #f8f9fa;">
                    <h4>Payout</h4>
                    <p>Contact admin to request payout of your earnings.</p>
                    <p>Minimum payout: $50</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>