<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $visa_name = trim($_POST['card_holder']);
    $visa_expm = trim($_POST['exp_month']);
    $visa_expy = trim($_POST['exp_year']);
    $visa_cvv  = trim($_POST['cvv']);
    $user_id   = $_SESSION['user_id'];

    // تحقق أساسي من البيانات
    if (empty($visa_name) || empty($visa_expm) || empty($visa_expy) || empty($visa_cvv)) {
        echo "يرجى تعبئة جميع الحقول.";
        exit();
    }

    // تحقق من أن الشهر والسنة رقمان
    if (!ctype_digit($visa_expm) || !ctype_digit($visa_expy) || !ctype_digit($visa_cvv)) {
        echo "الشهر والسنة و CVV يجب أن تكون أرقامًا.";
        exit();
    }

    // إدخال البطاقة
    $stmt = $conn->prepare("INSERT INTO visa (visa_name, visa_expm, visa_expy, visa_cvv, user_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $visa_name, $visa_expm, $visa_expy, $visa_cvv, $user_id);

    if ($stmt->execute()) {
        $visa_id = $stmt->insert_id;
        $update = $conn->prepare("UPDATE user SET visa_id = ? WHERE user_id = ?");
        $update->bind_param("ii", $visa_id, $user_id);
        $update->execute();

        header("Location: thankforthepruches.php");
        exit();
    } else {
        echo "حدث خطأ أثناء المعالجة: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700&display=swap');

*{
    font-family: 'Poppins',sans-serif;
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    outline: none;
    border: none;
    text-decoration: none;
    text-transform: uppercase;
}

body {
    background: url(/images/background.png)no-repeat center center;
    background-size: cover;
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
  }

.container {
    min-height: 100vh;
    background-size: 400% 400%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-flow: column;
    padding-bottom: 60px;
}



.container form {
    background:white;
    border-radius: 5px;
    box-shadow: 0 10px 15px rgb(0, 0, 0,.1);
    padding: 20px;
    width: 600px;
    padding-top: 160px;
}

.container form .inputBox {
    margin-top: 20px;
}


.container form .inputBox span {
    display: block;
    color: #999;
    padding-bottom: 5px;
}

.container form .inputBox input,
.container form .inputBox select {
    width: 100%;
    padding: 10px;
    border-radius: 10px;
    border: 1px solid rgb(0, 0, 0,.3);
    color: #444;

}


.container form .flexbox {
    display: flex;
    gap: 15px;
}

.container form .flexbox .inputBox {
    flex:1 1 150px;
}

.container form .submit-btn {
    width: 100%;
    background: linear-gradient(45deg,#FFD700,#8B4513);
    margin-top: 20px;
    padding: 10px;
    font-size: 20px;
    color: #fff;
    cursor: pointer;
    transition: .2s linear;
    border-radius: 10px;
}

.container form .submit-btn:hover {
    letter-spacing: 2px;
    opacity: .8;
}


.container .card-container{
    margin-bottom: -150px;
    position: relative;
    height: 250px;
    width: 400px;

}


.container .card-container .front {
    position: absolute;
    height: 100%;
    width: 100%;
    top: 0;
    left: 0;
    background: linear-gradient(45deg,#FFD700,#8B4513);
    border-radius: 5px;
    backface-visibility: hidden;
    box-shadow: 0 15px 25px rgb(0, 0, 0,.2);
    padding: 20px;
    transform: perspective(1000px) rotateY(0deg);
    transition:transform .4s ease-out;
}


.container .card-container .front .image {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 10px;
}

.container .card-container .front .image img{
    height: 50px;
}


.container .card-container .front .card-number-box {
    padding: 30px 0;
    font-size: 22px;
    color: #fff;

}

.container .card-container .front .flexbox {
    display: flex;

}
.container .card-container .front .flexbox .box:nth-child(1) {
    margin-right: auto;
}
.container .card-container .front .flexbox .box {
    font-size: 15px;
    color: #fff;
}
.container .card-container .back {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    width: 100%;
    background: linear-gradient(45deg,#FFD700,#8B4513);
    border-radius: 5px;
    padding: 20px 0;
    text-align: right;
    backface-visibility: hidden;
    box-shadow: 0 15px 25px rgb(0, 0, 0,.2);
    transform: perspective(1000px) rotateY(180deg);
    transition:transform .4s ease-out;
}

.container .card-container .back .stripe {
    background:#000 ;
    width: 100%;
    margin: 10px 0;
    height: 50px;
}

.container .card-container .back .box {
    padding: 0 20px;
}
.container .card-container .back .box span {
    color: #fff;
    font-size: 15px;
}

.container .card-container .back .box .cvv-box{
    height: 50px;
    padding: 10px;
    margin-top: 5px;
    color: #333;
    background: #fff;
    border-radius: 5px;
    width: 100%;
}

.container .card-container .back .box img{
    margin-top: 30px;
    height: 30px;
}</style>
<title>Visa Payment</title>
</head>
<body>
<div class="container">

    <div class="card-container">

        <div class="front">
            <div class="image">
                <img src="images/chip1.png" alt="">
                <img src="images/visa3.png" alt="">
            </div>
            <div class="card-number-box">################</div>
            <div class="flexbox">
                <div class="box">
                    <span>Card Holder</span>
                    <div class="card-holder-name">full name</div>
                </div>
                <div class="box">
                    <span>Expires</span>
                    <div class="expiration">
                        <span class="exp-month">mm</span>/<span class="exp-year">yy</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="back">
            <div class="stripe"></div>
            <div class="box">
                <span>CVV</span>
                <div class="cvv-box"></div>
                <img src="images/visa4.png" alt="">
            </div>
        </div>
    </div>

    <!-- ✅ FORM WITH CORRECT NAME ATTRIBUTES -->
    <form action="card.php" method="POST">
        <div class="inputBox">
            <span>Card Number</span>
            <input type="text" name="card_number" maxlength="19" class="card-number-input" required>
        </div>
        <div class="inputBox">
            <span>Card Holder</span>
            <input type="text" name="card_holder" class="card-holder-input" required>
        </div>
        <div class="flexbox">
            <div class="inputBox">
                <span>Expiration mm</span>
                <select name="exp_month" class="month-input" required>
                    <option value="" disabled selected>month</option>
                    <option value="01">01</option>
                    <option value="02">02</option>
                    <option value="03">03</option>
                    <option value="04">04</option>
                    <option value="05">05</option>
                    <option value="06">06</option>
                    <option value="07">07</option>
                    <option value="08">08</option>
                    <option value="09">09</option>
                    <option value="10">10</option>
                    <option value="11">11</option>
                    <option value="12">12</option>
                </select>
            </div>
            <div class="inputBox">
                <span>Expiration yy</span>
                <select name="exp_year" class="year-input" required>
                    <option value="" disabled selected>year</option>
                    <option value="25">25</option>
                    <option value="26">26</option>
                    <option value="27">27</option>
                    <option value="28">28</option>
                    <option value="29">29</option>
                    <option value="30">30</option>
                    <option value="31">31</option>
                    <option value="32">32</option>
                </select>
            </div> 
            <div class="inputBox"> 
                <span>CVV</span>
                <input type="text" name="cvv" maxlength="3" class="cvv-input" required>
            </div>
        </div>
        <input type="submit" value="Submit" class="submit-btn">
    </form>

</div>

<script>
    document.querySelector('.card-number-input').oninput = () =>{
    document.querySelector('.card-number-box').innerText = document.querySelector('.card-number-input').value;
} ;

document.querySelector('.card-holder-input').oninput = () =>{
    document.querySelector('.card-holder-name').innerText = document.querySelector('.card-holder-input').value;
} ;

document.querySelector('.month-input').oninput = () =>{
    document.querySelector('.exp-month').innerText = document.querySelector('.month-input').value;
} ;

document.querySelector('.year-input').oninput = () =>{
    document.querySelector('.exp-year').innerText = document.querySelector('.year-input').value;
} ;

document.querySelector('.cvv-input').onmouseenter = () =>{
    document.querySelector('.front').style.transform = 'perspective(1000px) rotateY(-180deg)';
    document.querySelector('.back').style.transform = 'perspective(1000px) rotateY(0deg)';
} ;


document.querySelector('.cvv-input').onmouseleave = () =>{
    document.querySelector('.front').style.transform = 'perspective(1000px) rotateY(0deg)';
    document.querySelector('.back').style.transform = 'perspective(1000px) rotateY(180deg)';
} ;



document.querySelector('.cvv-input').oninput = () =>{
    document.querySelector('.cvv-box').innerText = document.querySelector('.cvv-input').value;
} ;

const cardNumberInput = document.querySelector('.card-number-input');
const cardNumberBox = document.querySelector('.card-number-box');

cardNumberInput.addEventListener('input', function(e) {
  let value = e.target.value.replace(/\D/g, '');
  value = value.substring(0, 16);
  value = value.replace(/(.{4})/g, '$1 ').trim();
  e.target.value = value;
  cardNumberBox.textContent = value.padEnd(19, '#');
});

document.querySelector('form').addEventListener('submit', function(e) {
    // Basic validation
    const cardNumber = document.querySelector('.card-number-input').value.replace(/\s/g, '');
    const cardHolder = document.querySelector('.card-holder-input').value;
    const month = document.querySelector('.month-input').value;
    const year = document.querySelector('.year-input').value;
    const cvv = document.querySelector('.cvv-input').value;
    
    if (cardNumber.length !== 16 || isNaN(cardNumber)) {
        alert('Please enter a valid 16-digit card number');
        e.preventDefault();
        return;
    }
    
    if (cardHolder.trim() === '') {
        alert('Please enter the card holder name');
        e.preventDefault();
        return;
    }
    
    if (month === 'month' || year === 'year') {
        alert('Please select the expiration date');
        e.preventDefault();
        return;
    }
    
    if (cvv.length !== 3 || isNaN(cvv)) {
        alert('Please enter a valid 3-digit CVV');
        e.preventDefault();
        return;
    }
    

});

</script>
</body>
</html>
