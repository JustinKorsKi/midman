<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if(!$transaction_id) {
    header('Location: my-transactions.php');
    exit();
}

// Get transaction details
$query = "SELECT t.*, p.title as product_title, p.description as product_description, 
          p.image_path, p.category,
          b.id as buyer_id, b.username as buyer_name, b.email as buyer_email, b.phone as buyer_phone,
          s.id as seller_id, s.username as seller_name, s.email as seller_email, s.phone as seller_phone,
          m.id as midman_id, m.username as midman_name, m.email as midman_email
          FROM transactions t
          JOIN products p ON t.product_id = p.id
          JOIN users b ON t.buyer_id = b.id
          JOIN users s ON t.seller_id = s.id
          LEFT JOIN users m ON t.midman_id = m.id
          WHERE t.id = $transaction_id";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    header('Location: my-transactions.php');
    exit();
}

$transaction = mysqli_fetch_assoc($result);

// Check if user is authorized to view this transaction
$is_authorized = ($transaction['buyer_id'] == $user_id || 
                  $transaction['seller_id'] == $user_id || 
                  $transaction['midman_id'] == $user_id ||
                  $role == 'admin');

if(!$is_authorized) {
    header('Location: my-transactions.php');
    exit();
}

// Handle midman actions
if($_SERVER['REQUEST_METHOD'] == 'POST' && $role == 'midman' && $transaction['midman_id'] == $user_id) {
    
    // Hold payment
    if(isset($_POST['hold_payment'])) {
        $update = "UPDATE transactions SET status = 'in_progress' WHERE id = $transaction_id";
        if(mysqli_query($conn, $update)) {
            $new_status = 'in_progress';
            
            // Send notifications
            require_once 'includes/notifications.php';
            
            // Get user emails for notification
            $buyer_email = $transaction['buyer_email'];
            $seller_email = $transaction['seller_email'];
            $midman_email = $transaction['midman_email'];
            
            // Notify all parties
            notifyStatusChange($transaction_id, $buyer_email, $new_status, $role);
            notifyStatusChange($transaction_id, $seller_email, $new_status, $role);
            notifyStatusChange($transaction_id, $midman_email, $new_status, $role);
            
            $_SESSION['success'] = 'Payment held successfully. Waiting for delivery.';
            header("Location: transaction-detail.php?id=$transaction_id");
            exit();
        }
    }
    
    // Release payment to seller
    if(isset($_POST['release_payment'])) {
        // Update transaction status
        $update = "UPDATE transactions SET status = 'completed' WHERE id = $transaction_id";
        if(mysqli_query($conn, $update)) {
            // Update earnings status
            mysqli_query($conn, "UPDATE earnings SET status = 'paid' WHERE transaction_id = $transaction_id");
            
            $new_status = 'completed';
            
            // Send notifications
            require_once 'includes/notifications.php';
            
            // Get user emails for notification
            $buyer_email = $transaction['buyer_email'];
            $seller_email = $transaction['seller_email'];
            $midman_email = $transaction['midman_email'];
            
            // Notify all parties
            notifyStatusChange($transaction_id, $buyer_email, $new_status, $role);
            notifyStatusChange($transaction_id, $seller_email, $new_status, $role);
            notifyStatusChange($transaction_id, $midman_email, $new_status, $role);
            
            $_SESSION['success'] = 'Payment released to seller. Transaction completed!';
            header("Location: transaction-detail.php?id=$transaction_id");
            exit();
        }
    }
    
    // Cancel transaction
    if(isset($_POST['cancel_transaction'])) {
        $update = "UPDATE transactions SET status = 'cancelled' WHERE id = $transaction_id";
        if(mysqli_query($conn, $update)) {
            // Return product to available
            mysqli_query($conn, "UPDATE products SET status = 'available' WHERE id = {$transaction['product_id']}");
            
            $new_status = 'cancelled';
            
            // Send notifications
            require_once 'includes/notifications.php';
            
            // Get user emails for notification
            $buyer_email = $transaction['buyer_email'];
            $seller_email = $transaction['seller_email'];
            $midman_email = $transaction['midman_email'];
            
            // Notify all parties
            notifyStatusChange($transaction_id, $buyer_email, $new_status, $role);
            notifyStatusChange($transaction_id, $seller_email, $new_status, $role);
            notifyStatusChange($transaction_id, $midman_email, $new_status, $role);
            
            $_SESSION['success'] = 'Transaction cancelled.';
            header("Location: transaction-detail.php?id=$transaction_id");
            exit();
        }
    }
}

