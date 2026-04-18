<?php
require_once 'config/db.php'; // This already starts session

$success = "";
$error = "";
$step = 1; // 1=email, 2=otp, 3=newpass

// Step 1: Send OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_otp'])) {
    $email = trim($_POST['email']);
    
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $otp = rand(100000, 999999);
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_otp'] = $otp;
        $_SESSION['otp_expiry'] = time() + 300;
        
        $success = "OTP sent! Your OTP is: <strong>$otp</strong>";
        $step = 2;
    } else {
        $error = "No account found with this email.";
    }
    $check->close();
}

// Step 2: Verify OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $otp = trim($_POST['otp']);
    
    if (isset($_SESSION['reset_otp']) && isset($_SESSION['otp_expiry']) && time() <= $_SESSION['otp_expiry']) {
        if ($otp == $_SESSION['reset_otp']) {
            $success = "OTP verified! Now set your new password.";
            $step = 3;
        } else {
            $error = "Invalid OTP. Please try again.";
        }
    } else {
        $error = "OTP has expired. Please request a new one.";
        $step = 1;
    }
}

// Step 3: Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_pass = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if (strlen($new_pass) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($new_pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $email = $_SESSION['reset_email'];
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed, $email);
        if ($stmt->execute()) {
            $success = "✅ Password reset successfully! <a href='login.php'>Click here to login</a>";
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_otp']);
            unset($_SESSION['otp_expiry']);
            $step = 4;
        } else {
            $error = "Failed to reset password.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Ledgerly</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 25px;
            gap: 10px;
        }
        .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--mid-gray);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        .step.active {
            background: var(--primary);
        }
        .step.completed {
            background: var(--success);
        }
        .step-line {
            width: 40px;
            height: 2px;
            background: var(--mid-gray);
            margin-top: 14px;
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <h2>Ledger<span>ly</span></h2>
            <p>Reset your password</p>
        </div>

        <!-- Step Indicators -->
        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">1</div>
            <div class="step-line"></div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">2</div>
            <div class="step-line"></div>
            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?> <?php echo $step > 3 ? 'completed' : ''; ?>">3</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success && $step != 4): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <!-- Step 1: Enter Email -->
            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your registered email" required>
                </div>
                <button type="submit" name="send_otp" class="btn btn-primary btn-full">Send OTP</button>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="login.php">← Back to Login</a>
                </div>
            </form>
            
        <?php elseif ($step == 2): ?>
            <!-- Step 2: Enter OTP -->
            <form method="POST">
                <div class="form-group">
                    <label>Enter OTP</label>
                    <input type="text" name="otp" placeholder="Enter 6-digit OTP" required>
                </div>
                <button type="submit" name="verify_otp" class="btn btn-primary btn-full">Verify OTP</button>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="forgot_password.php">← Request New OTP</a>
                </div>
            </form>
            
        <?php elseif ($step == 3): ?>
            <!-- Step 3: New Password -->
            <form method="POST">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Enter new password (min 6 characters)" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                </div>
                <button type="submit" name="reset_password" class="btn btn-primary btn-full">Reset Password</button>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="login.php">← Back to Login</a>
                </div>
            </form>
            
        <?php elseif ($step == 4): ?>
            <!-- Step 4: Success -->
            <div class="alert alert-success" style="text-align: center;">
                <?php echo $success; ?>
            </div>
            <div style="text-align: center; margin-top: 15px;">
                <a href="login.php" class="btn btn-primary">Go to Login</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>