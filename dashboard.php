<?php
session_start();
include 'db_connect.php';

// --- 1. SECURITY & USER DATA ---
if (!isset($_SESSION['user_email'])) { header("Location: index.php"); exit(); }
$email = $_SESSION['user_email'];

// Fetch User Details
$user_query = $conn->query("SELECT * FROM users WHERE email='$email'");
$user_data = $user_query->fetch_assoc();
$username = $user_data['username'];
$base_salary = $user_data['salary'];

// --- 2. FINANCIAL CALCULATIONS ---
// Get Total Expenses
$exp_query = $conn->query("SELECT SUM(amount) as t FROM expenses WHERE user_email='$email'");
$total_spent = $exp_query->fetch_assoc()['t'] ?? 0;

// Get Total Extra Income
$extra_q = $conn->query("SELECT SUM(amount) as t FROM extra_income WHERE user_email='$email'");
$total_extra = $extra_q->fetch_assoc()['t'] ?? 0;

// Calculate Balances
$total_budget = $base_salary + $total_extra;
$safe_balance = $total_budget - $total_spent;

// Daily Limit Logic
$days_in_month = date("t");
$days_passed = max(1, date("j"));
$days_left = $days_in_month - $days_passed;
$daily_limit = ($days_left > 0) ? ($safe_balance / $days_left) : 0;

