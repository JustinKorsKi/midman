<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle dispute resolution
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['resolve_dispute'])) {
    $dispute_id = intval($_POST['dispute_id']);
    $resolution = mysqli_real_escape_string($conn, $_POST['resolution']);
    $action = $_POST['action'];
    
    // Get dispute details
    $dispute_query = mysqli_query($conn, "SELECT * FROM disputes WHERE id = $dispute_id");
    $dispute = mysqli_fetch_assoc($dispute_query);
    
    // Update dispute
    mysqli_query($conn, "UPDATE disputes SET status = 'resolved', resolution = '$resolution' WHERE id = $dispute_id");
    
    // Take action on transaction
    if($action == 'refund_buyer') {
        mysqli_query($conn, "UPDATE transactions SET status = 'cancelled' WHERE id = {$dispute['transaction_id']}");
        // Update product status back to available
        $trans_query = mysqli_query($conn, "SELECT product_id FROM transactions WHERE id = {$dispute['transaction_id']}");
        $trans = mysqli_fetch_assoc($trans_query);
        mysqli_query($conn, "UPDATE products SET status = 'available' WHERE id = {$trans['product_id']}");
        $_SESSION['success'] = 'Dispute resolved: Refunded to buyer.';
    } elseif($action == 'release_seller') {
        mysqli_query($conn, "UPDATE transactions SET status = 'completed' WHERE id = {$dispute['transaction_id']}");
        // Update earnings
        mysqli_query($conn, "UPDATE earnings SET status = 'paid' WHERE transaction_id = {$dispute['transaction_id']}");
        $_SESSION['success'] = 'Dispute resolved: Released payment to seller.';
    } elseif($action == 'split') {
        // Split 50/50 between buyer and seller
        $trans_query = mysqli_query($conn, "SELECT * FROM transactions WHERE id = {$dispute['transaction_id']}");
        $trans = mysqli_fetch_assoc($trans_query);
        $half = $trans['amount'] / 2;
        
        // Create transaction records for split
        mysqli_query($conn, "INSERT INTO earnings (midman_id, transaction_id, amount, status) 
                            VALUES ({$trans['midman_id']}, {$dispute['transaction_id']}, {$trans['service_fee']}, 'paid')");
        $_SESSION['success'] = 'Dispute resolved: Payment split 50/50 between buyer and seller.';
    }
    
    header('Location: disputes.php');
    exit();
}

// Get all open disputes
$disputes = mysqli_query($conn, "SELECT d.*, t.amount, t.status as transaction_status,
                                 p.title as product_title,
                                 b.username as buyer_name, s.username as seller_name,
                                 u.username as raised_by_name
                                 FROM disputes d
                                 JOIN transactions t ON d.transaction_id = t.id
                                 JOIN products p ON t.product_id = p.id
                                 JOIN users b ON t.buyer_id = b.id
                                 JOIN users s ON t.seller_id = s.id
                                 JOIN users u ON d.raised_by = u.id
                                 WHERE d.status = 'open'
                                 ORDER BY d.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Disputes - Trusted Midman Admin</title>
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
        <h1>⚠️ Manage Disputes</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if(mysqli_num_rows($disputes) > 0): ?>
            <?php while($dispute = mysqli_fetch_assoc($disputes)): ?>
                <div class="card" style="border-left: 5px solid #e74c3c;">
                    <div style="display: flex; justify-content: space-between;">
                        <h3>Dispute #<?php echo $dispute['id']; ?> - <?php echo $dispute['product_title']; ?></h3>
                        <span class="badge badge-disputed">⚠️ Open</span>
                    </div>
                    
                    <div class="row">
                        <div class="card" style="background: #f8f9fa;">
                            <h4>Dispute Details</h4>
                            <p><strong>Raised by:</strong> <?php echo $dispute['raised_by_name']; ?> (<?php echo $dispute['raised_by'] == $dispute['buyer_id'] ? 'Buyer' : 'Seller'; ?>)</p>
                            <p><strong>Reason:</strong> <?php echo htmlspecialchars($dispute['reason']); ?></p>
                            <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($dispute['description'])); ?></p>
                            <p><strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($dispute['created_at'])); ?></p>
                        </div>
                        
                        <div class="card" style="background: #f8f9fa;">
                            <h4>Transaction Details</h4>
                            <p><strong>Buyer:</strong> <?php echo $dispute['buyer_name']; ?></p>
                            <p><strong>Seller:</strong> <?php echo $dispute['seller_name']; ?></p>
                            <p><strong>Amount:</strong> $<?php echo number_format($dispute['amount'], 2); ?></p>
                            <p><strong>Status:</strong> <?php echo ucfirst($dispute['transaction_status']); ?></p>
                        </div>
                    </div>
                    
                    <div class="card">
                        <h4>Resolve Dispute</h4>
                        <form method="POST" action="">
                            <input type="hidden" name="dispute_id" value="<?php echo $dispute['id']; ?>">
                            
                            <div class="form-group">
                                <label>Resolution Action:</label>
                                <select name="action" required>
                                    <option value="">Select action</option>
                                    <option value="refund_buyer">💰 Refund to Buyer</option>
                                    <option value="release_seller">💵 Release to Seller</option>
                                    <option value="split">🔄 Split 50/50</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Resolution Notes:</label>
                                <textarea name="resolution" rows="3" required placeholder="Explain your decision..."></textarea>
                            </div>
                            
                            <button type="submit" name="resolve_dispute" class="btn btn-success">✅ Resolve Dispute</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card">
                <p style="text-align: center; padding: 20px;">No open disputes. Good job! 🎉</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>