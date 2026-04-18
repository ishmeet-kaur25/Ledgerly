<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];

// Monthly sales data (last 6 months)
$monthlySales = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') as month,
           SUM(total_amount) as total
    FROM bills WHERE user_id=$uid
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at DESC LIMIT 6
");

// Monthly expenses data
$monthlyExpenses = $conn->query("
    SELECT DATE_FORMAT(expense_date, '%b %Y') as month,
           SUM(amount) as total
    FROM expenses WHERE user_id=$uid
    GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
    ORDER BY expense_date DESC LIMIT 6
");

// Top selling products
$topProducts = $conn->query("
    SELECT item_name, SUM(quantity) as total_qty, SUM(quantity*price) as revenue
    FROM bill_items bi
    JOIN bills b ON bi.bill_id = b.id
    WHERE b.user_id=$uid
    GROUP BY item_name
    ORDER BY total_qty DESC LIMIT 5
");

// Expense by category
$expenseByCategory = $conn->query("
    SELECT category, SUM(amount) as total
    FROM expenses WHERE user_id=$uid
    GROUP BY category
    ORDER BY total DESC
");

// Overall stats
$totalSales    = $conn->query("SELECT COALESCE(SUM(total_amount),0) as s FROM bills WHERE user_id=$uid")->fetch_assoc()['s'];
$totalExpenses = $conn->query("SELECT COALESCE(SUM(amount),0) as s FROM expenses WHERE user_id=$uid")->fetch_assoc()['s'];
$totalBills    = $conn->query("SELECT COUNT(*) as c FROM bills WHERE user_id=$uid")->fetch_assoc()['c'];
$profit        = $totalSales - $totalExpenses;

// Prepare chart data
$salesMonths = []; $salesData = [];
while ($r = $monthlySales->fetch_assoc()) {
    $salesMonths[] = $r['month'];
    $salesData[]   = $r['total'];
}
$salesMonths = array_reverse($salesMonths);
$salesData   = array_reverse($salesData);

$expMonths = []; $expData = [];
while ($r = $monthlyExpenses->fetch_assoc()) {
    $expMonths[] = $r['month'];
    $expData[]   = $r['total'];
}
$expMonths = array_reverse($expMonths);
$expData   = array_reverse($expData);

$catLabels = []; $catData = [];
while ($r = $expenseByCategory->fetch_assoc()) {
    $catLabels[] = $r['category'];
    $catData[]   = $r['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
      <li><a href="reports.php" class="active"><span class="icon">📈</span> Reports</a></li>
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
        <h1>Reports 📈</h1>
        <p>Business performance overview</p>
      </div>
    </div>

    <!-- STATS -->
    <div class="stats-grid" style="margin-bottom:28px;">
      <div class="stat-card">
        <div class="stat-icon yellow">💰</div>
        <div class="stat-info">
          <h3>₹<?php echo number_format($totalSales, 0); ?></h3>
          <p>Total Sales</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">💸</div>
        <div class="stat-info">
          <h3>₹<?php echo number_format($totalExpenses, 0); ?></h3>
          <p>Total Expenses</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon <?php echo $profit >= 0 ? 'green' : 'red'; ?>">📈</div>
        <div class="stat-info">
          <h3 style="color:<?php echo $profit >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
            ₹<?php echo number_format(abs($profit), 0); ?>
          </h3>
          <p><?php echo $profit >= 0 ? 'Net Profit' : 'Net Loss'; ?></p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue">🧾</div>
        <div class="stat-info">
          <h3><?php echo $totalBills; ?></h3>
          <p>Total Bills</p>
        </div>
      </div>
    </div>

    <!-- CHARTS ROW 1 -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">

      <!-- SALES CHART -->
      <div class="card">
        <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Monthly Sales</h3>
        <canvas id="salesChart" height="200"></canvas>
      </div>

      <!-- EXPENSES CHART -->
      <div class="card">
        <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Monthly Expenses</h3>
        <canvas id="expensesChart" height="200"></canvas>
      </div>

    </div>

    <!-- CHARTS ROW 2 -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">

      <!-- EXPENSE PIE CHART -->
      <div class="card">
        <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Expenses by Category</h3>
        <?php if (count($catLabels) > 0): ?>
          <canvas id="pieChart" height="200"></canvas>
        <?php else: ?>
          <p style="color:var(--text-light);text-align:center;padding:40px;">No expense data yet.</p>
        <?php endif; ?>
      </div>

      <!-- TOP PRODUCTS -->
      <div class="card">
        <h3 style="font-family:var(--font-heading);margin-bottom:16px;">Top Selling Products</h3>
        <?php if ($topProducts->num_rows > 0): ?>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr><th>Product</th><th>Qty Sold</th><th>Revenue</th></tr>
            </thead>
            <tbody>
              <?php while ($p = $topProducts->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($p['item_name']); ?></td>
                <td><?php echo $p['total_qty']; ?></td>
                <td>₹<?php echo number_format($p['revenue'], 0); ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <p style="color:var(--text-light);text-align:center;padding:40px;">No sales data yet.</p>
        <?php endif; ?>
      </div>

    </div>

  </main>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Sales Chart
const salesCtx = document.getElementById('salesChart').getContext('2d');
new Chart(salesCtx, {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($salesMonths); ?>,
    datasets: [{
      label: 'Sales (₹)',
      data: <?php echo json_encode($salesData); ?>,
      backgroundColor: 'rgba(42,96,73,0.7)',
      borderColor: '#2A6049',
      borderWidth: 2,
      borderRadius: 6
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true } }
  }
});

// Expenses Chart
const expCtx = document.getElementById('expensesChart').getContext('2d');
new Chart(expCtx, {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($expMonths); ?>,
    datasets: [{
      label: 'Expenses (₹)',
      data: <?php echo json_encode($expData); ?>,
      backgroundColor: 'rgba(230,57,70,0.7)',
      borderColor: '#e63946',
      borderWidth: 2,
      borderRadius: 6
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true } }
  }
});

// Pie Chart
<?php if (count($catLabels) > 0): ?>
const pieCtx = document.getElementById('pieChart').getContext('2d');
new Chart(pieCtx, {
  type: 'doughnut',
  data: {
    labels: <?php echo json_encode($catLabels); ?>,
    datasets: [{
      data: <?php echo json_encode($catData); ?>,
      backgroundColor: [
        '#2A6049','#E8B84B','#e63946','#2a9d8f','#e76f51','#457b9d','#6d6875'
      ]
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'bottom' } }
  }
});
<?php endif; ?>
</script>
<script src="js/script.js"></script>
</body>
</html>