<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Check if user already applied or is already a midman
$check_query = mysqli_query($conn, "SELECT role FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($check_query);

if($user['role'] == 'midman') {
    header('Location: midman-dashboard.php');
    exit();
}

// Check for existing application
$app_check = mysqli_query($conn, "SELECT * FROM midman_applications WHERE user_id = $user_id ORDER BY created_at DESC");
$existing_app = mysqli_fetch_assoc($app_check);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $experience = mysqli_real_escape_string($conn, $_POST['experience']);
    
    if(empty($reason) || empty($experience)) {
        $error = 'Please fill in all fields';
    } else {
        // Insert application
        $query = "INSERT INTO midman_applications (user_id, reason, experience, status) 
                  VALUES ($user_id, '$reason', '$experience', 'pending')";
        
        if(mysqli_query($conn, $query)) {
            $success = 'Application submitted successfully! An admin will review your application.';
        } else {
            $error = 'Failed to submit application. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply as Midman - Trusted Midman</title>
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
            <h1>🤝 Apply to Become a Midman</h1>
            
            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if(isset($existing_app) && $existing_app): ?>
                <div class="alert alert-info">
                    <h3>Application Status: <?php echo ucfirst($existing_app['status']); ?></h3>
                    <p>You already submitted an application on <?php echo date('F j, Y', strtotime($existing_app['created_at'])); ?></p>
                    <?php if($existing_app['status'] == 'pending'): ?>
                        <p>Your application is currently pending review. We'll notify you once it's processed.</p>
                    <?php elseif($existing_app['status'] == 'approved'): ?>
                        <p>Congratulations! Your application was approved. You're now a Midman!</p>
                        <a href="midman-dashboard.php" class="btn">Go to Midman Dashboard</a>
                    <?php elseif($existing_app['status'] == 'rejected'): ?>
                        <p>Your application was rejected. You can apply again with more information.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if(!isset($existing_app) || $existing_app['status'] == 'rejected'): ?>
                <div class="card">
                    <h3>Why Become a Midman?</h3>
                    <ul>
                        <li>💰 Earn money by facilitating transactions</li>
                        <li>⭐ Build reputation in the community</li>
                        <li>🤝 Help buyers and sellers trade safely</li>
                        <li>📈 Opportunity for growth</li>
                    </ul>
                    
                    <h3>Requirements</h3>
                    <ul>
                        <li>✅ Verified account</li>
                        <li>✅ Good standing in the community</li>
                        <li>✅ Reliable and trustworthy</li>
                        <li>✅ Basic understanding of online transactions</li>
                    </ul>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Why do you want to become a Midman?</label>
                        <textarea name="reason" rows="4" required placeholder="Tell us why you're interested..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>What experience do you have?</label>
                        <textarea name="experience" rows="4" required placeholder="Describe any relevant experience..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" required> I confirm that the information provided is true and I agree to the Midman terms and conditions.
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Submit Application</button>
                    <a href="dashboard.php" class="btn">Cancel</a>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>