<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$transaction_id = isset($_GET['transaction_id']) ? intval($_GET['transaction_id']) : 0;

if(!$transaction_id) {
    header('Location: my-transactions.php');
    exit();
}

// Get transaction details
$query = "SELECT t.*, p.title as product_title 
          FROM transactions t
          JOIN products p ON t.product_id = p.id
          WHERE t.id = $transaction_id";
$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    header('Location: my-transactions.php');
    exit();
}

$transaction = mysqli_fetch_assoc($result);

// Check if user is buyer or seller of this transaction
if($transaction['buyer_id'] != $user_id && $transaction['seller_id'] != $user_id) {
    header('Location: my-transactions.php');
    exit();
}

// Check if dispute already exists
$check = mysqli_query($conn, "SELECT * FROM disputes WHERE transaction_id = $transaction_id");
if(mysqli_num_rows($check) > 0) {
    $_SESSION['error'] = 'A dispute has already been raised for this transaction.';
    header("Location: transaction-detail.php?id=$transaction_id");
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    
    if(empty($reason) || empty($description)) {
        $error = 'Please fill in all fields';
    } else {
        $query = "INSERT INTO disputes (transaction_id, raised_by, reason, description, status) 
                  VALUES ($transaction_id, $user_id, '$reason', '$description', 'open')";
        
        if(mysqli_query($conn, $query)) {
            // Update transaction status
            mysqli_query($conn, "UPDATE transactions SET status = 'disputed' WHERE id = $transaction_id");
            
            $_SESSION['success'] = 'Dispute raised successfully. An admin will review your case.';
            header("Location: transaction-detail.php?id=$transaction_id");
            exit();
        } else {
            $error = 'Failed to raise dispute. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raise Dispute - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <h2>⚠️ Raise a Dispute</h2>
            
            <p>Transaction: <strong><?php echo htmlspecialchars($transaction['product_title']); ?></strong></p>
            
            <?php if($error): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Reason for Dispute:</label>
                    <select name="reason" required>
                        <option value="">Select a reason</option>
                        <option value="item_not_received">Item not received</option>
                        <option value="item_not_as_described">Item not as described</option>
                        <option value="payment_issue">Payment issue</option>
                        <option value="seller_unresponsive">Seller unresponsive</option>
                        <option value="buyer_unresponsive">Buyer unresponsive</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="description" rows="6" required placeholder="Please provide details about the issue..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Evidence (optional):</label>
                    <input type="file" name="evidence" accept="image/*,.pdf">
                    <small>You can upload screenshots or documents as evidence</small>
                </div>
                
                <button type="submit" class="btn btn-danger">⚠️ Submit Dispute</button>
                <a href="transaction-detail.php?id=<?php echo $transaction_id; ?>" class="btn">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>