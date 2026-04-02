<?php
session_start();
include 'db_connect.php';

// Ensure user is logged in
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit();
}
$email = $_SESSION['user_email'];

// ==========================================
// 1. FREE GEMINI 2.5 FLASH VISION INTERCEPTOR
// ==========================================
if (isset($_FILES['receiptImage'])) {
    header('Content-Type: application/json');
    
    // YOUR ACTUAL GEMINI API KEY
    $api_key = "AIzaSyD60voItvBXOP_vVQV_mr9iV_BuwFsliN0"; 
    
    $file = $_FILES['receiptImage'];
    $mimeType = mime_content_type($file['tmp_name']);
    $imageData = base64_encode(file_get_contents($file['tmp_name']));

    $prompt = "You are an expert AI accountant auditing a handwritten Sales Invoice. 
    Your goal is to extract the absolute final grand total.
    Follow these strict rules:
    1. Scan the bottom right section of the document.
    2. Look SPECIFICALLY for the row labeled 'TOTAL AMOUNT DUE'.
    3. Extract the number written in that specific row.
    4. IGNORE the row labeled 'Amount: Net of Vat' or 'Less: VAT'.
    5. IGNORE the row labeled 'Add: VAT'.
    6. Determine the best category (Construction, Food, Travel, Shopping, Bills).
    7. Write a short 3-word description.
    You must output exactly and only a JSON object. Do not use markdown formatting.
    Example format: {\"amount\": 5895.00, \"category\": \"Construction\", \"description\": \"Hardware and Paint\"}";

    // Gemini 2.5 Flash endpoint
    $api_url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $api_key;

    $data = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt],
                    [
                        "inline_data" => [
                            "mime_type" => $mimeType,
                            "data" => $imageData
                        ]
                    ]
                ]
            ]
        ],
        "generationConfig" => [
            "responseMimeType" => "application/json"
        ]
    ];

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    // XAMPP SSL Bypass
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);

    if ($response) {
        $res_data = json_decode($response, true);
        if (isset($res_data['candidates'][0]['content']['parts'][0]['text'])) {
            $ai_text = $res_data['candidates'][0]['content']['parts'][0]['text'];
            echo trim($ai_text); 
        } else {
            echo json_encode(["error" => "AI could not read the image.", "raw" => $response]);
        }
    } else {
        echo json_encode(["error" => "Server connection failed."]);
    }
    exit(); 
}

// ==========================================
// 2. STANDARD FORM SUBMISSION 
// ==========================================
if (isset($_POST['add_expense_btn'])) {
    $amount = floatval($_POST['amount']);
    $cat_selection = $_POST['category_select'];
    $category = ($cat_selection == 'Custom') ? htmlspecialchars($_POST['custom_category_input']) : $cat_selection;
    $desc = htmlspecialchars($_POST['notes']); 
    $date = date('Y-m-d');

    $stmt = $conn->prepare("INSERT INTO expenses (user_email, amount, category, notes, date) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sdsss", $email, $amount, $category, $desc, $date);
    
    if($stmt->execute()){
        echo "<script>alert('Transaction Added Successfully!'); window.location.href='dashboard.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error adding transaction.');</script>";
    }
}

// ==========================================
// 3. FETCH SAFE BALANCE
// ==========================================
$user_q = $conn->query("SELECT salary FROM users WHERE email='$email'");
$base_salary = $user_q->fetch_assoc()['salary'] ?? 0;

$extra_q = $conn->query("SELECT SUM(amount) as t FROM extra_income WHERE user_email='$email'");
$extra_income = $extra_q->fetch_assoc()['t'] ?? 0;

$exp_q = $conn->query("SELECT SUM(amount) as t FROM expenses WHERE user_email='$email'");
$total_spent = $exp_q->fetch_assoc()['t'] ?? 0;

