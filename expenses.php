<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $title    = trim($_POST['title']);
    $category = trim($_POST['category']);
    $amount   = floatval($_POST['amount']);
    $date     = $_POST['expense_date'];

    if (empty($title) || $amount <= 0 || empty($date)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO expenses (user_id, title, category, amount, expense_date) VALUES (?,?,?,?,?)");
        $stmt->bind_param("issds", $uid, $title, $category, $amount, $date);
        if ($stmt->execute()) { $success = "Expense added!"; }
        else { $error = "Failed to add expense."; }
        $stmt->close();
    }
}

if (isset($_GET['delete'])) {
    $did = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM expenses WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: expenses.php?msg=deleted");
    exit();
}
if (isset($_GET['msg'])) $success = "Expense deleted.";

$totalExp  = $conn->query("SELECT COALESCE(SUM(amount),0) as s FROM expenses WHERE user_id=$uid")->fetch_assoc()['s'];
$thisMonth = date('Y-m');
$monthExp  = $conn->query("SELECT COALESCE(SUM(amount),0) as s FROM expenses WHERE user_id=$uid AND DATE_FORMAT(expense_date,'%Y-%m')='$thisMonth'")->fetch_assoc()['s'];
$expenses  = $conn->query("SELECT * FROM expenses WHERE user_id=$uid ORDER BY expense_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Expenses - Ledgerly</title>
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
      <li><a href="expenses.php" class="active"><span class="icon">💸</span> Expenses</a></li>
      <li><a href="khata.php"><span class="icon">📖</span> Digital Khata</a></li>
      <li><a href="barcode.php"><span class="icon">🔖</span> Barcodes</a></li>
      <li><a href="staff.php"><span class="icon">👥</span> Staff</a></li>
      <li><a href="suppliers.php"><span class="icon">🚛</span> Suppliers</a></li>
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
      <div><h1>Expenses</h1><p>Track where your money is going</p></div>
      <button onclick="document.getElementById('expForm').style.display = document.getElementById('expForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ Add Expense</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card">
        <div class="stat-icon red">💸</div>
        <div class="stat-info">
          <h3>₹<?php echo number_format($totalExp, 0); ?></h3>
          <p>Total Expenses (All Time)</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon yellow">📅</div>
        <div class="stat-info">
          <h3>₹<?php echo number_format($monthExp, 0); ?></h3>
          <p>This Month</p>
        </div>
      </div>
    </div>

    <!-- ADD FORM -->
    <div id="expForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Add New Expense</h3>
      <form method="POST">
        <div class="form-row">
          <div class="form-group">
            <label>Expense Title</label>
            <input type="text" name="title" placeholder="e.g. Electricity Bill" required>
          </div>
          <div class="form-group">
            <label>Category</label>
            <select name="category">
              <option value="Utilities">Utilities</option>
              <option value="Rent">Rent</option>
              <option value="Purchase">Stock Purchase</option>
              <option value="Transport">Transport</option>
              <option value="Salary">Salary</option>
              <option value="Marketing">Marketing</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Amount (₹)</label>
            <input type="number" name="amount" placeholder="0.00" min="0" step="0.01" required>
          </div>
          <div class="form-group">
            <label>Date</label>
            <input type="date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
        </div>
        <button type="submit" name="add_expense" class="btn btn-primary">Save Expense</button>
        <button type="button" onclick="document.getElementById('expForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <!-- TABLE -->
    <div class="card">
      <h3 style="font-family:var(--font-heading);margin-bottom:16px;">All Expenses</h3>
      <div style="margin-bottom:14px;">
        <input type="text" id="expSearch" oninput="filterTable('expSearch','expTable')"
          placeholder="🔍 Search expenses..."
          style="width:100%;padding:10px 14px;border:2px solid var(--mid-gray);border-radius:var(--radius-sm);font-family:var(--font-body);outline:none;">
      </div>
      <div class="table-wrapper">
        <table id="expTable">
          <thead>
            <tr><th>#</th><th>Title</th><th>Category</th><th>Amount</th><th>Date</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php if ($expenses->num_rows > 0): ?>
              <?php $i=1; while ($e = $expenses->fetch_assoc()): ?>
              <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($e['title']); ?></td>
                <td><span class="badge badge-warning"><?php echo htmlspecialchars($e['category']); ?></span></td>
                <td><strong>₹<?php echo number_format($e['amount'], 2); ?></strong></td>
                <td><?php echo date('d M Y', strtotime($e['expense_date'])); ?></td>
                <td>
                  <a href="expenses.php?delete=<?php echo $e['id']; ?>"
                     class="btn btn-danger btn-sm"
                     onclick="return confirmDelete('Delete this expense?')">Delete</a>
                </td>
              </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="6" style="text-align:center;color:var(--text-light);padding:40px;">No expenses yet. Click "+ Add Expense" to get started.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>