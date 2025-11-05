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

$isAdmin = ($_SESSION['role'] === 'admin'); // ✅ Only Admin can delete
$message = "";

// ✅ Add new supplier (Admin + Stock Manager)
if (isset($_POST['add_supplier'])) {
    $supplier_name = $_POST['supplier_name'];
    $contact_person = $_POST['contact_person'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];

    $stmt = $db->prepare("INSERT INTO suppliers (supplier_name, contact_person, phone, email, address)
                          VALUES (:sname, :contact, :phone, :email, :address)");
    $stmt->execute([
        ':sname' => $supplier_name,
        ':contact' => $contact_person,
        ':phone' => $phone,
        ':email' => $email,
        ':address' => $address
    ]);

    $message = "✅ Supplier added successfully!";
}

// ✅ Edit supplier (Admin + Stock Manager)
if (isset($_POST['edit_supplier'])) {
    $id = $_POST['supplier_id'];
    $supplier_name = $_POST['supplier_name'];
    $contact_person = $_POST['contact_person'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];

    $stmt = $db->prepare("UPDATE suppliers 
                          SET supplier_name = :sname, contact_person = :contact, phone = :phone, email = :email, address = :address 
                          WHERE supplier_id = :id");
    $stmt->execute([
        ':sname' => $supplier_name,
        ':contact' => $contact_person,
        ':phone' => $phone,
        ':email' => $email,
        ':address' => $address,
        ':id' => $id
    ]);

    $message = "✏️ Supplier updated successfully!";
}

// ✅ Delete supplier (Admin only)
if ($isAdmin && isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM suppliers WHERE supplier_id = :id");
    $stmt->execute([':id' => $id]);
    $message = "🗑️ Supplier deleted successfully!";
}

// ✅ Fetch suppliers
$suppliers = $db->query("SELECT * FROM suppliers ORDER BY supplier_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Suppliers - Inventory System</title>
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
            <h3 class="text-center text-primary fw-semibold mb-3">Manage Suppliers</h3>

            <?php if ($message): ?>
                <div class="alert alert-info text-center shadow-sm"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- ✅ Add Supplier Form -->
            <form method="POST" class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Supplier Name</label>
                    <input type="text" name="supplier_name" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Phone</label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="example@email.com">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-semibold">Address</label>
                    <input type="text" name="address" class="form-control" placeholder="Supplier address">
                </div>
                <div class="col-md-12 text-end">
                    <button type="submit" name="add_supplier" class="btn btn-primary px-4">Add Supplier</button>
                </div>
            </form>
        </div>

        <!-- ✅ Supplier List -->
        <div class="card p-4">
            <h4 class="text-center text-primary mb-3">Supplier List</h4>
            <?php if (count($suppliers) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Supplier Name</th>
                                <th>Contact Person</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Address</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suppliers as $i => $s): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><?php echo htmlspecialchars($s['supplier_name']); ?></td>
                                    <td><?php echo htmlspecialchars($s['contact_person']); ?></td>
                                    <td><?php echo htmlspecialchars($s['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                                    <td><?php echo htmlspecialchars($s['address']); ?></td>
                                    <td>
                                        <!-- Edit Button -->
                                        <button class="btn btn-sm btn-primary" 
                                            data-bs-toggle="modal"
                                            data-bs-target="#editModal<?php echo $s['supplier_id']; ?>">
                                            Edit
                                        </button>

                                        <!-- Delete Button (Admin Only) -->
                                        <?php if ($isAdmin): ?>
                                            <a href="?delete=<?php echo $s['supplier_id']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Are you sure you want to delete this supplier?');">
                                               Delete
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <!-- 🔹 Edit Modal -->
                                <div class="modal fade" id="editModal<?php echo $s['supplier_id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">Edit Supplier</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="supplier_id" value="<?php echo $s['supplier_id']; ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Supplier Name</label>
                                                        <input type="text" name="supplier_name" class="form-control" value="<?php echo htmlspecialchars($s['supplier_name']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Contact Person</label>
                                                        <input type="text" name="contact_person" class="form-control" value="<?php echo htmlspecialchars($s['contact_person']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Phone</label>
                                                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($s['phone']); ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($s['email']); ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Address</label>
                                                        <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($s['address']); ?>">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="submit" name="edit_supplier" class="btn btn-primary">Save Changes</button>
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <!-- End Modal -->
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">No suppliers found.</div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
