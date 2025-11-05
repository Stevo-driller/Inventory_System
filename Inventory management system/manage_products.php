<?php
session_start();
include 'database.php';

// ✅ Access control: Admins & Stock Managers only
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'stock_manager'])) {
    header("Location: loginpage.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$isAdmin = ($_SESSION['role'] === 'admin'); // ✅ Only admin can delete
$message = "";

// ✅ Add Product (Admin + Stock Manager)
if (isset($_POST['add_product'])) {
    $product_name = $_POST['product_name'];
    $category = $_POST['category'];
    $supplier_id = $_POST['supplier_id'];
    $unit_price = $_POST['unit_price'];
    $reorder_level = $_POST['reorder_level'];
    $barcode = $_POST['barcode'];

    $query = "INSERT INTO products (product_name, category, supplier_id, unit_price, reorder_level, barcode)
              VALUES (:pname, :cat, :sid, :price, :reorder, :barcode)";
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':pname' => $product_name,
        ':cat' => $category,
        ':sid' => $supplier_id,
        ':price' => $unit_price,
        ':reorder' => $reorder_level,
        ':barcode' => $barcode
    ]);

    $message = "✅ Product added successfully!";
}

// ✅ Delete Product (Admin only)
if ($isAdmin && isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM products WHERE product_id = :id");
    $stmt->execute([':id' => $id]);
    $message = "🗑️ Product deleted successfully!";
}

// ✅ Fetch products and suppliers
$products = $db->query("SELECT p.*, s.supplier_name 
                        FROM products p 
                        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id 
                        ORDER BY p.product_id DESC")->fetchAll(PDO::FETCH_ASSOC);
$suppliers = $db->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: "Poppins", sans-serif; }
        .container { margin-top: 40px; }
        .card { border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .btn-primary { background-color: #3b82f6; border: none; }
        .btn-primary:hover { background-color: #2563eb; }
        .btn-danger { background-color: #ef4444; border: none; }
        .btn-danger:hover { background-color: #dc2626; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="card p-4 mb-4">
            <h3 class="text-center text-primary fw-semibold mb-3">Manage Products</h3>

            <?php if ($message): ?>
                <div class="alert alert-info text-center shadow-sm"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- ✅ Add Product Form (Admin + Stock Manager) -->
            <form method="POST" class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Product Name</label>
                    <input type="text" name="product_name" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Category</label>
                    <input type="text" name="category" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Supplier</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo $s['supplier_id']; ?>"><?php echo htmlspecialchars($s['supplier_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Unit Price (Ksh)</label>
                    <input type="number" name="unit_price" step="0.01" class="form-control" required>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Reorder Level</label>
                    <input type="number" name="reorder_level" class="form-control" value="5">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Barcode</label>
                    <input type="text" name="barcode" class="form-control" placeholder="Optional">
                </div>

                <div class="col-md-12 text-end">
                    <button type="submit" name="add_product" class="btn btn-primary px-4">Add Product</button>
                </div>
            </form>
        </div>

        <!-- ✅ Product List -->
        <div class="card p-4">
            <h4 class="text-center text-primary mb-3">Product List</h4>
            <?php if (count($products) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Supplier</th>
                                <th>Unit Price</th>
                                <th>Reorder Level</th>
                                <th>Barcode</th>
                                <?php if ($isAdmin): ?><th>Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $i => $p): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><?php echo htmlspecialchars($p['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($p['category']); ?></td>
                                    <td><?php echo htmlspecialchars($p['supplier_name']); ?></td>
                                    <td><?php echo htmlspecialchars($p['unit_price']); ?></td>
                                    <td><?php echo htmlspecialchars($p['reorder_level']); ?></td>
                                    <td><?php echo htmlspecialchars($p['barcode']); ?></td>
                                    <?php if ($isAdmin): ?>
                                        <td>
                                            <a href="?delete=<?php echo $p['product_id']; ?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete this product?');">
                                               Delete
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">No products found.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
