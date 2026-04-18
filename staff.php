<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";

// ADD STAFF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $name      = trim($_POST['name']);
    $role      = trim($_POST['role']);
    $phone     = trim($_POST['phone']);
    $salary    = floatval($_POST['salary']);
    $join_date = $_POST['join_date'];

    if (empty($name) || empty($role)) {
        $error = "Name and role are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO staff (user_id, name, role, phone, salary, join_date) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("isssds", $uid, $name, $role, $phone, $salary, $join_date);
        if ($stmt->execute()) { $success = "Staff member added!"; }
        else { $error = "Failed to add staff."; }
        $stmt->close();
    }
}

// DELETE STAFF
if (isset($_GET['delete'])) {
    $did  = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM staff WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: staff.php?msg=deleted");
    exit();
}

// TOGGLE STATUS
if (isset($_GET['toggle'])) {
    $tid  = intval($_GET['toggle']);
    $stmt = $conn->prepare("UPDATE staff SET status = IF(status='active','inactive','active') WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $tid, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: staff.php");
    exit();
}

if (isset($_GET['msg'])) $success = "Staff member deleted.";

// STATS
$totalStaff  = $conn->query("SELECT COUNT(*) as c FROM staff WHERE user_id=$uid")->fetch_assoc()['c'];
$activeStaff = $conn->query("SELECT COUNT(*) as c FROM staff WHERE user_id=$uid AND status='active'")->fetch_assoc()['c'];
$totalSalary = $conn->query("SELECT COALESCE(SUM(salary),0) as s FROM staff WHERE user_id=$uid AND status='active'")->fetch_assoc()['s'];

$staffList = $conn->query("SELECT * FROM staff WHERE user_id=$uid ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff - Ledgerly</title>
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
      <li><a href="staff.php" class="active"><span class="icon">👥</span> Staff</a></li>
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
      <div>
        <h1>Staff Management 👥</h1>
        <p>Manage your shop employees</p>
      </div>
      <button onclick="document.getElementById('addForm').style.display = document.getElementById('addForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ Add Staff</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card">
        <div class="stat-icon blue">👥</div>
        <div class="stat-info">
          <h3><?php echo $totalStaff; ?></h3>
          <p>Total Staff</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">✅</div>
        <div class="stat-info">
          <h3><?php echo $activeStaff; ?></h3>
          <p>Active Staff</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon yellow">💰</div>
        <div class="stat-info">
          <h3>₹<?php echo number_format($totalSalary, 0); ?></h3>
          <p>Monthly Salary</p>
        </div>
      </div>
    </div>

    <!-- ADD FORM -->
    <div id="addForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Add New Staff Member</h3>
      <form method="POST">
        <div class="form-row">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" placeholder="e.g. Ramesh Kumar" required>
          </div>
          <div class="form-group">
            <label>Role / Position</label>
            <select name="role">
              <option value="Cashier">Cashier</option>
              <option value="Manager">Manager</option>
              <option value="Sales Staff">Sales Staff</option>
              <option value="Helper">Helper</option>
              <option value="Security">Security</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" name="phone" placeholder="e.g. 9876543210">
          </div>
          <div class="form-group">
            <label>Monthly Salary (₹)</label>
            <input type="number" name="salary" placeholder="0" min="0" step="100">
          </div>
        </div>
        <div class="form-group">
          <label>Join Date</label>
          <input type="date" name="join_date" value="<?php echo date('Y-m-d'); ?>">
        </div>
        <button type="submit" name="add_staff" class="btn btn-primary">Save Staff</button>
        <button type="button" onclick="document.getElementById('addForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <!-- SEARCH -->
    <div class="card" style="margin-bottom:16px;padding:14px 20px;">
      <input type="text" id="staffSearch" oninput="filterTable('staffSearch','staffTable')"
        placeholder="🔍 Search staff by name or role..."
        style="width:100%;border:none;outline:none;font-size:0.95rem;font-family:var(--font-body);">
    </div>

    <!-- STAFF TABLE -->
    <div class="table-wrapper">
      <table id="staffTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Role</th>
            <th>Phone</th>
            <th>Salary</th>
            <th>Join Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($staffList->num_rows > 0): ?>
            <?php $i=1; while ($s = $staffList->fetch_assoc()): ?>
            <tr>
              <td><?php echo $i++; ?></td>
              <td><strong><?php echo htmlspecialchars($s['name']); ?></strong></td>
              <td><?php echo htmlspecialchars($s['role']); ?></td>
              <td><?php echo $s['phone'] ? $s['phone'] : '-'; ?></td>
              <td>₹<?php echo number_format($s['salary'], 0); ?>/mo</td>
              <td><?php echo $s['join_date'] ? date('d M Y', strtotime($s['join_date'])) : '-'; ?></td>
              <td>
                <a href="staff.php?toggle=<?php echo $s['id']; ?>">
                  <?php if ($s['status'] === 'active'): ?>
                    <span class="badge badge-success">Active</span>
                  <?php else: ?>
                    <span class="badge badge-danger">Inactive</span>
                  <?php endif; ?>
                </a>
              </td>
              <td>
                <a href="staff.php?delete=<?php echo $s['id']; ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirmDelete('Delete <?php echo htmlspecialchars($s['name']); ?>?')">Delete</a>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" style="text-align:center;color:var(--text-light);padding:40px;">
                No staff added yet. Click "+ Add Staff" to get started.
              </td>
            </tr>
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