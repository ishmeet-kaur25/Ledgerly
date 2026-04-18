<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_supplier'])) {
    $name    = trim($_POST['name']);
    $phone   = trim($_POST['phone']);
    $product = trim($_POST['product']);
    $email   = trim($_POST['email']);
    $address = trim($_POST['address']);

    if (empty($name)) {
        $error = "Supplier name is required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO suppliers (user_id, name, phone, product, email, address) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("isssss", $uid, $name, $phone, $product, $email, $address);
        if ($stmt->execute()) { $success = "Supplier added!"; }
        else { $error = "Failed to add supplier."; }
        $stmt->close();
    }
}

if (isset($_GET['delete'])) {
    $did  = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM suppliers WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: suppliers.php?msg=deleted");
    exit();
}
if (isset($_GET['msg'])) $success = "Supplier deleted.";

$totalSuppliers = $conn->query("SELECT COUNT(*) as c FROM suppliers WHERE user_id=$uid")->fetch_assoc()['c'];
$suppliers = $conn->query("SELECT * FROM suppliers WHERE user_id=$uid ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Suppliers - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<div class="dash-wrapper">
  <aside class="sidebar">
    <div class="sidebar-section">Main</div>
    <ul class="sidebar-menu">
      <li><a href="dashboard.php"><span class="icon">📊</span> Dashboard</a></li>
    </ul>
    <div class="sidebar-section">Business</div>
    <ul class="sidebar-menu">
      <li><a href="inventory.php"><span class="icon">📦</span> Inventory</a></li>
      <li><a href="billing.php"><span class="icon">🧾</span> Billing</a></li>
      <li><a href="expenses.php"><span class="icon">💸</span> Expenses</a></li>
      <li><a href="khata.php"><span class="icon">📖</span> Digital Khata</a></li>
      <li><a href="barcode.php"><span class="icon">🔖</span> Barcodes</a></li>
      <li><a href="staff.php"><span class="icon">👥</span> Staff</a></li>
      <li><a href="suppliers.php" class="active"><span class="icon">🚛</span> Suppliers</a></li>
      <li><a href="reminders.php"><span class="icon">🔔</span> Reminders</a></li>
      <li><a href="reports.php"><span class="icon">📈</span> Reports</a></li>
      <li><a href="gst.php"><span class="icon">🧾</span> GST Bills</a></li>
    </ul>
    <div class="sidebar-section">Other</div>
    <ul class="sidebar-menu">
      <li><a href="about.php"><span class="icon">ℹ️</span> About</a></li>
      <li><a href="contact.php"><span class="icon">✉️</span> Contact</a></li>
      <li><a href="logout.php"><span class="icon">🚪</span> Logout</a></li>
    </ul>
  </aside>

  <main class="dash-content">
    <div class="dash-header">
      <div>
        <h1>Suppliers 🚛</h1>
        <p>Track who you buy stock from</p>
      </div>
      <button onclick="document.getElementById('addForm').style.display = document.getElementById('addForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ Add Supplier</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card">
        <div class="stat-icon blue">🚛</div>
        <div class="stat-info">
          <h3><?php echo $totalSuppliers; ?></h3>
          <p>Total Suppliers</p>
        </div>
      </div>
    </div>

    <!-- ADD FORM -->
    <div id="addForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Add New Supplier</h3>
      <form method="POST">
        <div class="form-row">
          <div class="form-group">
            <label>Supplier Name</label>
            <input type="text" name="name" placeholder="e.g. Rajesh Fabrics" required>
          </div>
          <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" name="phone" placeholder="e.g. 9876543210">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Product They Supply</label>
            <input type="text" name="product" placeholder="e.g. Cotton Sarees">
          </div>
          <div class="form-group">
            <label>Email (optional)</label>
            <input type="email" name="email" placeholder="supplier@example.com">
          </div>
        </div>
        <div class="form-group">
          <label>Address (optional)</label>
          <textarea name="address" placeholder="Supplier address..."></textarea>
        </div>
        <button type="submit" name="add_supplier" class="btn btn-primary">Save Supplier</button>
        <button type="button" onclick="document.getElementById('addForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <!-- SEARCH -->
    <div class="card" style="margin-bottom:16px;padding:14px 20px;">
      <input type="text" id="supSearch" oninput="filterTable('supSearch','supTable')"
        placeholder="🔍 Search suppliers..."
        style="width:100%;border:none;outline:none;font-size:0.95rem;font-family:var(--font-body);">
    </div>

    <!-- TABLE -->
    <div class="table-wrapper">
      <table id="supTable">
        <thead>
          <tr><th>#</th><th>Name</th><th>Phone</th><th>Supplies</th><th>Email</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php if ($suppliers->num_rows > 0): ?>
            <?php $i=1; while ($s = $suppliers->fetch_assoc()): ?>
            <tr>
              <td><?php echo $i++; ?></td>
              <td><strong><?php echo htmlspecialchars($s['name']); ?></strong></td>
              <td><?php echo $s['phone'] ? $s['phone'] : '-'; ?></td>
              <td><?php echo $s['product'] ? htmlspecialchars($s['product']) : '-'; ?></td>
              <td><?php echo $s['email'] ? htmlspecialchars($s['email']) : '-'; ?></td>
              <td>
                <a href="suppliers.php?delete=<?php echo $s['id']; ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirmDelete('Delete this supplier?')">Delete</a>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="6" style="text-align:center;color:var(--text-light);padding:40px;">No suppliers yet. Click "+ Add Supplier" to get started.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>