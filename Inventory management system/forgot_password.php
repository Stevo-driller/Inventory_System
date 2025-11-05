<?php
session_start();
include 'database.php';

$database = new Database();
$db = $database->getConnection();

$message = "";

// ✅ Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($username) || empty($new_password) || empty($confirm_password)) {
        $message = "⚠️ Please fill in all fields.";
    } elseif ($new_password !== $confirm_password) {
        $message = "❌ Passwords do not match.";
    } else {
        // ✅ Check if user exists
        $check = "SELECT * FROM users WHERE username = :username LIMIT 1";
        $stmt = $db->prepare($check);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() === 1) {
            // ✅ Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $update = "UPDATE users SET password = :password WHERE username = :username";
            $stmt2 = $db->prepare($update);
            $stmt2->bindParam(':password', $hashed_password);
            $stmt2->bindParam(':username', $username);

            if ($stmt2->execute()) {
                $message = "✅ Password reset successful! You can now log in securely.";
            } else {
                $message = "❌ Error updating password.";
            }
        } else {
            $message = "⚠️ Username not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #eef2ff, #c7d2fe);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: "Poppins", sans-serif;
        }
        .reset-container {
            background: white;
            border-radius: 15px;
            padding: 40px 35px;
            box-shadow: 0px 4px 25px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .btn-primary { background-color: #3b82f6; border: none; }
        .btn-primary:hover { background-color: #2563eb; }
        a { color: #3b82f6; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="reset-container">
        <h3 class="mb-3 text-primary fw-semibold">Forgot Password</h3>
        <p class="text-muted mb-4">Enter your username and set a new password.</p>

        <?php if ($message): ?>
            <div class="alert alert-info text-center shadow-sm"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3 text-start">
                <label class="form-label fw-semibold">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
            </div>

            <div class="mb-3 text-start">
                <label class="form-label fw-semibold">New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
            </div>

            <div class="mb-3 text-start">
                <label class="form-label fw-semibold">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3">Reset Password</button>
            <a href="loginpage.php" class="d-block mt-2">Back to Login</a>
        </form>
    </div>
</body>
</html>
