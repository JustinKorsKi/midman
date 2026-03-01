<?php
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Check if transaction is completed
$query = "SELECT t.*, p.title as product_title, 
          b.id as buyer_id, s.id as seller_id
          FROM transactions t
          JOIN products p ON t.product_id = p.id
          JOIN users b ON t.buyer_id = b.id
          JOIN users s ON t.seller_id = s.id
          WHERE t.id = $transaction_id AND t.status = 'completed'";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    header('Location: my-transactions.php');
    exit();
}

$transaction = mysqli_fetch_assoc($result);

// Determine who to rate
$can_rate_buyer = ($transaction['seller_id'] == $_SESSION['user_id']);
$can_rate_seller = ($transaction['buyer_id'] == $_SESSION['user_id']);

if(!$can_rate_buyer && !$can_rate_seller) {
    header('Location: my-transactions.php');
    exit();
}

// Handle rating submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = intval($_POST['rating']);
    $review = mysqli_real_escape_string($conn, $_POST['review']);
    $rated_user_id = intval($_POST['rated_user_id']);
    
    // Check if already rated
    $check = mysqli_query($conn, "SELECT * FROM ratings 
                                  WHERE transaction_id = $transaction_id 
                                  AND rater_id = {$_SESSION['user_id']}");
    
    if(mysqli_num_rows($check) == 0 && $rating >= 1 && $rating <= 5) {
        // Insert rating
        mysqli_query($conn, "INSERT INTO ratings (transaction_id, rater_id, rated_user_id, rating, review) 
                            VALUES ($transaction_id, {$_SESSION['user_id']}, $rated_user_id, $rating, '$review')");
        
        // Update user's average rating
        $avg = mysqli_query($conn, "SELECT AVG(rating) as avg FROM ratings WHERE rated_user_id = $rated_user_id");
        $avg_rating = mysqli_fetch_assoc($avg)['avg'];
        mysqli_query($conn, "UPDATE users SET rating = $avg_rating WHERE id = $rated_user_id");
        
        $_SESSION['success'] = 'Rating submitted successfully!';
        header("Location: transaction-detail.php?id=$transaction_id");
        exit();
    }
}

// Get existing ratings
$ratings = mysqli_query($conn, "SELECT r.*, u.username as rater_name 
                               FROM ratings r
                               JOIN users u ON r.rater_id = u.id
                               WHERE r.transaction_id = $transaction_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Transaction - Trusted Midman</title>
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
            padding: 0;
            cursor: pointer;
            -webkit-transition: all 0.3s ease-in-out;
            transition: all 0.3s ease-in-out;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input[type=radio]:checked ~ label {
            color: #f2b600;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="my-transactions.php">📋 Transactions</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>⭐ Rate Transaction</h1>
        <p>Transaction: <?php echo $transaction['product_title']; ?></p>
        
        <?php if(mysqli_num_rows($ratings) == 0): ?>
            <?php if($can_rate_seller): ?>
                <div class="card">
                    <h3>Rate the Seller</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="rated_user_id" value="<?php echo $transaction['seller_id']; ?>">
                        
                        <div class="form-group">
                            <label>Your Rating:</label>
                            <div class="star-rating">
                                <input type="radio" name="rating" id="star5" value="5"><label for="star5">★</label>
                                <input type="radio" name="rating" id="star4" value="4"><label for="star4">★</label>
                                <input type="radio" name="rating" id="star3" value="3"><label for="star3">★</label>
                                <input type="radio" name="rating" id="star2" value="2"><label for="star2">★</label>
                                <input type="radio" name="rating" id="star1" value="1"><label for="star1">★</label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Review (optional):</label>
                            <textarea name="review" rows="4" placeholder="Share your experience..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn">Submit Rating</button>
                    </form>
                </div>
            <?php endif; ?>
            
            <?php if($can_rate_buyer): ?>
                <div class="card">
                    <h3>Rate the Buyer</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="rated_user_id" value="<?php echo $transaction['buyer_id']; ?>">
                        
                        <div class="form-group">
                            <label>Your Rating:</label>
                            <div class="star-rating">
                                <input type="radio" name="rating" id="star5b" value="5"><label for="star5b">★</label>
                                <input type="radio" name="rating" id="star4b" value="4"><label for="star4b">★</label>
                                <input type="radio" name="rating" id="star3b" value="3"><label for="star3b">★</label>
                                <input type="radio" name="rating" id="star2b" value="2"><label for="star2b">★</label>
                                <input type="radio" name="rating" id="star1b" value="1"><label for="star1b">★</label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Review (optional):</label>
                            <textarea name="review" rows="4" placeholder="Share your experience..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn">Submit Rating</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="card">
                <h3>Ratings Submitted</h3>
                <?php while($rating = mysqli_fetch_assoc($ratings)): ?>
                    <div style="border-bottom: 1px solid #ddd; padding: 10px 0;">
                        <p><strong><?php echo $rating['rater_name']; ?></strong> rated: 
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <?php if($i <= $rating['rating']): ?>⭐<?php else: ?>☆<?php endif; ?>
                            <?php endfor; ?>
                        </p>
                        <?php if($rating['review']): ?>
                            <p>"<?php echo htmlspecialchars($rating['review']); ?>"</p>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>