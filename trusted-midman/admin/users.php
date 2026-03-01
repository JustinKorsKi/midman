<?php
require_once '../includes/config.php';
require_once '../includes/pagination.php'; // Make sure this file exists

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle user actions
if(isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    
    if($_GET['action'] == 'suspend') {
        mysqli_query($conn, "UPDATE users SET is_active = 0 WHERE id = $user_id");
        $_SESSION['success'] = 'User suspended successfully';
    } elseif($_GET['action'] == 'activate') {
        mysqli_query($conn, "UPDATE users SET is_active = 1 WHERE id = $user_id");
        $_SESSION['success'] = 'User activated successfully';
    } elseif($_GET['action'] == 'delete') {
        // Check if user has transactions
        $check = mysqli_query($conn, "SELECT * FROM transactions WHERE buyer_id = $user_id OR seller_id = $user_id");
        if(mysqli_num_rows($check) > 0) {
            $_SESSION['error'] = 'Cannot delete user with existing transactions';
        } else {
            mysqli_query($conn, "DELETE FROM users WHERE id = $user_id");
            $_SESSION['success'] = 'User deleted successfully';
        }
    } elseif($_GET['action'] == 'make_midman') {
        mysqli_query($conn, "UPDATE users SET role = 'midman', is_verified = 1 WHERE id = $user_id");
        $_SESSION['success'] = 'User promoted to Midman';
    }
    
    header('Location: users.php');
    exit();
}

// Search and filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$role_filter = isset($_GET['role']) ? mysqli_real_escape_string($conn, $_GET['role']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";

if($search) {
    $query .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%')";
}

if($role_filter) {
    $query .= " AND role = '$role_filter'";
}

if($status_filter == 'active') {
    $query .= " AND is_active = 1";
} elseif($status_filter == 'suspended') {
    $query .= " AND is_active = 0";
}

$query .= " ORDER BY created_at DESC";

// Add pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 20;

$pagination = paginateQuery($conn, $query, $page, $per_page);
$users = $pagination['results'];
$total_pages = $pagination['total_pages'];
$current_page = $pagination['current_page'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Trusted Midman Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 5px;
        }
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #333;
            border-radius: 4px;
        }
        .pagination a:hover {
            background-color: #f0f0f0;
        }
        .pagination .active {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        .pagination .disabled {
            color: #999;
            pointer-events: none;
            cursor: not-allowed;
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
        <h1>👥 Manage Users</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">❌ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <!-- Search and Filter -->
        <div class="card">
            <form method="GET" action="">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                    <div class="form-group">
                        <label>Search:</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Username, email, name...">
                    </div>
                    
                    <div class="form-group">
                        <label>Role:</label>
                        <select name="role">
                            <option value="">All Roles</option>
                            <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="midman" <?php echo $role_filter == 'midman' ? 'selected' : ''; ?>>Midman</option>
                            <option value="seller" <?php echo $role_filter == 'seller' ? 'selected' : ''; ?>>Seller</option>
                            <option value="buyer" <?php echo $role_filter == 'buyer' ? 'selected' : ''; ?>>Buyer</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Status:</label>
                        <select name="status">
                            <option value="">All</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn">🔍 Filter</button>
                <a href="users.php" class="btn">🔄 Clear</a>
            </form>
        </div>
        
        <!-- Users Table -->
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($users) > 0): ?>
                        <?php while($user = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone']); ?></td>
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
                                <td>
                                    <?php if(isset($user['is_active']) && $user['is_active'] == 1): ?>
                                        <span style="color: green;">✅ Active</span>
                                    <?php else: ?>
                                        <span style="color: red;">❌ Suspended</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <?php if($user['role'] != 'admin'): ?>
                                            <?php if($user['is_active'] == 1): ?>
                                                <a href="?action=suspend&id=<?php echo $user['id']; ?>" class="btn btn-danger" onclick="return confirm('Suspend this user?')">Suspend</a>
                                            <?php else: ?>
                                                <a href="?action=activate&id=<?php echo $user['id']; ?>" class="btn btn-success" onclick="return confirm('Activate this user?')">Activate</a>
                                            <?php endif; ?>
                                            
                                            <?php if($user['role'] != 'midman'): ?>
                                                <a href="?action=make_midman&id=<?php echo $user['id']; ?>" class="btn" onclick="return confirm('Make this user a Midman?')">Make Midman</a>
                                            <?php endif; ?>
                                            
                                            <a href="?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this user? This cannot be undone!')">Delete</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center;">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php
                    // Build base URL with filters
                    $base_url = "users.php?";
                    if($search) $base_url .= "search=" . urlencode($search) . "&";
                    if($role_filter) $base_url .= "role=" . urlencode($role_filter) . "&";
                    if($status_filter) $base_url .= "status=" . urlencode($status_filter) . "&";
                    
                    // Previous page
                    if($current_page > 1) {
                        echo '<a href="' . $base_url . 'page=' . ($current_page - 1) . '">« Previous</a>';
                    } else {
                        echo '<span class="disabled">« Previous</span>';
                    }
                    
                    // Page numbers
                    $start_page = max(1, $current_page - 2);
                    $end_page = min($total_pages, $current_page + 2);
                    
                    for($i = $start_page; $i <= $end_page; $i++) {
                        if($i == $current_page) {
                            echo '<span class="active">' . $i . '</span>';
                        } else {
                            echo '<a href="' . $base_url . 'page=' . $i . '">' . $i . '</a>';
                        }
                    }
                    
                    // Next page
                    if($current_page < $total_pages) {
                        echo '<a href="' . $base_url . 'page=' . ($current_page + 1) . '">Next »</a>';
                    } else {
                        echo '<span class="disabled">Next »</span>';
                    }
                    ?>
                </div>
                <div style="text-align: center; margin-top: 10px; color: #666;">
                    Page <?php echo $current_page; ?> of <?php echo $total_pages; ?> (<?php echo $pagination['total_rows']; ?> total users)
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>