<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Search and filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$query = "SELECT t.*, p.title as product_title, 
          b.username as buyer_name, s.username as seller_name, m.username as midman_name
          FROM transactions t
          JOIN products p ON t.product_id = p.id
          JOIN users b ON t.buyer_id = b.id
          JOIN users s ON t.seller_id = s.id
          LEFT JOIN users m ON t.midman_id = m.id
          WHERE 1=1";

if($search) {
    $query .= " AND (p.title LIKE '%$search%' OR b.username LIKE '%$search%' OR s.username LIKE '%$search%')";
}

if($status_filter) {
    $query .= " AND t.status = '$status_filter'";
}

if($date_from) {
    $query .= " AND DATE(t.created_at) >= '$date_from'";
}

if($date_to) {
    $query .= " AND DATE(t.created_at) <= '$date_to'";
}

$query .= " ORDER BY t.created_at DESC";

$transactions = mysqli_query($conn, $query);

// Get statistics
$stats = [];
$total_amount = mysqli_query($conn, "SELECT SUM(amount) as total FROM transactions WHERE status = 'completed'");
$stats['total_volume'] = mysqli_fetch_assoc($total_amount)['total'] ?? 0;

$total_fees = mysqli_query($conn, "SELECT SUM(service_fee) as total FROM transactions WHERE status = 'completed'");
$stats['total_fees'] = mysqli_fetch_assoc($total_fees)['total'] ?? 0;

$count = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions");
$stats['total_count'] = mysqli_fetch_assoc($count)['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Transactions - Trusted Midman Admin</title>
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
        <h1>💰 Manage Transactions</h1>
        
        <!-- Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $stats['total_count']; ?></h3>
                <p>📋 Total Transactions</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($stats['total_volume'], 2); ?></h3>
                <p>💵 Total Volume</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($stats['total_fees'], 2); ?></h3>
                <p>💰 Total Fees Collected</p>
            </div>
        </div>
        
        <!-- Search and Filter -->
        <div class="card">
            <form method="GET" action="">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                    <div class="form-group">
                        <label>Search:</label>
                        <input type="text" name="search" value="<?php echo $search; ?>" placeholder="Product, buyer, seller...">
                    </div>
                    
                    <div class="form-group">
                        <label>Status:</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="shipped" <?php echo $status_filter == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="disputed" <?php echo $status_filter == 'disputed' ? 'selected' : ''; ?>>Disputed</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>From Date:</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>To Date:</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn">🔍 Filter</button>
                <a href="transactions.php" class="btn">🔄 Clear</a>
            </form>
        </div>
        
        <!-- Transactions Table -->
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Buyer</th>
                        <th>Seller</th>
                        <th>Midman</th>
                        <th>Amount</th>
                        <th>Fee</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($transactions) > 0): ?>
                        <?php while($trans = mysqli_fetch_assoc($transactions)): ?>
                            <tr>
                                <td>#<?php echo $trans['id']; ?></td>
                                <td><?php echo htmlspecialchars(substr($trans['product_title'], 0, 30)); ?>...</td>
                                <td><?php echo $trans['buyer_name']; ?></td>
                                <td><?php echo $trans['seller_name']; ?></td>
                                <td><?php echo $trans['midman_name'] ?? 'Not assigned'; ?></td>
                                <td>$<?php echo number_format($trans['amount'], 2); ?></td>
                                <td>$<?php echo number_format($trans['service_fee'], 2); ?></td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    switch($trans['status']) {
                                        case 'completed':
                                            $status_class = 'badge-completed';
                                            break;
                                        case 'pending':
                                            $status_class = 'badge-pending';
                                            break;
                                        case 'disputed':
                                            $status_class = 'badge-disputed';
                                            break;
                                        default:
                                            $status_class = 'badge-info';
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo ucfirst($trans['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($trans['created_at'])); ?></td>
                                <td>
                                    <a href="../transaction-detail.php?id=<?php echo $trans['id']; ?>" class="btn">View</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align: center;">No transactions found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>