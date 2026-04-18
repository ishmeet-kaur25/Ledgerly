<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ledgerly</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      width: 100vw;
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #ffffff;
      overflow: hidden;
    }

    .splash-content {
      text-align: center;
      animation: fadeInUp 1s ease forwards;
      opacity: 0;
    }

    @keyframes fadeInUp {
      0%   { opacity: 0; transform: translateY(30px); }
      100% { opacity: 1; transform: translateY(0); }
    }

    .splash-logo {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 18px;
      margin-bottom: 14px;
    }

    .splash-icon {
      width: 80px;
      height: 80px;
      background: #ffffff;
      border-radius: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 8px 32px rgba(42,96,73,0.2);
    }

    .splash-icon img {
      width: 60px;
      height: 60px;
      object-fit: contain;
      border-radius: 10px;
    }

    .splash-name {
      font-family: 'Playfair Display', serif;
      font-size: 3.2rem;
      font-weight: 700;
      color: #2A6049;
      line-height: 1;
    }

    .splash-name span {
      color: #E8B84B;
    }

    .splash-tagline {
      font-family: 'DM Sans', sans-serif;
      font-size: 1rem;
      color: #868e96;
      margin-bottom: 28px;
      letter-spacing: 0.3px;
      animation: fadeIn 2s ease forwards;
      opacity: 0;
    }

    @keyframes fadeIn {
      0%   { opacity: 0; }
      60%  { opacity: 0; }
      100% { opacity: 1; }
    }

    .splash-bar {
      width: 220px;
      height: 4px;
      background: #f1f3f5;
      border-radius: 10px;
      margin: 0 auto;
      overflow: hidden;
    }

    .splash-bar-fill {
      height: 100%;
      width: 0%;
      background: linear-gradient(90deg, #2A6049, #E8B84B);
      border-radius: 10px;
      animation: barLoad 2.2s ease forwards;
    }

    @keyframes barLoad {
      0%   { width: 0%; }
      100% { width: 100%; }
    }
  </style>
</head>
<body>

<div class="splash-content">
  <div class="splash-logo">
    <div class="splash-icon">
      <img src="uploads/logo.png" alt="Ledgerly Logo">
    </div>
    <div class="splash-name">Ledger<span>ly</span></div>
  </div>
  <p class="splash-tagline">Smart Business Management for Every Shop</p>
  <div class="splash-bar">
    <div class="splash-bar-fill"></div>
  </div>
</div>

<script>
  setTimeout(function () {
    document.body.style.transition = 'opacity 0.8s ease';
    document.body.style.opacity = '0';
    setTimeout(function () {
      window.location.href = 'index.php';
    }, 800);
  }, 2800);
</script>

</body>
</html>