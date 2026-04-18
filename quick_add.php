<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$type = isset($_GET['type']) ? $_GET['type'] : '';
$amount = isset($_GET['amount']) ? floatval($_GET['amount']) : 0;

$message = "";
$status = "";

if ($type == 'credit') {
    // Add credit to a random customer or create quick customer
    $customers = $conn->query("SELECT id FROM customers WHERE user_id=$uid LIMIT 1");
    if ($customers->num_rows > 0) {
        $cust = $customers->fetch_assoc();
        $cid = $cust['id'];
        $stmt = $conn->prepare("INSERT INTO khata_transactions (customer_id, type, amount, note) VALUES (?, 'credit', ?, 'Quick add via dashboard')");
        $stmt->bind_param("id", $cid, $amount);
        if ($stmt->execute()) {
            $status = "success";
            $message = "₹" . number_format($amount, 2) . " credit added to customer!";
        } else {
            $status = "error";
            $message = "Failed to add credit.";
        }
        $stmt->close();
    } else {
        $status = "error";
        $message = "No customers found. Add a customer first in Khata page.";
    }
    
} elseif ($type == 'expense') {
    // Add expense
    $stmt = $conn->prepare("INSERT INTO expenses (user_id, title, category, amount, expense_date) VALUES (?, 'Quick Expense', 'Other', ?, CURDATE())");
    $stmt->bind_param("id", $uid, $amount);
    if ($stmt->execute()) {
        $status = "success";
        $message = "₹" . number_format($amount, 2) . " expense added!";
    } else {
        $status = "error";
        $message = "Failed to add expense.";
    }
    $stmt->close();
    
} elseif ($type == 'sale') {
    // Add sale (bill)
    $stmt = $conn->prepare("INSERT INTO bills (user_id, customer_name, total_amount) VALUES (?, 'Quick Sale', ?)");
    $stmt->bind_param("id", $uid, $amount);
    if ($stmt->execute()) {
        $billId = $conn->insert_id;
        $stmt2 = $conn->prepare("INSERT INTO bill_items (bill_id, item_name, quantity, price) VALUES (?, 'Quick Item', 1, ?)");
        $stmt2->bind_param("id", $billId, $amount);
        $stmt2->execute();
        $stmt2->close();
        $status = "success";
        $message = "₹" . number_format($amount, 2) . " sale added!";
    } else {
        $status = "error";
        $message = "Failed to add sale.";
    }
    $stmt->close();
} else {
    $status = "error";
    $message = "Invalid action.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Add - Ledgerly</title>
    <link rel="stylesheet" href="css/style.css">
    <meta http-equiv="refresh" content="2;url=dashboard.php">
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<div class="dash-wrapper">
    <main class="dash-content" style="display:flex; justify-content:center; align-items:center; min-height:50vh;">
        <div class="card" style="text-align:center; max-width:400px;">
            <?php if ($status == 'success'): ?>
                <div style="font-size:3rem; margin-bottom:10px;">✅</div>
                <h3 style="color:var(--success);">Success!</h3>
                <p><?php echo $message; ?></p>
            <?php else: ?>
                <div style="font-size:3rem; margin-bottom:10px;">❌</div>
                <h3 style="color:var(--danger);">Error!</h3>
                <p><?php echo $message; ?></p>
            <?php endif; ?>
            <p style="margin-top:20px; color:var(--text-light);">Redirecting to dashboard...</p>
            <a href="dashboard.php" class="btn btn-primary" style="margin-top:15px;">Go back now</a>
        </div>
    </main>
</div>
<?php include 'includes/footer.php'; ?>
</body>
</html>