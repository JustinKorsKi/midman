<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle application actions
if(isset($_GET['action']) && isset($_GET['id'])) {
    $app_id = intval($_GET['id']);
    
    // Get application details
    $app_query = mysqli_query($conn, "SELECT * FROM midman_applications WHERE id = $app_id");
    $application = mysqli_fetch_assoc($app_query);
    
    if($_GET['action'] == 'approve') {
        // Update application status
        mysqli_query($conn, "UPDATE midman_applications SET status = 'approved', reviewed_by = {$_SESSION['user_id']} WHERE id = $app_id");
        
        // Update user role to midman
        mysqli_query($conn, "UPDATE users SET role = 'midman', is_verified = 1 WHERE id = {$application['user_id']}");
        
        $_SESSION['success'] = 'Application approved. User is now a Midman.';
    } elseif($_GET['action'] == 'reject') {
        mysqli_query($conn, "UPDATE midman_applications SET status = 'rejected', reviewed_by = {$_SESSION['user_id']} WHERE id = $app_id");
        $_SESSION['success'] = 'Application rejected.';
    }
    
    header('Location: applications.php');
    exit();
}

// Filter by status
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'pending';

$query = "SELECT a.*, u.username, u.email, u.full_name, u.phone 
          FROM midman_applications a
          JOIN users u ON a.user_id = u.id
          WHERE a.status = '$status_filter'
          ORDER BY a.created_at DESC";

$applications = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Midman Applications - Trusted Midman Admin</title>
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
        <h1>📝 Midman Applications</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <!-- Status Tabs -->
        <div style="margin-bottom: 20px;">
            <a href="?status=pending" class="btn <?php echo $status_filter == 'pending' ? 'btn-success' : ''; ?>">⏳ Pending</a>
            <a href="?status=approved" class="btn <?php echo $status_filter == 'approved' ? 'btn-success' : ''; ?>">✅ Approved</a>
            <a href="?status=rejected" class="btn <?php echo $status_filter == 'rejected' ? 'btn-success' : ''; ?>">❌ Rejected</a>
        </div>
        
        <!-- Applications List -->
        <?php if(mysqli_num_rows($applications) > 0): ?>
            <?php while($app = mysqli_fetch_assoc($applications)): ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <h3><?php echo $app['full_name']; ?> (@<?php echo $app['username']; ?>)</h3>
                            <p><strong>Email:</strong> <?php echo $app['email']; ?></p>
                            <p><strong>Phone:</strong> <?php echo $app['phone']; ?></p>
                            <p><strong>Applied:</strong> <?php echo date('F j, Y g:i A', strtotime($app['created_at'])); ?></p>
                        </div>
                        <div>
                            <?php if($app['status'] == 'pending'): ?>
                                <span class="badge badge-pending">⏳ Pending Review</span>
                            <?php elseif($app['status'] == 'approved'): ?>
                                <span class="badge badge-completed">✅ Approved</span>
                            <?php else: ?>
                                <span class="badge badge-disputed">❌ Rejected</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card" style="background: #f8f9fa; margin: 10px 0;">
                        <h4>Application Reason:</h4>
                        <p><?php echo nl2br(htmlspecialchars($app['reason'])); ?></p>
                        
                        <?php if($app['experience']): ?>
                            <h4>Experience:</h4>
                            <p><?php echo nl2br(htmlspecialchars($app['experience'])); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if($app['status'] == 'pending'): ?>
                        <div style="display: flex; gap: 10px;">
                            <a href="?action=approve&id=<?php echo $app['id']; ?>" class="btn btn-success" onclick="return confirm('Approve this application? User will become a Midman.')">✅ Approve</a>
                            <a href="?action=reject&id=<?php echo $app['id']; ?>" class="btn btn-danger" onclick="return confirm('Reject this application?')">❌ Reject</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card">
                <p style="text-align: center; padding: 20px;">No <?php echo $status_filter; ?> applications found.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>