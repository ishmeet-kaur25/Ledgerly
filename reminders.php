<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";

// Add reminder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reminder'])) {
    $title = trim($_POST['title']);
    $date = $_POST['reminder_date'];
    $type = $_POST['reminder_type'];
    
    if (empty($title) || empty($date)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO reminders (user_id, title, reminder_date, type, status) VALUES (?,?,?,?, 'pending')");
        $stmt->bind_param("isss", $uid, $title, $date, $type);
        if ($stmt->execute()) {
            $success = "Reminder added successfully!";
        } else {
            $error = "Failed to add reminder.";
        }
        $stmt->close();
    }
}

// Mark reminder as completed
if (isset($_GET['complete'])) {
    $id = intval($_GET['complete']);
    $stmt = $conn->prepare("UPDATE reminders SET status='completed' WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: reminders.php");
    exit();
}

// Delete reminder
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM reminders WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: reminders.php?msg=deleted");
    exit();
}

if (isset($_GET['msg'])) $success = "Reminder deleted.";

// Get all reminders (pending first, then completed)
$reminders = $conn->query("SELECT * FROM reminders WHERE user_id=$uid ORDER BY 
    CASE WHEN status='pending' THEN 0 ELSE 1 END, reminder_date ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reminders - Ledgerly</title>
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
        <h1>⏰ Reminders</h1>
        <p>Never miss important tasks - payment followups, restock alerts, bill payments</p>
      </div>
      <button onclick="document.getElementById('reminderForm').style.display = document.getElementById('reminderForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ Add Reminder</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- ADD REMINDER FORM -->
    <div id="reminderForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Add New Reminder</h3>
      <form method="POST">
        <div class="form-row">
          <div class="form-group">
            <label>Reminder Title</label>
            <input type="text" name="title" placeholder="e.g. Call Ramesh for payment, Restock sarees, Pay electricity bill" required>
          </div>
          <div class="form-group">
            <label>Reminder Type</label>
            <select name="reminder_type">
              <option value="payment">💰 Payment Follow-up</option>
              <option value="restock">📦 Restock Alert</option>
              <option value="bill">🧾 Bill Payment</option>
              <option value="other">📝 Other</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Reminder Date</label>
            <input type="date" name="reminder_date" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
        </div>
        <button type="submit" name="add_reminder" class="btn btn-primary">Save Reminder</button>
        <button type="button" onclick="document.getElementById('reminderForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <!-- REMINDERS LIST -->
    <div class="card">
      <h3 style="font-family:var(--font-heading);margin-bottom:16px;">📋 My Reminders</h3>
      
      <?php if ($reminders->num_rows > 0): ?>
        <div style="display:grid; gap:12px;">
          <?php while ($r = $reminders->fetch_assoc()): 
            $typeIcon = match($r['type']) {
                'payment' => '💰',
                'restock' => '📦',
                'bill' => '🧾',
                default => '📝'
            };
            $isOverdue = ($r['reminder_date'] < date('Y-m-d') && $r['status'] == 'pending');
            $isToday = ($r['reminder_date'] == date('Y-m-d') && $r['status'] == 'pending');
          ?>
          <div class="khata-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div style="flex:1;">
              <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span style="font-size:1.5rem;"><?php echo $typeIcon; ?></span>
                <div>
                  <h3 style="margin-bottom:4px; <?php echo $isOverdue ? 'color:var(--danger);' : ''; ?>">
                    <?php echo htmlspecialchars($r['title']); ?>
                  </h3>
                  <div style="display:flex; gap:15px; font-size:0.8rem; color:var(--text-light); flex-wrap:wrap;">
                    <span>📅 Due: <?php echo date('d M Y', strtotime($r['reminder_date'])); ?></span>
                    <span>🏷️ Type: <?php echo ucfirst($r['type']); ?></span>
                    <?php if ($isOverdue): ?>
                      <span style="color:var(--danger);">⚠️ OVERDUE</span>
                    <?php elseif ($isToday): ?>
                      <span style="color:var(--success);">🔔 TODAY</span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
            <div style="display:flex; gap:8px;">
              <?php if ($r['status'] == 'pending'): ?>
                <a href="reminders.php?complete=<?php echo $r['id']; ?>" 
                   class="btn btn-sm btn-success" 
                   style="background:var(--success); color:white; padding:5px 12px; border-radius:6px; text-decoration:none;">✅ Complete</a>
              <?php else: ?>
                <span class="badge badge-success" style="padding:5px 12px;">✅ Completed</span>
              <?php endif; ?>
              <a href="reminders.php?delete=<?php echo $r['id']; ?>" 
                 class="btn btn-sm btn-danger" 
                 onclick="return confirmDelete('Delete this reminder?')"
                 style="padding:5px 12px;">Delete</a>
            </div>
          </div>
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <div style="text-align:center; padding:40px;">
          <p style="font-size:3rem; margin-bottom:10px;">⏰</p>
          <h3 style="font-family:var(--font-heading);">No Reminders Yet</h3>
          <p style="color:var(--text-light);">Click "+ Add Reminder" to set payment followups or restock alerts</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- UPCOMING REMINDERS SUMMARY -->
    <?php
    $pendingCount = $conn->query("SELECT COUNT(*) as c FROM reminders WHERE user_id=$uid AND status='pending'")->fetch_assoc()['c'];
    $overdueCount = $conn->query("SELECT COUNT(*) as c FROM reminders WHERE user_id=$uid AND status='pending' AND reminder_date < CURDATE()")->fetch_assoc()['c'];
    $todayCount = $conn->query("SELECT COUNT(*) as c FROM reminders WHERE user_id=$uid AND status='pending' AND reminder_date = CURDATE()")->fetch_assoc()['c'];
    ?>
    <div class="stats-grid" style="margin-top:24px;">
      <div class="stat-card">
        <div class="stat-icon yellow">⏰</div>
        <div class="stat-info">
          <h3><?php echo $pendingCount; ?></h3>
          <p>Pending Reminders</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">⚠️</div>
        <div class="stat-info">
          <h3><?php echo $overdueCount; ?></h3>
          <p>Overdue</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">🔔</div>
        <div class="stat-info">
          <h3><?php echo $todayCount; ?></h3>
          <p>Due Today</p>
        </div>
      </div>
    </div>

  </main>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>