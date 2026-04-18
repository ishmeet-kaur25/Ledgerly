<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_bill'])) {
    $customerName = trim($_POST['customer_name']);
    $total        = floatval($_POST['total_amount']);
    $items        = $_POST['item_name']  ?? [];
    $qtys         = $_POST['item_qty']   ?? [];
    $prices       = $_POST['item_price'] ?? [];

    if (empty($customerName) || $total <= 0) {
        $error = "Please fill in customer name and add at least one item.";
    } else {
        $stmt = $conn->prepare("INSERT INTO bills (user_id, customer_name, total_amount) VALUES (?,?,?)");
        $stmt->bind_param("isd", $uid, $customerName, $total);
        if ($stmt->execute()) {
            $billId = $conn->insert_id;
            $si = $conn->prepare("INSERT INTO bill_items (bill_id, item_name, quantity, price) VALUES (?,?,?,?)");
            foreach ($items as $k => $itemName) {
                if (empty(trim($itemName))) continue;
                $qty   = intval($qtys[$k]);
                $price = floatval($prices[$k]);
                $si->bind_param("isid", $billId, $itemName, $qty, $price);
                $si->execute();
            }
            $si->close();
            $success = "Bill #$billId created for $customerName!";
        } else {
            $error = "Failed to create bill.";
        }
        $stmt->close();
    }
}

if (isset($_GET['delete'])) {
    $did = intval($_GET['delete']);
    $conn->query("DELETE FROM bill_items WHERE bill_id=$did");
    $stmt = $conn->prepare("DELETE FROM bills WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: billing.php?msg=deleted");
    exit();
}
if (isset($_GET['msg'])) $success = "Bill deleted.";
$bills = $conn->query("SELECT * FROM bills WHERE user_id=$uid ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Billing - Ledgerly</title>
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
      <li><a href="billing.php" class="active"><span class="icon">🧾</span> Billing</a></li>
      <li><a href="expenses.php"><span class="icon">💸</span> Expenses</a></li>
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
      <div><h1>Billing</h1><p>Create and manage customer bills</p></div>
      <button onclick="document.getElementById('billForm').style.display = document.getElementById('billForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ New Bill</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- CREATE BILL FORM -->
    <div id="billForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Create New Bill</h3>
      <form method="POST">
        <div class="form-group">
          <label>Customer Name</label>
          <input type="text" name="customer_name" placeholder="Enter customer name" required>
        </div>
        <h4 style="margin-bottom:12px;color:var(--text-mid);">Items</h4>
        <div id="billRows">
          <div class="bill-row form-row" style="margin-bottom:10px;">
            <div class="form-group">
              <input type="text" name="item_name[]" placeholder="Item name" required>
            </div>
            <div class="form-group">
              <input type="number" name="item_qty[]" placeholder="Qty" class="bill-qty" min="1" value="1" oninput="calculateBillTotal()">
            </div>
            <div class="form-group">
              <input type="number" name="item_price[]" placeholder="Price ₹" class="bill-price" min="0" value="0" oninput="calculateBillTotal()">
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:2px;">
              <span class="bill-sub" style="font-weight:600;color:var(--primary);min-width:80px;">₹0.00</span>
            </div>
          </div>
        </div>
        <button type="button" onclick="addBillRow()" class="btn btn-outline btn-sm" style="margin-bottom:18px;">+ Add Row</button>
        <div style="background:var(--light-gray);padding:14px 18px;border-radius:var(--radius-sm);margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;">
          <span style="font-weight:600;font-size:1rem;">Total Amount</span>
          <span id="billTotal" style="font-size:1.4rem;font-weight:700;color:var(--primary);">₹0.00</span>
        </div>
        <input type="hidden" name="total_amount" id="hiddenTotal">
        <button type="submit" name="create_bill" class="btn btn-primary"
          onclick="document.getElementById('hiddenTotal').value = document.getElementById('billTotal').textContent.replace('₹','')">
          Save Bill
        </button>
        <button type="button" onclick="document.getElementById('billForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <!-- BILLS TABLE -->
    <div class="card">
      <h3 style="font-family:var(--font-heading);margin-bottom:16px;">All Bills</h3>
      <div style="margin-bottom:14px;">
        <input type="text" id="billSearch" oninput="filterTable('billSearch','billTable')"
          placeholder="🔍 Search by customer name..."
          style="width:100%;padding:10px 14px;border:2px solid var(--mid-gray);border-radius:var(--radius-sm);font-family:var(--font-body);outline:none;">
      </div>
      <div class="table-wrapper">
        <table id="billTable">
          <thead>
            <tr><th>#</th><th>Customer</th><th>Total</th><th>Date</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php if ($bills->num_rows > 0): ?>
              <?php $i=1; while ($b = $bills->fetch_assoc()): ?>
              <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                <td><strong>₹<?php echo number_format($b['total_amount'], 2); ?></strong></td>
                <td><?php echo date('d M Y', strtotime($b['created_at'])); ?></td>
                <td>
                  <a href="download_bill.php?id=<?php echo $b['id']; ?>" 
                     style="background:#2A6049;color:white;padding:5px 12px;margin-right:5px;display:inline-block;text-decoration:none;border-radius:6px;font-size:12px;">
                     📄 PDF
                  </a>
                  <a href="billing.php?delete=<?php echo $b['id']; ?>"
                     class="btn btn-danger btn-sm"
                     onclick="return confirmDelete('Delete this bill?')">Delete</a>
                </td>
              </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="5" style="text-align:center;color:var(--text-light);padding:40px;">No bills yet. Create your first bill!</td></tr>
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