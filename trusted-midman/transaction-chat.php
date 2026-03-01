<?php
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get transaction details and check if user is part of it
$query = "SELECT t.*, p.title, b.username as buyer_name, s.username as seller_name, 
          m.username as midman_name, gc.id as chat_id
          FROM transactions t
          JOIN products p ON t.product_id = p.id
          JOIN users b ON t.buyer_id = b.id
          JOIN users s ON t.seller_id = s.id
          LEFT JOIN users m ON t.midman_id = m.id
          LEFT JOIN group_chats gc ON gc.transaction_id = t.id
          WHERE t.id = $transaction_id 
          AND (t.buyer_id = $user_id OR t.seller_id = $user_id OR t.midman_id = $user_id)";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    header('Location: my-transactions.php');
    exit();
}

$transaction = mysqli_fetch_assoc($result);

// Create group chat if it doesn't exist
if(!$transaction['chat_id'] && $transaction['midman_id']) {
    mysqli_query($conn, "INSERT INTO group_chats (transaction_id) VALUES ($transaction_id)");
    $chat_id = mysqli_insert_id($conn);
    
    // Add all participants
    $participants = [$transaction['buyer_id'], $transaction['seller_id'], $transaction['midman_id']];
    foreach($participants as $pid) {
        mysqli_query($conn, "INSERT INTO group_chat_participants (group_chat_id, user_id) VALUES ($chat_id, $pid)");
    }
    
    // Refresh to get chat_id
    $result = mysqli_query($conn, $query);
    $transaction = mysqli_fetch_assoc($result);
}

// Handle new message
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $chat_id = $transaction['chat_id'];
    
    if(!empty($message)) {
        mysqli_query($conn, "INSERT INTO chat_messages (group_chat_id, user_id, message) 
                            VALUES ($chat_id, $user_id, '$message')");
    }
    
    header("Location: transaction-chat.php?id=$transaction_id");
    exit();
}

// Get chat messages
$messages = mysqli_query($conn, "SELECT cm.*, u.username, u.role 
                                FROM chat_messages cm
                                JOIN users u ON cm.user_id = u.id
                                WHERE cm.group_chat_id = {$transaction['chat_id']}
                                ORDER BY cm.created_at ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Chat - Trusted Midman</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .chat-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chat-header {
            background: #2c3e50;
            color: white;
            padding: 15px;
            border-radius: 10px 10px 0 0;
        }
        
        .chat-messages {
            height: 400px;
            overflow-y: auto;
            padding: 20px;
            background: #f9f9f9;
        }
        
        .message {
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 10px;
            max-width: 70%;
        }
        
        .message.sent {
            background: #3498db;
            color: white;
            margin-left: auto;
        }
        
        .message.received {
            background: white;
            border: 1px solid #ddd;
            margin-right: auto;
        }
        
        .message-info {
            font-size: 0.8em;
            margin-bottom: 5px;
            color: #666;
        }
        
        .message.sent .message-info {
            color: rgba(255,255,255,0.8);
        }
        
        .chat-input {
            padding: 20px;
            border-top: 1px solid #ddd;
        }
        
        .chat-input textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            resize: none;
        }
        
        .participant-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8em;
            margin-left: 5px;
        }
        
        .badge-buyer { background: #27ae60; color: white; }
        .badge-seller { background: #f39c12; color: white; }
        .badge-midman { background: #9b59b6; color: white; }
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
        <div class="chat-container">
            <div class="chat-header">
                <h3>💬 Transaction Chat: <?php echo htmlspecialchars($transaction['title']); ?></h3>
                <p>
                    Participants: 
                    <span class="participant-badge badge-buyer">Buyer: <?php echo $transaction['buyer_name']; ?></span>
                    <span class="participant-badge badge-seller">Seller: <?php echo $transaction['seller_name']; ?></span>
                    <?php if($transaction['midman_name']): ?>
                        <span class="participant-badge badge-midman">Midman: <?php echo $transaction['midman_name']; ?></span>
                    <?php endif; ?>
                </p>
            </div>
            
            <div class="chat-messages" id="chatMessages">
                <?php if(mysqli_num_rows($messages) > 0): ?>
                    <?php while($msg = mysqli_fetch_assoc($messages)): ?>
                        <div class="message <?php echo $msg['user_id'] == $user_id ? 'sent' : 'received'; ?>">
                            <div class="message-info">
                                <?php echo $msg['username']; ?> 
                                (<?php echo ucfirst($msg['role']); ?>) - 
                                <?php echo date('h:i A', strtotime($msg['created_at'])); ?>
                            </div>
                            <div class="message-content">
                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #999;">No messages yet. Start the conversation!</p>
                <?php endif; ?>
            </div>
            
            <div class="chat-input">
                <form method="POST" action="">
                    <div class="form-group">
                        <textarea name="message" rows="3" placeholder="Type your message here..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-success">Send Message</button>
                    <a href="transaction-detail.php?id=<?php echo $transaction_id; ?>" class="btn">Back to Transaction</a>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-scroll to bottom
        var chatDiv = document.getElementById('chatMessages');
        chatDiv.scrollTop = chatDiv.scrollHeight;
        
        // Refresh every 5 seconds
        setTimeout(function() {
            location.reload();
        }, 5000);
    </script>
</body>
</html>