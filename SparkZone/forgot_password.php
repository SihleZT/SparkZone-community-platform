<?php
require_once 'inc/db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Create unique token
        $token = bin2hex(random_bytes(50));

        // Store token in DB
        $stmt = $pdo->prepare("UPDATE users SET reset_token = ? WHERE email = ?");
        $stmt->execute([$token, $email]);

        // Create reset link
        $reset_link = "http://localhost/sparkzone/reset_password.php?token=$token";

        // Send email (for local use, we just display the link)
        $message = "Password reset link (for testing): <a href='$reset_link'>$reset_link</a>";
    } else {
        $message = "Email not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password | SparkZone</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f6f6f6;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }
        .card {
            background: #fff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            width: 350px;
            text-align: center;
        }
        input[type="email"] {
            width: 100%;
            padding: 0.8rem;
            margin-top: 1rem;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        button {
            background: #ff6600;
            color: white;
            border: none;
            padding: 0.8rem 1.2rem;
            margin-top: 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            background: #e65c00;
        }
        .message {
            margin-top: 1rem;
            color: #333;
        }
        a {
            color: #ff6600;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Forgot Password?</h2>
    <p>Enter your registered email and we’ll send a reset link.</p>
    <form method="POST">
        <input type="email" name="email" placeholder="Enter your email" required>
        <button type="submit">Send Reset Link</button>
    </form>
    <div class="message"><?php echo $message; ?></div>
</div>

</body>
</html>
