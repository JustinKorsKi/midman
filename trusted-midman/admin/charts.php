<?php
require_once '../includes/config.php';

// Get monthly data for charts
$monthly_data = [];
for($i = 6; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    
    // Transactions count
    $trans = mysqli_query($conn, "SELECT COUNT(*) as count, SUM(amount) as total 
                                  FROM transactions 
                                  WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'");
    $data = mysqli_fetch_assoc($trans);
    
    $monthly_data[] = [
        'month' => $month_name,
        'count' => $data['count'] ?? 0,
        'volume' => $data['total'] ?? 0
    ];
}

// User growth
$user_growth = [];
$user_types = ['buyer', 'seller', 'midman'];
foreach($user_types as $type) {
    $count = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = '$type'");
    $user_growth[$type] = mysqli_fetch_assoc($count)['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Trusted Midman Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <a href="charts.php">📊 Analytics</a>
            <a href="settings.php">⚙️ Settings</a>
            <a href="../logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>📊 Analytics Dashboard</h1>
        
        <div class="row">
            <!-- Transaction Volume Chart -->
            <div class="card">
                <h3>Transaction Volume (Last 7 Months)</h3>
                <canvas id="volumeChart" style="height: 300px;"></canvas>
            </div>
            
            <!-- User Distribution Chart -->
            <div class="card">
                <h3>User Distribution</h3>
                <canvas id="userChart" style="height: 300px;"></canvas>
            </div>
        </div>
        
        <div class="row">
            <!-- Transaction Count Chart -->
            <div class="card">
                <h3>Transaction Count</h3>
                <canvas id="countChart" style="height: 300px;"></canvas>
            </div>
            
            <!-- Recent Activity -->
            <div class="card">
                <h3>Recent Activity</h3>
                <?php
                $activity = mysqli_query($conn, "SELECT 'transaction' as type, id, created_at 
                                                FROM transactions 
                                                UNION ALL 
                                                SELECT 'user' as type, id, created_at 
                                                FROM users 
                                                ORDER BY created_at DESC LIMIT 10");
                ?>
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>ID</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($activity)): ?>
                            <tr>
                                <td>
                                    <?php if($row['type'] == 'transaction'): ?>
                                        💰 Transaction
                                    <?php else: ?>
                                        👤 New User
                                    <?php endif; ?>
                                </td>
                                <td>#<?php echo $row['id']; ?></td>
                                <td><?php echo date('M d, H:i', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        // Volume Chart
        const volumeCtx = document.getElementById('volumeChart').getContext('2d');
        new Chart(volumeCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
                datasets: [{
                    label: 'Transaction Volume ($)',
                    data: <?php echo json_encode(array_column($monthly_data, 'volume')); ?>,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        // Count Chart
        const countCtx = document.getElementById('countChart').getContext('2d');
        new Chart(countCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
                datasets: [{
                    label: 'Number of Transactions',
                    data: <?php echo json_encode(array_column($monthly_data, 'count')); ?>,
                    backgroundColor: '#27ae60'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        // User Chart
        const userCtx = document.getElementById('userChart').getContext('2d');
        new Chart(userCtx, {
            type: 'doughnut',
            data: {
                labels: ['Buyers', 'Sellers', 'Midmen'],
                datasets: [{
                    data: [
                        <?php echo $user_growth['buyer']; ?>,
                        <?php echo $user_growth['seller']; ?>,
                        <?php echo $user_growth['midman']; ?>
                    ],
                    backgroundColor: ['#3498db', '#27ae60', '#f39c12']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>