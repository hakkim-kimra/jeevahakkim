<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_email'])) { header("Location: index.php"); exit(); }

// 1. GET MONTH (Default to Current)
$selected_month = isset($_POST['month']) ? $_POST['month'] : date('n');
$month_name = date('F', mktime(0, 0, 0, $selected_month, 10));

// 2. REAL-WORLD MULTI-CULTURAL DATA (2026 Context)
$seasonal_data = [
    1 => [
        "event" => "Pongal & New Year",
        "icon" => "fa-wheat-awn",
        "color" => "#ca8a04", // Gold
        "burn_items" => "New Clothes, Sugarcane, Turmeric, Travel to Native",
        "risk" => 30,
        "impact" => "High",
        "advice" => "<b>Harvest Season:</b> Major spending on family gifts and travel. Plan your return tickets early to save money."
    ],
    2 => [
        "event" => "Ramzan (Fasting Begins)",
        "icon" => "fa-moon",
        "color" => "#10b981", // Islamic Green
        "burn_items" => "Fruits, Dates, Non-Veg (Iftar), Charity",
        "risk" => 20,
        "impact" => "Medium",
        "advice" => "<b>Holy Month:</b> Daily Iftar expenses will increase. Grocery bills for fruits and meat will go up. Plan for charity (Sadaqah)."
    ],
    3 => [
        "event" => "Eid-ul-Fitr & Tax End",
        "icon" => "fa-mosque",
        "color" => "#059669", // Dark Green
        "burn_items" => "New Clothes, Zakat (Charity), Biryani Feast, Tax Planning",
        "risk" => 15,
        "impact" => "high",
        "advice" => "<b>Double Impact:</b> It's Eid celebrations AND Financial Year End. You need cash for Zakat/Gifts and also for Tax investments."
    ],
    4 => [
        "event" => "Chithirai Thiruvizha",
        "icon" => "fa-om",
        "color" => "#eab308", // Yellow
        "burn_items" => "Temple Donations, Lord Kallazhagar Entry, Gold",
        "risk" => 18,
        "impact" => "medium",
        "advice" => "<b>Madurai Special:</b> The city never sleeps this month. Expect heavy spending on guests, temple offerings, and street food."
    ],
    5 => [
        "event" => "Bakrid (Eid-ul-Adha) & Summer",
        "icon" => "fa-hands-praying",
        "color" => "#f97316", // Orange
        "burn_items" => "Qurbani (Goat/Share), AC Electricity Bills, Vacation",
        "risk" => 15,
        "impact" => "high",
        "advice" => "<b>High Burn:</b> Qurbani shares cost thousands. Plus, the Agni Natchathiram heat will double your electricity bill."
    ],
    6 => [
        "event" => "School/College Reopening",
        "icon" => "fa-graduation-cap",
        "color" => "#2563eb", // Blue
        "burn_items" => "School Fees, Books, Uniforms, Bus Pass",
        "risk" => 25,
        "impact" => "High",
        "advice" => "<b>Education Priority:</b> This is the most expensive month for students/parents. Pause all entertainment spending."
    ],
    7 => [
        "event" => "Aadi Sale & Moharram",
        "icon" => "fa-tags",
        "color" => "#ec4899", // Pink
        "burn_items" => "Clothes, Electronics (Discount Shopping)",
        "risk" => 18,
        "impact" => "low",
        "advice" => "<b>Sale Trap:</b> Shops offer discounts to clear stock. Only buy what you actually need, don't fall for the '50% Off' trap."
    ],
    8 => [
        "event" => "Aadi Perukku & Onam",
        "icon" => "fa-water",
        "color" => "#06b6d4", // Cyan
        "burn_items" => "Jewellery, Family Outings, Feast",
        "risk" => 15,
        "impact" => "Medium",
        "advice" => "<b>Cultural Month:</b> Aadi 18 invites family gatherings by the river/home. Food expenses will be slightly higher."
    ],
    9 => [
        "event" => "Vinayagar Chaturthi & Milad",
        "icon" => "fa-elephant",
        "color" => "#6366f1", // Indigo
        "burn_items" => "Clay Idols, Pooja Items, Kozhukattai, Sweets",
        "risk" => 17,
        "impact" => "Low",
        "advice" => "<b>Devotional Month:</b> Expenses are mostly on puja items and small celebrations. Relatively safe for your wallet."
    ],
    10 => [
        "event" => "Ayudha Puja & Dussehra",
        "icon" => "fa-hammer",
        "color" => "#a855f7", // Purple
        "burn_items" => "Vehicle Service, Painting/Cleaning, Pori, Gifts",
        "risk" => 14,
        "impact" => "High",
        "advice" => "<b>Maintenance Cost:</b> You will spend on cleaning homes and servicing bikes/cars. Set aside ₹3,000 for repairs."
    ],
    11 => [
        "event" => "Deepavali (Diwali)",
        "icon" => "fa-fire",
        "color" => "#ef4444", // Red
        "burn_items" => "Crackers, Gold, Silk Sarees, Sweets, Meat",
        "risk" => 30,
        "impact" => "high",
        "advice" => "<b>FESTIVAL OF LIGHTS:</b> The #1 expense event. Crackers and Clothes will drain your savings if you didn't plan ahead."
    ],
    12 => [
        "event" => "Christmas & Year End",
        "icon" => "fa-snowflake",
        "color" => "#14b8a6", // Teal
        "burn_items" => "Cakes, Church Donations, New Year Parties",
        "risk" => 20,
        "impact" => "High",
        "advice" => "<b>Celebration Mode:</b> Christmas feasts and New Year parties are costly. Keep cash aside for January's dry spell."
    ]
];

