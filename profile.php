<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$success = $error = "";
$showPasswordForm = false;

// Check if password tab is requested from dropdown
if (isset($_GET['tab']) && $_GET['tab'] === 'password') {
    $showPasswordForm = true;
}

// Get user data
$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $shop_name = trim($_POST['shop_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    if (empty($name) || empty($shop_name) || empty($email)) {
        $error = "Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, shop_name=?, email=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("sssssi", $name, $shop_name, $email, $phone, $address, $uid);
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $_SESSION['shop_name'] = $shop_name;
            $success = "Profile updated successfully!";
            $user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
        } else {
            $error = "Failed to update profile.";
        }
        $stmt->close();
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();
    
    if (password_verify($current, $userData['password'])) {
        if ($new === $confirm && strlen($new) >= 6) {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $updateStmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $updateStmt->bind_param("si", $newHash, $uid);
            if ($updateStmt->execute()) {
                $success = "Password changed successfully!";
                $showPasswordForm = false;
            } else {
                $error = "Failed to change password.";
            }
            $updateStmt->close();
        } else {
            $error = "New password must be at least 6 characters and match confirmation.";
        }
    } else {
        $error = "Current password is incorrect.";
    }
    $stmt->close();
}

// Update Business Info from Modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_business_info'])) {
    $shop_name = trim($_POST['shop_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $stmt = $conn->prepare("UPDATE users SET shop_name=?, phone=?, address=? WHERE id=?");
    $stmt->bind_param("sssi", $shop_name, $phone, $address, $uid);
    if ($stmt->execute()) {
        $_SESSION['shop_name'] = $shop_name;
        $success = "Business information updated successfully!";
        $user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
    } else {
        $error = "Failed to update business information.";
    }
    $stmt->close();
}

// Upload profile picture
if (isset($_POST['upload_pic']) && isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
    
    if (in_array($ext, $allowed)) {
        $imageName = uniqid('avatar_') . '.' . $ext;
        
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        
        $targetPath = "uploads/" . $imageName;
        
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetPath)) {
            $stmt = $conn->prepare("UPDATE users SET profile_pic=? WHERE id=?");
            $stmt->bind_param("si", $imageName, $uid);
            if ($stmt->execute()) {
                $_SESSION['profile_pic'] = $imageName;
                $success = "Profile picture updated!";
                $user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
            } else {
                $error = "Database error.";
            }
            $stmt->close();
        } else {
            $error = "Failed to upload image.";
        }
    } else {
        $error = "Only JPG, PNG, GIF, WEBP files are allowed.";
    }
}

// Remove profile picture
if (isset($_POST['remove_pic'])) {
    $stmt = $conn->prepare("UPDATE users SET profile_pic=NULL WHERE id=?");
    $stmt->bind_param("i", $uid);
    if ($stmt->execute()) {
        $_SESSION['profile_pic'] = null;
        $success = "Profile picture removed!";
        $user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
    } else {
        $error = "Failed to remove profile picture.";
    }
    $stmt->close();
}

$profilePic = isset($user['profile_pic']) && !empty($user['profile_pic']) ? $user['profile_pic'] : null;
$firstLetter = strtoupper(substr($_SESSION['user_name'], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Ledgerly</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 600px;
            margin: 0 auto;
        }
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .profile-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-bottom: 15px;
        }
        .dummy-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin: 0 auto 15px auto;
        }
        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .profile-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .btn-remove {
            background: transparent;
            color: var(--danger);
            border: 1px solid var(--danger);
            padding: 6px 15px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        .btn-remove:hover {
            background: var(--danger);
            color: white;
        }
        .btn-upload {
            background: var(--primary);
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        .btn-upload:hover {
            background: var(--primary-dark);
        }
        .section-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--mid-gray);
        }
        .file-input {
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="dash-wrapper">
    <main class="dash-content profile-container">
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Profile Header -->
        <div class="profile-header">
            <?php if ($profilePic): ?>
                <img src="uploads/<?php echo $profilePic; ?>" class="profile-avatar-large" 
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'120\' height=\'120\'%3E%3Ccircle cx=\'60\' cy=\'60\' r=\'60\' fill=\'%232A6049\'/%3E%3Ctext x=\'60\' y=\'80\' text-anchor=\'middle\' fill=\'white\' font-size=\'50\'%3E<?php echo $firstLetter; ?>%3C/text%3E%3C/svg%3E'">
            <?php else: ?>
                <div class="dummy-avatar"><?php echo $firstLetter; ?></div>
            <?php endif; ?>
            
            <div class="profile-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="file" name="profile_pic" accept="image/*" class="file-input">
                <div class="profile-actions">
                    <button type="submit" name="upload_pic" class="btn-upload">📸 Upload</button>
                    <?php if ($profilePic): ?>
                        <button type="submit" name="remove_pic" class="btn-remove" onclick="return confirm('Remove profile picture?')">🗑️ Remove</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Edit Profile Form -->
        <div class="card">
            <div class="section-title">
                <span>✏️ Edit Information</span>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Shop/Business Name</label>
                    <input type="text" name="shop_name" value="<?php echo htmlspecialchars($user['shop_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Optional">
                </div>
                <div class="form-group">
                    <label>Business Address</label>
                    <textarea name="address" rows="2" placeholder="Optional"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
            </form>
        </div>

    </main>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>