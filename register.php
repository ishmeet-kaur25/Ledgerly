<?php
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $shop     = trim($_POST['shop_name']);

    if (empty($name) || empty($email) || empty($password) || empty($shop)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "This email is already registered. Please login.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, shop_name) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed, $shop);
            if ($stmt->execute()) {
                $success = "Account created! You can now login.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="auth-wrapper">
  <div class="auth-card">

    <div class="auth-logo">
      <h2>Ledger<span>ly</span></h2>
      <p>Create your free business account</p>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" onsubmit="return validateRegister()">
      <div class="form-group">
        <label>Your Full Name</label>
        <input type="text" id="reg_name" name="name" placeholder="e.g. Ramesh Kumar" required>
      </div>
      <div class="form-group">
        <label>Shop / Business Name</label>
        <input type="text" id="reg_shop" name="shop_name" placeholder="e.g. Ramesh Textiles" required>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" id="reg_email" name="email" placeholder="you@example.com" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div style="position:relative;">
          <input type="password" id="reg_password" name="password" placeholder="At least 6 characters" required>
          <span onclick="togglePassword('reg_password', this)" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;">👁️</span>
        </div>
      </div>
      <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" id="reg_confirm" name="confirm_password" placeholder="Re-enter password" required>
      </div>
      <button type="submit" name="register" class="btn btn-primary btn-full">Create Account</button>
    </form>

    <div class="auth-switch">
      Already have an account? <a href="login.php">Login here</a>
    </div>

  </div>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>