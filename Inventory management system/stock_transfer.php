<?php
session_start();
include 'database.php';

// ✅ Restrict access
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'stock_manager'])) {
    header("Location: loginpage.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$message = "";

/* 🔹 1. Handle AJAX request for stock quantity */
if (isset($_GET['action']) && $_GET['action'] === 'get_quantity') {
    header('Content-Type: application/json');
    $product_id = $_GET['product_id'] ?? null;
    $branch_id = $_GET['branch_id'] ?? null;

    if ($product_id && $branch_id) {
        $stmt = $db->prepare("SELECT quantity FROM stock WHERE product_id = :pid AND branch_id = :bid");
        $stmt->execute([':pid' => $product_id, ':bid' => $branch_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['quantity' => $row ? (int)$row['quantity'] : null]);
    } else {
        echo json_encode(['quantity' => null]);
    }
    exit;
}

/* 🔹 2. Load products & branches */
$products = $db->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$branches = $db->query("SELECT branch_id, branch_name FROM branches ORDER BY branch_name ASC")->fetchAll(PDO::FETCH_ASSOC);

/* 🔹 3. Handle stock transfer form submission */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transfer_stock'])) {
    $product_id = $_POST['product_id'];
    $from_branch = $_POST['from_branch'];
    $to_branch = $_POST['to_branch'];
    $quantity = (int)$_POST['quantity'];
    $remarks = trim($_POST['remarks']);

    if ($product_id && $from_branch && $to_branch && $quantity > 0 && $from_branch !== $to_branch) {
        $stmt = $db->prepare("SELECT quantity FROM stock WHERE product_id = :pid AND branch_id = :bid");
        $stmt->execute([':pid' => $product_id, ':bid' => $from_branch]);
        $source = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$source || $source['quantity'] < $quantity) {
            $message = "❌ Not enough stock in source branch.";
        } else {
            $db->beginTransaction();
            try {
                $updateFrom = $db->prepare("UPDATE stock SET quantity = quantity - :qty WHERE product_id = :pid AND branch_id = :bid");
                $updateFrom->execute([':qty' => $quantity, ':pid' => $product_id, ':bid' => $from_branch]);

                $check = $db->prepare("SELECT id FROM stock WHERE product_id = :pid AND branch_id = :bid");
                $check->execute([':pid' => $product_id, ':bid' => $to_branch]);

                if ($check->rowCount() > 0) {
                    $updateTo = $db->prepare("UPDATE stock SET quantity = quantity + :qty WHERE product_id = :pid AND branch_id = :bid");
                    $updateTo->execute([':qty' => $quantity, ':pid' => $product_id, ':bid' => $to_branch]);
                } else {
                    $insertTo = $db->prepare("INSERT INTO stock (product_id, branch_id, quantity) VALUES (:pid, :bid, :qty)");
                    $insertTo->execute([':pid' => $product_id, ':bid' => $to_branch, ':qty' => $quantity]);
                }

                $insertMove = $db->prepare("
                    INSERT INTO stock_movements (product_id, from_branch, to_branch, movement_type, quantity, remarks)
                    VALUES (:pid, :from_b, :to_b, 'transfer', :qty, :remarks)
                ");
                $insertMove->execute([
                    ':pid' => $product_id,
                    ':from_b' => $from_branch,
                    ':to_b' => $to_branch,
                    ':qty' => $quantity,
                    ':remarks' => $remarks
                ]);

                $db->commit();
                $message = "✅ Stock transferred successfully!";
            } catch (Exception $e) {
                $db->rollBack();
                $message = "❌ Error: " . $e->getMessage();
            }
        }
    } else {
        $message = "⚠️ Please fill all fields correctly.";
    }
}

/* 🔹 4. Fetch recent transfers */
$query = "
    SELECT sm.movement_id, p.product_name, 
           fb.branch_name AS from_branch_name, 
           tb.branch_name AS to_branch_name, 
           sm.quantity, sm.movement_date, sm.remarks
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.product_id
    LEFT JOIN branches fb ON sm.from_branch = fb.branch_id
    LEFT JOIN branches tb ON sm.to_branch = tb.branch_id
    WHERE sm.movement_type = 'transfer'
    ORDER BY sm.movement_date DESC
";
$transfers = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Transfer - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: "Poppins", sans-serif; }
        .container { margin-top: 40px; }
        .card { border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .btn-primary { background-color: #3b82f6; border: none; }
        .btn-primary:hover { background-color: #2563eb; }
        .text-qty { font-size: 0.9rem; color: #0f172a; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="card p-4 mb-4">
            <h3 class="text-center text-primary fw-semibold mb-3">Stock Transfer</h3>
            <?php if ($message): ?>
                <div class="alert alert-info text-center shadow-sm"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- ✅ Stock Transfer Form -->
            <form method="POST" class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Product</label>
                    <select name="product_id" id="product_id" class="form-select" required onchange="fetchQuantity()">
                        <option value="">Select Product</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?php echo $p['product_id']; ?>"><?php echo htmlspecialchars($p['product_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">From Branch</label>
                    <select name="from_branch" id="from_branch" class="form-select" required onchange="fetchQuantity()">
                        <option value="">Select Branch</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?php echo $b['branch_id']; ?>"><?php echo htmlspecialchars($b['branch_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-qty" id="availableQty"></small>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">To Branch</label>
                    <select name="to_branch" class="form-select" required>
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

                <div class="col-md-12">
                    <label class="form-label fw-semibold">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                </div>

                <div class="col-md-12 text-end">
                    <button type="submit" name="transfer_stock" class="btn btn-primary px-4">Transfer Stock</button>
                </div>
            </form>
        </div>

        <!-- ✅ Recent Transfers Table -->
        <div class="card p-4">
            <h4 class="text-center text-primary mb-3">Recent Transfers</h4>
            <?php if (count($transfers) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>From Branch</th>
                                <th>To Branch</th>
                                <th>Quantity</th>
                                <th>Date</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transfers as $i => $t): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><?php echo htmlspecialchars($t['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['from_branch_name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['to_branch_name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['quantity']); ?></td>
                                    <td><?php echo htmlspecialchars($t['movement_date']); ?></td>
                                    <td><?php echo htmlspecialchars($t['remarks']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">No stock transfers recorded yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ✅ Embedded JS for quantity check -->
    <script>
        async function fetchQuantity() {
            const product = document.getElementById('product_id').value;
            const branch = document.getElementById('from_branch').value;
            const qtyLabel = document.getElementById('availableQty');
            qtyLabel.innerText = "";

            if (product && branch) {
                const response = await fetch(`stock_transfer.php?action=get_quantity&product_id=${product}&branch_id=${branch}`);
                const data = await response.json();
                qtyLabel.innerText = data.quantity !== null
                    ? `Available stock: ${data.quantity}`
                    : "No stock record found.";
            }
        }
    </script>
</body>
</html>
