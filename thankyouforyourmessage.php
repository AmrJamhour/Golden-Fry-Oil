<?php

include("config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = htmlspecialchars($_POST["name"]);
    $email = htmlspecialchars($_POST["email"]);
    $message = htmlspecialchars($_POST["message"]);


    $stmt = $conn->prepare("INSERT INTO contacts (contact_name, contact_email, contact_message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $message);
    $stmt->execute();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Thank You!</title>
  <meta http-equiv="refresh" content="5; url=page.php"> <!-- Redirect after 5 seconds -->
  <style>
    body {
      margin: 0;
      padding: 0;
      background: #FFD54F;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      font-family: Arial, sans-serif;
      text-align: center;
    }
    .thankyou {
      animation: fadeIn 1.5s ease-in-out;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: scale(0.8); }
      to { opacity: 1; transform: scale(1); }
    }
    h1 {
      color: #2E7D32;
      font-size: 3em;
      margin-bottom: 10px;
    }
    p {
      color: #333;
      font-size: 1.2em;
    }
    .note {
      margin-top: 20px;
      font-size: 0.9em;
      color: #666;
    }
  </style>
</head>
<body>
  <div class="thankyou">
    <h1>Thank You!</h1>
    <p>Your message has been received. We'll get back to you soon.</p>
    <div class="note">Redirecting you to the main page...</div>
  </div>
</body>
</html>
