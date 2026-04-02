<?php
session_start();
include 'db_connect.php';

// LOAD PHPMAILER
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Ensure these point to your actual folders
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

if (isset($_POST['send_code'])) {
    $email = $conn->real_escape_string($_POST['email']);
    
    // Check if email exists in database
    $check = $conn->query("SELECT * FROM users WHERE email='$email'");

    if ($check->num_rows > 0) {
        $otp = rand(100000, 999999);
        // Save OTP to Database
        $conn->query("UPDATE users SET reset_token='$otp' WHERE email='$email'");
        
        // Save email to session for the next page
        $_SESSION['reset_email'] = $email;

        // --- SEND EMAIL LOGIC ---
        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            
            // ---------------------------------------------------
            // 👇 UPDATE THESE TWO LINES WITH YOUR DETAILS 👇
            // ---------------------------------------------------
            $mail->Username   = 'hakkimkhan677@gmail.com'; // REPLACE THIS
            $mail->Password   = 'ihlv bvkv wybq abxe';       // REPLACE WITH YOUR 16-DIGIT APP PASSWORD
            // ---------------------------------------------------

            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // Recipients
            $mail->setFrom('no-reply@fintrackpro.com', 'FinTrack Security');
            $mail->addAddress($email);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Your Secure Reset Code';
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; padding: 20px; background: #f4f4f4;'>
                    <div style='background: #fff; padding: 20px; border-radius: 10px; text-align: center;'>
                        <h2 style='color: #06b6d4;'>Password Reset Request</h2>
                        <p>Use the code below to reset your FinTrackPro password.</p>
                        <h1 style='letter-spacing: 5px; background: #0f172a; color: #fff; padding: 10px; display: inline-block; border-radius: 5px;'>$otp</h1>
                        <p style='color: #999; font-size: 12px; margin-top: 20px;'>If you did not request this, please ignore this email.</p>
                    </div>
                </div>";

            $mail->send();
            
            echo "<script>
                alert('Secure code sent to your email!');
                window.location.href='reset_code.php';
            </script>";
            
        } catch (Exception $e) {
            echo "<script>alert('Message could not be sent. Mailer Error: {$mail->ErrorInfo}');</script>";
        }

    } else {
        echo "<script>alert('No account found with that email.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password | FinTrackPro</title>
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
            background: rgba(6,182,212,0.1); 
            border-radius: 50%; 
            display: flex; justify-content: center; align-items: center; 
            margin: 0 auto 20px; 
            color: #06b6d4; font-size: 28px; 
            border: 1px solid rgba(6,182,212,0.3);
            box-shadow: 0 0 20px rgba(6,182,212,0.2);
        }

        h1 { font-family: 'Montserrat', sans-serif; font-size: 24px; margin-bottom: 10px; letter-spacing: -0.5px; }
        p.desc { color: #94a3b8; font-size: 14px; margin-bottom: 30px; line-height: 1.5; }

        .input-group { position: relative; margin-bottom: 20px; text-align: left; }
        
        .input-group i { 
            position: absolute; left: 18px; top: 50%; transform: translateY(-50%); 
            color: #64748b; transition: 0.3s;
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

        input:focus { border-color: #06b6d4; box-shadow: 0 0 0 3px rgba(6,182,212,0.15); }
        input:focus + i { color: #06b6d4; } /* Highlight icon on focus */

        button { 
            width: 100%; 
            padding: 16px; 
            background: linear-gradient(135deg, #06b6d4, #3b82f6); 
            color: #fff; 
            border: none; 
            border-radius: 12px; 
            font-weight: 700; 
            font-size: 15px; 
            cursor: pointer; 
            transition: 0.3s; 
            font-family: 'Montserrat', sans-serif; 
            letter-spacing: 0.5px;
            box-shadow: 0 10px 20px rgba(6,182,212,0.3);
        }

        button:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(6,182,212,0.4); }

        .back-link { 
            display: inline-block; 
            margin-top: 25px; 
            color: #94a3b8; 
            text-decoration: none; 
            font-size: 13px; 
            font-weight: 600; 
            transition: 0.3s; 
        }
        .back-link:hover { color: #fff; }
    </style>
</head>
<body>

    <div class="card">
        <div class="icon-circle"><i class="fa-solid fa-lock"></i></div>
        <h1>Forgot Password?</h1>
        <p class="desc">Don't worry! It happens. Please enter the email associated with your account.</p>
        
        <form method="POST">
            <div class="input-group">
                <i class="fa-solid fa-envelope"></i>
                <input type="email" name="email" placeholder="Enter your email" required>
            </div>
            <button type="submit" name="send_code">Send Secure Code</button>
        </form>
        
        <a href="index.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Login</a>
    </div>

</body>
</html>