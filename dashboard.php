<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];

$totalProducts  = $conn->query("SELECT COUNT(*) as c FROM products WHERE user_id=$uid")->fetch_assoc()['c'];
$lowStock       = $conn->query("SELECT COUNT(*) as c FROM products WHERE user_id=$uid AND quantity <= 5")->fetch_assoc()['c'];
$totalSales     = $conn->query("SELECT COALESCE(SUM(total_amount),0) as s FROM bills WHERE user_id=$uid")->fetch_assoc()['s'];
$totalExpenses  = $conn->query("SELECT COALESCE(SUM(amount),0) as s FROM expenses WHERE user_id=$uid")->fetch_assoc()['s'];
$totalCustomers = $conn->query("SELECT COUNT(*) as c FROM customers WHERE user_id=$uid")->fetch_assoc()['c'];
$profit         = $totalSales - $totalExpenses;

$recentBills = $conn->query("SELECT * FROM bills WHERE user_id=$uid ORDER BY created_at DESC LIMIT 5");
$lowItems    = $conn->query("SELECT * FROM products WHERE user_id=$uid AND quantity <= 5 ORDER BY quantity ASC LIMIT 5");

// SMART INSIGHTS QUERIES
$mostSold = $conn->query("
    SELECT bi.item_name, SUM(bi.quantity) as total_sold 
    FROM bill_items bi 
    JOIN bills b ON bi.bill_id = b.id 
    WHERE b.user_id = $uid 
    GROUP BY bi.item_name 
    ORDER BY total_sold DESC 
    LIMIT 1
")->fetch_assoc();

$leastSold = $conn->query("
    SELECT bi.item_name, SUM(bi.quantity) as total_sold 
    FROM bill_items bi 
    JOIN bills b ON bi.bill_id = b.id 
    WHERE b.user_id = $uid 
    GROUP BY bi.item_name 
    ORDER BY total_sold ASC 
    LIMIT 1
")->fetch_assoc();

$topExpense = $conn->query("
    SELECT category, SUM(amount) as total 
    FROM expenses 
    WHERE user_id = $uid 
    GROUP BY category 
    ORDER BY total DESC 
    LIMIT 1
")->fetch_assoc();

// SMART NOTIFICATIONS QUERIES
$lowStockNotify = $conn->query("SELECT * FROM products WHERE user_id=$uid AND quantity <= 5 LIMIT 3");
$pendingNotify = $conn->query("
    SELECT c.name, c.id,
           COALESCE(SUM(CASE WHEN kt.type='debit' THEN kt.amount ELSE 0 END),0) -
           COALESCE(SUM(CASE WHEN kt.type='credit' THEN kt.amount ELSE 0 END),0) as balance
    FROM customers c
    LEFT JOIN khata_transactions kt ON c.id = kt.customer_id
    WHERE c.user_id=$uid
    GROUP BY c.id
    HAVING balance > 0
    LIMIT 3
");

// DAILY SUMMARY QUERIES
$today = date('Y-m-d');
$todaySales = $conn->query("
    SELECT COALESCE(SUM(total_amount),0) as total 
    FROM bills 
    WHERE user_id=$uid AND DATE(created_at) = '$today'
")->fetch_assoc()['total'];

$todayExpenses = $conn->query("
    SELECT COALESCE(SUM(amount),0) as total 
    FROM expenses 
    WHERE user_id=$uid AND expense_date = '$today'
")->fetch_assoc()['total'];

$todayProfit = $todaySales - $todayExpenses;

// ===== GRAPHS DATA (FEATURE 10) =====
$last7Days = [];
for ($i = 6; $i >= 0; $i--) {
    $last7Days[] = date('Y-m-d', strtotime("-$i days"));
}

$salesData = [];
$expensesData = [];

foreach ($last7Days as $date) {
    $sales = $conn->query("SELECT COALESCE(SUM(total_amount),0) as total FROM bills WHERE user_id=$uid AND DATE(created_at) = '$date'")->fetch_assoc()['total'];
    $salesData[] = $sales;
    
    $expense = $conn->query("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE user_id=$uid AND expense_date = '$date'")->fetch_assoc()['total'];
    $expensesData[] = $expense;
}

$chartLabels = [];
foreach ($last7Days as $date) {
    $chartLabels[] = date('d M', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="dash-wrapper">
  <aside class="sidebar">
    <div class="sidebar-section">Main</div>
    <ul class="sidebar-menu">
      <li><a href="dashboard.php" class="active"><span class="icon">📊</span> Dashboard</a></li>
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
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
        <p><?php echo htmlspecialchars($_SESSION['shop_name']); ?> &mdash; <?php echo date('l, d M Y'); ?></p>
      </div>
      <a href="billing.php" class="btn btn-primary">+ New Bill</a>
    </div>

    <!-- SMART NOTIFICATIONS SECTION -->
    <?php if ($lowStockNotify->num_rows > 0 || $pendingNotify->num_rows > 0): ?>
    <div style="margin-bottom:24px;">
      
      <?php while($item = $lowStockNotify->fetch_assoc()): ?>
      <div class="alert alert-warning" style="margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;">
        <div>
          <strong>⚠️ Low Stock Alert!</strong> 
          <?php echo htmlspecialchars($item['name']); ?> has only 
          <strong><?php echo $item['quantity']; ?></strong> units left.
        </div>
        <a href="inventory.php" class="btn btn-sm btn-outline" style="margin:0;">Restock Now →</a>
      </div>
      <?php endwhile; ?>
      
      <?php while($cust = $pendingNotify->fetch_assoc()): ?>
      <div class="alert alert-warning" style="margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;">
        <div>
          <strong>💰 Payment Reminder!</strong> 
          <?php echo htmlspecialchars($cust['name']); ?> owes you 
          <strong>₹<?php echo number_format($cust['balance'], 2); ?></strong>
        </div>
        <a href="khata.php?customer=<?php echo $cust['id']; ?>" class="btn btn-sm btn-outline" style="margin:0;">View →</a>
      </div>
      <?php endwhile; ?>
      
    </div>
    <?php endif; ?>

    <!-- REMINDER SUMMARY ON DASHBOARD -->
    <?php
    $pendingReminders = $conn->query("SELECT COUNT(*) as c FROM reminders WHERE user_id=$uid AND status='pending' AND reminder_date <= CURDATE()")->fetch_assoc()['c'];
    if ($pendingReminders > 0): ?>
    <div class="alert alert-warning" style="margin-bottom:16px;">
        ⏰ You have <strong><?php echo $pendingReminders; ?> pending reminder(s)</strong> that need your attention!
        <a href="reminders.php" style="color:var(--primary); margin-left:10px;">View Reminders →</a>
    </div>
    <?php endif; ?>

    <!-- DAILY SUMMARY SECTION -->
    <div class="card" style="margin-bottom:24px;background:linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);color:white;">
      <h3 style="font-family:var(--font-heading);margin-bottom:16px;color:white;">📅 Today's Summary</h3>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;text-align:center;">
        <div>
          <p style="font-size:0.75rem;opacity:0.8;margin-bottom:5px;">💰 SALES</p>
          <p style="font-size:1.4rem;font-weight:700;">₹<?php echo number_format($todaySales, 2); ?></p>
        </div>
        <div>
          <p style="font-size:0.75rem;opacity:0.8;margin-bottom:5px;">💸 EXPENSES</p>
          <p style="font-size:1.4rem;font-weight:700;">₹<?php echo number_format($todayExpenses, 2); ?></p>
        </div>
        <div>
          <p style="font-size:0.75rem;opacity:0.8;margin-bottom:5px;">📈 PROFIT</p>
          <p style="font-size:1.4rem;font-weight:700;color:<?php echo $todayProfit >= 0 ? '#a8e6cf' : '#ffb3b3'; ?>">
            ₹<?php echo number_format(abs($todayProfit), 2); ?>
            <?php echo $todayProfit >= 0 ? '▲' : '▼'; ?>
          </p>
        </div>
      </div>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon green">📦</div>
        <div class="stat-info">
          <h3><?php echo $totalProducts; ?></h3>
          <p>Total Products</p>
        </div>
      </div>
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
        <div class="stat-icon blue">👥</div>
        <div class="stat-info">
          <h3><?php echo $totalCustomers; ?></h3>
          <p>Customers</p>
        </div>
      </div>
      <?php if ($lowStock > 0): ?>
      <div class="stat-card">
        <div class="stat-icon red">⚠️</div>
        <div class="stat-info">
          <h3 style="color:var(--danger)"><?php echo $lowStock; ?></h3>
          <p>Low Stock Items</p>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- GRAPHS SECTION (FEATURE 10) -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px;">
      
      <!-- Sales Chart -->
      <div class="card">
        <h3 style="font-family:var(--font-heading); margin-bottom:16px;">📊 Last 7 Days Sales</h3>
        <canvas id="salesChart" style="max-height:250px; width:100%;"></canvas>
      </div>
      
      <!-- Expenses Chart -->
      <div class="card">
        <h3 style="font-family:var(--font-heading); margin-bottom:16px;">💸 Last 7 Days Expenses</h3>
        <canvas id="expensesChart" style="max-height:250px; width:100%;"></canvas>
      </div>
      
    </div>
    
    <!-- Combined Sales vs Expenses Chart -->
    <div class="card" style="margin-bottom:24px;">
      <h3 style="font-family:var(--font-heading); margin-bottom:16px;">📈 Sales vs Expenses (Last 7 Days)</h3>
      <canvas id="comparisonChart" style="max-height:300px; width:100%;"></canvas>
    </div>

    <!-- SMART INSIGHTS SECTION -->
    <div class="card" style="margin-bottom:24px;">
      <h3 style="font-family:var(--font-heading);margin-bottom:16px;">📊 Smart Insights</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;">
        
        <div style="background:#f0f7f4;padding:15px;border-radius:10px;">
          <p style="font-size:0.75rem;color:var(--text-light);margin-bottom:5px;">🏆 MOST SOLD</p>
          <p style="font-size:1.2rem;font-weight:700;margin-bottom:5px;"><?php echo htmlspecialchars($mostSold['item_name'] ?? 'No data yet'); ?></p>
          <p style="font-size:0.85rem;"><?php echo $mostSold['total_sold'] ?? 0; ?> units sold</p>
        </div>
        
        <div style="background:#fff8e1;padding:15px;border-radius:10px;">
          <p style="font-size:0.75rem;color:var(--text-light);margin-bottom:5px;">📉 LEAST SELLING</p>
          <p style="font-size:1.2rem;font-weight:700;margin-bottom:5px;"><?php echo htmlspecialchars($leastSold['item_name'] ?? 'No data yet'); ?></p>
          <p style="font-size:0.85rem;"><?php echo $leastSold['total_sold'] ?? 0; ?> units sold</p>
        </div>
        
        <div style="background:#fdecea;padding:15px;border-radius:10px;">
          <p style="font-size:0.75rem;color:var(--text-light);margin-bottom:5px;">💰 HIGHEST EXPENSE</p>
          <p style="font-size:1.2rem;font-weight:700;margin-bottom:5px;"><?php echo htmlspecialchars($topExpense['category'] ?? 'No data yet'); ?></p>
          <p style="font-size:0.85rem;">₹<?php echo number_format($topExpense['total'] ?? 0, 2); ?></p>
        </div>
        
      </div>
    </div>

    <!-- QUICK ACTIONS WITH CUSTOM AMOUNT POPUP -->
    <div class="card" style="margin-bottom:24px;">
      <h3 style="margin-bottom:16px;font-family:var(--font-heading);">Quick Actions</h3>
      <div style="display:flex;flex-wrap:wrap;gap:10px; margin-bottom:15px;">
        <a href="inventory.php" class="btn btn-outline btn-sm">+ Add Product</a>
        <a href="billing.php" class="btn btn-outline btn-sm">+ Create Bill</a>
        <a href="expenses.php" class="btn btn-outline btn-sm">+ Add Expense</a>
        <a href="khata.php" class="btn btn-outline btn-sm">+ Add Customer</a>
        <a href="reminders.php" class="btn btn-outline btn-sm">+ Add Reminder</a>
      </div>
      
      <!-- CUSTOM AMOUNT QUICK ADD BUTTONS -->
      <div style="padding-top: 12px; border-top: 1px solid var(--mid-gray);">
        <p style="font-size:0.75rem; color:var(--text-light); margin-bottom:8px;">⚡ Quick Add (Enter Your Own Amount):</p>
        <div style="display:flex; flex-wrap:wrap; gap:10px;">
          <button onclick="openAmountModal('credit')"
             style="background:#2a9d8f; color:white; padding:6px 14px; border-radius:20px; border:none; font-size:0.8rem; cursor:pointer;">
             💰 Add Credit
          </button>
          <button onclick="openAmountModal('expense')"
             style="background:#e76f51; color:white; padding:6px 14px; border-radius:20px; border:none; font-size:0.8rem; cursor:pointer;">
             💸 Add Expense
          </button>
          <button onclick="openAmountModal('sale')"
             style="background:#2A6049; color:white; padding:6px 14px; border-radius:20px; border:none; font-size:0.8rem; cursor:pointer;">
             🧾 Add Sale
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL POPUP FOR ENTERING AMOUNT -->
    <div id="amountModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; justify-content:center; align-items:center;">
      <div style="background:white; padding:25px; border-radius:12px; width:300px; text-align:center;">
        <h3 id="modalTitle" style="margin-bottom:15px;">Enter Amount</h3>
        <input type="number" id="amountInput" placeholder="Enter amount in ₹" style="width:100%; padding:10px; margin-bottom:15px; border:2px solid #ddd; border-radius:8px; font-size:16px;" step="1" min="1">
        <input type="hidden" id="actionType" value="">
        <div style="display:flex; gap:10px;">
          <button onclick="submitAmount()" style="background:#2A6049; color:white; padding:10px; border:none; border-radius:8px; flex:1; cursor:pointer;">Confirm</button>
          <button onclick="closeModal()" style="background:#ccc; color:#333; padding:10px; border:none; border-radius:8px; flex:1; cursor:pointer;">Cancel</button>
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">

      <!-- RECENT BILLS -->
      <div class="card">
        <h3 style="margin-bottom:16px;font-family:var(--font-heading);">Recent Bills</h3>
        <?php if ($recentBills->num_rows > 0): ?>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr><th>Customer</th><th>Amount</th><th>Date</th></tr>
            </thead>
            <tbody>
              <?php while ($b = $recentBills->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                <td>₹<?php echo number_format($b['total_amount'], 2); ?></td>
                <td><?php echo date('d M', strtotime($b['created_at'])); ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <p style="color:var(--text-light);font-size:0.9rem;">No bills yet. <a href="billing.php" style="color:var(--primary);">Create one →</a></p>
        <?php endif; ?>
      </div>

      <!-- LOW STOCK -->
      <div class="card">
        <h3 style="margin-bottom:16px;font-family:var(--font-heading);">⚠️ Low Stock Alert</h3>
        <?php if ($lowItems->num_rows > 0): ?>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr><th>Product</th><th>Qty Left</th></tr>
            </thead>
            <tbody>
              <?php while ($p = $lowItems->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($p['name']); ?></td>
                <td><span class="badge badge-danger"><?php echo $p['quantity']; ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <p style="color:var(--success);font-size:0.9rem;">✅ All stock levels are healthy!</p>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<!-- JavaScript for Modal Popup -->
<script>
function openAmountModal(type) {
    document.getElementById('actionType').value = type;
    var title = '';
    if (type === 'credit') title = '💰 Add Credit (Customer pays you)';
    else if (type === 'expense') title = '💸 Add Expense';
    else if (type === 'sale') title = '🧾 Add Sale';
    document.getElementById('modalTitle').innerHTML = title;
    document.getElementById('amountInput').value = '';
    document.getElementById('amountModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('amountModal').style.display = 'none';
}

function submitAmount() {
    var amount = document.getElementById('amountInput').value;
    var type = document.getElementById('actionType').value;
    
    if (!amount || amount <= 0) {
        alert('Please enter a valid amount!');
        return;
    }
    
    window.location.href = 'quick_add.php?type=' + type + '&amount=' + amount;
}

// ===== GRAPHS CHARTS (FEATURE 10) =====
const salesCtx = document.getElementById('salesChart').getContext('2d');
new Chart(salesCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($chartLabels); ?>,
        datasets: [{
            label: 'Sales (₹)',
            data: <?php echo json_encode($salesData); ?>,
            backgroundColor: '#2A6049',
            borderColor: '#1e4535',
            borderWidth: 1,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { position: 'top' } }
    }
});

const expensesCtx = document.getElementById('expensesChart').getContext('2d');
new Chart(expensesCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($chartLabels); ?>,
        datasets: [{
            label: 'Expenses (₹)',
            data: <?php echo json_encode($expensesData); ?>,
            backgroundColor: '#e76f51',
            borderColor: '#c95a3e',
            borderWidth: 1,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { position: 'top' } }
    }
});

const comparisonCtx = document.getElementById('comparisonChart').getContext('2d');
new Chart(comparisonCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($chartLabels); ?>,
        datasets: [
            {
                label: 'Sales (₹)',
                data: <?php echo json_encode($salesData); ?>,
                borderColor: '#2A6049',
                backgroundColor: 'rgba(42,96,73,0.1)',
                tension: 0.3,
                fill: true,
                pointRadius: 4,
                pointBackgroundColor: '#2A6049'
            },
            {
                label: 'Expenses (₹)',
                data: <?php echo json_encode($expensesData); ?>,
                borderColor: '#e76f51',
                backgroundColor: 'rgba(231,111,81,0.1)',
                tension: 0.3,
                fill: true,
                pointRadius: 4,
                pointBackgroundColor: '#e76f51'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { position: 'top' } }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>