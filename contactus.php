<?php
session_start();
require_once 'config.php';

function sanitize($value) {
    return htmlspecialchars(strip_tags(trim($value)));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['fullname']);
    $email = sanitize($_POST['email']);
    $userMessage = sanitize($_POST['message']);

    if (empty($name) || empty($email) || empty($userMessage)) {
        $message = '<div class="error">All fields are required!</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="error">Invalid email format!</div>';
    } else {

        $sql = "INSERT INTO contacts (fullname, email, message) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $name, $email, $userMessage);

        if ($stmt->execute()) {
            header("Location: thankyouforyourmessage.php");
            exit();
        } else {
            $message = '<div class="error">Something went wrong. Please try again later.</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="contactus.css">
</head>
<body>
    <section class="contact">
        <div class="content">
            <h2>Contact Us</h2>
            <p>Have questions, feedback, or just want to say hello? We're here for you!</p>
        </div>

        <div class="container">
            <div class="contactInfo">
                <div class="box">
                    <div class="icon"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="text">
                        <h3>Address</h3>
                        <p>123 Flavor Street,<br>Crispyville, FL 33445,<br>United States</p>
                    </div>
                </div>
                <div class="box">
                    <div class="icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="text">
                        <h3>Phone</h3>
                        <p>+1 (800) 987-6543</p>
                    </div>
                </div>
                <div class="box">
                    <div class="icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="text">
                        <h3>Email</h3>
                        <p>info@goldenfryoil.com</p>
                    </div>
                </div>
                <h2 class="txt">Connect With Us</h2>
                <ul class="sci">
                    <li><a href="https://www.facebook.com"><i class="fa-brands fa-facebook"></i></a></li>
                    <li><a href="https://twitter.com"><i class="fa-brands fa-x-twitter"></i></a></li>
                    <li><a href="https://www.instagram.com"><i class="fa-brands fa-instagram"></i></a></li>
                    <li><a href="https://www.linkedin.com"><i class="fa-brands fa-linkedin-in"></i></a></li>
                </ul>
            </div>

            <div class="contactForm">
                <?php if (!empty($message)) echo $message; ?>
                <form action="contactus.php" method="post">
                    <h2>Send Message</h2>
                    <div class="inputBox">
                        <input type="text" name="fullname" required>
                        <span>Full Name</span>
                    </div>
                    <div class="inputBox">
                        <input type="text" name="email" required>
                        <span>Email</span>
                    </div>
                    <div class="inputBox">
                        <textarea name="message" required></textarea>
                        <span>Type Your Message...</span>
                    </div>
                    <div class="inputBox">
                        <input type="submit" value="Send" class="animatedBtn">
                    </div>
                </form>
            </div>
        </div>
    </section>
</body>
</html>
