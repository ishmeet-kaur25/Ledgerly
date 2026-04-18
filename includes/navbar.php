<nav class="navbar">
  <a href="index.php" class="navbar-brand">Ledger<span>ly</span></a>

  <ul class="navbar-links" id="navLinks">
    <li><a href="index.php">Home</a></li>
    <li><a href="about.php">About</a></li>
    <li><a href="contact.php">Contact</a></li>
    
    <?php if (isset($_SESSION['user_id'])): ?>
      <li><a href="dashboard.php">Dashboard</a></li>
      
      <!-- Profile Dropdown -->
      <li class="dropdown">
        <button class="dropbtn" id="profileBtn">
          <?php 
            $uid = $_SESSION['user_id'];
            $picResult = $conn->query("SELECT profile_pic FROM users WHERE id=$uid");
            $profilePic = null;
            if ($picResult && $picResult->num_rows > 0) {
                $picRow = $picResult->fetch_assoc();
                $profilePic = !empty($picRow['profile_pic']) ? $picRow['profile_pic'] : null;
            }
            $firstName = explode(' ', $_SESSION['user_name'])[0];
          ?>
          <?php if ($profilePic): ?>
            <img src="uploads/<?php echo $profilePic; ?>" alt="Profile" class="profile-avatar" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\'%3E%3Ccircle cx=\'16\' cy=\'16\' r=\'16\' fill=\'%232A6049\'/%3E%3Ctext x=\'16\' y=\'22\' text-anchor=\'middle\' fill=\'white\' font-size=\'14\'%3E<?php echo substr($firstName,0,1); ?>%3C/text%3E%3C/svg%3E'">
          <?php else: ?>
            <div class="profile-avatar dummy-nav-avatar" style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#2A6049,#3a7d60);display:flex;align-items:center;justify-content:center;color:white;font-weight:bold;font-size:0.9rem;">
              <?php echo substr($firstName,0,1); ?>
            </div>
          <?php endif; ?>
          <span class="profile-name"><?php echo htmlspecialchars($firstName); ?></span>
          <span class="dropdown-arrow">▼</span>
        </button>
        <div class="dropdown-content" id="dropdownMenu">
          <!-- My Profile -->
          <a href="profile.php">
            <span class="dropdown-icon">👤</span> My Profile
          </a>
          
          <!-- Dashboard -->
          <a href="dashboard.php">
            <span class="dropdown-icon">📊</span> Dashboard
          </a>
          
          <!-- Reminders -->
          <a href="reminders.php">
            <span class="dropdown-icon">⏰</span> Reminders
          </a>
          
          <hr class="dropdown-divider">
          
          <!-- Settings - Click to open submenu -->
          <div class="settings-item">
            <a href="#" class="settings-trigger" id="settingsTrigger">
              <span class="dropdown-icon">⚙️</span> Settings
              <span class="settings-arrow">▼</span>
            </a>
            <div class="settings-submenu" id="settingsSubmenu">
              <a href="#" id="darkModeSetting">
                <span class="dropdown-icon">🌙</span> Dark Mode
              </a>
              <a href="#" id="changePasswordSetting">
                <span class="dropdown-icon">🔒</span> Change Password
              </a>
              <a href="#" id="businessInfoSetting">
                <span class="dropdown-icon">🏪</span> Business Info
              </a>
            </div>
          </div>
          
          <hr class="dropdown-divider">
          
          <!-- Logout -->
          <a href="logout.php">
            <span class="dropdown-icon">🚪</span> Logout
          </a>
        </div>
      </li>
      
    <?php else: ?>
      <li><a href="login.php">Login</a></li>
      <li><a href="register.php" class="btn-nav">Get Started</a></li>
    <?php endif; ?>
  </ul>

  <button class="hamburger" id="hamburger" aria-label="Toggle menu">
    <span></span><span></span><span></span>
  </button>
</nav>

<!-- Change Password Modal -->
<div id="passwordModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; justify-content:center; align-items:center;">
  <div style="background:var(--white); padding:30px; border-radius:12px; width:350px; max-width:90%;">
    <h3 style="margin-bottom:15px;">🔒 Change Password</h3>
    <form id="passwordModalForm" method="POST" action="profile.php">
      <input type="hidden" name="change_password_modal" value="1">
      <div class="form-group">
        <label>Current Password</label>
        <input type="password" name="current_password" id="modal_current" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
      </div>
      <div class="form-group">
        <label>New Password</label>
        <input type="password" name="new_password" id="modal_new" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
      </div>
      <div class="form-group">
        <label>Confirm New Password</label>
        <input type="password" name="confirm_password" id="modal_confirm" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
      </div>
      <div style="display:flex; gap:10px; margin-top:15px;">
        <button type="submit" class="btn btn-primary" style="flex:1;">Update</button>
        <button type="button" onclick="closePasswordModal()" class="btn btn-outline" style="flex:1;">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Business Info Modal -->
<div id="businessModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; justify-content:center; align-items:center;">
  <div style="background:var(--white); padding:30px; border-radius:12px; width:400px; max-width:90%;">
    <h3 style="margin-bottom:15px;">🏪 Business Information</h3>
    <form id="businessModalForm" method="POST" action="profile.php">
      <div class="form-group">
        <label>Shop/Business Name</label>
        <input type="text" name="shop_name" id="modal_shop_name" value="<?php echo htmlspecialchars($_SESSION['shop_name']); ?>" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <input type="tel" name="phone" id="modal_phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
      </div>
      <div class="form-group">
        <label>Business Address</label>
        <textarea name="address" id="modal_address" rows="3" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
      </div>
      <input type="hidden" name="update_business_info" value="1">
      <div style="display:flex; gap:10px; margin-top:15px;">
        <button type="submit" class="btn btn-primary" style="flex:1;">Save Changes</button>
        <button type="button" onclick="closeBusinessModal()" class="btn btn-outline" style="flex:1;">Cancel</button>
      </div>
    </form>
  </div>
