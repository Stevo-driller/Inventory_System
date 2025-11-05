<?php
session_start();
include 'database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: loginpage.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? '';
    $branch_id = $_POST['branch_id'] ?? '';
    $quantity = $_POST['quantity'] ?? '';

    if ($product_id && $branch_id && $quantity) {
        // Check if product already exists in inventory for that branch
        $check = $db->prepare("SELECT * FROM inventory WHERE product_id = :product_id AND branch_id = :branch_id");
        $check->bindParam(':product_id', $product_id);
        $check->bindParam(':branch_id', $branch_id);
        $check->execute();

        if ($check->rowCount() > 0) {
            // Update existing quantity
            $update = $db->prepare("UPDATE inventory 
                                    SET quantity = quantity + :quantity, last_updated = NOW() 
                                    WHERE product_id = :product_id AND branch_id = :branch_id");
            $update->bindParam(':quantity', $quantity);
            $update->bindParam(':product_id', $product_id);
            $update->bindParam(':branch_id', $branch_id);
            $update->execute();

            $message = "Stock updated successfully.";
        } else {
            // Insert new record
            $insert = $db->prepare("INSERT INTO inventory (product_id, branch_id, quantity) 
                                    VALUES (:product_id, :branch_id, :quantity)");
            $insert->bindParam(':product_id', $product_id);
            $insert->bindParam(':branch_id', $branch_id);
            $insert->bindParam(':quantity', $quantity);
            $insert->execute();

            $message = "New stock added successfully.";
        }
    } else {
        $message = "Please fill in all fields.";
    }
}

// Fetch products
$products = $db->query("SELECT * FROM products ORDER BY product_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch branches
$branches = $db->query("SELECT * FROM branches ORDER BY branch_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Stock - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8fafc;
            font-family: "Poppins", sans-serif;
        }
        .navbar {
            background-color: #3b82f6;
        }
        .navbar-brand, .nav-link, .navbar-text {
            color: white !important;
        }
        .container {
            max-width: 700px;
            margin-top: 60px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .btn-primary {
            background-color: #3b82f6;
            border: none;
        }
        .btn-primary:hover {
            background-color: #2563eb;
        }
        footer {
            margin-top: 50px;
            padding: 15px 0;
            text-align: center;
            background: #e2e8f0;
            color: #475569;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand fw-semibold" href="dashboard.php">Inventory System</a>
            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Add Stock Form -->
    <div class="container">
        <div class="card p-4">
            <h4 class="fw-semibold text-center mb-4">Add / Update Stock</h4>

            <?php if ($message): ?>
                <div class="alert alert-info text-center"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-medium">Select Product</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">-- Choose Product --</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['product_id']; ?>">
                                <?php echo htmlspecialchars($product['product_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Select Branch</label>
                    <select name="branch_id" class="form-select" required>
                        <option value="">-- Choose Branch --</option>
                        <?php foreach ($branches as $branch): ?>
                            <option value="<?php echo $branch['branch_id']; ?>">
                                <?php echo htmlspecialchars($branch['branch_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Quantity</label>
                    <input type="number" name="quantity" class="form-control" placeholder="Enter quantity" min="1" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Add Stock</button>
            </form>
        </div>
    </div>

    <footer>
        Inventory Management System © <?php echo date('Y'); ?> | Developed by Stephen Nyerere
    </footer>

</body>
</html>
