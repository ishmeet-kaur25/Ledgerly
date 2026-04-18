<?php require_once 'config/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    /* Responsive fixes for About page */
    @media (max-width: 768px) {
      .about-grid-container {
        display: block !important;
      }
      .about-grid-container > div {
        width: 100% !important;
        margin-bottom: 30px !important;
      }
      .about-stats-grid {
        grid-template-columns: 1fr !important;
      }
    }
  </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- PAGE HEADER -->
<div class="page-header">
  <h1>About Ledgerly</h1>
  <p>Built for small business owners who want to work smarter</p>
</div>

<!-- ABOUT SECTION - RESPONSIVE -->
<section class="section" style="background:var(--white);">
  <div class="about-grid-container" style="display:flex; flex-wrap:wrap; gap:60px; align-items:center;">
    
    <!-- Left Box -->
    <div style="flex:1; min-width:250px; background:linear-gradient(135deg,#e8f5f0,#f0f7f4); border-radius:var(--radius-lg); padding:40px; text-align:center;">
      <div style="font-size:6rem; margin-bottom:16px;">🏪</div>
      <h3 style="font-family:var(--font-heading); font-size:1.4rem; color:var(--primary);">For Every Small Business</h3>
      <p style="color:var(--text-mid); margin-top:8px;">Handloom shops, grocery stores, clothing stores, and more.</p>
    </div>
    
    <!-- Right Text -->
    <div style="flex:1.5; min-width:250px;">
      <span class="section-tag">Our Story</span>
      <h2 style="font-family:var(--font-heading); font-size:2rem; margin-bottom:16px;">Why We Built Ledgerly</h2>
      <p style="color:var(--text-mid); margin-bottom:16px; line-height:1.8;">
        Most small business owners in India still manage their shop using notebooks and paper registers. While this works, it leads to errors, lost records, and no way to see the big picture of their business.
      </p>
      <p style="color:var(--text-mid); margin-bottom:16px; line-height:1.8;">
        Ledgerly was built to solve this problem. It's a simple, fast, and free digital system that any shop owner can use — even without technical knowledge.
      </p>
      <p style="color:var(--text-mid); line-height:1.8;">
        From inventory to billing to the Digital Khata — everything a shop owner needs is right here in one place.
      </p>
    </div>
    
  </div>
</section>

<!-- FEATURES SECTION -->
<section class="section">
  <div class="section-center">
    <span class="section-tag">What Makes Us Different</span>
    <h2>Built for Real Shop Owners</h2>
    <p>Simple enough for anyone to use, powerful enough to run your business.</p>
  </div>
  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon">🇮🇳</div>
      <h3>Made for India</h3>
      <p>Indian currency, Indian business types, and features like Digital Khata that match how Indian shopkeepers work.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">⚡</div>
      <h3>Super Simple</h3>
      <p>If you can use WhatsApp, you can use Ledgerly. No training needed. Just open and start.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">🔒</div>
      <h3>Your Data is Private</h3>
      <p>Each business has its own account. Nobody else can see your data. Ever.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">📱</div>
      <h3>Works on Any Device</h3>
      <p>Use it on your phone, tablet, or computer. The layout adjusts automatically.</p>
    </div>
  </div>
</section>

<!-- STATS SECTION -->
<section class="section" style="background:var(--white);">
  <div class="section-center">
    <span class="section-tag">By the Numbers</span>
    <h2>Ledgerly at a Glance</h2>
  </div>
  <div class="about-stats-grid" style="display:grid; grid-template-columns:repeat(3,1fr); gap:20px; max-width:800px; margin:0 auto;">
    <div class="stat-card" style="flex-direction:column; text-align:center;">
      <div class="stat-icon green" style="margin:0 auto 12px;">📦</div>
      <div class="stat-info">
        <h3>6+</h3>
        <p>Core Features</p>
      </div>
    </div>
    <div class="stat-card" style="flex-direction:column; text-align:center;">
      <div class="stat-icon yellow" style="margin:0 auto 12px;">🏪</div>
      <div class="stat-info">
        <h3>Any</h3>
        <p>Type of Shop</p>
      </div>
    </div>
    <div class="stat-card" style="flex-direction:column; text-align:center;">
      <div class="stat-icon blue" style="margin:0 auto 12px;">💰</div>
      <div class="stat-info">
        <h3>Free</h3>
        <p>Always Free</p>
      </div>
    </div>
  </div>
</section>

<!-- CTA SECTION -->
<section class="cta-section">
  <h2>Ready to Go Digital?</h2>
  <p>Create your free Ledgerly account and start managing your shop smarter today.</p>
  <a href="register.php" class="btn btn-accent">Get Started Free</a>
</section>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>