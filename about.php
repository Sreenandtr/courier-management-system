<?php session_start(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>About Us - Courier MGMT SYSTEM</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:Poppins,Inter,Segoe UI,Arial,Helvetica,sans-serif;margin:0;color:#111827}
        .topbar{background:#fff;padding:18px 40px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(15,23,42,0.04)}
        .brand{font-weight:700;color:#f97316}
        nav a{margin-left:20px;text-decoration:none;color:#374151}
        .hero{padding:40px 6%;max-width:1000px;margin:0 auto}
        h1{margin:0 0 12px}
        .content{background:#fff;padding:18px;border-radius:8px;box-shadow:0 6px 20px rgba(2,6,23,0.06)}
        footer{background:#f9fafb;padding:20px 6%;color:#6b7280;margin-top:28px}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">COURIER MGMT SYSTEM</div>
        <nav>
            <a href="index.php">Home</a>
            <a href="index.php#about">About Us</a>
            <a href="index.php#branch">Branch</a>
            <a href="index.php#contact">Contact</a>
            <a href="track.php">Track Parcel</a>
            <a href="login.php">Login</a>
        </nav>
    </header>

    <main class="hero">
        <h1>About Us</h1>
        <div class="content">
            <p>We are a dedicated courier management team providing fast, reliable, and secure shipping solutions. Our mission is to connect people and businesses with dependable parcel delivery and real‑time tracking.</p>
            <p>Founded with the goal of simplifying logistics, we offer nationwide coverage, responsive support, and tools to manage shipments easily.</p>
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> Courier MGMT SYSTEM — Built for quick parcel tracking
    </footer>
</body>
</html>
