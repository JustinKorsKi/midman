<?php
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Build query based on role
if($role == 'buyer') {
    $query = "SELECT t.*, p.title as product_title, p.image_path, u.username as seller_name 
              FROM transactions t 
              JOIN products p ON t.product_id = p.id 
              JOIN users u ON t.seller_id = u.id 
              WHERE t.buyer_id = $user_id 
              ORDER BY t.created_at DESC";
} elseif($role == 'seller') {
    $query = "SELECT t.*, p.title as product_title, p.image_path, u.username as buyer_name 
              FROM transactions t 
              JOIN products p ON t.product_id = p.id 
              JOIN users u ON t.buyer_id = u.id 
              WHERE t.seller_id = $user_id 
              ORDER BY t.created_at DESC";
} elseif($role == 'midman') {
    $query = "SELECT t.*, p.title as product_title, p.image_path, 
              b.username as buyer_name, s.username as seller_name 
              FROM transactions t 
              JOIN products p ON t.product_id = p.id 
              JOIN users b ON t.buyer_id = b.id 
              JOIN users s ON t.seller_id = s.id 
              WHERE t.midman_id = $user_id 
              ORDER BY t.created_at DESC";
}

$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Transactions - Trusted Midman</title>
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
        <h1>📋 My Transactions</h1>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">❌ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if(mysqli_num_rows($result) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Details</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($trans = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td>
                                <?php if($trans['image_path']): ?>
                                    <img src="<?php echo $trans['image_path']; ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                                <?php else: ?>
                                    📷
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($trans['product_title']); ?></strong><br>
                                <?php if($role == 'buyer'): ?>
                                    Seller: <?php echo $trans['seller_name']; ?>
                                <?php elseif($role == 'seller'): ?>
                                    Buyer: <?php echo $trans['buyer_name']; ?>
                                <?php elseif($role == 'midman'): ?>
                                    Buyer: <?php echo $trans['buyer_name']; ?><br>
                                    Seller: <?php echo $trans['seller_name']; ?>
                                <?php endif; ?>
                            </td>
                            <td>$<?php echo number_format($trans['amount'], 2); ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                switch($trans['status']) {
                                    case 'pending':
                                        $status_class = 'badge-pending';
                                        break;
                                    case 'completed':
                                        $status_class = 'badge-completed';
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
        <?php else: ?>
            <div class="card">
                <p style="text-align: center; padding: 20px;">
                    No transactions found.
                    <?php if($role == 'buyer'): ?>
                        <br><a href="products.php">Browse products to start shopping!</a>
                    <?php elseif($role == 'seller'): ?>
                        <br><a href="add-product.php">Add products to start selling!</a>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>