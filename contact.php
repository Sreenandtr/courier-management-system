<?php session_start(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Contact - Courier MGMT SYSTEM</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:Poppins,Inter,Segoe UI,Arial,Helvetica,sans-serif;margin:0;color:#111827}
        .topbar{background:#fff;padding:18px 40px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(15,23,42,0.04)}
        .brand{font-weight:700;color:#f97316}
        nav a{margin-left:20px;text-decoration:none;color:#374151}
        .hero{padding:40px 6%;max-width:1000px;margin:0 auto}
        .card{background:#fff;padding:18px;border-radius:8px;box-shadow:0 6px 20px rgba(2,6,23,0.06)}
        input,textarea{width:100%;padding:10px;margin-top:8px;border:1px solid #e5e7eb;border-radius:6px}
        button{background:#0ea5e9;color:#fff;padding:10px 14px;border:0;border-radius:6px;margin-top:10px}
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
        <h1>Contact Us</h1>
        <div class="card">
            <p style="margin-top:12px;color:#111827;font-weight:600">Email: <a href="mailto:support@example.com">support@example.com</a></p>
            <p style="margin-top:8px;color:#111827;font-weight:600">Phone: <a href="tel:+15551234567">+1 555 123 4567</a></p>
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> Courier MGMT SYSTEM — Built for quick parcel tracking
    </footer>
</body>
</html>