// --- 3. CHART DATA ---
$chart_labels = []; $chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('D', strtotime($d));
    $chart_data[] = $conn->query("SELECT SUM(amount) as t FROM expenses WHERE user_email='$email' AND DATE(date)='$d'")->fetch_assoc()['t'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Montserrat:wght@500;700;800&display=swap');
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #0f172a; color: #fff; font-family: 'Inter', sans-serif; }
        
        /* Sidebar Styling */
        .sidebar { position: fixed; top: 0; left: 0; width: 260px; height: 100vh; background: #1e293b; padding: 30px 20px; display: flex; flex-direction: column; border-right: 1px solid #334155; z-index: 100; overflow-y: auto; }
        .brand { font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 800; margin-bottom: 50px; display: flex; align-items: center; gap: 12px; color: #fff; padding-left: 5px; }
        .brand i { color: #06b6d4; font-size: 24px; } .brand span { color: #06b6d4; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: 0.3s; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { background: linear-gradient(90deg, rgba(6, 182, 212, 0.1), transparent); color: #06b6d4; font-weight: 700; border-left: 4px solid #06b6d4; }
        .nav-link i { width: 20px; text-align: center; }
        
        /* Main Content Layout */
        .main { margin-left: 260px; padding: 40px; min-height: 100vh; display: flex; flex-direction: column; gap: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; }
        .welcome-text h1 { font-family: 'Montserrat', sans-serif; font-size: 28px; font-weight: 700; }
        .welcome-text p { color: #94a3b8; font-size: 14px; margin-top: 5px; }
        
        /* Statistics Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; }
        .stat-card { background: #1e293b; padding: 25px; border-radius: 20px; border: 1px solid #334155; position: relative; overflow: hidden; }
        .stat-icon { position: absolute; top: 20px; right: 20px; font-size: 24px; opacity: 0.2; }
        .stat-label { font-size: 13px; color: #94a3b8; margin-bottom: 10px; font-weight: 600; text-transform: uppercase;}
        .stat-value { font-size: 28px; font-weight: 800; font-family: 'Montserrat', sans-serif; }
        .stat-sub { font-size: 12px; margin-top: 5px; opacity: 0.8; }
        
        .card-highlight { background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%); border: none; }
        .card-highlight .stat-label, .card-highlight .stat-value, .card-highlight .stat-sub { color: #fff !important; }
        
        /* Chart & Transactions Grid */
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        .chart-section { background: #1e293b; padding: 25px; border-radius: 20px; border: 1px solid #334155; }
        .section-title { font-size: 16px; font-weight: 700; margin-bottom: 20px; color: #fff; }
        
        .trans-section { background: #1e293b; border-radius: 20px; border: 1px solid #334155; overflow: hidden; }
        .trans-header { padding: 25px; border-bottom: 1px solid #334155; display: flex; justify-content: space-between; align-items: center; }
        .trans-title { font-size: 16px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 10px; }
        
        /* Floating Add Button */
        .add-btn-floating { position: fixed; bottom: 30px; right: 30px; background: linear-gradient(135deg, #06b6d4, #3b82f6); color: white; border: none; padding: 15px 25px; border-radius: 50px; font-size: 16px; font-weight: bold; cursor: pointer; box-shadow: 0 10px 25px rgba(6,182,212,0.4); transition: 0.3s; z-index: 90; display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .add-btn-floating:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(6,182,212,0.6); color: white; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main">
        <div class="header">
            <div class="welcome-text">
                <h1>Dashboard</h1>
                <p>Welcome back, <span style="color:#06b6d4; font-weight:700;"><?= htmlspecialchars($username) ?></span></p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fa-solid fa-wallet stat-icon" style="color:#94a3b8"></i>
                <div class="stat-label">TOTAL BUDGET</div>
                <div class="stat-value" style="color: #fff;">₹<?= number_format($total_budget) ?></div>
                <div class="stat-sub" style="color:#10b981"><i class="fa-solid fa-plus"></i> Includes Extra: ₹<?= number_format($total_extra) ?></div>
            </div>

            <div class="stat-card">
                <i class="fa-solid fa-receipt stat-icon" style="color:#f43f5e"></i>
                <div class="stat-label">TOTAL SPENT</div>
                <div class="stat-value" style="color: #f43f5e;">₹<?= number_format($total_spent) ?></div>
                <div class="stat-sub" style="color:#94a3b8"><?= ($total_budget > 0) ? round(($total_spent/$total_budget)*100) : 0 ?>% of budget</div>
            </div>

            <div class="stat-card card-highlight">
                <i class="fa-solid fa-piggy-bank stat-icon"></i>
                <div class="stat-label">REMAINING</div>
                <div class="stat-value">₹<?= number_format($safe_balance) ?></div>
                <div class="stat-sub">Safe Daily Spend: ₹<?= number_format($daily_limit) ?></div>
            </div>
        </div>

        <div class="content-grid">
            <div class="chart-section">
                <div class="section-title">Spending Trends (Last 7 Days)</div>
                <div style="height: 280px; width: 100%;">
                    <canvas id="mainChart"></canvas>
                </div>
            </div>

            <div class="trans-section">
                <div class="trans-header">
                    <div class="trans-title"><i class="fa-solid fa-list-ul" style="color:#06b6d4;"></i> Recent Transactions</div>
                    <a href="reports.php" style="color:#94a3b8; font-size:13px; text-decoration:none; font-weight:600; transition:0.3s;">View All <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                
                <div style="padding: 15px 25px;">
                    <?php
                    $recents = $conn->query("SELECT * FROM expenses WHERE user_email='$email' ORDER BY date DESC LIMIT 4");
                    if ($recents->num_rows > 0) {
                        while($r = $recents->fetch_assoc()) {
                            echo '<div style="display:flex; justify-content:space-between; align-items:center; padding:15px 0; border-bottom:1px solid #334155;">
                                    <div>
                                        <div style="color:#fff; font-weight:600; font-size:14px; margin-bottom:4px;">'.htmlspecialchars($r['category']).'</div>
                                        <div style="color:#94a3b8; font-size:12px;">'.date('M d, Y', strtotime($r['date'])).'</div>
                                    </div>
                                    <div style="color:#f43f5e; font-weight:700; font-size:15px;">-₹'.number_format($r['amount'], 2).'</div>
                                  </div>';
                        }
                    } else {
                        echo '<div style="color:#64748b; font-size:14px; text-align:center; padding:30px 0;">No recent transactions.</div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <a href="add_transaction.php" class="add-btn-floating">
        <i class="fa-solid fa-plus"></i> Add Transaction
    </a>

    <script>
        const ctx = document.getElementById('mainChart').getContext('2d');
        let gradient = ctx.createLinearGradient(0, 0, 0, 400); 
        gradient.addColorStop(0, 'rgba(6, 182, 212, 0.5)'); 
        gradient.addColorStop(1, 'rgba(6, 182, 212, 0)');
        
        new Chart(ctx, { 
            type: 'line', 
            data: { 
                labels: <?= json_encode($chart_labels) ?>, 
                datasets: [{ 
                    label: 'Daily Spending', 
                    data: <?= json_encode($chart_data) ?>, 
                    borderColor: '#06b6d4', 
                    backgroundColor: gradient, 
                    borderWidth: 3, 
                    fill: true, 
                    tension: 0.4 
                }] 
            }, 
            options: { 
                responsive: true, 
                maintainAspectRatio: false, 
                plugins: { legend: { display: false } }, 
                scales: { 
                    x: { grid: { display: false } }, 
                    y: { grid: { color: '#334155' }, beginAtZero: true } 
                } 
            } 
        });
    </script>
</body>
</html>