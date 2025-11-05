<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .navbar {
            background-color: #2563eb !important;
        }
        .navbar-brand, .nav-link, .dropdown-item {
            color: white !important;
            font-weight: 500;
        }
        .nav-link:hover, .dropdown-item:hover {
            background-color: rgba(255, 255, 255, 0.2) !important;
            border-radius: 5px;
        }
        .dropdown-menu {
            background-color: #1e40af;
        }
        .dropdown-item {
            color: white;
        }
        .dropdown-item:hover {
            background-color: #3b82f6;
        }
        .navbar-text {
            color: #e0e7ff !important;
            font-size: 0.95rem;
        }
        .logout-btn {
            background-color: #ef4444;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            color: white;
            font-weight: 500;
            text-decoration: none;
        }
        .logout-btn:hover {
            background-color: #dc2626;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-semibold" href="dashboard.php">Inventory System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">

                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>

                    <!-- Products (Admin + Stock Manager) -->
                    <?php if (in_array($role, ['admin', 'stock_manager'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_products.php">Products</a>
                        </li>
                    <?php endif; ?>

                    <!-- Suppliers (Admin + Stock Manager) -->
                    <?php if (in_array($role, ['admin', 'stock_manager'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="suppliers.php">Suppliers</a>
                        </li>
                    <?php endif; ?>

                    <!-- Stock (Admin + Stock Manager) -->
                    <?php if (in_array($role, ['admin', 'stock_manager'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_stock.php">Stock</a>
                        </li>
                    <?php endif; ?>

                    <!-- Stock Transfer (Admin + Stock Manager) -->
                    <?php if (in_array($role, ['admin', 'stock_manager'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="stock_transfer.php">Stock Transfer</a>
                        </li>
                    <?php endif; ?>

                    <!-- Reports (Admin only) -->
                    <?php if ($role === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">Reports</a>
                        </li>
                    <?php endif; ?>
                </ul>

                <!-- Right Side -->
                <span class="navbar-text me-3">
                    Logged in as <strong><?php echo htmlspecialchars($username); ?></strong> (<?php echo ucfirst($role); ?>)
                </span>

                <!-- Logout -->
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
