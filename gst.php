<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_gst_bill'])) {
    $customerName = trim($_POST['customer_name']);
    $gstRate      = floatval($_POST['gst_rate']);
    $subtotal     = floatval($_POST['subtotal']);
    $gstAmount    = ($subtotal * $gstRate) / 100;
    $total        = $subtotal + $gstAmount;
    $items        = $_POST['item_name']  ?? [];
    $qtys         = $_POST['item_qty']   ?? [];
    $prices       = $_POST['item_price'] ?? [];

    if (empty($customerName) || $subtotal <= 0) {
        $error = "Please fill in customer name and add at least one item.";
    } else {
        $stmt = $conn->prepare("INSERT INTO gst_bills (user_id, customer_name, subtotal, gst_rate, gst_amount, total_amount) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("isdddd", $uid, $customerName, $subtotal, $gstRate, $gstAmount, $total);
        if ($stmt->execute()) {
            $billId = $conn->insert_id;
            $si = $conn->prepare("INSERT INTO gst_bill_items (gst_bill_id, item_name, quantity, price) VALUES (?,?,?,?)");
            foreach ($items as $k => $itemName) {
                if (empty(trim($itemName))) continue;
                $qty   = intval($qtys[$k]);
                $price = floatval($prices[$k]);
                $si->bind_param("isid", $billId, $itemName, $qty, $price);
                $si->execute();
            }
            $si->close();
            $success = "GST Bill #$billId created for $customerName!";
        } else {
            $error = "Failed to create bill.";
        }
        $stmt->close();
    }
}

if (isset($_GET['delete'])) {
    $did = intval($_GET['delete']);
    $conn->query("DELETE FROM gst_bill_items WHERE gst_bill_id=$did");
    $stmt = $conn->prepare("DELETE FROM gst_bills WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: gst.php?msg=deleted");
    exit();
}
if (isset($_GET['msg'])) $success = "Bill deleted.";

$bills = $conn->query("SELECT * FROM gst_bills WHERE user_id=$uid ORDER BY created_at DESC");
$totalGSTCollected = $conn->query("SELECT COALESCE(SUM(gst_amount),0) as s FROM gst_bills WHERE user_id=$uid")->fetch_assoc()['s'];
$totalGSTBills = $conn->query("SELECT COUNT(*) as c FROM gst_bills WHERE user_id=$uid")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GST Bills - Ledgerly</title>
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
      <li><a href="suppliers.php"><span class="icon">🚛</span> Suppliers</a></li>
      <li><a href="reminders.php"><span class="icon">🔔</span> Reminders</a></li>
      <li><a href="reports.php"><span class="icon">📈</span> Reports</a></li>
      <li><a href="gst.php" class="active"><span class="icon">🧾</span> GST Bills</a></li>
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
        <h1>GST Bills 🧾</h1>
        <p>Create bills with automatic GST calculation</p>
      </div>
      <button onclick="document.getElementById('gstForm').style.display = document.getElementById('gstForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ New GST Bill</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card">
        <div class="stat-icon blue">🧾</div>
        <div class="stat-info">
          <h3><?php echo $totalGSTBills; ?></h3>
          <p>Total GST Bills</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon yellow">💰</div>
        <div class="stat-info">
          <h3>₹<?php echo number_format($totalGSTCollected, 2); ?></h3>
          <p>Total GST Collected</p>
        </div>
      </div>
    </div>

    <!-- GST INFO BOX -->
    <div class="alert alert-warning" style="margin-bottom:24px;">
      💡 <strong>GST Rates in India:</strong>
      5% (essential goods) &bull;
      12% (standard goods) &bull;
      18% (most services) &bull;
      28% (luxury goods)
    </div>

    <!-- CREATE BILL FORM -->
    <div id="gstForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Create New GST Bill</h3>
      <form method="POST" id="gstBillForm">
        <div class="form-row">
          <div class="form-group">
            <label>Customer Name</label>
            <input type="text" name="customer_name" placeholder="Enter customer name" required>
          </div>
          <div class="form-group">
            <label>GST Rate</label>
            <select name="gst_rate" id="gstRate" onchange="calculateGST()">
              <option value="5">5% — Essential Goods</option>
              <option value="12">12% — Standard Goods</option>
              <option value="18" selected>18% — Services</option>
              <option value="28">28% — Luxury Goods</option>
            </select>
          </div>
        </div>

        <h4 style="margin-bottom:12px;color:var(--text-mid);">Items</h4>
        <div id="gstRows">
          <div class="bill-row form-row" style="margin-bottom:10px;">
            <div class="form-group">
              <input type="text" name="item_name[]" placeholder="Item name" required>
            </div>
            <div class="form-group">
              <input type="number" name="item_qty[]" placeholder="Qty" class="bill-qty" min="1" value="1" oninput="calculateGST()">
            </div>
            <div class="form-group">
              <input type="number" name="item_price[]" placeholder="Price ₹" class="bill-price" min="0" value="0" oninput="calculateGST()">
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:2px;">
              <span class="bill-sub" style="font-weight:600;color:var(--primary);min-width:80px;">₹0.00</span>
            </div>
          </div>
        </div>

        <button type="button" onclick="addGSTRow()" class="btn btn-outline btn-sm" style="margin-bottom:18px;">+ Add Row</button>

        <!-- GST BREAKDOWN BOX -->
        <div style="background:var(--light-gray);padding:18px;border-radius:var(--radius-sm);margin-bottom:18px;">
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
            <span style="color:var(--text-mid);">Subtotal</span>
            <span id="showSubtotal" style="font-weight:600;">₹0.00</span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
            <span style="color:var(--text-mid);">GST (<span id="showRate">18</span>%)</span>
            <span id="showGST" style="font-weight:600;color:var(--warning);">₹0.00</span>
          </div>
          <div style="border-top:2px solid var(--mid-gray);padding-top:10px;display:flex;justify-content:space-between;">
            <span style="font-weight:700;font-size:1rem;">Total Amount</span>
            <span id="showTotal" style="font-size:1.4rem;font-weight:700;color:var(--primary);">₹0.00</span>
          </div>
        </div>

        <!-- Hidden fields -->
        <input type="hidden" name="subtotal" id="hiddenSubtotal">
        <input type="hidden" name="total_amount" id="hiddenTotal">

        <button type="submit" name="create_gst_bill" class="btn btn-primary"
          onclick="
            document.getElementById('hiddenSubtotal').value = parseFloat(document.getElementById('showSubtotal').textContent.replace('₹',''));
            document.getElementById('hiddenTotal').value = parseFloat(document.getElementById('showTotal').textContent.replace('₹',''));
          ">
          Save GST Bill
        </button>
        <button type="button" onclick="document.getElementById('gstForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <!-- BILLS TABLE -->
    <div class="card">
      <h3 style="font-family:var(--font-heading);margin-bottom:16px;">All GST Bills</h3>
      <div style="margin-bottom:14px;">
        <input type="text" id="gstSearch" oninput="filterTable('gstSearch','gstTable')"
          placeholder="🔍 Search by customer name..."
          style="width:100%;padding:10px 14px;border:2px solid var(--mid-gray);border-radius:var(--radius-sm);font-family:var(--font-body);outline:none;">
      </div>
      <div class="table-wrapper">
        <table id="gstTable">
          <thead>
            <tr><th>#</th><th>Customer</th><th>Subtotal</th><th>GST Rate</th><th>GST Amount</th><th>Total</th><th>Date</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php if ($bills->num_rows > 0): ?>
              <?php $i=1; while ($b = $bills->fetch_assoc()): ?>
              <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                <td>₹<?php echo number_format($b['subtotal'], 2); ?></td>
                <td><span class="badge badge-warning"><?php echo $b['gst_rate']; ?>%</span></td>
                <td style="color:var(--warning);">₹<?php echo number_format($b['gst_amount'], 2); ?></td>
                <td><strong>₹<?php echo number_format($b['total_amount'], 2); ?></strong></td>
                <td><?php echo date('d M Y', strtotime($b['created_at'])); ?></td>
                <td>
                  <a href="gst.php?delete=<?php echo $b['id']; ?>"
                     class="btn btn-danger btn-sm"
                     onclick="return confirmDelete('Delete this bill?')">Delete</a>
                </td>
              </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-light);padding:40px;">No GST bills yet. Create your first one!</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