</div>

<style>
/* Dropdown Styles */
.dropdown {
  position: relative;
  display: inline-block;
}

.dropbtn {
  background: none;
  border: none;
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  padding: 6px 12px;
  border-radius: 50px;
  transition: var(--transition);
  font-size: 0.9rem;
  font-weight: 500;
  color: var(--text-mid);
}

.dropbtn:hover {
  background: var(--light-gray);
}

.profile-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid var(--primary);
}

.profile-name {
  font-weight: 500;
}

.dropdown-arrow {
  font-size: 0.7rem;
  margin-left: 2px;
}

.dropdown-content {
  display: none;
  position: absolute;
  right: 0;
  top: 50px;
  background: var(--white);
  min-width: 200px;
  box-shadow: var(--shadow-md);
  border-radius: var(--radius);
  z-index: 1001;
  overflow: hidden;
}

.dropdown-content.show {
  display: block;
}

.dropdown-content a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 16px;
  text-decoration: none;
  color: var(--text-dark);
  transition: var(--transition);
  font-size: 0.85rem;
}

.dropdown-content a:hover {
  background: var(--light-gray);
}

.dropdown-icon {
  font-size: 1rem;
  width: 24px;
}

.dropdown-divider {
  margin: 5px 0;
  border: none;
  border-top: 1px solid var(--mid-gray);
}

/* Settings Submenu - Opens Below */
.settings-item {
  position: relative;
}

.settings-trigger {
  display: flex !important;
  justify-content: space-between;
  align-items: center;
}

.settings-arrow {
  font-size: 0.7rem;
  margin-left: auto;
  transition: transform 0.2s ease;
}

.settings-arrow.open {
  transform: rotate(180deg);
}

.settings-submenu {
  display: none;
  background: var(--white);
  padding-left: 30px;
}

.settings-submenu.show {
  display: block;
}

.settings-submenu a {
  padding: 8px 16px 8px 40px !important;
  font-size: 0.8rem !important;
}

/* Dark Mode Dropdown Styles */
body.dark-mode .dropdown-content,
body.dark-mode .settings-submenu {
  background: #1e1e2e;
  box-shadow: 0 4px 20px rgba(0,0,0,0.4);
}

body.dark-mode .dropdown-content a {
  color: #e0e0e0;
}

body.dark-mode .dropdown-content a:hover {
  background: #2a2a3e;
}

body.dark-mode .dropbtn {
  color: #c0c0c0;
}

body.dark-mode .dropbtn:hover {
  background: #2a2a3e;
}

body.dark-mode #passwordModal > div,
body.dark-mode #businessModal > div {
  background: #1e1e2e;
  color: #e0e0e0;
}

body.dark-mode #passwordModal input,
body.dark-mode #businessModal input,
body.dark-mode #businessModal textarea {
  background: #2a2a3e;
  border-color: #3a3a4e;
  color: #e0e0e0;
}
</style>

<script>
// Dropdown toggle
document.addEventListener('DOMContentLoaded', function() {
    const profileBtn = document.getElementById('profileBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');
    
    if (profileBtn && dropdownMenu) {
        profileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });
        
        document.addEventListener('click', function() {
            dropdownMenu.classList.remove('show');
        });
        
        dropdownMenu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    
    // Settings Submenu Toggle (Click to expand below)
    const settingsTrigger = document.getElementById('settingsTrigger');
    const settingsSubmenu = document.getElementById('settingsSubmenu');
    
    if (settingsTrigger && settingsSubmenu) {
        settingsTrigger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            settingsSubmenu.classList.toggle('show');
            const arrow = document.querySelector('.settings-arrow');
            if (arrow) {
                arrow.classList.toggle('open');
            }
        });
    }
    
    // Dark Mode Toggle from Settings
    const darkModeSetting = document.getElementById('darkModeSetting');
    if (darkModeSetting) {
        darkModeSetting.addEventListener('click', function(e) {
            e.preventDefault();
            toggleDarkMode();
            dropdownMenu.classList.remove('show');
        });
    }
    
    // Change Password Modal
    const changePasswordSetting = document.getElementById('changePasswordSetting');
    const passwordModal = document.getElementById('passwordModal');
    
    if (changePasswordSetting && passwordModal) {
        changePasswordSetting.addEventListener('click', function(e) {
            e.preventDefault();
            passwordModal.style.display = 'flex';
            dropdownMenu.classList.remove('show');
        });
    }
    
    // Business Info Modal
    const businessInfoSetting = document.getElementById('businessInfoSetting');
    const businessModal = document.getElementById('businessModal');
    
    if (businessInfoSetting && businessModal) {
        businessInfoSetting.addEventListener('click', function(e) {
            e.preventDefault();
            // Fetch latest user data for modal
            fetch('get_user_data.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('modal_shop_name').value = data.shop_name;
                    document.getElementById('modal_phone').value = data.phone || '';
                    document.getElementById('modal_address').value = data.address || '';
                });
            businessModal.style.display = 'flex';
            dropdownMenu.classList.remove('show');
        });
    }
});

function closePasswordModal() {
    document.getElementById('passwordModal').style.display = 'none';
}

function closeBusinessModal() {
    document.getElementById('businessModal').style.display = 'none';
}

// Close modals when clicking outside
window.onclick = function(event) {
    const passwordModal = document.getElementById('passwordModal');
    const businessModal = document.getElementById('businessModal');
    if (event.target === passwordModal) {
        passwordModal.style.display = 'none';
    }
    if (event.target === businessModal) {
        businessModal.style.display = 'none';
    }
}
</script>