// Handle buyer/seller actions
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Buyer confirms receipt
    if(isset($_POST['confirm_receipt']) && $transaction['buyer_id'] == $user_id) {
        $update = "UPDATE transactions SET status = 'delivered' WHERE id = $transaction_id";
        if(mysqli_query($conn, $update)) {
            $new_status = 'delivered';
            
            // Send notifications
            require_once 'includes/notifications.php';
            
            // Get user emails for notification
            $buyer_email = $transaction['buyer_email'];
            $seller_email = $transaction['seller_email'];
            $midman_email = $transaction['midman_email'];
            
            // Notify all parties
            notifyStatusChange($transaction_id, $buyer_email, $new_status, $role);
            notifyStatusChange($transaction_id, $seller_email, $new_status, $role);
            if($transaction['midman_id']) {
                notifyStatusChange($transaction_id, $midman_email, $new_status, $role);
            }
            
            $_SESSION['success'] = 'Receipt confirmed. Waiting for midman to release payment.';
            header("Location: transaction-detail.php?id=$transaction_id");
            exit();
        }
    }
    
    // Seller marks as delivered
    if(isset($_POST['mark_delivered']) && $transaction['seller_id'] == $user_id) {
        $update = "UPDATE transactions SET status = 'shipped' WHERE id = $transaction_id";
        if(mysqli_query($conn, $update)) {
            $new_status = 'shipped';
            
            // Send notifications
            require_once 'includes/notifications.php';
            
            // Get user emails for notification
            $buyer_email = $transaction['buyer_email'];
            $seller_email = $transaction['seller_email'];
            $midman_email = $transaction['midman_email'];
            
            // Notify all parties
            notifyStatusChange($transaction_id, $buyer_email, $new_status, $role);
            notifyStatusChange($transaction_id, $seller_email, $new_status, $role);
            if($transaction['midman_id']) {
                notifyStatusChange($transaction_id, $midman_email, $new_status, $role);
            }
            
            $_SESSION['success'] = 'Item marked as delivered. Waiting for buyer confirmation.';
            header("Location: transaction-detail.php?id=$transaction_id");
            exit();
        }
    }
}

// Check for dispute
$dispute_query = mysqli_query($conn, "SELECT * FROM disputes WHERE transaction_id = $transaction_id");
$has_dispute = mysqli_num_rows($dispute_query) > 0;
$dispute = $has_dispute ? mysqli_fetch_assoc($dispute_query) : null;

