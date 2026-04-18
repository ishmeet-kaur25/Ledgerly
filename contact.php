<?php
require_once 'config/db.php';

error_reporting(E_ALL & ~E_WARNING);

$success = $error = "";

$countries = [
    '+91' => 'India (+91)',
    '+1' => 'USA/Canada (+1)',
    '+44' => 'UK (+44)',
    '+61' => 'Australia (+61)',
    '+49' => 'Germany (+49)',
    '+33' => 'France (+33)',
    '+81' => 'Japan (+81)',
    '+86' => 'China (+86)',
    '+7' => 'Russia (+7)',
    '+55' => 'Brazil (+55)',
    '+20' => 'Egypt (+20)',
    '+234' => 'Nigeria (+234)',
    '+27' => 'South Africa (+27)',
    '+971' => 'UAE (+971)',
    '+966' => 'Saudi Arabia (+966)',
    '+62' => 'Indonesia (+62)',
    '+92' => 'Pakistan (+92)',
    '+880' => 'Bangladesh (+880)',
    '+94' => 'Sri Lanka (+94)',
    '+977' => 'Nepal (+977)',
    '+64' => 'New Zealand (+64)',
    '+46' => 'Sweden (+46)',
    '+47' => 'Norway (+47)',
    '+45' => 'Denmark (+45)',
    '+358' => 'Finland (+358)',
    '+32' => 'Belgium (+32)',
    '+41' => 'Switzerland (+41)',
    '+34' => 'Spain (+34)',
    '+39' => 'Italy (+39)',
    '+31' => 'Netherlands (+31)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $name         = trim($_POST['name']);
    $email        = trim($_POST['email']);
    $phone_code   = trim($_POST['phone_code']);
    $phone_number = trim($_POST['phone_number']);
    $subject      = trim($_POST['subject']);
    $message      = trim($_POST['message']);
    
    $full_phone = $phone_code . $phone_number;

    if (empty($name) || empty($email) || empty($message)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $full_phone, $subject, $message);
        
        if ($stmt->execute()) {
            $success = "✅ Thank you, $name! Your message has been received. We'll contact you soon.";
        } else {
            $error = "❌ Something went wrong. Please try again.";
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
  <title>Contact - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    /* Responsive fixes for Contact page */
    @media (max-width: 768px) {
      .contact-container {
        display: block !important;
      }
      .contact-container > div {
        width: 100% !important;
        margin-bottom: 30px !important;
      }
      .contact-phone-flex {
        flex-direction: column !important;
      }
      .contact-phone-flex select,
      .contact-phone-flex input {
        width: 100% !important;
      }
    }
  </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- PAGE HEADER -->
<div class="page-header">
  <h1>Contact Us</h1>
  <p>Have a question? We'd love to hear from you.</p>
</div>

<!-- CONTACT SECTION - FULLY RESPONSIVE -->
<section class="section">
  <div class="contact-container" style="display:flex; flex-wrap:wrap; gap:40px;">

    <!-- LEFT - INFO (Full width on mobile) -->
    <div style="flex:1; min-width:250px;">
      <h3 style="font-family:var(--font-heading);font-size:1.5rem;margin-bottom:14px;">Get In Touch</h3>
      <p style="color:var(--text-mid);line-height:1.8;margin-bottom:24px;">
        Whether you have a question about features, need help setting up, or just want to give feedback — we're here to help.
      </p>

      <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px;">
        <div style="width:42px;height:42px;background:#e8f5f0;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:1.1rem;">📧</div>
        <div>
          <h4 style="font-size:0.85rem;font-weight:600;margin-bottom:2px;">Email</h4>
          <p style="font-size:0.88rem;color:var(--text-light);">support@ledgerly.in</p>
        </div>
      </div>

      <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px;">
        <div style="width:42px;height:42px;background:#e8f5f0;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:1.1rem;">📞</div>
        <div>
          <h4 style="font-size:0.85rem;font-weight:600;margin-bottom:2px;">Phone</h4>
          <p style="font-size:0.88rem;color:var(--text-light);">+91 98765 43210</p>
        </div>
      </div>

      <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px;">
        <div style="width:42px;height:42px;background:#e8f5f0;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:1.1rem;">📍</div>
        <div>
          <h4 style="font-size:0.85rem;font-weight:600;margin-bottom:2px;">Location</h4>
          <p style="font-size:0.88rem;color:var(--text-light);">Bengaluru, Karnataka, India</p>
        </div>
      </div>

      <div style="display:flex;align-items:center;gap:14px;">
        <div style="width:42px;height:42px;background:#e8f5f0;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:1.1rem;">🕐</div>
        <div>
          <h4 style="font-size:0.85rem;font-weight:600;margin-bottom:2px;">Working Hours</h4>
          <p style="font-size:0.88rem;color:var(--text-light);">Mon – Sat, 9am to 6pm IST</p>
        </div>
      </div>
    </div>

    <!-- RIGHT - FORM (Full width on mobile) -->
    <div style="flex:1.5; min-width:280px;">
      <div class="card">
        <h3 style="font-family:var(--font-heading);margin-bottom:20px;">Send a Message</h3>

        <?php if ($success): ?>
          <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" onsubmit="return validateContact()">
          <div class="form-group">
            <label>Your Name *</label>
            <input type="text" id="con_name" name="name" placeholder="e.g. Ramesh Kumar" required>
          </div>
          
          <div class="form-group">
            <label>Email Address *</label>
            <input type="email" id="con_email" name="email" placeholder="you@example.com" required>
          </div>
          
          <!-- PHONE WITH COUNTRY CODE -->
          <div class="form-group">
            <label>Phone Number (with country code)</label>
            <div class="contact-phone-flex" style="display:flex; gap:10px;">
              <select name="phone_code" style="padding:12px; border:2px solid var(--mid-gray); border-radius:var(--radius-sm);">
                <?php foreach ($countries as $code => $cname): ?>
                  <option value="<?php echo $code; ?>" <?php echo $code == '+91' ? 'selected' : ''; ?>>
                    <?php echo $cname; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <input type="tel" name="phone_number" id="con_phone" placeholder="9876543210" style="flex:1; padding:12px; border:2px solid var(--mid-gray); border-radius:var(--radius-sm);">
            </div>
          </div>
          
          <div class="form-group">
            <label>Subject</label>
            <input type="text" name="subject" placeholder="e.g. Question about billing">
          </div>
          
          <div class="form-group">
            <label>Message *</label>
            <textarea name="message" id="con_message" rows="5" placeholder="Write your message here..." required></textarea>
          </div>
          
          <button type="submit" name="send_message" class="btn btn-primary" style="width:100%;">Send Message</button>
        </form>
      </div>
    </div>

  </div>
</section>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>

<script>
function validateContact() {
  document.querySelectorAll('.field-error').forEach(e => e.remove());
  document.querySelectorAll('input, textarea, select').forEach(f => f.style.borderColor = '');
  
  let valid = true;
  const name    = document.getElementById('con_name');
  const email   = document.getElementById('con_email');
  const phone   = document.getElementById('con_phone');
  const message = document.getElementById('con_message');

  if (name && name.value.trim().length < 2) {
    name.style.borderColor = '#e63946';
    const err = document.createElement('small');
    err.className = 'field-error';
    err.style.cssText = 'color:#e63946;font-size:0.78rem;display:block;margin-top:4px;';
    err.textContent = 'Please enter your name.';
    name.parentNode.appendChild(err);
    valid = false;
  }
  if (email && !email.value.includes('@')) {
    email.style.borderColor = '#e63946';
    const err = document.createElement('small');
    err.className = 'field-error';
    err.style.cssText = 'color:#e63946;font-size:0.78rem;display:block;margin-top:4px;';
    err.textContent = 'Enter a valid email address.';
    email.parentNode.appendChild(err);
    valid = false;
  }
  if (phone && phone.value.trim() !== '' && !phone.value.match(/^[0-9]{7,15}$/)) {
    phone.style.borderColor = '#e63946';
    const err = document.createElement('small');
    err.className = 'field-error';
    err.style.cssText = 'color:#e63946;font-size:0.78rem;display:block;margin-top:4px;';
    err.textContent = 'Enter a valid phone number (7-15 digits).';
    phone.parentNode.appendChild(err);
    valid = false;
  }
  if (message && message.value.trim().length < 5) {
    message.style.borderColor = '#e63946';
    const err = document.createElement('small');
    err.className = 'field-error';
    err.style.cssText = 'color:#e63946;font-size:0.78rem;display:block;margin-top:4px;';
    err.textContent = 'Please enter a message (at least 5 characters).';
    message.parentNode.appendChild(err);
    valid = false;
  }
  return valid;
}
</script>

</body>
</html>