<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: loginpage.php");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            font-family: "Poppins", sans-serif;
        }

        .card {
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease-in-out;
        }

        .card:hover {
            transform: translateY(-3px);
        }

        footer {
            text-align: center;
            background-color: #e2e8f0;
            padding: 10px;
            color: #475569;
            position: fixed;
            bottom: 0;
            width: 100%;
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container mt-5">
        <div class="text-center mb-4">
            <h2 class="fw-semibold text-primary">Welcome, <?php echo htmlspecialchars($username); ?>!</h2>
            <?php if ($role === 'admin'): ?>
                <p class="text-muted">You are logged in as <strong>Admin</strong>. You have full access to the system.</p>
            <?php else: ?>
                <p class="text-muted">You are logged in as <strong>Stock Manager</strong>. You can manage stock but not delete records.</p>
            <?php endif; ?>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- Manage Stock -->
            <div class="col-md-4">
                <div class="card text-center p-4">
                    <h5>Manage Stock</h5>
                    <p>View and update available inventory records.</p>
                    <a href="manage_stock.php" class="btn btn-primary btn-sm">Go</a>
                </div>
            </div>

            <!-- Reports -->
            <div class="col-md-4">
                <div class="card text-center p-4">
                    <h5>Reports</h5>
                    <p>View performance and restocking reports.</p>
                    <a href="reports.php" class="btn btn-primary btn-sm">Go</a>
                </div>
            </div>

            <!-- Admin Only: Manage Users -->
            <?php if ($role === 'admin'): ?>
            <div class="col-md-4">
                <div class="card text-center p-4">
                    <h5>Manage Users</h5>
                    <p>Add or modify user accounts and permissions.</p>
                    <a href="manage_users.php" class="btn btn-primary btn-sm">Go</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        Inventory Management System © <?php echo date('Y'); ?> | Developed by Stephen Nyerere
    </footer>
</body>
</html>