// Check if user has already rated the midman
$has_rated = false;
if($transaction['status'] == 'completed' && $transaction['midman_id']) {
    $rating_check = mysqli_query($conn, "SELECT * FROM midman_ratings 
                                         WHERE transaction_id = $transaction_id 
                                         AND rater_id = $user_id");
    $has_rated = mysqli_num_rows($rating_check) > 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Details - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .rating-section {
            margin-top: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            text-align: center;
        }
        .rating-section h3 {
            margin-bottom: 15px;
            font-size: 24px;
        }
        .rating-section .btn {
            background: white;
            color: #764ba2;
            font-weight: bold;
            padding: 12px 30px;
            font-size: 18px;
            border: none;
        }
        .rating-section .btn:hover {
            background: #f0f0f0;
            transform: scale(1.05);
        }
        .rating-section .already-rated {
            background: rgba(255,255,255,0.2);
            padding: 15px;
            border-radius: 8px;
            display: inline-block;
        }
        .stars {
            color: #ffd700;
            font-size: 24px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <?php if($role == 'midman'): ?>
                <a href="midman-dashboard.php">🤝 Midman Panel</a>
            <?php endif; ?>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>📋 Transaction Details</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">❌ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <!-- Transaction Status -->
        <div class="card">
            <h2>Transaction Status: 
                <?php
                $status_text = '';
                switch($transaction['status']) {
                    case 'pending':
                        $status_text = '⏳ Pending - Waiting for Midman';
                        break;
                    case 'in_progress':
                        $status_text = '🔄 In Progress - Payment Held';
                        break;
                    case 'shipped':
                        $status_text = '📦 Shipped - Awaiting Confirmation';
                        break;
                    case 'delivered':
                        $status_text = '✅ Delivered - Awaiting Payment Release';
                        break;
                    case 'completed':
                        $status_text = '🎉 Completed';
                        break;
                    case 'disputed':
                        $status_text = '⚠️ Disputed';
                        break;
                    case 'cancelled':
                        $status_text = '❌ Cancelled';
                        break;
                    default:
                        $status_text = $transaction['status'];
                }
                echo $status_text;
                ?>
            </h2>
            <p>Transaction ID: #<?php echo $transaction['id']; ?></p>
            <p>Created: <?php echo date('F j, Y g:i A', strtotime($transaction['created_at'])); ?></p>
        </div>
        
        <div class="row">
            <!-- Product Details -->
            <div class="card">
                <h3>📦 Product Details</h3>
                <?php if($transaction['image_path']): ?>
                    <img src="<?php echo $transaction['image_path']; ?>" alt="" style="max-width: 200px; border-radius: 5px;">
                <?php endif; ?>
                <h4><?php echo htmlspecialchars($transaction['product_title']); ?></h4>
                <p><?php echo nl2br(htmlspecialchars($transaction['product_description'])); ?></p>
                <p><strong>Category:</strong> <?php echo $transaction['category']; ?></p>
            </div>
            
            <!-- Buyer Information -->
            <div class="card">
                <h3>👤 Buyer</h3>
                <p><strong>Name:</strong> <?php echo $transaction['buyer_name']; ?></p>
                <p><strong>Email:</strong> <?php echo $transaction['buyer_email']; ?></p>
                <p><strong>Phone:</strong> <?php echo $transaction['buyer_phone']; ?></p>
            </div>
            
            <!-- Seller Information -->
            <div class="card">
                <h3>👤 Seller</h3>
                <p><strong>Name:</strong> <?php echo $transaction['seller_name']; ?></p>
                <p><strong>Email:</strong> <?php echo $transaction['seller_email']; ?></p>
                <p><strong>Phone:</strong> <?php echo $transaction['seller_phone']; ?></p>
            </div>
            
            <!-- Midman Information -->
            <?php if($transaction['midman_name']): ?>
                <div class="card">
                    <h3>🤝 Midman</h3>
                    <p><strong>Name:</strong> <?php echo $transaction['midman_name']; ?></p>
                    <p><strong>Email:</strong> <?php echo $transaction['midman_email']; ?></p>
                    
                    <!-- Show Midman Rating if available -->
                    <?php
                    $midman_rating = mysqli_query($conn, "SELECT midman_rating, total_midman_ratings 
                                                          FROM users WHERE id = {$transaction['midman_id']}");
                    $midman_rating_data = mysqli_fetch_assoc($midman_rating);
                    if($midman_rating_data && $midman_rating_data['total_midman_ratings'] > 0):
                    ?>
                        <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #eee;">
                            <p><strong>Midman Rating:</strong> 
                                <?php 
                                $rating = $midman_rating_data['midman_rating'];
                                for($i = 1; $i <= 5; $i++): 
                                    if($i <= round($rating)): 
                                ?>⭐<?php else: ?>☆<?php endif; ?>
                                <?php endfor; ?>
                                (<?php echo number_format($rating, 1); ?>/5 from <?php echo $midman_rating_data['total_midman_ratings']; ?> reviews)
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Payment Details -->
        <div class="card">
            <h3>💰 Payment Details</h3>
            <table style="width: 50%;">
                <tr>
                    <td>Product Price:</td>
                    <td>$<?php echo number_format($transaction['amount'], 2); ?></td>
                </tr>
                <tr>
                    <td>Service Fee (5%):</td>
                    <td>$<?php echo number_format($transaction['service_fee'], 2); ?></td>
                </tr>
                <tr style="font-weight: bold;">
                    <td>Total:</td>
                    <td>$<?php echo number_format($transaction['amount'] + $transaction['service_fee'], 2); ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Actions based on role and status -->
        <?php if($transaction['status'] != 'completed' && $transaction['status'] != 'cancelled'): ?>
            <div class="card">
                <h3>⚡ Actions</h3>
                
                <!-- Group Chat Button -->
                <?php if($transaction['midman_id']): ?>
                    <div style="margin-bottom: 15px;">
                        <a href="transaction-chat.php?id=<?php echo $transaction['id']; ?>" class="btn btn-success" style="background-color: #25D366;">
                            💬 Open Group Chat
                        </a>
                    </div>
                <?php endif; ?>
                
                <!-- Midman Actions -->
                <?php if($role == 'midman' && $transaction['midman_id'] == $user_id): ?>
                    
                    <?php if($transaction['status'] == 'pending'): ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="hold_payment" class="btn btn-success" onclick="return confirm('Hold payment for this transaction?')">
                                💰 Hold Payment
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if($transaction['status'] == 'delivered'): ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="release_payment" class="btn btn-success" onclick="return confirm('Release payment to seller?')">
                                💵 Release Payment to Seller
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if($transaction['status'] == 'pending' || $transaction['status'] == 'in_progress'): ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="cancel_transaction" class="btn btn-danger" onclick="return confirm('Cancel this transaction?')">
                                ❌ Cancel Transaction
                            </button>
                        </form>
                    <?php endif; ?>
                    
                <?php endif; ?>
                
                <!-- Seller Actions -->
                <?php if($role == 'seller' && $transaction['seller_id'] == $user_id): ?>
                    
                    <?php if($transaction['status'] == 'in_progress'): ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="mark_delivered" class="btn" onclick="return confirm('Mark item as delivered?')">
                                📦 Mark as Delivered
                            </button>
                        </form>
                    <?php endif; ?>
                    
                <?php endif; ?>
                
                <!-- Buyer Actions -->
                <?php if($role == 'buyer' && $transaction['buyer_id'] == $user_id): ?>
                    
                    <?php if($transaction['status'] == 'shipped'): ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="confirm_receipt" class="btn btn-success" onclick="return confirm('Confirm receipt of item?')">
                                ✅ Confirm Receipt
                            </button>
                        </form>
                    <?php endif; ?>
                    
                <?php endif; ?>
                
                <!-- Dispute Button (for buyer/seller) -->
                <?php if(($role == 'buyer' && $transaction['buyer_id'] == $user_id) || 
                         ($role == 'seller' && $transaction['seller_id'] == $user_id)): ?>
                    
                    <?php if(!$has_dispute): ?>
                        <a href="raise-dispute.php?transaction_id=<?php echo $transaction['id']; ?>" class="btn btn-danger">
                            ⚠️ Raise Dispute
                        </a>
                    <?php endif; ?>
                    
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- ⭐ RATING SECTION - Shown after transaction is completed -->
        <?php if($transaction['status'] == 'completed' && $transaction['midman_id']): ?>
            <div class="rating-section">
                <h3>⭐ Rate Your Midman</h3>
                <p>How was your experience with <?php echo $transaction['midman_name']; ?>?</p>
                
                <?php if($role == 'buyer' || $role == 'seller'): ?>
                    <?php if(!$has_rated): ?>
                        <div class="stars">⭐⭐⭐⭐⭐</div>
                        <p>Your feedback helps the community and rewards good midmen!</p>
                        <a href="rate-midman.php?id=<?php echo $transaction['id']; ?>" class="btn">
                            ⭐ Rate Midman Now
                        </a>
                    <?php else: ?>
                        <div class="already-rated">
                            <p>✅ You have already rated this midman</p>
                            <p>Thank you for your feedback!</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if($role == 'midman'): ?>
                    <div class="already-rated">
                        <p>🤝 Your performance in this transaction will be rated by the buyer and seller</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Dispute Information -->
        <?php if($has_dispute): ?>
            <div class="card" style="border: 2px solid #e74c3c;">
                <h3 style="color: #e74c3c;">⚠️ Dispute Details</h3>
                <p><strong>Raised by:</strong> <?php echo $dispute['raised_by'] == $transaction['buyer_id'] ? 'Buyer' : 'Seller'; ?></p>
                <p><strong>Reason:</strong> <?php echo htmlspecialchars($dispute['reason']); ?></p>
                <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($dispute['description'])); ?></p>
                <p><strong>Status:</strong> <?php echo ucfirst($dispute['status']); ?></p>
                
                <?php if($role == 'admin'): ?>
                    <a href="admin/dispute.php?id=<?php echo $dispute['id']; ?>" class="btn">Manage Dispute</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <a href="<?php 
                if($role == 'midman') echo 'midman-dashboard.php';
                else echo 'my-transactions.php';
            ?>" class="btn">← Back to Transactions</a>
        </div>
    </div>
</body>
</html>