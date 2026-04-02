<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily IQ Challenge - FinTrackPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap');
        
        /* Aurora Glassmorphism Theme */
        body { 
            background-color: #09090b; /* Deep almost-black */
            color: #f8fafc; 
            font-family: 'Outfit', sans-serif; 
            padding: 40px 20px; min-height: 100vh; margin: 0; 
            display: flex; justify-content: center; align-items: center; 
            overflow-x: hidden; position: relative;
        }

        /* Animated Background Orbs */
        .orb-1, .orb-2 {
            position: absolute; border-radius: 50%; filter: blur(120px); z-index: -1; animation: float 10s infinite alternate ease-in-out;
        }
        .orb-1 { width: 400px; height: 400px; background: rgba(139, 92, 246, 0.4); top: -100px; left: -100px; }
        .orb-2 { width: 350px; height: 350px; background: rgba(6, 182, 212, 0.4); bottom: -50px; right: -50px; animation-delay: -5s; }

        .container { width: 100%; max-width: 650px; position: relative; z-index: 10; }
        
        .top-back-btn { position: absolute; top: -50px; left: 0px; color: #cbd5e1; font-size: 20px; text-decoration: none; width: 45px; height: 45px; display: flex; justify-content: center; align-items: center; border-radius: 50%; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); transition: 0.3s; }
        .top-back-btn:hover { background: #fff; color: #09090b; transform: scale(1.1); }

        /* The Frosted Glass Card */
        .glass-card { 
            background: rgba(24, 24, 27, 0.6); 
            backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255,255,255,0.08); 
            padding: 40px; border-radius: 32px; 
            box-shadow: 0 30px 60px rgba(0,0,0,0.4), inset 0 1px 0 rgba(255,255,255,0.1); 
        }

        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 20px; }
        .header-title { display: flex; flex-direction: column; }
        .badge { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; color: #06b6d4; margin-bottom: 5px; display: flex; align-items: center; gap: 8px; }
        .title-text { font-size: 28px; font-weight: 800; margin: 0; }
        .date-display { font-size: 14px; color: #94a3b8; font-weight: 500; background: rgba(255,255,255,0.05); padding: 8px 16px; border-radius: 20px; }

        .question-text { font-size: 22px; font-weight: 600; line-height: 1.5; margin-bottom: 30px; color: #f8fafc; }

        /* Modern Option Buttons */
        .options-grid { display: flex; flex-direction: column; gap: 12px; }
        .option-btn { 
            background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1); 
            color: #e2e8f0; padding: 20px 24px; border-radius: 20px; 
            font-size: 16px; font-weight: 500; font-family: 'Outfit', sans-serif;
            text-align: left; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
            display: flex; align-items: center; justify-content: space-between; 
        }
        .option-btn:hover { background: rgba(255,255,255,0.08); transform: translateY(-2px); border-color: rgba(255,255,255,0.2); }
        
        /* Correct/Wrong Feedback States */
        .option-btn.correct { background: rgba(16, 185, 129, 0.15); border-color: #10b981; color: #10b981; pointer-events: none; }
        .option-btn.wrong { background: rgba(244, 63, 94, 0.15); border-color: #f43f5e; color: #f43f5e; pointer-events: none; }
        .option-btn.disabled { opacity: 0.4; pointer-events: none; }

        /* Explanation Box */
        .explanation-box { 
            margin-top: 25px; padding: 25px; border-radius: 20px; 
            background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05);
            display: none; animation: slideUp 0.4s ease forwards; opacity: 0; transform: translateY(20px);
        }
        .exp-title { font-size: 16px; font-weight: 700; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .success .exp-title { color: #10b981; }
        .error .exp-title { color: #f43f5e; }
        .exp-text { font-size: 15px; color: #cbd5e1; line-height: 1.6; }

        /* Action Buttons */
        .action-btn { 
            width: 100%; padding: 20px; border: none; border-radius: 20px; 
            font-weight: 700; font-size: 16px; font-family: 'Outfit', sans-serif;
            cursor: pointer; transition: 0.3s; margin-top: 25px; display: none; 
            background: #fff; color: #09090b; box-shadow: 0 10px 20px rgba(255,255,255,0.1);
        }
        .action-btn:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(255,255,255,0.2); }

        @keyframes float { 0% { transform: translate(0, 0); } 100% { transform: translate(30px, 30px); } }
        @keyframes slideUp { to { opacity: 1; transform: translateY(0); } }

    </style>
</head>
<body>

<div class="orb-1"></div>
<div class="orb-2"></div>

<div class="container">
    <a href="dashboard.php" class="top-back-btn" title="Back to Dashboard"><i class="fa-solid fa-arrow-left"></i></a>

    <div class="glass-card">
        <div class="header">
            <div class="header-title">
                <span class="badge" id="modeBadge"><i class="fa-solid fa-calendar-day"></i> Daily Challenge</span>
                <h1 class="title-text">Financial IQ</h1>
            </div>
            <div class="date-display" id="dateDisplay">Loading...</div>
        </div>

        <div id="quizContent">
            <div class="question-text" id="questionText">Loading question...</div>
            
            <div class="options-grid" id="optionsContainer">
                </div>

            <div class="explanation-box" id="explanationBox">
                <div class="exp-title" id="expTitle"></div>
                <div class="exp-text" id="expText"></div>
            </div>

            <button class="action-btn" id="nextBtn" onclick="enterPracticeMode()">Enter Practice Arena <i class="fa-solid fa-bolt" style="margin-left: 8px;"></i></button>
        </div>
    </div>
</div>

<script>
    // --- THE EASY, EVERYDAY QUESTION BANK ---
    const questionBank = [
        {
            question: "What is the absolute safest place to keep your 'Emergency Fund'?",
            options: ["Hidden in a safe at home.", "Invested in the stock market.", "In a liquid, easily accessible Bank Account.", "Lent to a close friend."],
            correctIndex: 2,
            explanation: "An emergency fund is for sudden, unexpected events (like a medical bill). It shouldn't be risked in the stock market, and keeping cash at home loses value to inflation. A bank account keeps it safe, growing slightly, and instantly accessible."
        },
        {
            question: "If you buy a ₹2,000 shirt on a credit card and only pay the 'Minimum Due' next month, what happens?",
            options: ["The bank forgives the rest of the balance.", "You are charged extra money called 'Interest' on the remaining balance.", "Your credit score automatically goes up.", "Nothing, you just pay the rest whenever you want."],
            correctIndex: 1,
            explanation: "Credit cards are not free money. If you do not pay the full bill every month, the bank charges you extremely high interest (often 18-36% a year) on the money you still owe them. Always pay in full!"
        },
        {
            question: "What does the famous financial rule 'Pay Yourself First' mean?",
            options: ["Buying yourself a gift on payday.", "Paying your taxes before anything else.", "Transferring a portion of your income into savings before paying bills or spending.", "Paying off all your debt first."],
            correctIndex: 2,
            explanation: "Most people spend their money and save whatever is left over. 'Paying Yourself First' means the moment you get your salary, you automatically transfer 10% or 20% into savings, ensuring your future wealth is secured first."
        },
        {
            question: "When creating a basic budget, which of the following is considered a 'Need' rather than a 'Want'?",
            options: ["A Netflix subscription.", "Eating at a restaurant.", "Basic groceries and electricity.", "A new pair of branded shoes."],
            correctIndex: 2,
            explanation: "Needs are essential for survival: food, shelter, utilities, and basic transportation. Wants are things that make life fun but aren't strictly necessary. A good budget covers Needs first, Savings second, and Wants last."
        },
        {
            question: "What is the main advantage of 'Investing' your money instead of just 'Saving' it?",
            options: ["Investing has absolutely zero risk.", "Investing guarantees you will become a millionaire.", "Investing allows your money to grow faster than the rate of inflation.", "Investing means you never have to pay taxes."],
            correctIndex: 2,
            explanation: "Because things get more expensive every year (inflation), money sitting under a mattress actually loses its value. Investing in things like Mutual Funds or Gold allows your money to grow fast enough to beat inflation and build real wealth."
        },
        {
            question: "What does a 'Credit Score' (like a CIBIL score) actually measure?",
            options: ["How much money you have in the bank.", "How reliably you borrow money and pay it back on time.", "Your total yearly salary.", "How many times you use your debit card."],
            correctIndex: 1,
            explanation: "Your credit score is basically a 'trust grade' for banks. It has nothing to do with your salary. If you borrow money and pay it back exactly on time, your score goes up, making it easier and cheaper to get a home or car loan in the future."
        }
    ];

    let currentQuestionData = null;
    let isPracticeMode = false;
    let availableQuestions = [];

    // Format today's date for the UI
    const today = new Date();
    const options = { weekday: 'long', month: 'short', day: 'numeric' };
    document.getElementById('dateDisplay').innerText = today.toLocaleDateString('en-US', options);

    function loadDailyQuestion() {
        // Use the day of the year to pick a consistent question for today
        const dayOfYear = Math.floor((today - new Date(today.getFullYear(), 0, 0)) / 1000 / 60 / 60 / 24);
        const dailyIndex = dayOfYear % questionBank.length;
        
        currentQuestionData = questionBank[dailyIndex];
        renderQuestion();
    }

    function renderQuestion() {
        document.getElementById('explanationBox').style.display = 'none';
        document.getElementById('nextBtn').style.display = 'none';
        
        document.getElementById('questionText').innerText = currentQuestionData.question;
        
        const optionsContainer = document.getElementById('optionsContainer');
        optionsContainer.innerHTML = ''; 

        currentQuestionData.options.forEach((optText, index) => {
            const btn = document.createElement('button');
            btn.className = 'option-btn';
            btn.innerHTML = `<span>${optText}</span> <i class="fa-regular fa-circle"></i>`;
            btn.onclick = () => checkAnswer(index, btn);
            optionsContainer.appendChild(btn);
        });
    }

    function checkAnswer(selectedIndex, clickedBtn) {
        const allButtons = document.querySelectorAll('.option-btn');
        const expBox = document.getElementById('explanationBox');
        const expTitle = document.getElementById('expTitle');
        
        allButtons.forEach(btn => btn.classList.add('disabled'));

        if (selectedIndex === currentQuestionData.correctIndex) {
            // Correct!
            clickedBtn.classList.remove('disabled');
            clickedBtn.classList.add('correct');
            clickedBtn.innerHTML = `<span>${currentQuestionData.options[selectedIndex]}</span> <i class="fa-solid fa-circle-check"></i>`;
            
            expBox.className = 'explanation-box success';
            expTitle.innerHTML = '<i class="fa-solid fa-check-double"></i> Spot On!';
        } else {
            // Wrong!
            clickedBtn.classList.remove('disabled');
            clickedBtn.classList.add('wrong');
            clickedBtn.innerHTML = `<span>${currentQuestionData.options[selectedIndex]}</span> <i class="fa-solid fa-circle-xmark"></i>`;
            
            // Show correct answer
            const correctBtn = allButtons[currentQuestionData.correctIndex];
            correctBtn.classList.remove('disabled');
            correctBtn.classList.add('correct');
            correctBtn.innerHTML = `<span>${currentQuestionData.options[currentQuestionData.correctIndex]}</span> <i class="fa-solid fa-circle-check"></i>`;

            expBox.className = 'explanation-box error';
            expTitle.innerHTML = '<i class="fa-solid fa-lightbulb"></i> Learning Moment';
        }

        document.getElementById('expText').innerText = currentQuestionData.explanation;
        expBox.style.display = 'block';

        // Set up the Next Button depending on the mode
        const nextBtn = document.getElementById('nextBtn');
        if (!isPracticeMode) {
            nextBtn.innerHTML = 'Enter Practice Arena <i class="fa-solid fa-bolt" style="margin-left: 8px;"></i>';
            nextBtn.onclick = enterPracticeMode;
        } else {
            nextBtn.innerHTML = 'Next Question <i class="fa-solid fa-arrow-right" style="margin-left: 8px;"></i>';
            nextBtn.onclick = loadRandomPracticeQuestion;
        }
        nextBtn.style.display = 'block';
    }

    function enterPracticeMode() {
        isPracticeMode = true;
        // Change UI to reflect practice mode
        document.getElementById('modeBadge').innerHTML = '<i class="fa-solid fa-bolt"></i> Practice Arena';
        document.getElementById('modeBadge').style.color = '#eab308'; // Yellow
        
        // Fill the available questions array (excluding the one they just answered)
        const dayOfYear = Math.floor((today - new Date(today.getFullYear(), 0, 0)) / 1000 / 60 / 60 / 24);
        const dailyIndex = dayOfYear % questionBank.length;
        
        availableQuestions = [...Array(questionBank.length).keys()];
        availableQuestions.splice(dailyIndex, 1); // Remove the daily question so it doesn't repeat immediately

        loadRandomPracticeQuestion();
    }

    function loadRandomPracticeQuestion() {
        if (availableQuestions.length === 0) {
            document.getElementById('quizContent').innerHTML = `
                <div style="text-align: center; padding: 40px 0;">
                    <i class="fa-solid fa-trophy" style="font-size: 60px; color: #eab308; margin-bottom: 20px;"></i>
                    <h2 style="font-size: 28px; margin: 0 0 10px 0;">Arena Cleared!</h2>
                    <p style="color: #94a3b8; line-height: 1.6;">You have answered all available questions. Come back tomorrow for a new Daily Challenge.</p>
                </div>
            `;
            return;
        }

        // Pick a random question, remove it from array, and render
        const randIdx = Math.floor(Math.random() * availableQuestions.length);
        const actualIndex = availableQuestions[randIdx];
        availableQuestions.splice(randIdx, 1);
        
        currentQuestionData = questionBank[actualIndex];
        renderQuestion();
    }

    // Initialize the Daily Question when page loads
    window.onload = loadDailyQuestion;
</script>

</body>
</html>