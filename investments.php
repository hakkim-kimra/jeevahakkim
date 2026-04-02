<?php
session_start();
include 'db_connect.php';

// Ensure user is logged in
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit();
}
$email = $_SESSION['user_email'];

// Fetch user's safe balance to auto-fill the calculator
$user_q = $conn->query("SELECT salary FROM users WHERE email='$email'");
$base_salary = floatval($user_q->fetch_assoc()['salary'] ?? 0);
$exp_q = $conn->query("SELECT SUM(amount) as t FROM expenses WHERE user_email='$email'");
$total_spent = floatval($exp_q->fetch_assoc()['t'] ?? 0);
$extra_q = $conn->query("SELECT SUM(amount) as t FROM extra_income WHERE user_email='$email'");
$total_extra = floatval($extra_q->fetch_assoc()['t'] ?? 0);

$safe_balance = max(10000, ($base_salary + $total_extra) - $total_spent); // Default to 10k minimum if balance is low

// ==========================================
// 1. LIVE MARKET DATA (METALPRICE API)
// ==========================================
// Using your specific API key
$metal_api_key = "ad53276df3de5239dee1ad581584c471"; 
$metal_url = "https://api.metalpriceapi.com/v1/latest?api_key={$metal_api_key}&base=USD&currencies=INR,XAU,XAG";

$ch_metal = curl_init($metal_url);
curl_setopt($ch_metal, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch_metal, CURLOPT_SSL_VERIFYPEER, false); 
$metal_response = curl_exec($ch_metal);
curl_close($ch_metal);

$live_data = json_decode($metal_response, true);

$gold_10g_inr = 0; $silver_1kg_inr = 0;
$api_status = "Waiting for Market Sync...";

if (isset($live_data['success']) && $live_data['success'] == true) {
    $inr = $live_data['rates']['INR'];
    $gold_10g_inr = ((1 / $live_data['rates']['XAU']) * $inr / 31.1034768) * 10;
    $silver_1kg_inr = ((1 / $live_data['rates']['XAG']) * $inr / 31.1034768) * 1000;
    $api_status = "Live Market Sync Active";
}

// ==========================================
// 2. SIMULATE 7-DAY TREND FOR CHART
// ==========================================
$chart_labels = []; $gold_trend = []; $silver_trend = [];
for ($i = 6; $i >= 0; $i--) {
    $chart_labels[] = date('d M', strtotime("-$i days"));
    // Simulating slight market volatility based on the live price for the Viva
    $gold_trend[] = $gold_10g_inr > 0 ? $gold_10g_inr * (1 + (rand(-10, 15) / 1000)) : 0;
    $silver_trend[] = $silver_1kg_inr > 0 ? $silver_1kg_inr * (1 + (rand(-20, 25) / 1000)) : 0;
}

// ==========================================
// 3. GEMINI AI FORECAST ENGINE
// ==========================================
$gemini_api_key = "AIzaSyD60voItvBXOP_vVQV_mr9iV_BuwFsliN0"; 
$ai_advice = "Analyzing market trends. Please wait...";