$data = $seasonal_data[$selected_month];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seasonal Forecast | FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Montserrat:wght@500;700;800&display=swap');
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body { background: #0f172a; color: #fff; font-family: 'Inter', sans-serif; }
        
        /* SIDEBAR (Consistent) */
        .sidebar { position: fixed; top: 0; left: 0; width: 260px; height: 100vh; background: #1e293b; padding: 30px 20px; display: flex; flex-direction: column; border-right: 1px solid #334155; }
        .brand { font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 800; margin-bottom: 50px; display: flex; align-items: center; gap: 12px; color: #fff; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; }
        .nav-link:hover { background: rgba(6, 182, 212, 0.1); color: #06b6d4; }
        
        .main { margin-left: 260px; padding: 40px; min-height: 100vh; }

        /* HEADER */
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .title h1 { font-family: 'Montserrat', sans-serif; font-size: 28px; }
        .title p { color: #94a3b8; font-size: 14px; margin-top: 5px; }

        .month-selector select {
            background: #1e293b; color: #fff; padding: 12px 20px; border: 1px solid #334155;
            border-radius: 10px; font-size: 14px; cursor: pointer; outline: none;
        }

        /* ANALYTICS GRID */
        .analysis-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }

        /* LEFT CARD: VISUAL */
        .visual-card {
            background: linear-gradient(135deg, <?= $data['color'] ?> 0%, #1e293b 100%);
            border-radius: 24px; padding: 40px; text-align: center; position: relative; overflow: hidden;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3); display: flex; flex-direction: column; justify-content: center; height: 400px;
        }
        .huge-icon { font-size: 120px; color: rgba(255,255,255,0.9); margin-bottom: 20px; filter: drop-shadow(0 10px 20px rgba(0,0,0,0.2)); }
        .bg-icon { position: absolute; font-size: 300px; color: rgba(255,255,255,0.05); top: -50px; left: -50px; transform: rotate(-20deg); }
        .event-badge { background: rgba(0,0,0,0.3); padding: 5px 15px; border-radius: 20px; display: inline-block; font-size: 12px; font-weight: 700; text-transform: uppercase; margin-bottom: 15px; backdrop-filter: blur(5px); }

        /* RIGHT CARD: DATA */
        .data-card {
            background: #1e293b; border: 1px solid #334155; border-radius: 24px; padding: 40px;
            display: flex; flex-direction: column; justify-content: center;
        }
        
        .stat-row { margin-bottom: 30px; }
        .label { color: #94a3b8; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
        .value { font-size: 18px; font-weight: 600; color: #fff; line-height: 1.5; }

        /* BURN METER */
        .burn-meter { height: 12px; background: #0f172a; border-radius: 10px; overflow: hidden; margin-top: 10px; }
        .burn-fill { height: 100%; width: 0%; background: <?= $data['color'] ?>; border-radius: 10px; animation: fill 1s forwards 0.5s; box-shadow: 0 0 15px <?= $data['color'] ?>; }

        /* AI ADVICE */
        .advice-box {
            background: rgba(15, 23, 42, 0.5); border-left: 4px solid <?= $data['color'] ?>;
            padding: 20px; border-radius: 12px; font-size: 14px; color: #cbd5e1; line-height: 1.6;
            margin-top: 10px; display: flex; gap: 15px;
        }

        @keyframes fill { to { width: <?= $data['risk'] ?>%; } }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main">
        
        <div class="page-header">
            <div class="title">
                <h1>Seasonal Burn Rate</h1>
                <p>AI-Predicted Expense Spikes based on Indian Festivals (2026).</p>
            </div>
            
            <form method="POST" class="month-selector">
                <select name="month" onchange="this.form.submit()">
                    <?php
                    for($m=1; $m<=12; $m++){
                        $sel = ($m == $selected_month) ? 'selected' : '';
                        echo "<option value='$m' $sel>" . date('F', mktime(0,0,0,$m, 10)) . "</option>";
                    }
                    ?>
                </select>
            </form>
        </div>

        <div class="analysis-grid">
            
            <div class="visual-card">
                <i class="fa-solid <?= $data['icon'] ?> bg-icon"></i>
                <div><span class="event-badge"><?= $month_name ?> Forecast</span></div>
                <i class="fa-solid <?= $data['icon'] ?> huge-icon"></i>
                <h2 style="font-family:'Montserrat'; font-size: 28px; font-weight:800;"><?= $data['event'] ?></h2>
            </div>

            <div class="data-card">
                
                <div class="stat-row">
                    <div class="label">Primary Burn Items (Expenses)</div>
                    <div class="value"><?= $data['burn_items'] ?></div>
                </div>

                <div class="stat-row">
                    <div style="display:flex; justify-content:space-between;">
                        <div class="label">Financial Risk Level</div>
                        <div class="label" style="color: <?= $data['color'] ?>"><?= $data['impact'] ?> (<?= $data['risk'] ?>%)</div>
                    </div>
                    <div class="burn-meter">
                        <div class="burn-fill"></div>
                    </div>
                </div>

                <div class="advice-box">
                    <i class="fa-solid fa-robot" style="font-size: 20px; color: <?= $data['color'] ?>; margin-top: 2px;"></i>
                    <div><?= $data['advice'] ?></div>
                </div>

            </div>
        </div>

    </div>

</body>
</html>