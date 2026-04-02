<?php
session_start();
include 'db_connect.php';

// Security Check
if (!isset($_SESSION['user_email'])) { header("Location: index.php"); exit(); }
$email = $_SESSION['user_email'];

// Setup Current Dates
$current_month = date('m');
$current_year = date('Y');
$days_passed = max(1, date("j")); 
$days_in_month = date("t");
$days_left_in_month = max(1, $days_in_month - $days_passed);

// --- 1. GET THIS MONTH'S TOTAL BUDGET ---
$user_q = $conn->query("SELECT salary FROM users WHERE email='$email'");
$base_salary = $user_q->fetch_assoc()['salary'] ?? 0;

$inc_q = $conn->query("SELECT SUM(amount) as t FROM extra_income WHERE user_email='$email' AND MONTH(date)='$current_month' AND YEAR(date)='$current_year'");
$extra_income = $inc_q->fetch_assoc()['t'] ?? 0;

$monthly_budget = $base_salary + $extra_income;

// --- 2. GET THIS MONTH'S SPENDING ---
$month_exp_q = $conn->query("SELECT SUM(amount) as t FROM expenses WHERE user_email='$email' AND MONTH(date)='$current_month' AND YEAR(date)='$current_year'");
$current_month_spent = $month_exp_q->fetch_assoc()['t'] ?? 0;

// --- 3. CALCULATE REMAINING BUDGET ---
$remaining_budget = $monthly_budget - $current_month_spent;

// --- 4. CALCULATE ACTUAL DAILY BURN RATE ---
$actual_burn_rate = ($current_month_spent > 0) ? ($current_month_spent / $days_passed) : 1; 

