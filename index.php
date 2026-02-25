<?php 
session_start();

// index.php is public home page - no login required
// include DB connection for branches listing
include_once __DIR__ . '/db.php';

// Fetch branches for homepage display (safe fallback if DB not available)
$branches = [];
if (function_exists('ensure_branches_table') && $conn) { 
    ensure_branches_table($conn);
}
if ($conn) {
    $res = @mysqli_query($conn, "SELECT id, name, city, phone, email, address FROM branches ORDER BY created_at DESC LIMIT 50");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $branches[] = $row;
        }
        mysqli_free_result($res);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Courier MGMT SYSTEM</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--blue1:#0ea5e9;--blue2:#0ea5e9;--orange:#ff8a00}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;font-family:Poppins,Inter,Segoe UI,Arial,Helvetica,sans-serif;color:#111827}
        .topbar{background:#fff;padding:14px 24px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(15,23,42,0.04);overflow:hidden;position:relative;z-index:2000}
        .brand{font-weight:700;color:#f97316;letter-spacing:1px;font-size:20px}
        nav a{margin-left:20px;text-decoration:none;color:#374151;font-weight:600}
        nav a:hover{color:#111827}
        .profile-section{display:flex;align-items:center;gap:12px;position:relative}
        .profile-avatar{width:36px;height:36px;background:#ff8a00;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;cursor:pointer}
        .profile-menu{position:absolute;top:45px;right:0;background:#fff;border:1px solid #e5e7eb;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,0.1);min-width:180px;display:none;z-index:3000}
        .profile-menu.show{display:block}
        .profile-menu a{display:block;padding:12px 16px;text-decoration:none;color:#374151;border:none;background:none;width:100%;text-align:left;font-weight:600}
        .profile-menu a:hover{background:#f9fafb;color:#111827}

        .hero-wrap{background:linear-gradient(90deg, rgba(6,78,244,0.85), rgba(14,165,233,0.85)), url('https://images.unsplash.com/photo-1506619216599-9d16a0bb3b42?q=80&w=1600&auto=format&fit=crop&ixlib=rb-4.0.3&s=0b3f2e8d1b9e2f9c8b2a7f5f5a5c1d6a');background-size:cover;background-position:center;padding:72px 6%;color:#fff;position:relative;z-index:1}
        .hero{max-width:1180px;margin:0 auto;display:flex;align-items:center;gap:40px}
        .hero .left{flex:1}
        .hero h1{font-size:44px;line-height:1.05;margin:0 0 18px;font-weight:700;text-transform:uppercase}
        .hero p{opacity:0.95;max-width:650px;margin:0 0 28px}
        .track-inline{display:flex;gap:12px;align-items:center}
        .track-inline input{flex:1;padding:16px 18px;border-radius:6px;border:0;font-size:16px}
        .track-inline button{background:var(--orange);border:0;color:#fff;padding:14px 22px;border-radius:6px;font-weight:700;cursor:pointer}
        .track-inline input::placeholder{color:#6b7280}

        .hero .right{width:420px}
        .hero .right img{width:100%;border-radius:8px;box-shadow:0 20px 40px rgba(2,6,23,0.45)}

        .features{max-width:1180px;margin:28px auto;padding:0 6%;display:flex;gap:18px}
        .card{flex:1;background:#fff;padding:18px;border-radius:8px;box-shadow:0 6px 20px rgba(2,6,23,0.06);text-align:center}
        .card h3{margin:8px 0}

        footer{background:#111827;color:#9ca3af;padding:28px 6%;margin-top:40px}

        @media(max-width:880px){.hero{flex-direction:column}.hero h1{font-size:28px}.hero .right{width:100%}.nav-collapse{display:none}}
    </style>
</head>
<body>

    <header class="topbar">
        <div class="brand" style="display:flex;align-items:center">
            <img src="images/logo.png" alt="DeliverEase Logo" style="height:180px;width:auto;margin:-65px 0">
        </div>
        <nav class="nav-collapse" style="display:flex;align-items:center;justify-content:flex-end;">
            <a href="index.php">Home</a>
            <a href="#about">About Us</a>
            <a href="#branch">Branch</a>
            <a href="#contact">Contact</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="profile-section">
                    <div class="profile-avatar" onclick="toggleProfileMenu()">
                        <?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?>
                    </div>
                    <div class="profile-menu" id="profileMenu">
                        <?php 
                            $dashboard_url = 'user/dashboard.php';
                            if (isset($_SESSION['role'])) {
                                if ($_SESSION['role'] === 'admin') {
                                    $dashboard_url = 'admin/dashboard.php';
                                } elseif ($_SESSION['role'] === 'employee') {
                                    $dashboard_url = 'employee/dashboard.php';
                                }
                            }
                        ?>
                        <a href="<?php echo $dashboard_url; ?>">Dashboard</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php">Login</a>
            <?php endif; ?>
        </nav>
    </header>

    <script>
    function toggleProfileMenu() {
        var menu = document.getElementById('profileMenu');
        if (menu) {
            menu.classList.toggle('show');
        }
    }
    document.addEventListener('click', function(event) {
        var menu = document.getElementById('profileMenu');
        var avatar = document.querySelector('.profile-avatar');
        if (menu && avatar && !avatar.contains(event.target) && !menu.contains(event.target)) {
            menu.classList.remove('show');
        }
    });
    </script>

    <section class="hero-wrap">
        <div class="hero">
            <div class="left">
                <h1>CHOOSE YOUR QUALITY DELIVERY OF YOUR CARGO</h1>
                <p style="text-transform:none;">Lorem ipsum dolor sit amet, consectetur adipisicing elit. Est magni perferendis fugit modi similique, suscipit, deserunt a iure.</p>

                <form action="tracking_report.php" method="get" class="track-inline" aria-label="Track parcel">
                    <input type="text" name="tracking_id" placeholder="Enter your tracking number">
                    <button type="submit" style="background:#ff8a00;border-radius:6px;padding:14px 20px;border:0;color:#fff;font-weight:700">Track Report</button>
                </form>
            </div>

            <div class="right">
                <img src="https://images.unsplash.com/photo-1545239351-1141bd82e8a6?q=80&w=800&auto=format&fit=crop&ixlib=rb-4.0.3&s=7c0b8d8a0e1f0c2a9c7b" alt="cargo">
            </div>
        </div>
    </section>

    <section class="features">
        <div class="card">
            <img src="https://img.icons8.com/ios-filled/48/000000/checked--v1.png" alt="fast">
            <h3>Fast Delivery</h3>
            <p>Reliable and timely deliveries across the country.</p>
        </div>
        <div class="card">
            <img src="https://img.icons8.com/ios-filled/48/000000/marker.png" alt="track">
            <h3>Real-time Tracking</h3>
            <p>Know exactly where your parcel is, anytime.</p>
        </div>
        <div class="card">
            <img src="https://img.icons8.com/ios-filled/48/000000/phone.png" alt="support">
            <h3>24/7 Support</h3>
            <p>Customer support available around the clock.</p>
        </div>
    </section>

    <!-- About section -->
    <section id="about" style="max-width:1180px;margin:28px auto;padding:28px 6%;">
        <div style="background:#fff;padding:24px;border-radius:8px;box-shadow:0 6px 20px rgba(2,6,23,0.06)">
            <h2>About Us</h2>
            <p>We are a dedicated courier management team providing fast, reliable, and secure shipping solutions. Our mission is to connect people and businesses with dependable parcel delivery and real‑time tracking.</p>
            <p>Founded with the goal of simplifying logistics, we offer nationwide coverage, responsive support, and tools to manage shipments easily.</p>
        </div>
    </section>

    <!-- Branch section -->
    <section id="branch" style="max-width:1180px;margin:28px auto;padding:28px 6%;">
        <div style="background:#fff;padding:24px;border-radius:8px;box-shadow:0 6px 20px rgba(2,6,23,0.06)">
            <h2>Our Branches</h2>
            <p>We have branches nationwide. Contact us to find the nearest branch or request branch services.</p>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-top:12px">
                <?php if (!empty($branches)): ?>
                    <?php foreach ($branches as $b): ?>
                        <div style="padding:12px;border:1px solid #eef2ff;border-radius:6px">
                            <strong><?php echo htmlspecialchars($b['name'] ?: 'Branch'); ?></strong>
                            <?php if (!empty($b['city'])): ?>
                                <div style="color:#374151;margin-top:6px;font-size:13px"><?php echo htmlspecialchars($b['city']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($b['phone']) || !empty($b['email'])): ?>
                                <div style="margin-top:8px;font-size:13px;color:#6b7280">
                                    <?php if (!empty($b['phone'])): ?>Phone: <?php echo htmlspecialchars($b['phone']); ?><?php endif; ?>
                                    <?php if (!empty($b['email'])): ?><br>Email: <?php echo htmlspecialchars($b['email']); ?><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding:12px;border:1px solid #eef2ff;border-radius:6px">No branches found yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Contact section (show only main email and phone) -->
    <section id="contact" style="max-width:1180px;margin:28px auto;padding:28px 6%;">
        <div style="background:#fff;padding:24px;border-radius:8px;box-shadow:0 6px 20px rgba(2,6,23,0.06)">
            <h2>Contact Us</h2>
            <p style="margin-top:12px;color:#111827;font-weight:600">Email: <a href="mailto:support@example.com">support@example.com</a></p>
            <p style="margin-top:8px;color:#111827;font-weight:600">Phone: <a href="tel:+15551234567">+1 555 123 4567</a></p>
            <hr style="margin:18px 0">
            <?php
                // prefill name/email from session or users table
                $prefill_name = '';
                $prefill_email = '';
                if (isset($_SESSION['user_id'])) {
                    $prefill_name = $_SESSION['name'] ?? '';
                    if ($conn) {
                        $uid = (int)$_SESSION['user_id'];
                        $r = @mysqli_query($conn, "SELECT email FROM users WHERE id = " . $uid . " LIMIT 1");
                        if ($r && $row = mysqli_fetch_assoc($r)) {
                            $prefill_email = $row['email'];
                        }
                    }
                }
            ?>

            <h3 style="margin-top:12px">Send a Complaint</h3>
            <?php if (isset($_GET['complaint']) && $_GET['complaint'] === 'success'): ?>
                <div style="background:#d1fae5;color:#065f46;padding:12px;border-radius:8px;margin:12px 0">Thank you — your complaint has been submitted.</div>
            <?php elseif (isset($_GET['complaint']) && $_GET['complaint'] === 'error'): ?>
                <div style="background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px;margin:12px 0"><?php echo htmlspecialchars($_GET['msg'] ?? 'Failed to submit.'); ?></div>
            <?php endif; ?>

            <form action="submit_complaint.php" method="post" style="margin-top:12px;max-width:680px">
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                    <div style="flex:1;min-width:200px">
                        <label style="display:block;margin-bottom:6px;font-weight:600">Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($prefill_name); ?>" style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:6px" <?php echo $prefill_name ? 'readonly' : ''; ?> required>
                    </div>
                    <div style="flex:1;min-width:200px">
                        <label style="display:block;margin-bottom:6px;font-weight:600">Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($prefill_email); ?>" style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:6px" <?php echo $prefill_email ? 'readonly' : ''; ?> required>
                    </div>
                </div>
                <div style="margin-top:12px">
                    <label style="display:block;margin-bottom:6px;font-weight:600">Message</label>
                    <textarea name="message" rows="5" style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:6px" required></textarea>
                </div>
                <div style="margin-top:12px">
                    <button type="submit" style="background:var(--orange);color:#fff;padding:10px 16px;border-radius:6px;border:0;font-weight:700">Submit Complaint</button>
                </div>
            </form>
        </div>
    </section>

    <footer>
        <div style="max-width:1180px;margin:0 auto;display:flex;justify-content:space-between;align-items:center">
            <div>&copy; <?php echo date('Y'); ?> Courier MGMT SYSTEM</div>
            <div>Designed for quick parcel tracking</div>
        </div>
    </footer>

</body>
</html>