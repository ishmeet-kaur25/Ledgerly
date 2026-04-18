<?php
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, shop_name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $name, $hashed, $shop);
            $stmt->fetch();

            if (password_verify($password, $hashed)) {
                $_SESSION['user_id']   = $id;
                $_SESSION['user_name'] = $name;
                $_SESSION['shop_name'] = $shop;

                if (isset($_POST['remember'])) {
                    setcookie('ledgerly_user', $email, time() + (86400 * 30), "/");
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Incorrect password. Please try again.";
            }
        } else {
            $error = "No account found with this email.";
        }
        $stmt->close();
    }
}

$savedEmail = isset($_COOKIE['ledgerly_user']) ? $_COOKIE['ledgerly_user'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="auth-wrapper">
  <div class="auth-card">

    <div class="auth-logo">
      <h2>Ledger<span>ly</span></h2>
      <p>Sign in to your business account</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" onsubmit="return validateLogin()">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" id="log_email" name="email"
               placeholder="you@example.com"
               value="<?php echo htmlspecialchars($savedEmail); ?>" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div style="position:relative;">
          <input type="password" id="log_password" name="password" placeholder="Your password" required>
          <span onclick="togglePassword('log_password', this)" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;">👁️</span>
        </div>
      </div>
      <div class="check-group">
        <input type="checkbox" id="remember" name="remember">
        <label for="remember">Remember me on this device</label>
      </div>
      <button type="submit" name="login" class="btn btn-primary btn-full">Sign In</button>
    </form>

    <!-- Forgot Password Link -->
    <div style="text-align: center; margin-top: 15px;">
      <a href="forgot_password.php" style="color: var(--primary); font-size: 0.85rem; text-decoration: none;">Forgot Password?</a>
    </div>

    <div class="auth-switch">
      Don't have an account? <a href="register.php">Create one free</a>
    </div>

  </div>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>