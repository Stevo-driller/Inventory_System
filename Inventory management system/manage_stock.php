<?php
session_start();
include 'database.php';

// ✅ Allow only Admin and Stock Manager
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'stock_manager'])) {
    header("Location: loginpage.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$message = "";

// ✅ Fetch all products and branches
$products = $db->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$branches = $db->query("SELECT branch_id, branch_name FROM branches ORDER BY branch_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// ✅ Handle Add/Update Stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_stock'])) {
    $product_id = $_POST['product_id'];
    $branch_id = $_POST['branch_id'];
    $quantity = $_POST['quantity'];
    $reorder_level = $_POST['reorder_level'];

    // Check if stock record already exists
    $check = $db->prepare("SELECT id FROM stock WHERE product_id = :pid AND branch_id = :bid");
    $check->execute([':pid' => $product_id, ':bid' => $branch_id]);

    if ($check->rowCount() > 0) {
        // ✅ Update existing record
        $update = $db->prepare("UPDATE stock 
                                SET quantity = quantity + :qty, reorder_level = :reorder 
                                WHERE product_id = :pid AND branch_id = :bid");
        $update->execute([
            ':qty' => $quantity,
            ':reorder' => $reorder_level,
            ':pid' => $product_id,
            ':bid' => $branch_id
        ]);
        $message = "✅ Stock updated successfully.";
    } else {
        // ✅ Insert new record
        $insert = $db->prepare("INSERT INTO stock (product_id, branch_id, quantity, reorder_level)
                                VALUES (:pid, :bid, :qty, :reorder)");
        $insert->execute([
            ':pid' => $product_id,
            ':bid' => $branch_id,
            ':qty' => $quantity,
            ':reorder' => $reorder_level
        ]);
        $message = "✅ Stock added successfully.";
    }
}

// ✅ Handle Delete Stock (Admin only)
if (isset($_GET['delete']) && $_SESSION['role'] === 'admin') {
    $id = $_GET['delete'];
    $delete = $db->prepare("DELETE FROM stock WHERE id = :id");
    $delete->execute([':id' => $id]);
    $message = "🗑️ Stock entry deleted successfully.";
}

// ✅ Fetch all stock data
$query = "
    SELECT s.id, p.product_name, b.branch_name, s.quantity, s.reorder_level, s.last_updated
    FROM stock s
    JOIN products p ON s.product_id = p.product_id
    JOIN branches b ON s.branch_id = b.branch_id
    ORDER BY p.product_name ASC, b.branch_name ASC
";
$stock_data = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Stock - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f1f5f9;
            font-family: "Poppins", sans-serif;
        }
        .container {
            margin-top: 40px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0px 4px 15px rgba(0,0,0,0.1);
        }
        .btn-primary {
            background-color: #3b82f6;
            border: none;
        }
        .btn-primary:hover {
            background-color: #2563eb;
        }
        .low-stock {
            background-color: #fee2e2 !important;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="card p-4 mb-4">
            <h3 class="text-center text-primary fw-semibold mb-3">Manage Stock</h3>

            <?php if ($message): ?>
                <div class="alert alert-info text-center shadow-sm"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- ✅ Add/Update Stock Form -->
            <form method="POST" class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Product</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">Select Product</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?php echo $p['product_id']; ?>"><?php echo htmlspecialchars($p['product_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Branch</label>
                    <select name="branch_id" class="form-select" required>
                        <option value="">Select Branch</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?php echo $b['branch_id']; ?>"><?php echo htmlspecialchars($b['branch_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="1" required>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Reorder Level</label>
                    <input type="number" name="reorder_level" class="form-control" min="1" required>
                </div>

                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" name="save_stock" class="btn btn-primary w-100">Save</button>
                </div>
            </form>
        </div>

        <!-- ✅ Stock Table -->
        <div class="card p-4">
            <h4 class="text-center text-primary mb-3">Current Stock</h4>
            <?php if (count($stock_data) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Branch</th>
                                <th>Quantity</th>
                                <th>Reorder Level</th>
                                <th>Last Updated</th>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <th>Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stock_data as $i => $row): ?>
                                <tr class="<?php echo $row['quantity'] < $row['reorder_level'] ? 'low-stock' : ''; ?>">
                                    <td><?php echo $i + 1; ?></td>
                                    <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['branch_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                                    <td><?php echo htmlspecialchars($row['reorder_level']); ?></td>
                                    <td><?php echo htmlspecialchars($row['last_updated']); ?></td>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <td>
                                            <a href="manage_stock.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this stock entry?');">Delete</a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">No stock records found.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
