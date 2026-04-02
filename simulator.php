<?php
session_start();
include 'db_connect.php';

// Ensure user is logged in
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit();
}
$email = $_SESSION['user_email'];

// --- FETCH DYNAMIC INCOME FOR AI MATH ---
$user_q = $conn->query("SELECT salary FROM users WHERE email='$email'");
$base_salary = floatval($user_q->fetch_assoc()['salary'] ?? 0);

$extra_q = $conn->query("SELECT SUM(amount) as t FROM extra_income WHERE user_email='$email'");
$total_extra = floatval($extra_q->fetch_assoc()['t'] ?? 0);

// AI automatically factors in side-hustles and extra income!
$total_income = $base_salary + $total_extra;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Strategic Planner - FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        body { 
            background: #0f172a; 
            color: #f8fafc; 
            font-family: 'Inter', sans-serif; 
            display: flex; 
            justify-content: center; 
            padding: 40px 20px;
            box-sizing: border-box;
            min-height: 100vh;
            margin: 0;
            overflow-y: auto;
        }

        .main-wrapper {
            width: 100%;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .top-back-btn {
            position: absolute; top: 25px; left: 25px; color: #94a3b8; font-size: 16px; text-decoration: none;
            background: #1e293b; width: 36px; height: 36px; display: flex; justify-content: center;
            align-items: center; border-radius: 8px; border: 1px solid #334155; transition: 0.2s;
        }
        .top-back-btn:hover { color: #fff; background: #334155; }

        .header { text-align: center; margin-top: 10px; margin-bottom: 10px; }
        .header h2 { margin: 0 0 8px 0; font-size: 24px; font-weight: 700; color: #f8fafc; letter-spacing: -0.5px; }
        .header p { color: #94a3b8; font-size: 14px; margin: 0; }

        /* ACTIVE GOAL PINNED TO TOP */
        #topActiveGoal { display: none; background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.05) 100%); border: 1px solid #10b981; padding: 25px; border-radius: 16px; position: relative; animation: slideDown 0.4s ease-out; }
        .active-badge { position: absolute; top: -12px; left: 25px; background: #10b981; color: #fff; font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 20px; text-transform: uppercase; letter-spacing: 1px; box-shadow: 0 4px 10px rgba(16,185,129,0.3); }
        .goal-details { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 10px; }
        .goal-name { font-size: 22px; font-weight: 700; color: #f8fafc; margin-bottom: 5px; }
        .goal-cost { font-size: 14px; color: #94a3b8; }
        .eta-box { text-align: right; }
        .eta-label { font-size: 12px; color: #94a3b8; text-transform: uppercase; font-weight: 600; margin-bottom: 4px; }
        .eta-val { font-size: 24px; font-weight: 800; color: #10b981; }
        .dynamic-note { font-size: 13px; color: #cbd5e1; margin-top: 20px; padding-top: 15px; border-top: 1px dashed rgba(16, 185, 129, 0.3); display: flex; align-items: center; gap: 8px; }
        .remove-btn { position: absolute; top: 15px; right: 15px; color: #f43f5e; background: transparent; border: none; cursor: pointer; font-size: 14px; transition: 0.2s; }
        .remove-btn:hover { color: #e11d48; transform: scale(1.1); }

        /* PREDICTOR FORM CARD */
        .predictor-container { background: #1e293b; padding: 35px; border-radius: 16px; border: 1px solid #334155; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3); }
        
        .income-badge { background: #0f172a; padding: 15px 20px; border-radius: 10px; font-size: 14px; font-weight: 500; margin-bottom: 25px; border: 1px solid #334155; display: flex; justify-content: space-between; align-items: center; }
        .income-badge span.label { color: #94a3b8; }
        .income-badge span.value { color: #0ea5e9; font-weight: 700; font-size: 16px; }

        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; color: #cbd5e1; font-size: 13px; font-weight: 600; margin-bottom: 8px; }
        .input-group input { width: 100%; background: #0f172a; border: 1px solid #334155; padding: 14px 16px; border-radius: 8px; color: #f8fafc; outline: none; transition: 0.2s; font-size: 15px; box-sizing: border-box; }
        .input-group input:focus { border-color: #0ea5e9; }

        .analyze-btn { width: 100%; padding: 15px; background: #0ea5e9; color: #fff; border: none; border-radius: 8px; font-weight: 600; font-size: 15px; cursor: pointer; transition: 0.2s; margin-top: 5px; }
        .analyze-btn:hover { background: #0284c7; }

        /* AI FEEDBACK SECTION */
        #aiFeedbackSection { display: none; margin-top: 25px; animation: fadeIn 0.3s ease-out; }
        
        .warning-box { background: rgba(244, 63, 94, 0.1); border-left: 4px solid #f43f5e; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: none; }
        .warning-box strong { color: #f43f5e; font-size: 14px; display: block; margin-bottom: 5px; }
        .warning-box p { color: #cbd5e1; font-size: 13px; margin: 0; line-height: 1.5; }

        .ai-message { background: #0f172a; border: 1px solid #334155; padding: 20px; border-radius: 12px; font-size: 14px; line-height: 1.6; color: #cbd5e1; margin-bottom: 25px; }
        .ai-message b { color: #f8fafc; }
        .ai-message .highlight { color: #0ea5e9; font-weight: 700; }
        
        .action-buttons { display: flex; gap: 12px; justify-content: center; }
        .btn-yes { flex: 1; padding: 12px; background: #10b981; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-yes:hover { background: #059669; }
        .btn-no { flex: 1; padding: 12px; background: transparent; color: #f8fafc; border: 1px solid #475569; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-no:hover { background: #334155; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <a href="dashboard.php" class="top-back-btn" title="Back to Dashboard"><i class="fa-solid fa-arrow-left"></i></a>

    <div class="main-wrapper">
        <div class="header">
            <h2>AI Strategic Planner</h2>
            <p>Dynamic forecasting based on your total income</p>
        </div>

        <div id="topActiveGoal">
            <div class="active-badge"><i class="fa-solid fa-thumbtack"></i> Active Target</div>
            <button class="remove-btn" onclick="clearGoal()" title="Remove Goal"><i class="fa-solid fa-trash"></i></button>
            
            <div class="goal-details">
                <div>
                    <div class="goal-name" id="displayGoalName">...</div>
                    <div class="goal-cost">Target Amount: <span style="color:#f8fafc; font-weight:600;" id="displayGoalCost">...</span></div>
                </div>
                <div class="eta-box">
                    <div class="eta-label">Estimated Timeline</div>
                    <div class="eta-val" id="displayGoalEta">...</div>
                </div>
            </div>
            
            <div class="dynamic-note">
                <i class="fa-solid fa-bolt" style="color:#eab308;"></i>
                <span id="dynamicMessage">Monitoring income...</span>
            </div>
        </div>

        <div class="predictor-container">
            <div class="income-badge">
                <span class="label"><i class="fa-solid fa-wallet"></i> Total Registered Income</span> 
                <span class="value" id="displayTotalIncome">₹<?= number_format($total_income, 2) ?></span>
            </div>

            <div id="inputSection">
                <div class="input-group">
                    <label>What is your new financial target?</label>
                    <input type="text" id="goalName" placeholder="e.g., Buy a Car, Emergency Fund" required>
                </div>
                <div class="input-group">
                    <label>Total Estimated Cost (₹)</label>
                    <input type="number" id="goalAmount" placeholder="e.g., 250000" required>
                </div>
                <button class="analyze-btn" onclick="analyzeGoal()">
                    <i class="fa-solid fa-microchip"></i> Calculate Trajectory
                </button>
            </div>

            <div id="aiFeedbackSection">
                
                <div class="warning-box" id="aiWarningBox">
                    <strong><i class="fa-solid fa-triangle-exclamation"></i> AI Strategic Warning</strong>
                    <p id="warningText"></p>
                </div>

                <div class="ai-message" id="aiMessageText"></div>
                
                <div class="action-buttons">
                    <button class="btn-yes" id="commitBtn" onclick="confirmProduct(true)">Commit to Strategy</button>
                    <button class="btn-no" onclick="confirmProduct(false)">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // PHP variables injected into JS
        const totalIncome = <?= $total_income ?>;
        const aiSavingsRate = totalIncome * 0.20; // Internal standard 20% calculation

        window.onload = function() {
            renderActiveGoal();
        };

        function analyzeGoal() {
            const name = document.getElementById('goalName').value.trim();
            const amount = parseFloat(document.getElementById('goalAmount').value);

            if (name === "" || isNaN(amount) || amount <= 0) {
                alert("Please enter a valid target name and estimated cost.");
                return;
            }

            const inputSection = document.getElementById('inputSection');
            const feedbackSection = document.getElementById('aiFeedbackSection');
            const messageBox = document.getElementById('aiMessageText');
            const warningBox = document.getElementById('aiWarningBox');
            const commitBtn = document.getElementById('commitBtn');

            // Reset UI states
            warningBox.style.display = 'none';

            if (totalIncome <= 0) {
                messageBox.innerHTML = `Your total registered income is currently <b>₹0</b>. The AI requires a stable income stream to forecast a savings strategy. Please log your salary or extra income first.`;
                commitBtn.style.display = 'none';
            } else {
                const monthsRequired = Math.ceil(amount / aiSavingsRate);
                
                // CHECK FOR EXISTING GOAL TO TRIGGER WARNING
                const existingGoalJSON = localStorage.getItem('fintrack_predictor_goal');
                if (existingGoalJSON) {
                    const existingGoal = JSON.parse(existingGoalJSON);
                    warningBox.style.display = 'block';
                    document.getElementById('warningText').innerText = `You are already committed to saving for the "${existingGoal.name}". Attempting to add the "${name}" right now will split your finances and severely delay your progress. If you proceed, this new target will REPLACE your old one.`;
                    commitBtn.innerText = "Replace Current Target";
                } else {
                    commitBtn.innerText = "Commit to Strategy";
                }

                messageBox.innerHTML = `Based on your total dynamic income, the AI recommends a strict monthly allocation of <span class="highlight">₹${aiSavingsRate.toLocaleString('en-IN')}</span> towards this target.<br><br>
                If you follow this optimal trajectory, you will successfully reach your goal for the <b>${name}</b> in exactly <span class="highlight">${monthsRequired} month(s)</span>.`;
                commitBtn.style.display = 'block';
            }

            inputSection.style.display = 'none';
            feedbackSection.style.display = 'block';
        }

        function confirmProduct(isYes) {
            const feedbackSection = document.getElementById('aiFeedbackSection');
            const inputSection = document.getElementById('inputSection');

            if (isYes) {
                // Save clean data object to LocalStorage
                const goalData = {
                    name: document.getElementById('goalName').value,
                    amount: parseFloat(document.getElementById('goalAmount').value)
                };
                localStorage.setItem('fintrack_predictor_goal', JSON.stringify(goalData));
                
                // Reset form and update UI
                document.getElementById('goalName').value = '';
                document.getElementById('goalAmount').value = '';
                feedbackSection.style.display = 'none';
                inputSection.style.display = 'block';
                
                renderActiveGoal();
            } else {
                // Cancel
                document.getElementById('goalName').value = '';
                document.getElementById('goalAmount').value = '';
                feedbackSection.style.display = 'none';
                inputSection.style.display = 'block';
            }
        }

        function renderActiveGoal() {
            const savedDataJSON = localStorage.getItem('fintrack_predictor_goal');
            const topBanner = document.getElementById('topActiveGoal');

            if (savedDataJSON) {
                const goal = JSON.parse(savedDataJSON);
                topBanner.style.display = 'block';
                
                document.getElementById('displayGoalName').innerText = goal.name;
                document.getElementById('displayGoalCost').innerText = "₹" + goal.amount.toLocaleString('en-IN');
                
                // DYNAMIC MATH: Recalculates every time page loads!
                if (totalIncome > 0) {
                    const months = Math.ceil(goal.amount / aiSavingsRate);
                    document.getElementById('displayGoalEta').innerText = months + " Months";
                    document.getElementById('dynamicMessage').innerHTML = `Tracking based on dynamic income. Current allocation: <b>₹${aiSavingsRate.toLocaleString('en-IN')}/mo</b>. Increasing extra income will automatically lower this ETA.`;
                } else {
                    document.getElementById('displayGoalEta').innerText = "Paused";
                    document.getElementById('dynamicMessage').innerHTML = `Income is ₹0. Add income to resume tracking timeline.`;
                }
            } else {
                topBanner.style.display = 'none';
            }
        }

        function clearGoal() {
            if(confirm("Are you sure you want to drop this financial target?")) {
                localStorage.removeItem('fintrack_predictor_goal');
                renderActiveGoal();
            }
        }
    </script>
</body>
</html>