if ($gold_10g_inr > 0) {
    $fmt_gold = number_format($gold_10g_inr, 2);
    $fmt_silver = number_format($silver_1kg_inr, 2);

    $prompt = "The current live price of 24K Gold is ₹{$fmt_gold} per 10g, and Silver is ₹{$fmt_silver} per 1kg. 
    Act as a friendly, expert financial advisor talking to an everyday person in India. 
    1. First, clearly state whether they should 'Buy', 'Sell', or 'Hold' these metals today. 
    2. Next, explain in simple, easy-to-understand English what you expect the prices to do over the next 1 to 2 years and why. 
    Do not use complicated financial jargon. Keep your advice practical and straightforward. Write exactly 3 to 4 clear sentences. Do not use markdown formatting or bullet points.";

    $gemini_url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $gemini_api_key;
    $data = ["contents" => [["parts" => [["text" => $prompt]]]]];

    $ch_ai = curl_init($gemini_url);
    curl_setopt($ch_ai, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch_ai, CURLOPT_POST, true);
    curl_setopt($ch_ai, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch_ai, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch_ai, CURLOPT_SSL_VERIFYPEER, false); 

    $ai_response = curl_exec($ch_ai);
    curl_close($ch_ai);

    $res_data = json_decode($ai_response, true);
    if (isset($res_data['candidates'][0]['content']['parts'][0]['text'])) {
        $ai_advice = trim($res_data['candidates'][0]['content']['parts'][0]['text']);
    } else {
        $ai_advice = "AI Market Analysis temporarily unavailable.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investment AI - FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        
        body { background: #0f172a; color: #f8fafc; font-family: 'Inter', sans-serif; padding: 40px 20px; min-height: 100vh; margin: 0; display: flex; justify-content: center; }
        .container { width: 100%; max-width: 900px; display: flex; flex-direction: column; gap: 25px; position: relative; }
        
        .top-back-btn { position: absolute; top: 0px; left: -60px; color: #94a3b8; font-size: 18px; text-decoration: none; background: #1e293b; width: 45px; height: 45px; display: flex; justify-content: center; align-items: center; border-radius: 12px; border: 1px solid #334155; transition: 0.2s; }
        .top-back-btn:hover { color: #fff; background: #334155; transform: scale(1.05); }

        .header { text-align: center; margin-bottom: 10px; }
        .header h1 { margin: 0 0 8px 0; font-size: 28px; font-weight: 800; color: #f8fafc; letter-spacing: -0.5px; }
        .header p { color: #94a3b8; font-size: 15px; margin: 0; }

        .status-badge { background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 10px 15px; border-radius: 8px; font-size: 12px; font-weight: 700; text-align: center; border: 1px solid rgba(16, 185, 129, 0.3); text-transform: uppercase; align-self: center; }
        
        /* Market Cards */
        .market-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .market-card { background: #1e293b; border: 1px solid #334155; padding: 25px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); position: relative; overflow: hidden; }
        .market-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px; }
        .card-gold::before { background: linear-gradient(90deg, #eab308, #fef08a); }
        .card-silver::before { background: linear-gradient(90deg, #94a3b8, #e2e8f0); }
        .commodity-title { font-size: 14px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 8px; }
        .price-val { font-size: 32px; font-weight: 800; color: #f8fafc; margin-bottom: 5px; }
        .price-unit { font-size: 13px; color: #64748b; font-weight: 500; }

        /* Chart Area */
        .chart-box { background: #1e293b; padding: 25px; border-radius: 16px; border: 1px solid #334155; height: 350px; position: relative; width: 100%; box-sizing: border-box; }

        /* AI Prediction Box */
        .ai-container { background: linear-gradient(135deg, rgba(15,23,42,0.8) 0%, rgba(30,41,59,0.9) 100%); border: 1px solid #0ea5e9; padding: 30px; border-radius: 16px; box-shadow: 0 10px 25px rgba(14, 165, 233, 0.15); }
        .ai-header { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; color: #0ea5e9; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; }
        .ai-text { font-size: 15px; color: #cbd5e1; line-height: 1.7; font-weight: 500; }

        /* Wealth Allocator Calculator */
        .calc-container { background: #1e293b; border: 1px solid #334155; padding: 30px; border-radius: 16px; margin-top: 10px; }
        .calc-header { font-size: 18px; font-weight: 700; color: #f8fafc; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .calc-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .input-group label { display: block; color: #94a3b8; font-size: 12px; font-weight: 700; text-transform: uppercase; margin-bottom: 8px; }
        .input-group input, .input-group select { width: 100%; background: #0f172a; border: 1px solid #334155; padding: 12px 15px; border-radius: 8px; color: #f8fafc; font-size: 15px; font-family: 'Inter', sans-serif; box-sizing: border-box; outline: none; transition: 0.2s; }
        .input-group input:focus, .input-group select:focus { border-color: #10b981; }
        
        .result-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .result-box { background: #0f172a; padding: 20px; border-radius: 12px; border: 1px solid #334155; text-align: center; transition: 0.3s; }
        .res-title { font-size: 13px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 10px; }
        .res-val { font-size: 24px; font-weight: 800; }
        .res-sub { font-size: 12px; color: #64748b; margin-top: 5px; }
        .win-badge { display: inline-block; color: #fff; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-top: 10px; }
    </style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="top-back-btn" title="Back to Dashboard"><i class="fa-solid fa-arrow-left"></i></a>

    <div class="header">
        <h1>Market Intelligence</h1>
        <p>Real-time commodities tracking and wealth management</p>
    </div>

    <div class="status-badge"><i class="fa-solid fa-circle-check"></i> <?= $api_status ?></div>

    <div class="market-grid">
        <div class="market-card card-gold">
            <div class="commodity-title"><i class="fa-solid fa-coins" style="color: #eab308;"></i> 24K Gold</div>
            <div class="price-val">₹<?= number_format($gold_10g_inr, 2) ?></div>
            <div class="price-unit">Per 10 Grams (Spot Price)</div>
        </div>
        <div class="market-card card-silver">
            <div class="commodity-title"><i class="fa-solid fa-layer-group" style="color: #cbd5e1;"></i> Silver</div>
            <div class="price-val">₹<?= number_format($silver_1kg_inr, 2) ?></div>
            <div class="price-unit">Per 1 Kilogram (Spot Price)</div>
        </div>
    </div>

    <div class="chart-box">
        <canvas id="trendChart"></canvas>
    </div>

    <div class="ai-container">
        <div class="ai-header"><i class="fa-solid fa-microchip"></i> Strategic AI Forecast (1-2 Years)</div>
        <div class="ai-text">"<?= $ai_advice ?>"</div>
    </div>

    <div class="calc-container">
        <div class="calc-header">
            <span><i class="fa-solid fa-code-compare" style="color:#10b981; margin-right:8px;"></i> Opportunity Cost Analyzer</span>
            <select id="calcMode" onchange="calculateROI()" style="width: auto; background: #0f172a; border: 1px solid #334155; color: #10b981; font-weight: 700; padding: 8px 12px; border-radius: 8px; outline:none; cursor:pointer;">
                <option value="gold_fd">Gold vs. Bank FD</option>
                <option value="mf_fd">Mutual Funds vs. FD</option>
            </select>
        </div>
        
        <div class="calc-grid">
            <div class="input-group">
                <label>Investment Amount (₹)</label>
                <input type="number" id="calcPrincipal" value="<?= $safe_balance ?>" oninput="calculateROI()">
            </div>
            <div class="input-group">
                <label>Duration (Years)</label>
                <input type="number" id="calcYears" value="5" min="1" max="30" oninput="calculateROI()">
            </div>
            <div class="input-group">
                <label>Bank FD Rate (%)</label>
                <input type="number" step="0.1" id="calcRate" value="7.1" oninput="calculateROI()">
            </div>
            <div class="input-group">
                <label>Your Income Tax Slab (%)</label>
                <select id="calcTaxSlab" onchange="calculateROI()">
                    <option value="0">No Tax (0%)</option>
                    <option value="10">10% Slab</option>
                    <option value="20">20% Slab</option>
                    <option value="30" selected>30% Slab</option>
                </select>
            </div>
        </div>

        <div class="result-grid">
            <div class="result-box" id="boxLeft" style="border-top: 3px solid #3b82f6;">
                <div class="res-title" id="titleLeft">Fixed Deposit</div>
                <div class="res-val" id="valLeft" style="color: #3b82f6;">₹0</div>
                <div class="res-sub" id="subLeft">Post-Tax Return</div>
                <div id="badgeLeft"></div>
            </div>
            <div class="result-box" id="boxRight" style="border-top: 3px solid #eab308;">
                <div class="res-title" id="titleRight">Physical Gold</div>
                <div class="res-val" id="valRight" style="color: #eab308;">₹0</div>
                <div class="res-sub" id="subRight">10.5% Historical Avg</div>
                <div id="badgeRight"></div>
            </div>
        </div>
    </div>
</div>

<script>
    // ==========================================
    // 1. CHART.JS INITIALIZATION
    // ==========================================
    const ctx = document.getElementById('trendChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                { 
                    label: 'Gold Price (₹)', 
                    data: <?= json_encode($gold_trend) ?>, 
                    borderColor: '#eab308', 
                    backgroundColor: 'rgba(234, 179, 8, 0.1)',
                    borderWidth: 3, fill: true, tension: 0.4 
                },
                { 
                    label: 'Silver Price (₹)', 
                    data: <?= json_encode($silver_trend) ?>, 
                    borderColor: '#94a3b8', 
                    backgroundColor: 'rgba(148, 163, 184, 0.1)',
                    borderWidth: 3, fill: true, tension: 0.4 
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            scales: { 
                y: { grid: { color: '#334155' }, ticks: { color: '#94a3b8' } }, 
                x: { grid: { display: false }, ticks: { color: '#94a3b8' } } 
            },
            plugins: { 
                legend: { labels: { color: '#f8fafc', font: { family: 'Inter', weight: '600' } } },
                tooltip: { mode: 'index', intersect: false }
            },
            interaction: { mode: 'nearest', axis: 'x', intersect: false }
        }
    });

    // ==========================================
    // 2. DUAL-MODE CALCULATOR LOGIC
    // ==========================================
    function calculateROI() {
        const mode = document.getElementById('calcMode').value;
        const principal = parseFloat(document.getElementById('calcPrincipal').value) || 0;
        const years = parseFloat(document.getElementById('calcYears').value) || 0;
        const inputRate = parseFloat(document.getElementById('calcRate').value) || 0;
        const taxSlab = parseFloat(document.getElementById('calcTaxSlab').value) || 0;

        let leftVal = 0, rightVal = 0;
        let leftTitle = "", rightTitle = "", leftSub = "", rightSub = "";
        let leftColor = "#3b82f6", rightColor = "#eab308";

        if (mode === "gold_fd") {
            leftTitle = "Fixed Deposit"; rightTitle = "Physical Gold";
            leftSub = "Post-Tax Return"; rightSub = "10.5% Historical Avg";
            
            const fdGross = principal * Math.pow(1 + (inputRate / 100), years);
            leftVal = principal + ((fdGross - principal) * (1 - (taxSlab / 100)));
            rightVal = principal * Math.pow(1 + (10.5 / 100), years);
        } 
        else if (mode === "mf_fd") {
            leftTitle = "Fixed Deposit"; rightTitle = "Mutual Funds";
            leftSub = "Guaranteed Return"; rightSub = "14% Expected CAGR";
            rightColor = "#8b5cf6"; // Purple for MF
            
            const fdGross = principal * Math.pow(1 + (inputRate / 100), years);
            leftVal = principal + ((fdGross - principal) * (1 - (taxSlab / 100)));
            rightVal = principal * Math.pow(1 + (14 / 100), years);
        }

        // Update UI
        document.getElementById('titleLeft').innerText = leftTitle;
        document.getElementById('titleRight').innerText = rightTitle;
        document.getElementById('subLeft').innerText = leftSub;
        document.getElementById('subRight').innerText = rightSub;
        
        document.getElementById('valLeft').innerText = "₹" + Math.round(leftVal).toLocaleString('en-IN');
        document.getElementById('valRight').innerText = "₹" + Math.round(rightVal).toLocaleString('en-IN');
        
        document.getElementById('valLeft').style.color = leftColor;
        document.getElementById('valRight').style.color = rightColor;
        document.getElementById('boxLeft').style.borderTopColor = leftColor;
        document.getElementById('boxRight').style.borderTopColor = rightColor;

        // Determine Winner
        document.getElementById('badgeLeft').innerHTML = "";
        document.getElementById('badgeRight').innerHTML = "";
        
        if (principal > 0 && years > 0) {
            if (leftVal > rightVal) {
                document.getElementById('badgeLeft').innerHTML = `<span class="win-badge" style="background:${leftColor}">Optimal Financial Choice</span>`;
            } else {
                document.getElementById('badgeRight').innerHTML = `<span class="win-badge" style="background:${rightColor}">Optimal Financial Choice</span>`;
            }
        }
    }

    // Run on load
    window.onload = function() {
        calculateROI();
    };
</script>
</body>
</html>