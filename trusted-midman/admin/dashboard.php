<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Get statistics
$stats = [];

// Total users
$users = mysqli_query($conn, "SELECT COUNT(*) as count FROM users");
$stats['total_users'] = mysqli_fetch_assoc($users)['count'];

// Total sellers
$sellers = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'seller'");
$stats['sellers'] = mysqli_fetch_assoc($sellers)['count'];

// Total buyers
$buyers = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'buyer'");
$stats['buyers'] = mysqli_fetch_assoc($buyers)['count'];

// Total midmen
$midmen = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'midman'");
$stats['midmen'] = mysqli_fetch_assoc($midmen)['count'];

// Pending applications
$pending = mysqli_query($conn, "SELECT COUNT(*) as count FROM midman_applications WHERE status = 'pending'");
$stats['pending_apps'] = mysqli_fetch_assoc($pending)['count'];

// Total transactions
$transactions = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions");
$stats['total_transactions'] = mysqli_fetch_assoc($transactions)['count'];

// Total revenue (service fees)
$revenue = mysqli_query($conn, "SELECT SUM(service_fee) as total FROM transactions WHERE status = 'completed'");
$stats['total_revenue'] = mysqli_fetch_assoc($revenue)['total'] ?? 0;

// Open disputes
$disputes = mysqli_query($conn, "SELECT COUNT(*) as count FROM disputes WHERE status = 'open'");
$stats['open_disputes'] = mysqli_fetch_assoc($disputes)['count'];

// Recent users
$recent_users = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC LIMIT 5");

// Recent transactions
$recent_transactions = mysqli_query($conn, "SELECT t.*, p.title as product_title, 
                                            b.username as buyer_name, s.username as seller_name
                                            FROM transactions t
                                            JOIN products p ON t.product_id = p.id
                                            JOIN users b ON t.buyer_id = b.id
                                            JOIN users s ON t.seller_id = s.id
                                            ORDER BY t.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Trusted Midman</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-nav {
            background-color: #c0392b;
        }
        .admin-sidebar {
            float: left;
            width: 250px;
            background: white;
            padding: 20px;
            border-radius: 5px;
            margin-right: 20px;
        }
        .admin-content {
            float: left;
            width: calc(100% - 270px);
        }
        .admin-menu {
            list-style: none;
            padding: 0;
        }
        .admin-menu li {
            margin-bottom: 10px;
        }
        .admin-menu a {
            display: block;
            padding: 10px;
            background: #f8f9fa;
            color: #333;
            text-decoration: none;
            border-radius: 5px;
        }
        .admin-menu a:hover {
            background: #3498db;
            color: white;
        }
        .admin-menu a.active {
            background: #2c3e50;
            color: white;
        }
    </style>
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
        <h1>👑 Admin Dashboard</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $stats['total_users']; ?></h3>
                <p>👥 Total Users</p>
                <small>Buyers: <?php echo $stats['buyers']; ?> | Sellers: <?php echo $stats['sellers']; ?> | Midmen: <?php echo $stats['midmen']; ?></small>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['pending_apps']; ?></h3>
                <p>📝 Pending Applications</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_transactions']; ?></h3>
                <p>💰 Total Transactions</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                <p>💵 Total Revenue</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['open_disputes']; ?></h3>
                <p>⚠️ Open Disputes</p>
            </div>
        </div>
        
        <div style="clear: both;"></div>
        
        <div class="row">
            <!-- Recent Users -->
            <div class="card" style="grid-column: span 2;">
                <h3>👥 Recent Users</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Email</th>
                            <th>Joined</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($user = mysqli_fetch_assoc($recent_users)): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo $user['username']; ?></td>
                                <td><?php echo $user['full_name']; ?></td>
                                <td>
                                    <?php
                                    $role_class = '';
                                    switch($user['role']) {
                                        case 'admin':
                                            $role_class = 'badge badge-danger';
                                            break;
                                        case 'midman':
                                            $role_class = 'badge badge-success';
                                            break;
                                        case 'seller':
                                            $role_class = 'badge badge-info';
                                            break;
                                        default:
                                            $role_class = 'badge';
                                    }
                                    ?>
                                    <span class="<?php echo $role_class; ?>"><?php echo ucfirst($user['role']); ?></span>
                                </td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <a href="user-detail.php?id=<?php echo $user['id']; ?>" class="btn">View</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <a href="users.php" class="btn">View All Users →</a>
            </div>
            
            <!-- Recent Transactions -->
            <div class="card" style="grid-column: span 2;">
                <h3>💰 Recent Transactions</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Buyer</th>
                            <th>Seller</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($trans = mysqli_fetch_assoc($recent_transactions)): ?>
                            <tr>
                                <td>#<?php echo $trans['id']; ?></td>
                                <td><?php echo substr($trans['product_title'], 0, 20); ?>...</td>
                                <td><?php echo $trans['buyer_name']; ?></td>
                                <td><?php echo $trans['seller_name']; ?></td>
                                <td>$<?php echo number_format($trans['amount'], 2); ?></td>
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
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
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
                <a href="transactions.php" class="btn">View All Transactions →</a>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <h3>⚡ Quick Actions</h3>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="applications.php" class="btn">📝 Review Midman Applications</a>
                <a href="disputes.php" class="btn btn-danger">⚠️ Handle Disputes (<?php echo $stats['open_disputes']; ?>)</a>
                <a href="users.php" class="btn">👥 Manage Users</a>
                <a href="settings.php" class="btn">⚙️ System Settings</a>
            </div>
        </div>
    </div>
</body>
</html>