$safe_balance = ($base_salary + $extra_income) - $total_spent;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Transaction - FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        
        body { 
            background: radial-gradient(circle at 50% 0%, #1e3a8a 0%, #0f172a 50%, #020617 100%);
            color: #f8fafc; 
            font-family: 'Inter', sans-serif; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            margin: 0;
            padding: 40px 20px; /* FIXED: Added padding so the card doesn't hit the screen edges */
            box-sizing: border-box;
            overflow-y: auto; /* FIXED: Allows scrolling when the form gets tall */
        }

        .form-container { 
            background: rgba(30, 41, 59, 0.4); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 40px; 
            border-radius: 24px; 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            width: 100%; 
            max-width: 480px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.1); 
            position: relative;
            z-index: 10;
        }

        .top-back-btn {
            position: absolute;
            top: 25px;
            left: 25px;
            color: #94a3b8;
            font-size: 18px;
            text-decoration: none;
            transition: all 0.3s ease;
            background: rgba(15, 23, 42, 0.5);
            width: 40px;
            height: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .top-back-btn:hover {
            color: #fff;
            background: rgba(56, 189, 248, 0.2);
            border-color: #38bdf8;
            transform: scale(1.05);
            box-shadow: 0 0 15px rgba(56, 189, 248, 0.3);
        }

        .header { text-align: center; margin-bottom: 30px; margin-top: 10px;}
        
        .header h2 { 
            margin: 0 0 10px 0; 
            font-size: 26px; 
            font-weight: 700;
            background: linear-gradient(to right, #38bdf8, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header p { color: #94a3b8; font-size: 14px; margin: 0; }

        .limit-badge { 
            background: linear-gradient(90deg, rgba(6, 182, 212, 0.1) 0%, rgba(59, 130, 246, 0.1) 100%);
            color: #38bdf8; 
            padding: 12px 20px; 
            border-radius: 12px; 
            font-size: 14px; 
            font-weight: 600; 
            margin-bottom: 25px; 
            border: 1px solid rgba(56, 189, 248, 0.2); 
            display: flex; justify-content: space-between; align-items: center;
        }

        .ocr-section { text-align: center; margin-bottom: 25px; }
        .ocr-btn { 
            display: flex; align-items: center; justify-content: center; gap: 10px;
            background: rgba(15, 23, 42, 0.6); color: #38bdf8; padding: 18px; 
            border-radius: 16px; font-size: 15px; font-weight: 600; cursor: pointer; 
            transition: all 0.3s ease; width: 100%; border: 1px dashed rgba(56, 189, 248, 0.4); box-sizing: border-box;
        }
        .ocr-btn:hover { 
            background: rgba(56, 189, 248, 0.1); border-color: #38bdf8;
            transform: translateY(-2px); box-shadow: 0 10px 20px rgba(56, 189, 248, 0.15);
        }
        .ocr-btn i { font-size: 20px; animation: pulseGlow 2s infinite; }

        @keyframes pulseGlow {
            0% { text-shadow: 0 0 5px rgba(56,189,248,0.2); }
            50% { text-shadow: 0 0 15px rgba(56,189,248,0.8); }
            100% { text-shadow: 0 0 5px rgba(56,189,248,0.2); }
        }

        .scan-status { display: none; font-size: 13px; color: #94a3b8; margin-top: 15px; font-weight: 600; }
        
        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; color: #94a3b8; font-size: 12px; font-weight: 600; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .input-group input, .input-group select { 
            width: 100%; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); 
            padding: 14px 16px; border-radius: 12px; color: #f8fafc; outline: none; transition: all 0.3s ease; 
            font-size: 15px; box-sizing: border-box; font-family: 'Inter', sans-serif;
        }
        .input-group input:focus, .input-group select:focus { border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15); background: rgba(15, 23, 42, 0.8); }

        .currency-wrapper { position: relative; }
        .currency-wrapper i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .currency-wrapper input { padding-left: 35px; font-weight: 700; font-size: 18px; color: #10b981;}

        .warning-text { color: #f43f5e; font-size: 13px; margin-top: 8px; display: none; font-weight: 600; }
        
        .submit-btn { 
            width: 100%; padding: 16px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); 
            color: #fff; border: none; border-radius: 14px; font-weight: 700; font-size: 16px; cursor: pointer; 
            transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); margin-top: 10px;
        }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4); }

        select option { background: #0f172a; color: #fff; padding: 10px; }
    </style>
</head>
<body>

    <div class="form-container">
        <a href="dashboard.php" class="top-back-btn" title="Back to Dashboard">
            <i class="fa-solid fa-arrow-left"></i>
        </a>

        <div class="header">
            <h2>Add New Expense</h2>
            <p>Log a transaction manually or use the AI Scanner</p>
        </div>

        <div class="limit-badge">
            <span><i class="fa-solid fa-shield-halved"></i> Safe Balance</span> 
            <span style="font-weight: 800; font-size: 16px;">₹<?= number_format($safe_balance) ?></span>
        </div>

        <div class="ocr-section">
            <input type="file" id="receiptFile" accept="image/*" style="display: none;" onchange="simulateScan()">
            <label for="receiptFile" class="ocr-btn">
                <i class="fa-solid fa-wand-magic-sparkles"></i> 
                <span>AI Receipt Scanner</span>
            </label>
            <div id="scanStatus" class="scan-status">
                <i class="fa-solid fa-circle-notch fa-spin"></i> Analyzing with Gemini Vision...
            </div>
        </div>

        <form method="POST">
            <div class="input-group">
                <label>Amount Spent</label>
                <div class="currency-wrapper">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                    <input type="number" step="0.01" name="amount" id="modalAmount" placeholder="0.00" required onkeyup="validateModalBudget()">
                </div>
                <div id="modalWarning" class="warning-text">
                    <i class="fa-solid fa-triangle-exclamation"></i> Warning: This exceeds your remaining budget!
                </div>
            </div>

            <div class="input-group">
                <label>Category</label>
                <select name="category_select" id="catSelect" required onchange="toggleCustomCategory()">
                    <option value="" disabled selected>Select a category...</option>
                    <option value="Food">🍔 Food & Dining</option>
                    <option value="Travel">🚗 Travel & Transport</option>
                    <option value="Shopping">🛍️ Shopping</option>
                    <option value="Construction">🔨 Construction / Hardware</option>
                    <option value="Bills">💡 Bills & Utilities</option>
                    <option value="Education">📚 Education</option>
                    <option value="Health">🏥 Health & Medical</option>
                    <option value="Entertainment">🎬 Entertainment</option>
                    <option value="Custom" style="font-weight:bold; color:#38bdf8;">+ Custom / Other</option>
                </select>
                <input type="text" name="custom_category_input" id="customCatInput" placeholder="Enter custom category name..." style="display:none; margin-top:12px; border-color: #38bdf8;">
            </div>

            <div class="input-group">
                <label>Description</label>
                <input type="text" name="notes" id="descInput" placeholder="What did you buy?" required>
            </div>

            <button type="submit" name="add_expense_btn" id="modalSubmitBtn" class="submit-btn">
                Confirm Transaction
            </button>
        </form>
    </div>

    <script>
        const maxLimit = <?= $safe_balance ?>; 

        function validateModalBudget() {
            const input = document.getElementById('modalAmount');
            const warning = document.getElementById('modalWarning');
            const amount = parseFloat(input.value);

            if (amount > maxLimit) {
                input.style.borderColor = '#f43f5e';
                input.style.color = '#f43f5e';
                warning.style.display = 'block';
            } else {
                input.style.borderColor = 'rgba(255, 255, 255, 0.1)';
                input.style.color = '#10b981';
                warning.style.display = 'none';
            }
        }

        function toggleCustomCategory() {
            const select = document.getElementById('catSelect');
            const customInput = document.getElementById('customCatInput');
            if (select.value === 'Custom') {
                customInput.style.display = 'block'; customInput.required = true;
            } else {
                customInput.style.display = 'none'; customInput.required = false;
            }
        }

        async function simulateScan() {
            const fileInput = document.getElementById('receiptFile');
            const status = document.getElementById('scanStatus');
            const amountInput = document.getElementById('modalAmount');
            const descInput = document.getElementById('descInput');
            const catSelect = document.getElementById('catSelect');

            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                
                status.style.display = 'block';
                status.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Extracting data...';
                status.style.color = '#38bdf8';

                const formData = new FormData();
                formData.append('receiptImage', file); 

                try {
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });

                    const textResponse = await response.text();
                    console.log("RAW AI RESPONSE:", textResponse); 
                    const data = JSON.parse(textResponse);

                    if (data.error) throw new Error(data.error);

                    amountInput.value = data.amount;
                    descInput.value = data.description;
                    
                    if (Array.from(catSelect.options).some(opt => opt.value === data.category)) {
                        catSelect.value = data.category;
                    } else {
                        catSelect.value = 'Custom';
                        document.getElementById('customCatInput').style.display = 'block';
                        document.getElementById('customCatInput').value = data.category;
                    }
                    
                    status.innerHTML = `<i class="fa-solid fa-check-circle"></i> Successfully Scanned!`;
                    status.style.color = '#10b981'; 
                    
                    validateModalBudget();

                } catch (error) {
                    console.error("Scanner Error:", error);
                    status.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Could not read image perfectly.';
                    status.style.color = '#f43f5e'; 
                }
            }
        }
    </script>
</body>
</html>