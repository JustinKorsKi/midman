<?php
require_once 'includes/config.php';

// If already logged in, redirect to dashboard
if(isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password']; // No hashing for now (as per requirements)
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Check if user exists
    $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' OR username='$username'");
    
    if(mysqli_num_rows($check) > 0) {
        $error = 'Username or email already exists';
    } else {
        $query = "INSERT INTO users (username, email, password, full_name, phone, role) 
                  VALUES ('$username', '$email', '$password', '$full_name', '$phone', '$role')";
        
        if(mysqli_query($conn, $query)) {
            $success = 'Registration successful! You can now login.';
        } else {
            $error = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <a href="index.php">🏠 Home</a>
            <a href="products.php">📦 Products</a>
            <a href="login.php">🔑 Login</a>
            <a href="register.php">📝 Register</a>
        </div>
    </div>

    <div class="container">
        <div class="card" style="max-width: 500px; margin: 0 auto;">
            <h2>📝 Register New Account</h2>
            
            <?php if($error): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Username:</label>
                    <input type="text" name="username" required placeholder="Choose a username">
                </div>
                
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" required placeholder="your@email.com">
                </div>
                
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" required placeholder="********">
                </div>
                
                <div class="form-group">
                    <label>Full Name:</label>
                    <input type="text" name="full_name" required placeholder="John Doe">
                </div>
                
                <div class="form-group">
                    <label>Phone:</label>
                    <input type="text" name="phone" required placeholder="+1234567890">
                </div>
                
                <div class="form-group">
                    <label>I want to register as:</label>
                    <select name="role" required>
                        <option value="buyer">🛒 Buyer (I want to buy products)</option>
                        <option value="seller">💰 Seller (I want to sell products)</option>
                    </select>
                </div>
                
                <button type="submit" class="btn">📝 Register</button>
                <p style="margin-top: 1rem;">
                    Already have an account? <a href="login.php">Login here</a>
                </p>
            </form>
        </div>
    </div>
</body>
</html>