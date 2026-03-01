<?php
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get transaction details - only completed transactions
$query = "SELECT t.*, p.title as product_title, 
          u.username as midman_name, u.id as midman_id
          FROM transactions t
          JOIN products p ON t.product_id = p.id
          JOIN users u ON t.midman_id = u.id
          WHERE t.id = $transaction_id 
          AND t.status = 'completed'
          AND (t.buyer_id = $user_id OR t.seller_id = $user_id)";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = 'Transaction not found or not eligible for rating';
    header('Location: my-transactions.php');
    exit();
}

$transaction = mysqli_fetch_assoc($result);

// Check if already rated
$check_rating = mysqli_query($conn, "SELECT * FROM midman_ratings 
                                     WHERE transaction_id = $transaction_id 
                                     AND rater_id = $user_id");

$already_rated = mysqli_num_rows($check_rating) > 0;

// Handle rating submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && !$already_rated) {
    $rating = intval($_POST['rating']);
    $review = mysqli_real_escape_string($conn, $_POST['review']);
    
    if($rating >= 1 && $rating <= 5) {
        // Insert rating
        $insert = "INSERT INTO midman_ratings (transaction_id, midman_id, rater_id, rating, review) 
                   VALUES ($transaction_id, {$transaction['midman_id']}, $user_id, $rating, '$review')";
        
        if(mysqli_query($conn, $insert)) {
            // Update midman's average rating
            $avg_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total 
                         FROM midman_ratings 
                         WHERE midman_id = {$transaction['midman_id']}";
            $avg_result = mysqli_query($conn, $avg_query);
            $avg_data = mysqli_fetch_assoc($avg_result);
            
            // Update users table
            $update = "UPDATE users SET 
                      midman_rating = {$avg_data['avg_rating']},
                      total_midman_ratings = {$avg_data['total']}
                      WHERE id = {$transaction['midman_id']}";
            mysqli_query($conn, $update);
            
            $_SESSION['success'] = 'Thank you for rating the midman!';
            header("Location: transaction-detail.php?id=$transaction_id");
            exit();
        }
    }
}

// Get existing ratings for this transaction
$ratings = mysqli_query($conn, "SELECT mr.*, u.username as rater_name, u.role 
                               FROM midman_ratings mr
                               JOIN users u ON mr.rater_id = u.id
                               WHERE mr.transaction_id = $transaction_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Midman - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .star-rating {
            direction: rtl;
            display: inline-block;
            padding: 20px;
        }
        .star-rating input[type=radio] {
            display: none;
        }
        .star-rating label {
            color: #bbb;
            font-size: 30px;
            padding: 0 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input[type=radio]:checked ~ label {
            color: #f2b600;
        }
        .rating-display {
            unicode-bidi: bidi-override;
            color: #f2b600;
            font-size: 20px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Gaming Items</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="my-transactions.php">📋 Transactions</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <h1>⭐ Rate Your Midman</h1>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <div class="card" style="background: #f8f9fa;">
                <h3>Transaction Details</h3>
                <p><strong>Item:</strong> <?php echo htmlspecialchars($transaction['product_title']); ?></p>
                <p><strong>Midman:</strong> <?php echo $transaction['midman_name']; ?></p>
                <p><strong>Amount:</strong> $<?php echo number_format($transaction['amount'], 2); ?></p>
            </div>
            
            <?php if($already_rated): ?>
                <div class="alert alert-info">
                    <h3>You've already rated this midman</h3>
                    <?php 
                    $user_rating = mysqli_fetch_assoc($check_rating);
                    ?>
                    <p>Your rating: 
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <?php if($i <= $user_rating['rating']): ?>⭐<?php else: ?>☆<?php endif; ?>
                        <?php endfor; ?>
                    </p>
                    <?php if($user_rating['review']): ?>
                        <p>Your review: "<?php echo htmlspecialchars($user_rating['review']); ?>"</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Rate the Midman:</label>
                        <div class="star-rating">
                            <input type="radio" name="rating" id="star5" value="5" required><label for="star5">★</label>
                            <input type="radio" name="rating" id="star4" value="4"><label for="star4">★</label>
                            <input type="radio" name="rating" id="star3" value="3"><label for="star3">★</label>
                            <input type="radio" name="rating" id="star2" value="2"><label for="star2">★</label>
                            <input type="radio" name="rating" id="star1" value="1"><label for="star1">★</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Review (optional):</label>
                        <textarea name="review" rows="4" placeholder="Share your experience with this midman..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Submit Rating</button>
                    <a href="transaction-detail.php?id=<?php echo $transaction_id; ?>" class="btn">Cancel</a>
                </form>
            <?php endif; ?>
            
            <!-- Show all ratings for this transaction -->
            <?php if(mysqli_num_rows($ratings) > 0): ?>
                <div class="card">
                    <h3>All Ratings for This Transaction</h3>
                    <?php while($rating = mysqli_fetch_assoc($ratings)): ?>
                        <div style="border-bottom: 1px solid #ddd; padding: 10px 0;">
                            <p>
                                <strong><?php echo $rating['rater_name']; ?> (<?php echo ucfirst($rating['role']); ?>):</strong>
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $rating['rating']): ?>⭐<?php else: ?>☆<?php endif; ?>
                                <?php endfor; ?>
                            </p>
                            <?php if($rating['review']): ?>
                                <p>"<?php echo htmlspecialchars($rating['review']); ?>"</p>
                            <?php endif; ?>
                            <small><?php echo date('M d, Y', strtotime($rating['created_at'])); ?></small>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>