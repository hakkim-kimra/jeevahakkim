<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['reset_email'])) { header("Location: forgot_password.php"); exit(); }
$email = $_SESSION['reset_email'];

if (isset($_POST['reset_pass'])) {
    $otp_input = $_POST['otp'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if ($new_pass !== $confirm_pass) {
        echo "<script>alert('Passwords do not match!');</script>";
    } else {
        // Verify OTP
        $check = $conn->query("SELECT * FROM users WHERE email='$email' AND reset_token='$otp_input'");
        
        if ($check->num_rows > 0) {
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password='$hashed_pass', reset_token=NULL WHERE email='$email'");
            session_unset(); 
            echo "<script>alert('Success! Your password has been updated.'); window.location.href='index.php';</script>";
        } else {
            echo "<script>alert('Invalid OTP Code. Please try again.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Montserrat:wght@700;800&display=swap');
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            background: #0f172a; 
            font-family: 'Inter', sans-serif; 
            height: 100vh; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            overflow: hidden; 
        }

        .card {
            background: rgba(30, 41, 59, 0.7); 
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1); 
            padding: 50px; 
            border-radius: 24px;
            width: 100%; 
            max-width: 450px; 
            text-align: center; 
            color: #fff;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

        .icon-circle {
            width: 70px; height: 70px; 
            background: rgba(34, 197, 94, 0.1); 
            border-radius: 50%; 
            display: flex; justify-content: center; align-items: center; 
            margin: 0 auto 20px; 
            color: #22c55e; font-size: 28px; 
            border: 1px solid rgba(34, 197, 94, 0.3);
            box-shadow: 0 0 20px rgba(34, 197, 94, 0.2);
        }

        h1 { font-family: 'Montserrat', sans-serif; font-size: 24px; margin-bottom: 10px; letter-spacing: -0.5px; }
        p.desc { color: #94a3b8; font-size: 14px; margin-bottom: 30px; line-height: 1.5; }

        .input-group { position: relative; margin-bottom: 20px; text-align: left; }
        
        .input-group i { 
            position: absolute; left: 18px; top: 50%; transform: translateY(-50%); 
            color: #64748b; transition: 0.3s; z-index: 10;
        }
        
        input { 
            width: 100%; 
            background: #0f172a; 
            border: 1px solid #334155; 
            padding: 16px 16px 16px 50px; /* Space for icon */
            border-radius: 12px; 
            color: #fff; 
            font-size: 15px; 
            outline: none; 
            transition: 0.3s; 
        }

        input:focus { border-color: #22c55e; box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15); }
        input:focus + i { color: #22c55e; }

        button { 
            width: 100%; 
            padding: 16px; 
            background: linear-gradient(135deg, #22c55e, #10b981); 
            color: #fff; 
            border: none; 
            border-radius: 12px; 
            font-weight: 700; 
            font-size: 15px; 
            cursor: pointer; 
            transition: 0.3s; 
            font-family: 'Montserrat', sans-serif; 
            letter-spacing: 0.5px;
            box-shadow: 0 10px 20px rgba(34, 197, 94, 0.3);
        }

        button:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(34, 197, 94, 0.4); }
    </style>
</head>
<body>

    <div class="card">
        <div class="icon-circle"><i class="fa-solid fa-shield-check"></i></div>
        <h1>Reset Password</h1>
        <p class="desc">Identity Verified for <b><?= htmlspecialchars($email) ?></b>. Create a strong new password.</p>
        
        <form method="POST">
            <div class="input-group">
                <i class="fa-solid fa-hashtag"></i>
                <input type="text" name="otp" placeholder="Enter 6-Digit OTP Code" required>
            </div>
            
            <div class="input-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="new_password" placeholder="New Password" required>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-check-double"></i>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            </div>

            <button type="submit" name="reset_pass">Update Credentials</button>
        </form>
    </div>

</body>
</html>