<?php
session_start();
include 'db_connect.php';

// Security & Fetch Email
if (!isset($_SESSION['user_email'])) { header("Location: index.php"); exit(); }
$email = $_SESSION['user_email'];

// --- HANDLE ADD INCOME ---
if (isset($_POST['add_income_btn'])) {
    $amount = floatval($_POST['amount']);
    
    // Check if Custom Source
    $source_select = $_POST['source_select'];
    $source = ($source_select == 'Custom') ? htmlspecialchars($_POST['custom_source']) : $source_select;
    
    $desc = htmlspecialchars($_POST['description']);
    $date = $_POST['date'];

    $stmt = $conn->prepare("INSERT INTO extra_income (user_email, amount, source, description, date) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sdsss", $email, $amount, $source, $desc, $date);
    $stmt->execute();
    
    header("Location: income_booster.php");
    exit();
}

// --- FETCH TOTAL EXTRA INCOME ---
$q = $conn->query("SELECT SUM(amount) as t FROM extra_income WHERE user_email='$email'");
$total_extra = $q->fetch_assoc()['t'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Income Booster - FinTrackPro</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Montserrat:wght@500;700;800&display=swap');
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #0f172a; color: #fff; font-family: 'Inter', sans-serif; }

        /* SIDEBAR (Matches Dashboard) */
        .sidebar { position: fixed; top: 0; left: 0; width: 260px; height: 100vh; background: #1e293b; padding: 30px 20px; display: flex; flex-direction: column; border-right: 1px solid #334155; z-index: 100; overflow-y: auto; }
        .brand { font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 800; margin-bottom: 50px; display: flex; align-items: center; gap: 12px; color: #fff; padding-left: 5px; }
        .brand i { color: #06b6d4; font-size: 24px; } .brand span { color: #06b6d4; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: 0.3s; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { background: linear-gradient(90deg, rgba(16, 185, 129, 0.1), transparent); color: #10b981; font-weight: 700; border-left: 4px solid #10b981; }
        .nav-link i { width: 20px; text-align: center; }

        /* MAIN CONTENT LAYOUT */
        .main { margin-left: 260px; padding: 40px; min-height: 100vh; display: flex; flex-direction: column; gap: 30px; }
        
        /* PAGE HEADER */
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .page-title h1 { font-family: 'Montserrat', sans-serif; font-size: 28px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .page-title p { color: #94a3b8; font-size: 14px; margin-top: 5px; }

        /* 2-COLUMN GRID FOR CONTENT */
        .content-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; align-items: start; }

        /* GLASSMORPHISM CARDS */
        .glass-card { background: #1e293b; border: 1px solid #334155; border-radius: 24px; padding: 35px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); }
        .card-title { font-size: 18px; font-family: 'Montserrat', sans-serif; font-weight: 700; margin-bottom: 25px; color: #fff; display: flex; align-items: center; gap: 10px; }

        /* FORM STYLES */
        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; color: #94a3b8; font-size: 11px; font-weight: 700; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .input-group input, .input-group select { width: 100%; background: #0f172a; border: 1px solid #334155; padding: 14px; border-radius: 12px; color: #fff; outline: none; transition: 0.3s; font-family: 'Inter', sans-serif; font-size: 14px; }
        .input-group input:focus, .input-group select:focus { border-color: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15); }
        
        .submit-btn { width: 100%; padding: 16px; background: linear-gradient(135deg, #10b981, #059669); color: #fff; border: none; border-radius: 12px; font-weight: 700; font-size: 15px; cursor: pointer; transition: 0.3s; margin-top: 10px; font-family: 'Montserrat', sans-serif; box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3); }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 15px 25px rgba(16, 185, 129, 0.4); }

        /* TOTAL INCOME BANNER (Right Side Top) */
        .income-banner { background: linear-gradient(135deg, #059669, #10b981); border-radius: 24px; padding: 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 15px 35px rgba(16, 185, 129, 0.2); position: relative; overflow: hidden; margin-bottom: 30px; }
        .income-banner::after { content:''; position: absolute; right: -20px; top: -50px; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%; }
        .banner-label { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.8); margin-bottom: 5px; }
        .banner-value { font-size: 40px; font-weight: 800; font-family: 'Montserrat', sans-serif; color: #fff; }
        .banner-icon { font-size: 60px; color: rgba(255,255,255,0.2); z-index: 10; }

        /* HISTORY LIST */
        .history-list { display: flex; flex-direction: column; gap: 15px; }
        .history-item { background: #0f172a; border: 1px solid #334155; padding: 20px; border-radius: 16px; display: flex; justify-content: space-between; align-items: center; transition: 0.3s; border-left: 4px solid #10b981; }
        .history-item:hover { transform: translateX(5px); border-color: #10b981; }
        
        .h-icon { width: 45px; height: 45px; background: rgba(16, 185, 129, 0.1); color: #10b981; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .h-details { display: flex; align-items: center; gap: 15px; }
        .h-title { font-weight: 700; font-size: 15px; color: #fff; }
        .h-sub { font-size: 12px; color: #94a3b8; margin-top: 3px; }
        .h-amount { font-weight: 800; color: #10b981; font-size: 16px; }

    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main">
        
        <div class="page-header">
            <div class="page-title">
                <h1>Income Booster <i class="fa-solid fa-rocket" style="color:#10b981;"></i></h1>
                <p>Track your side hustles, freelance gigs, and part-time earnings.</p>
            </div>
            <a href="dashboard.php" style="color:#94a3b8; text-decoration:none; font-weight:600; font-size:14px;"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
        </div>

        <div class="content-grid">
            
            <div class="glass-card">
                <div class="card-title">
                    <i class="fa-solid fa-plus-circle" style="color:#10b981;"></i> Add New Earning
                </div>
                
                <form method="POST">
                    <div class="input-group">
                        <label>Amount Earned (₹)</label>
                        <input type="number" name="amount" placeholder="0.00" step="0.01" required>
                    </div>

                    <div class="input-group">
                        <label>Income Source</label>
                        <select name="source_select" id="sourceSelect" onchange="toggleCustomSource()" required>
                            <option value="" disabled selected>Select Job Type...</option>
                            <option value="Weekend Job">Weekend Part-Time</option>
                            <option value="Freelancing">Freelance Project</option>
                            <option value="Tutoring">Tuition / Teaching</option>
                            <option value="Delivery">Delivery / Ride Share</option>
                            <option value="Gift">Cash Gift / Allowance</option>
                            <option value="Custom" style="font-weight:bold; color:#10b981;">+ Create Custom</option>
                        </select>
                        <input type="text" name="custom_source" id="customSourceInput" placeholder="Enter custom source..." style="display:none; margin-top:10px; border-color: #10b981;">
                    </div>

                    <div class="input-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="input-group">
                        <label>Description (Optional)</label>
                        <input type="text" name="description" placeholder="What did you do?">
                    </div>

                    <button type="submit" name="add_income_btn" class="submit-btn">
                        Boost Budget <i class="fa-solid fa-arrow-trend-up" style="margin-left:5px;"></i>
                    </button>
                </form>
            </div>

            <div>
                <div class="income-banner">
                    <div style="z-index: 10;">
                        <div class="banner-label">Total Extra Earnings</div>
                        <div class="banner-value">+ ₹<?= number_format($total_extra) ?></div>
                    </div>
                    <i class="fa-solid fa-sack-dollar banner-icon"></i>
                </div>

                <div class="glass-card">
                    <div class="card-title">
                        <i class="fa-solid fa-clock-rotate-left" style="color:#94a3b8;"></i> Recent Income History
                    </div>
                    
                    <div class="history-list">
                        <?php
                        $recents = $conn->query("SELECT * FROM extra_income WHERE user_email='$email' ORDER BY date DESC LIMIT 5");
                        
                        if ($recents->num_rows > 0) {
                            while($row = $recents->fetch_assoc()) {
                                // Assign icon based on source
                                $icon = "fa-briefcase";
                                $src = strtolower($row['source']);
                                if(strpos($src, 'freelance')!==false) $icon = "fa-laptop-code";
                                elseif(strpos($src, 'tutor')!==false) $icon = "fa-person-chalkboard";
                                elseif(strpos($src, 'deliver')!==false) $icon = "fa-motorcycle";
                                elseif(strpos($src, 'gift')!==false) $icon = "fa-gift";

                                echo '
                                <div class="history-item">
                                    <div class="h-details">
                                        <div class="h-icon"><i class="fa-solid '.$icon.'"></i></div>
                                        <div>
                                            <div class="h-title">'.htmlspecialchars($row['source']).'</div>
                                            <div class="h-sub">'.date('M d, Y', strtotime($row['date'])).' • '.htmlspecialchars($row['description']).'</div>
                                        </div>
                                    </div>
                                    <div class="h-amount">+ ₹'.number_format($row['amount'], 2).'</div>
                                </div>';
                            }
                        } else {
                            echo '<div style="text-align:center; color:#64748b; padding: 20px;">No extra income recorded yet. Start grinding!</div>';
                        }
                        ?>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <script>
        function toggleCustomSource() {
            const select = document.getElementById('sourceSelect');
            const customInput = document.getElementById('customSourceInput');
            if (select.value === 'Custom') {
                customInput.style.display = 'block';
                customInput.required = true;
                customInput.focus();
            } else {
                customInput.style.display = 'none';
                customInput.required = false;
            }
        }
    </script>
</body>
</html>