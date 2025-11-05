<?php
session_start();
include 'database.php';

// ✅ Access control (Admin only)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: loginpage.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// 🧮 Total inventory items
$totalQuery = $db->query("SELECT COUNT(*) AS total FROM stock");
$totalInventory = $totalQuery->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// ⚠️ Low stock items
$lowQuery = $db->query("SELECT COUNT(*) AS low FROM stock WHERE quantity <= reorder_level");
$lowStock = $lowQuery->fetch(PDO::FETCH_ASSOC)['low'] ?? 0;

// 📦 Stock summary
$stockQuery = $db->query("
    SELECT 
        p.product_name,
        b.branch_name,
        s.quantity,
        s.reorder_level,
        CASE 
            WHEN s.quantity <= s.reorder_level THEN 'Low'
            ELSE 'OK'
        END AS stock_status
    FROM stock s
    LEFT JOIN products p ON s.product_id = p.product_id
    LEFT JOIN branches b ON s.branch_id = b.branch_id
    ORDER BY p.product_name ASC
");
$stockList = $stockQuery->fetchAll(PDO::FETCH_ASSOC);

// 🔄 Stock movement history (last 10)
$movementQuery = $db->query("
    SELECT 
        m.movement_id,
        p.product_name,
        fb.branch_name AS from_branch,
        tb.branch_name AS to_branch,
        m.movement_type,
        m.quantity,
        m.movement_date,
        m.remarks
    FROM stock_movements m
    LEFT JOIN products p ON m.product_id = p.product_id
    LEFT JOIN branches fb ON m.from_branch = fb.branch_id
    LEFT JOIN branches tb ON m.to_branch = tb.branch_id
    ORDER BY m.movement_date DESC
    LIMIT 10
");
$movements = $movementQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Reports - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; font-family: "Poppins", sans-serif; }
        .card { border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .report-header { color: #2563eb; }
        .table th { background-color: #dbeafe; }
        .badge-low { background-color: #ef4444; }
        .badge-ok { background-color: #22c55e; }
        footer { background: #e2e8f0; padding: 10px; margin-top: 30px; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-5 mb-5">
    <h2 class="text-center report-header fw-semibold mb-4">Inventory Reports</h2>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card p-4 text-center">
                <h5 class="fw-semibold">Total Inventory Items</h5>
                <h2 class="text-primary fw-bold"><?php echo $totalInventory; ?></h2>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card p-4 text-center">
                <h5 class="fw-semibold">Low-Stock Items</h5>
                <h2 class="text-danger fw-bold"><?php echo $lowStock; ?></h2>
            </div>
        </div>
    </div>

    <!-- Stock Summary -->
    <div class="card p-4 mb-4">
        <h4 class="text-primary mb-3">📦 Current Stock Summary</h4>
        <?php if (count($stockList) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Branch</th>
                            <th>Quantity</th>
                            <th>Reorder Level</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stockList as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['branch_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                <td><?php echo htmlspecialchars($item['reorder_level']); ?></td>
                                <td>
                                    <?php if ($item['stock_status'] === 'Low'): ?>
                                        <span class="badge badge-low">Low</span>
                                    <?php else: ?>
                                        <span class="badge badge-ok">OK</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-warning text-center">No inventory records found.</div>
        <?php endif; ?>
    </div>

    <!-- Stock Movements -->
    <div class="card p-4">
        <h4 class="text-primary mb-3">🔄 Recent Stock Movements</h4>
        <?php if (count($movements) > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>From Branch</th>
                            <th>To Branch</th>
                            <th>Quantity</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $i => $m): ?>
                            <tr>
                                <td><?php echo $i + 1; ?></td>
                                <td><?php echo htmlspecialchars($m['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($m['from_branch'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($m['to_branch'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($m['quantity']); ?></td>
                                <td><?php echo htmlspecialchars($m['movement_type']); ?></td>
                                <td><?php echo htmlspecialchars($m['movement_date']); ?></td>
                                <td><?php echo htmlspecialchars($m['remarks']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">No recent stock movements found.</div>
        <?php endif; ?>
    </div>
</div>

<footer class="text-center small">
    Inventory Management System © 2025 | Developed by Stephen Nyerere
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
