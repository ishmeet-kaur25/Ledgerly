<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];

$products = $conn->query("SELECT * FROM products WHERE user_id=$uid ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Barcodes - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
  <style>
    .barcode-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 20px;
      margin-top: 24px;
    }
    .barcode-card {
      background: white;
      border-radius: 12px;
      padding: 20px;
      text-align: center;
      box-shadow: 0 2px 8px rgba(0,0,0,0.07);
      transition: all 0.25s ease;
    }
    .barcode-card:hover {
      box-shadow: 0 4px 20px rgba(0,0,0,0.10);
      transform: translateY(-2px);
    }
    .barcode-card h3 {
      font-size: 0.95rem;
      font-weight: 700;
      margin-bottom: 4px;
      color: #1a1a2e;
    }
    .barcode-card p {
      font-size: 0.8rem;
      color: #868e96;
      margin-bottom: 12px;
    }
    .barcode-card svg {
      max-width: 100%;
    }
    .print-btn {
      margin-top: 10px;
      padding: 6px 16px;
      background: #2A6049;
      color: white;
      border: none;
      border-radius: 50px;
      font-size: 0.8rem;
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      font-weight: 600;
      transition: all 0.25s ease;
    }
    .print-btn:hover {
      background: #1e4535;
    }
    @media print {
      .navbar, .sidebar, .dash-header, .page-note, .print-btn { display: none !important; }
      .barcode-grid { grid-template-columns: repeat(3, 1fr); }
    }
  </style>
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
      <li><a href="barcode.php" class="active"><span class="icon">📊</span> Barcodes</a></li>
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
      <div>
        <h1>Product Barcodes</h1>
        <p>Auto-generated barcodes for all your products</p>
      </div>
      <button onclick="window.print()" class="btn btn-primary">🖨️ Print All Barcodes</button>
    </div>

    <div class="alert alert-warning page-note">
      💡 Each product gets a unique barcode automatically. Click "Print All Barcodes" to print them all at once.
    </div>

    <?php if ($products->num_rows > 0): ?>
    <div class="barcode-grid">
      <?php while ($p = $products->fetch_assoc()):
        $code = 'LDG' . str_pad($p['id'], 6, '0', STR_PAD_LEFT);
      ?>
      <div class="barcode-card">
        <h3><?php echo htmlspecialchars($p['name']); ?></h3>
        <p>₹<?php echo number_format($p['price'], 2); ?> &bull; <?php echo htmlspecialchars($p['category']); ?></p>
        <svg class="barcode" id="barcode-<?php echo $p['id']; ?>"></svg>
        <p style="font-size:0.75rem;color:#868e96;margin-top:4px;"><?php echo $code; ?></p>
        <button class="print-btn" onclick="printBarcode(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['name']); ?>')">
          🖨️ Print This
        </button>
      </div>
      <?php endwhile; ?>
    </div>

    <?php else: ?>
    <div class="card" style="text-align:center;padding:60px;">
      <p style="font-size:3rem;margin-bottom:16px;">📦</p>
      <h3 style="font-family:var(--font-heading);margin-bottom:8px;">No Products Yet</h3>
      <p style="color:var(--text-light);margin-bottom:20px;">Add products in Inventory first to generate barcodes.</p>
      <a href="inventory.php" class="btn btn-primary">Go to Inventory</a>
    </div>
    <?php endif; ?>

  </main>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Generate barcodes for all products
<?php
$products2 = $conn->query("SELECT id FROM products WHERE user_id=$uid ORDER BY name ASC");
while ($p = $products2->fetch_assoc()):
  $code = 'LDG' . str_pad($p['id'], 6, '0', STR_PAD_LEFT);
?>
JsBarcode("#barcode-<?php echo $p['id']; ?>", "<?php echo $code; ?>", {
  format: "CODE128",
  width: 2,
  height: 60,
  displayValue: false,
  margin: 5
});
<?php endwhile; ?>

// Print single barcode
function printBarcode(id, name) {
  const svg = document.getElementById('barcode-' + id);
  const svgData = new XMLSerializer().serializeToString(svg);
  const printWindow = window.open('', '_blank');
  printWindow.document.write(`
    <html>
      <head>
        <title>Barcode - ${name}</title>
        <style>
          body { display:flex; align-items:center; justify-content:center; height:100vh; flex-direction:column; font-family:sans-serif; }
          h3 { margin-bottom:10px; }
        </style>
      </head>
      <body>
        <h3>${name}</h3>
        ${svgData}
        <script>window.print(); window.close();<\/script>
      </body>
    </html>
  `);
  printWindow.document.close();
}
</script>
<script src="js/script.js"></script>
</body>
</html>