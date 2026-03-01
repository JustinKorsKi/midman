<?php
require_once 'includes/config.php';

// Check if user is logged in and is a midman
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'midman') {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get statistics
$stats = [];

// Total assigned transactions
$assigned = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE midman_id = $user_id");
$stats['total'] = mysqli_fetch_assoc($assigned)['count'];

// Pending transactions (waiting for action)
$pending = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE midman_id = $user_id AND status = 'pending'");
$stats['pending'] = mysqli_fetch_assoc($pending)['count'];

// In progress (payment held, waiting for delivery)
$in_progress = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE midman_id = $user_id AND status = 'in_progress'");
$stats['in_progress'] = mysqli_fetch_assoc($in_progress)['count'];

// Completed transactions
$completed = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions WHERE midman_id = $user_id AND status = 'completed'");
$stats['completed'] = mysqli_fetch_assoc($completed)['count'];

// Total earnings
$earnings = mysqli_query($conn, "SELECT SUM(amount) as total FROM earnings WHERE midman_id = $user_id AND status = 'paid'");
$stats['earnings'] = mysqli_fetch_assoc($earnings)['total'] ?? 0;

// Get all assigned transactions
$transactions = mysqli_query($conn, "SELECT t.*, p.title as product_title, p.image_path,
                                     b.username as buyer_name, b.id as buyer_id,
                                     s.username as seller_name, s.id as seller_id
                                     FROM transactions t
                                     JOIN products p ON t.product_id = p.id
                                     JOIN users b ON t.buyer_id = b.id
                                     JOIN users s ON t.seller_id = s.id
                                     WHERE t.midman_id = $user_id
                                     ORDER BY 
                                        CASE t.status
                                            WHEN 'pending' THEN 1
                                            WHEN 'in_progress' THEN 2
                                            WHEN 'disputed' THEN 3
                                            ELSE 4
                                        END,
                                        t.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Midman Dashboard - Trusted Midman</title>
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
        <h1>🤝 Midman Dashboard</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">❌ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <!-- Add to midman-dashboard.php in the statistics section -->
<?php
// Get midman rating
$rating_query = mysqli_query($conn, "SELECT midman_rating, total_midman_ratings 
                                     FROM users WHERE id = $user_id");
$rating_data = mysqli_fetch_assoc($rating_query);
?>

<!-- Add this card to the stats grid -->
<div class="stat-card">
    <h3>⭐ <?php echo number_format($rating_data['midman_rating'] ?? 0, 1); ?></h3>
    <p>Rating (<?php echo $rating_data['total_midman_ratings'] ?? 0; ?> reviews)</p>
</div>
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $stats['total']; ?></h3>
                <p>📋 Total Assigned</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['pending']; ?></h3>
                <p>⏳ Pending</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['in_progress']; ?></h3>
                <p>🔄 In Progress</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['completed']; ?></h3>
                <p>✅ Completed</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($stats['earnings'], 2); ?></h3>
                <p>💰 Total Earnings</p>
            </div>
        </div>
        
        <!-- Active Transactions -->
        <div class="card">
            <h2>📋 Assigned Transactions</h2>
            
            <?php if(mysqli_num_rows($transactions) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Buyer</th>
                            <th>Seller</th>
                            <th>Amount</th>
                            <th>Your Fee</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($trans = mysqli_fetch_assoc($transactions)): ?>
                            <tr>
                                <td>
                                    <?php if($trans['image_path']): ?>
                                        <img src="<?php echo $trans['image_path']; ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                                    <?php else: ?>
                                        📦
                                    <?php endif; ?>
                                    <br>
                                    <?php echo htmlspecialchars(substr($trans['product_title'], 0, 20)); ?>...
                                </td>
                                <td><?php echo $trans['buyer_name']; ?></td>
                                <td><?php echo $trans['seller_name']; ?></td>
                                <td>$<?php echo number_format($trans['amount'], 2); ?></td>
                                <td>$<?php echo number_format($trans['service_fee'], 2); ?></td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    switch($trans['status']) {
                                        case 'pending':
                                            $status_class = 'badge-pending';
                                            $status_text = '⏳ Pending';
                                            break;
                                        case 'in_progress':
                                            $status_class = 'badge-info';
                                            $status_text = '🔄 In Progress';
                                            break;
                                        case 'completed':
                                            $status_class = 'badge-completed';
                                            $status_text = '✅ Completed';
                                            break;
                                        case 'disputed':
                                            $status_class = 'badge-disputed';
                                            $status_text = '⚠️ Disputed';
                                            break;
                                        default:
                                            $status_class = '';
                                            $status_text = $trans['status'];
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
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
                <p>No transactions assigned yet.</p>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="row">
            <div class="card">
                <h3>⚡ Quick Actions</h3>
                <ul>
                    <li><a href="earnings.php">💰 View My Earnings</a></li>
                    <li><a href="profile.php">👤 Update Profile</a></li>
                </ul>
            </div>
            
            <div class="card">
                <h3>📋 How to Handle Transactions</h3>
                <ol>
                    <li><strong>Pending:</strong> Review transaction details</li>
                    <li><strong>Hold Payment:</strong> Confirm you've secured the payment</li>
                    <li><strong>Wait for Delivery:</strong> Let seller ship and buyer confirm</li>
                    <li><strong>Release Payment:</strong> Once buyer confirms, release to seller</li>
                    <li><strong>Earn Fee:</strong> Your service fee is automatically credited</li>
                </ol>
            </div>
        </div>
    </div>
</body>
</html>