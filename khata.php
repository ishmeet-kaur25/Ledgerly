<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_customer'])) {
    $name  = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    if (empty($name)) { $error = "Customer name is required."; }
    else {
        $stmt = $conn->prepare("INSERT INTO customers (user_id, name, phone) VALUES (?,?,?)");
        $stmt->bind_param("iss", $uid, $name, $phone);
        if ($stmt->execute()) { $success = "Customer added!"; }
        else { $error = "Failed to add customer."; }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {
    $cid    = intval($_POST['customer_id']);
    $type   = $_POST['type'];
    $amount = floatval($_POST['amount']);
    $note   = trim($_POST['note']);
    if ($amount <= 0) { $error = "Amount must be greater than 0."; }
    else {
        $stmt = $conn->prepare("INSERT INTO khata_transactions (customer_id, type, amount, note) VALUES (?,?,?,?)");
        $stmt->bind_param("isds", $cid, $type, $amount, $note);
        if ($stmt->execute()) { $success = "Transaction recorded!"; }
        else { $error = "Failed to record transaction."; }
        $stmt->close();
    }
}

if (isset($_GET['delete_customer'])) {
    $did = intval($_GET['delete_customer']);
    $conn->query("DELETE FROM khata_transactions WHERE customer_id=$did");
    $stmt = $conn->prepare("DELETE FROM customers WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: khata.php?msg=deleted");
    exit();
}
if (isset($_GET['msg'])) $success = "Customer deleted.";

$customers = $conn->query("
    SELECT c.*,
        COALESCE(SUM(CASE WHEN kt.type='debit' THEN kt.amount ELSE 0 END),0) -
        COALESCE(SUM(CASE WHEN kt.type='credit' THEN kt.amount ELSE 0 END),0) AS balance
    FROM customers c
    LEFT JOIN khata_transactions kt ON c.id = kt.customer_id
    WHERE c.user_id=$uid
    GROUP BY c.id
    ORDER BY c.name ASC
");

$selectedCustomer = null;
$transactions     = null;
$totalDebit = 0;
$totalCredit = 0;
$runningBalance = 0;

if (isset($_GET['customer'])) {
    $cid    = intval($_GET['customer']);
    $scStmt = $conn->prepare("SELECT * FROM customers WHERE id=? AND user_id=?");
    $scStmt->bind_param("ii", $cid, $uid);
    $scStmt->execute();
    $scResult = $scStmt->get_result();
    if ($scResult->num_rows > 0) {
        $selectedCustomer = $scResult->fetch_assoc();
        $transactions = $conn->query("SELECT * FROM khata_transactions WHERE customer_id=$cid ORDER BY created_at ASC");
        
        // Calculate totals
        $totals = $conn->query("
            SELECT 
                COALESCE(SUM(CASE WHEN type='debit' THEN amount ELSE 0 END),0) as total_debit,
                COALESCE(SUM(CASE WHEN type='credit' THEN amount ELSE 0 END),0) as total_credit
            FROM khata_transactions 
            WHERE customer_id=$cid
        ")->fetch_assoc();
        $totalDebit = $totals['total_debit'];
        $totalCredit = $totals['total_credit'];
    }
    $scStmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Digital Khata - Ledgerly</title>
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
      <li><a href="khata.php" class="active"><span class="icon">📖</span> Digital Khata</a></li>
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
      <div><h1>Digital Khata 📖</h1><p>Track customer credit and pending payments</p></div>
      <button onclick="document.getElementById('addCustForm').style.display = document.getElementById('addCustForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ Add Customer</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- ADD CUSTOMER FORM -->
    <div id="addCustForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:16px;">Add New Customer</h3>
      <form method="POST">
        <div class="form-row">
          <div class="form-group">
            <label>Customer Name</label>
            <input type="text" name="name" placeholder="e.g. Suresh Patil" required>
          </div>
          <div class="form-group">
            <label>Phone Number (optional)</label>
            <input type="tel" name="phone" placeholder="e.g. 9876543210">
          </div>
        </div>
        <button type="submit" name="add_customer" class="btn btn-primary">Add Customer</button>
        <button type="button" onclick="document.getElementById('addCustForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <?php if ($selectedCustomer): ?>
    <!-- CUSTOMER DETAIL VIEW WITH HISTORY -->
    <div class="card" style="margin-bottom:24px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
        <div>
          <h3 style="font-family:var(--font-heading);"><?php echo htmlspecialchars($selectedCustomer['name']); ?></h3>
          <?php if ($selectedCustomer['phone']): ?>
            <p style="color:var(--text-light);font-size:0.85rem;">📞 <?php echo htmlspecialchars($selectedCustomer['phone']); ?></p>
          <?php endif; ?>
        </div>
        <a href="khata.php" class="btn btn-outline btn-sm">← Back to All Customers</a>
      </div>

      <!-- SUMMARY CARDS -->
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-bottom:20px;">
        <div style="background:#fdecea;padding:15px;border-radius:10px;text-align:center;">
          <p style="font-size:0.75rem;color:var(--text-light);">💰 TOTAL DEBIT (Owes You)</p>
          <p style="font-size:1.3rem;font-weight:700;color:var(--danger);">₹<?php echo number_format($totalDebit, 2); ?></p>
        </div>
        <div style="background:#d4edda;padding:15px;border-radius:10px;text-align:center;">
          <p style="font-size:0.75rem;color:var(--text-light);">✅ TOTAL CREDIT (Paid)</p>
          <p style="font-size:1.3rem;font-weight:700;color:var(--success);">₹<?php echo number_format($totalCredit, 2); ?></p>
        </div>
        <div style="background:#fff3cd;padding:15px;border-radius:10px;text-align:center;">
          <p style="font-size:0.75rem;color:var(--text-light);">📊 NET BALANCE</p>
          <p style="font-size:1.3rem;font-weight:700;color:<?php echo ($totalDebit - $totalCredit) > 0 ? 'var(--danger)' : 'var(--success)'; ?>">
            ₹<?php echo number_format(abs($totalDebit - $totalCredit), 2); ?>
            <?php echo ($totalDebit - $totalCredit) > 0 ? '(Owes You)' : '(Cleared)'; ?>
          </p>
        </div>
      </div>

      <!-- ADD TRANSACTION -->
      <form method="POST" style="background:var(--light-gray);padding:18px;border-radius:var(--radius-sm);margin-bottom:18px;">
        <input type="hidden" name="customer_id" value="<?php echo $selectedCustomer['id']; ?>">
        <h4 style="margin-bottom:12px;">➕ Record New Transaction</h4>
        <div class="form-row">
          <div class="form-group">
            <label>Type</label>
            <select name="type">
              <option value="debit">📝 Debit (they bought on credit - owes you)</option>
              <option value="credit">💰 Credit (they paid you)</option>
            </select>
          </div>
          <div class="form-group">
            <label>Amount (₹)</label>
            <input type="number" name="amount" placeholder="0.00" min="0" step="0.01" required>
          </div>
        </div>
        <div class="form-group">
          <label>Note (optional)</label>
          <input type="text" name="note" placeholder="e.g. Bought 3 sarees">
        </div>
        <button type="submit" name="add_transaction" class="btn btn-primary">Record Transaction</button>
      </form>

      <!-- TRANSACTION HISTORY TABLE -->
      <h4 style="margin-bottom:12px;">📜 Transaction History</h4>
      <div class="table-wrapper">
        <table style="width:100%;">
          <thead>
            <tr><th>Date</th><th>Type</th><th>Amount</th><th>Note</th><th>Balance</th></tr>
          </thead>
          <tbody>
            <?php if ($transactions && $transactions->num_rows > 0): ?>
              <?php 
              $balance = 0;
              while ($t = $transactions->fetch_assoc()): 
                if ($t['type'] === 'debit') {
                    $balance += $t['amount'];
                } else {
                    $balance -= $t['amount'];
                }
              ?>
              <tr>
                <td><?php echo date('d M Y, h:i A', strtotime($t['created_at'])); ?></td>
                <td>
                  <?php if ($t['type'] === 'debit'): ?>
                    <span class="badge badge-danger">Debit (Owes)</span>
                  <?php else: ?>
                    <span class="badge badge-success">Credit (Paid)</span>
                  <?php endif; ?>
                </td>
                <td><strong>₹<?php echo number_format($t['amount'], 2); ?></strong></td>
                <td><?php echo htmlspecialchars($t['note'] ?? '-'); ?></td>
                <td>
                  <strong style="color:<?php echo $balance > 0 ? 'var(--danger)' : 'var(--success)'; ?>">
                    ₹<?php echo number_format(abs($balance), 2); ?>
                    <?php echo $balance > 0 ? '(Owes)' : '(Paid)'; ?>
                  </strong>
                </td>
              </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="5" style="text-align:center;color:var(--text-light);padding:30px;">No transactions yet. Add your first transaction above!</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php else: ?>
    <!-- CUSTOMERS LIST -->
    <?php if ($customers->num_rows > 0): ?>
      <div class="khata-customer-list">
        <?php while ($c = $customers->fetch_assoc()): ?>
        <div class="khata-card">
          <h3><?php echo htmlspecialchars($c['name']); ?></h3>
          <p class="phone"><?php echo $c['phone'] ? '📞 '.$c['phone'] : 'No phone'; ?></p>
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <div>
              <p style="font-size:0.78rem;color:var(--text-light);margin-bottom:2px;">Balance Due</p>
              <p class="khata-balance <?php echo $c['balance'] > 0 ? 'balance-due' : 'balance-clear'; ?>">
                ₹<?php echo number_format(abs($c['balance']), 2); ?>
                <?php echo $c['balance'] > 0 ? '(Owes you)' : '(Cleared)'; ?>
              </p>
            </div>
            <div style="display:flex;gap:8px;">
              <a href="khata.php?customer=<?php echo $c['id']; ?>" class="btn btn-outline btn-sm">View History</a>
              <a href="khata.php?delete_customer=<?php echo $c['id']; ?>"
                 class="btn btn-danger btn-sm"
                 onclick="return confirmDelete('Delete this customer and all their transactions?')">Delete</a>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="card" style="text-align:center;padding:60px;">
        <p style="font-size:3rem;margin-bottom:16px;">📖</p>
        <h3 style="font-family:var(--font-heading);margin-bottom:8px;">No Customers Yet</h3>
        <p style="color:var(--text-light);margin-bottom:20px;">Add your first customer to start tracking credit.</p>
        <button onclick="document.getElementById('addCustForm').style.display='block'" class="btn btn-primary">+ Add First Customer</button>
      </div>
    <?php endif; ?>
    <?php endif; ?>

  </main>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>