// Initial Server-Side Logic (Will be updated by JS when slider moves)
if ($remaining_budget <= 0) {
    $theme_color = "#f43f5e"; // Blood Red
    $status_icon = "fa-skull-crossbones";
    $status_title = "FUNDS EXHAUSTED";
    $status_msg = "You have completely spent this month's budget. You will not survive the month without extra income.";
} else {
    $days_of_runway = floor($remaining_budget / $actual_burn_rate);
    if ($days_of_runway < $days_left_in_month) {
        $theme_color = "#f59e0b"; // Warning Orange
        $status_icon = "fa-triangle-exclamation";
        $status_title = "MONTH-END DANGER";
        $status_msg = "Your money will run out before the month ends. Use the slider below to see how much you need to cut back.";
    } else {
        $theme_color = "#10b981"; // Safe Green
        $status_icon = "fa-check-double";
        $status_title = "SAFE FOR THIS MONTH";
        $status_msg = "Great pacing! Based on your spending, your budget will easily last until the end of the month.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survival Mode - FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Montserrat:wght@700;800;900&display=swap');
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #0f172a; color: #fff; font-family: 'Inter', sans-serif; }
        
        .sidebar { position: fixed; top: 0; left: 0; width: 260px; height: 100vh; background: #1e293b; padding: 30px 20px; display: flex; flex-direction: column; border-right: 1px solid #334155; }
        .brand { font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 800; margin-bottom: 50px; display: flex; align-items: center; gap: 12px; color: #fff; padding-left: 5px; }
        .brand i { color: #06b6d4; font-size: 24px; } .brand span { color: #06b6d4; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.05); color: #fff; }
        
        .main { margin-left: 260px; padding: 50px; min-height: 100vh; display: flex; flex-direction: column; align-items: center; }
        
        .glow-bg {
            position: fixed; top: -50%; left: -50%; width: 200%; height: 200%;
            background: radial-gradient(circle, var(--theme-color, <?= $theme_color ?>) 0%, #0f172a 60%);
            z-index: -1; pointer-events: none; opacity: 0.15; transition: 0.5s;
        }

        .runway-circle-container { text-align: center; margin-bottom: 40px; }
        .runway-circle {
            width: 250px; height: 250px; border-radius: 50%;
            background: #1e293b; border: 8px solid var(--theme-color, <?= $theme_color ?>);
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            box-shadow: 0 0 50px var(--theme-color, <?= $theme_color ?>); margin: 0 auto 20px auto;
            transition: 0.5s;
        }
        .runway-number { font-family: 'Montserrat', sans-serif; font-size: 60px; font-weight: 900; color: #fff; line-height: 1; transition: 0.3s; }
        .runway-label { font-size: 14px; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; margin-top: 5px; }

        .status-box {
            background: rgba(0,0,0,0.3); border: 1px solid var(--theme-color, <?= $theme_color ?>);
            padding: 25px; border-radius: 20px; max-width: 650px; text-align: center; margin-bottom: 40px;
            border-top: 4px solid var(--theme-color, <?= $theme_color ?>); transition: 0.5s;
        }
        .status-box h2 { font-family: 'Montserrat', sans-serif; color: var(--theme-color, <?= $theme_color ?>); font-size: 20px; margin-bottom: 10px; display: flex; align-items: center; justify-content: center; gap: 10px; transition: 0.5s; }
        .status-box p { font-size: 16px; color: #cbd5e1; line-height: 1.6; }

        .data-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; width: 100%; max-width: 900px; margin-bottom: 40px; }
        .data-card { background: #1e293b; padding: 25px; border-radius: 16px; border: 1px solid #334155; text-align: center; }
        .data-label { font-size: 12px; color: #94a3b8; font-weight: 700; text-transform: uppercase; margin-bottom: 10px; }
        .data-val { font-family: 'Montserrat', sans-serif; font-size: 24px; font-weight: 800; color: #fff; margin-bottom: 10px;}
        
        /* SLIDER STYLES */
        .slider-container { margin-top: 15px; }
        .burn-slider { width: 100%; -webkit-appearance: none; height: 6px; background: #334155; border-radius: 5px; outline: none; }
        .burn-slider::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 18px; height: 18px; border-radius: 50%; background: #06b6d4; cursor: pointer; transition: 0.2s; }
        .burn-slider::-webkit-slider-thumb:hover { transform: scale(1.2); }
        .slider-hint { font-size: 11px; color: #06b6d4; margin-top: 8px; font-weight: 600; }

        .progress-container { width: 100%; max-width: 900px; margin-bottom: 40px; }
        .progress-header { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; font-weight: 700; color: #94a3b8; text-transform: uppercase; }
        .progress-bar-bg { width: 100%; height: 12px; background: #334155; border-radius: 10px; overflow: hidden; }
        .progress-bar-fill { height: 100%; background: var(--theme-color, <?= $theme_color ?>); width: 0%; transition: 0.3s ease-out; box-shadow: 0 0 10px var(--theme-color, <?= $theme_color ?>); }

        .survival-btn { background: linear-gradient(135deg, #10b981, #059669); color: #fff; padding: 15px 30px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 16px; display: inline-flex; align-items: center; gap: 10px; border: none; font-family: 'Montserrat', sans-serif; transition: 0.3s; }
        .survival-btn:hover { transform: translateY(-3px); }
        .btn-danger { background: linear-gradient(135deg, #f43f5e, #e11d48); animation: pulse 1.5s infinite; }
        @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.05); } 100% { transform: scale(1); } }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>
    <div class="glow-bg" id="bgGlow"></div>

    <div class="main">
        
        <div class="runway-circle-container">
            <div class="runway-circle" id="runwayCircle">
                <div class="runway-number" id="runwayDaysDisplay">0</div>
                <div class="runway-label">Days Left to Survive</div>
            </div>
        </div>

        <div class="status-box" id="statusBox">
            <h2 id="statusTitle"><i class="fa-solid fa-spinner fa-spin"></i> Calculating...</h2>
            <p id="statusMsg">Analyzing your financial runway...</p>
        </div>

        <div class="data-grid">
            <div class="data-card">
                <div class="data-label">Remaining Monthly Budget</div>
                <div class="data-val">₹<?= number_format($remaining_budget) ?></div>
                <div style="font-size: 11px; color: #94a3b8;">Money available right now.</div>
            </div>
            
            <div class="data-card" style="border-color: #06b6d4;">
                <div class="data-label" style="color:#06b6d4;">Simulated Burn Rate</div>
                <div class="data-val" id="burnRateDisplay">₹<?= number_format($actual_burn_rate, 0) ?> / day</div>
                
                <div class="slider-container">
                    <input type="range" id="burnSlider" class="burn-slider" 
                           min="1" max="<?= max($actual_burn_rate * 2, 1000) ?>" 
                           value="<?= $actual_burn_rate ?>" oninput="updateRunway()">
                    <div class="slider-hint"><i class="fa-solid fa-arrows-left-right"></i> Slide to adjust spending</div>
                </div>
            </div>
            
            <div class="data-card">
                <div class="data-label">Expected Zero Date</div>
                <div class="data-val" id="zeroDateDisplay" style="font-size:20px; line-height:30px;">--</div>
                <div style="font-size: 11px; color: #94a3b8;">When your balance hits ₹0.</div>
            </div>
        </div>

        <div class="progress-container">
            <div class="progress-header">
                <span>Goal: Survive <?= $days_left_in_month ?> more days</span>
                <span id="progressText" style="color: #fff;">0% Runway</span>
            </div>
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" id="progressBar"></div>
            </div>
        </div>

        <a href="income_booster.php" class="survival-btn <?= ($remaining_budget <= 0) ? 'btn-danger' : '' ?>" id="actionBtn">
            <i class="fa-solid <?= ($remaining_budget <= 0) ? 'fa-briefcase-medical' : 'fa-rocket' ?>"></i> 
            <?= ($remaining_budget <= 0) ? 'INITIATE EMERGENCY INCOME' : 'Boost Month-End Balance' ?>
        </a>

    </div>

    <script>
        // PHP Data injected to JS
        const remainingBudget = <?= $remaining_budget ?>;
        const daysLeftInMonth = <?= $days_left_in_month ?>;
        const actualBurnRate = <?= $actual_burn_rate ?>;

        function updateRunway() {
            if (remainingBudget <= 0) {
                setTheme('#f43f5e', '0', 'TODAY', 'FUNDS EXHAUSTED', 'You have no money left. The slider cannot help you until you add income.', 0);
                return;
            }

            // Get value from slider
            const simulatedBurnRate = parseFloat(document.getElementById('burnSlider').value);
            document.getElementById('burnRateDisplay').innerText = '₹' + simulatedBurnRate.toLocaleString() + ' / day';

            // Calculate new days of runway
            const daysOfRunway = Math.floor(remainingBudget / simulatedBurnRate);
            
            // Calculate future date
            const zeroDate = new Date();
            zeroDate.setDate(zeroDate.getDate() + daysOfRunway);
            const dateOptions = { month: 'long', day: 'numeric', year: 'numeric' };
            const dateString = zeroDate.toLocaleDateString('en-US', dateOptions);

            // Calculate Progress (max 100%)
            let progressPct = (daysOfRunway / daysLeftInMonth) * 100;
            if (progressPct > 100) progressPct = 100;

            // Determine Theme based on Slider
            if (daysOfRunway < daysLeftInMonth) {
                // Not enough money for the month
                setTheme('#f59e0b', daysOfRunway, dateString, 'MONTH-END DANGER', 'If you spend ₹' + simulatedBurnRate + '/day, you will run out of money before the month ends. Slide left to reduce spending!', progressPct);
            } else {
                // Safe!
                setTheme('#10b981', daysOfRunway, dateString, 'SAFE FOR THIS MONTH', 'Excellent! By limiting your spending to ₹' + simulatedBurnRate + '/day, you will comfortably survive the month.', progressPct);
            }
        }

        function setTheme(color, days, dateStr, title, msg, pct) {
            document.documentElement.style.setProperty('--theme-color', color);
            
            document.getElementById('runwayDaysDisplay').innerText = days;
            document.getElementById('zeroDateDisplay').innerText = dateStr;
            
            document.getElementById('statusTitle').innerHTML = `<i class="fa-solid ${color === '#10b981' ? 'fa-check-double' : 'fa-triangle-exclamation'}"></i> ${title}`;
            document.getElementById('statusMsg').innerText = msg;
            
            document.getElementById('progressBar').style.width = pct + '%';
            document.getElementById('progressText').innerText = Math.round(pct) + '% Runway Secured';
            document.getElementById('progressText').style.color = color;
        }

        // Run calculation instantly when page loads
        window.onload = updateRunway;
    </script>
</body>
</html>