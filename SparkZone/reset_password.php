<?php
require_once 'inc/db.php';
$message = '';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Check if token exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        die("Invalid or expired token.");
    }
} else {
    die("No token provided.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Update password and clear token
    $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL WHERE reset_token = ?");
    $stmt->execute([$new_password, $token]);

    $message = "Password reset successfully. <a href='login.php'>Login now</a>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | SparkZone</title>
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
        input[type="password"] {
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
    </style>
</head>
<body>

<div class="card">
    <h2>Reset Password</h2>
    <form method="POST">
        <input type="password" name="password" placeholder="Enter new password" required>
        <button type="submit">Reset Password</button>
    </form>
    <div class="message"><?php echo $message; ?></div>
</div>

</body>
</html>