<script>
function calculateGST() {
  const rows    = document.querySelectorAll('.bill-row');
  let subtotal  = 0;

  rows.forEach(function(row) {
    const qty   = parseFloat(row.querySelector('.bill-qty')?.value)   || 0;
    const price = parseFloat(row.querySelector('.bill-price')?.value) || 0;
    const sub   = qty * price;
    const subEl = row.querySelector('.bill-sub');
    if (subEl) subEl.textContent = '₹' + sub.toFixed(2);
    subtotal += sub;
  });

  const gstRate   = parseFloat(document.getElementById('gstRate').value) || 18;
  const gstAmount = (subtotal * gstRate) / 100;
  const total     = subtotal + gstAmount;

  document.getElementById('showSubtotal').textContent = '₹' + subtotal.toFixed(2);
  document.getElementById('showGST').textContent      = '₹' + gstAmount.toFixed(2);
  document.getElementById('showTotal').textContent    = '₹' + total.toFixed(2);
  document.getElementById('showRate').textContent     = gstRate;
}

function addGSTRow() {
  const container = document.getElementById('gstRows');
  const row = document.createElement('div');
  row.className = 'bill-row form-row';
  row.style.marginBottom = '10px';
  row.innerHTML = `
    <div class="form-group">
      <input type="text" name="item_name[]" placeholder="Item name" required>
    </div>
    <div class="form-group">
      <input type="number" name="item_qty[]" placeholder="Qty" class="bill-qty" min="1" value="1" oninput="calculateGST()">
    </div>
    <div class="form-group">
      <input type="number" name="item_price[]" placeholder="Price ₹" class="bill-price" min="0" value="0" oninput="calculateGST()">
    </div>
    <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:2px;">
      <span class="bill-sub" style="font-weight:600;color:var(--primary);min-width:80px;">₹0.00</span>
      <button type="button" onclick="this.closest('.bill-row').remove();calculateGST();" class="btn btn-danger btn-sm" style="margin-left:8px;">✕</button>
    </div>
  `;
  container.appendChild(row);
}
</script>
</body>
</html>