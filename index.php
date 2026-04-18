<?php require_once 'config/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ledgerly - Smart Business Management</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- HERO -->
<section class="hero">
  <div class="hero-content">
    <span class="section-tag">Smart Business Tools</span>
    <h1>Manage Your <span>Shop</span> the Smart Way</h1>
    <p>Ledgerly replaces your notebook with a powerful digital system. Track stock, create bills, manage customer credit, and see your profits — all in one place.</p>
    <div class="hero-btns">
      <a href="register.php" class="btn btn-primary">Get Started Free</a>
      <a href="about.php" class="btn btn-outline">Learn More</a>
    </div>
  </div>
  <div class="hero-visual">
    <div class="hero-mini-card">
      <div class="mini-icon">📦</div>
      <h4>Stock Items</h4>
      <p>124</p>
    </div>
    <div class="hero-mini-card">
      <div class="mini-icon">🧾</div>
      <h4>Bills Today</h4>
      <p>18</p>
    </div>
    <div class="hero-mini-card">
      <div class="mini-icon">💰</div>
      <h4>Today's Sales</h4>
      <p>₹8,240</p>
    </div>
    <div class="hero-mini-card">
      <div class="mini-icon">📖</div>
      <h4>Customers</h4>
      <p>56</p>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section class="section" style="background: var(--white);">
  <div class="section-center">
    <span class="section-tag">What We Offer</span>
    <h2>Everything Your Shop Needs</h2>
    <p>All the tools a small business owner needs, designed to be simple and fast.</p>
  </div>
  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon">📦</div>
      <h3>Inventory Management</h3>
      <p>Add products, update stock levels, and get alerts when items are running low.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">🧾</div>
      <h3>Smart Billing</h3>
      <p>Create professional bills instantly. Auto-calculates totals and saves all transactions.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">💸</div>
      <h3>Expense Tracker</h3>
      <p>Track rent, utilities, purchases and more. See exactly where your money is going.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">📖</div>
      <h3>Digital Khata</h3>
      <p>Record customer credit and debit. Always know who owes you money.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">📊</div>
      <h3>Business Dashboard</h3>
      <p>See total sales, expenses, profit, and low stock warnings on one screen.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">🔒</div>
      <h3>Secure Login</h3>
      <p>Each business owner has their own private account. Your data stays yours.</p>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section">
  <div class="section-center">
    <span class="section-tag">How It Works</span>
    <h2>Up and Running in Minutes</h2>
    <p>No technical knowledge needed.</p>
  </div>
  <div class="steps-grid">
    <div class="step-card">
      <div class="step-num">1</div>
      <h3>Create Account</h3>
      <p>Register your business in 30 seconds.</p>
    </div>
    <div class="step-card">
      <div class="step-num">2</div>
      <h3>Add Your Products</h3>
      <p>Enter your stock items with name, price, and quantity.</p>
    </div>
    <div class="step-card">
      <div class="step-num">3</div>
      <h3>Start Billing</h3>
      <p>Create bills for customers. Totals calculate automatically.</p>
    </div>
    <div class="step-card">
      <div class="step-num">4</div>
      <h3>Track Everything</h3>
      <p>Watch your dashboard update with sales, expenses, and profit.</p>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <h2>Start Managing Your Business Smarter</h2>
  <p>Join small business owners who replaced their notebooks with Ledgerly.</p>
  <a href="register.php" class="btn btn-accent">Create Free Account</a>
</section>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>