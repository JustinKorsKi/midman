<?php
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Create upload directory if not exists
$upload_dir = 'uploads/verification/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle ID upload
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['id_file'])) {
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    $filename = $_FILES['id_file']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if(in_array($ext, $allowed)) {
        $new_filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
        $target_file = $upload_dir . $new_filename;
        
        if(move_uploaded_file($_FILES['id_file']['tmp_name'], $target_file)) {
            // Save verification request
            mysqli_query($conn, "INSERT INTO verification_requests (user_id, id_file, status) 
                                VALUES ($user_id, '$target_file', 'pending')");
            $success = 'Verification documents uploaded successfully! Pending review.';
        } else {
            $error = 'Failed to upload file';
        }
    } else {
        $error = 'Only JPG, PNG, and PDF files are allowed';
    }
}

// Check existing verification status
$check = mysqli_query($conn, "SELECT * FROM verification_requests WHERE user_id = $user_id ORDER BY created_at DESC");
$has_request = mysqli_num_rows($check) > 0;
$request = $has_request ? mysqli_fetch_assoc($check) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Identity - Trusted Midman</title>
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
        <h1>🆔 Verify Your Identity</h1>
        
        <?php if($success): ?>
            <div class="alert alert-success">✅ <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="card">
                <h3>Why Verify?</h3>
                <ul>
                    <li>✅ Higher transaction limits</li>
                    <li>✅ More trust from buyers/sellers</li>
                    <li>✅ Priority midman assignments</li>
                    <li>✅ Reduced service fees</li>
                </ul>
            </div>
            
            <div class="card">
                <?php if($has_request): ?>
                    <h3>Verification Status</h3>
                    <p><strong>Status:</strong> 
                        <?php if($request['status'] == 'pending'): ?>
                            <span style="color: orange;">⏳ Pending Review</span>
                        <?php elseif($request['status'] == 'approved'): ?>
                            <span style="color: green;">✅ Verified</span>
                        <?php else: ?>
                            <span style="color: red;">❌ Rejected</span>
                        <?php endif; ?>
                    </p>
                    <p>Submitted: <?php echo date('F j, Y', strtotime($request['created_at'])); ?></p>
                <?php else: ?>
                    <h3>Upload ID Document</h3>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Select ID Type:</label>
                            <select name="id_type" required>
                                <option value="">Choose...</option>
                                <option value="passport">Passport</option>
                                <option value="driver_license">Driver's License</option>
                                <option value="national_id">National ID</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Upload File:</label>
                            <input type="file" name="id_file" accept=".jpg,.jpeg,.png,.pdf" required>
                            <small>Accepted: JPG, PNG, PDF (Max 5MB)</small>
                        </div>
                        
                        <button type="submit" class="btn">Upload for Verification</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>