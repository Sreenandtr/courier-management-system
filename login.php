<?php
// Prevent any output before JSON
ob_start();

session_start();
include_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
             || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif (!$conn) {
        $error = 'Database connection unavailable. Please try again later.';
    } else {
        // Ensure users table exists
        if (function_exists('ensure_users_table')) {
            ensure_users_table($conn);
        }
        if (function_exists('ensure_employees_table')) {
            ensure_employees_table($conn);
        }
        
        $stmt = @mysqli_prepare($conn, "SELECT id, fullname, password, role FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            $error = 'Database error: ' . mysqli_error($conn);
            error_log('Login prepare error: ' . mysqli_error($conn));
        } else {
            mysqli_stmt_bind_param($stmt, 's', $email);
            if (!mysqli_stmt_execute($stmt)) {
                $error = 'Login query failed: ' . mysqli_stmt_error($stmt);
                error_log('Login exec error: ' . mysqli_stmt_error($stmt));
            } else {
                mysqli_stmt_bind_result($stmt, $id, $fullname, $hash, $role);

                if (mysqli_stmt_fetch($stmt)) {
                    $valid = password_verify($password, $hash) || ($password === $hash);
                    mysqli_stmt_close($stmt); // Close statement BEFORE running another query!
                    
                    if ($valid) {
                        // If employee, ensure active flag is set in employees table
                        if ($role === 'employee') {
                            $r = @mysqli_query($conn, "SELECT active FROM employees WHERE user_id = " . (int)$id . " LIMIT 1");
                            $active = 1; // default
                            if ($r && $row = mysqli_fetch_assoc($r)) {
                                $active = isset($row['active']) ? (int)$row['active'] : 1;
                                mysqli_free_result($r);
                            }
                            if (!$active) {
                                $error = 'Your account is inactive. Contact administrator.';
                                if ($isAjax) {
                                    ob_end_clean();
                                    header('Content-Type: application/json; charset=utf-8');
                                    echo json_encode(['success' => false, 'error' => $error]);
                                    exit;
                                }
                            }
                        }

                        // Only create session and redirect if no error (e.g., inactive employee didn't set error)
                        if (empty($error)) {
                            $_SESSION['user_id'] = $id;
                            $_SESSION['role'] = $role;
                            $_SESSION['name'] = $fullname;

                            // Determine redirect based on role
                            if ($role == 'admin') {
                                $redirect = 'admin/dashboard.php';
                            } elseif ($role == 'employee') {
                                $redirect = 'employee/dashboard.php';
                            } else {
                                $redirect = 'user/dashboard.php';
                            }

                            if ($isAjax) {
                                ob_end_clean();
                                header('Content-Type: application/json; charset=utf-8');
                                echo json_encode(['success' => true, 'redirect' => $redirect]);
                                exit;
                            } else {
                                ob_end_clean();
                                header('Location: ' . $redirect);
                                exit;
                            }
                        }
                    } else {
                        $error = 'Invalid email or password.';
                    }
                } else {
                    mysqli_stmt_close($stmt); // Close statement even if fetch fails
                    $error = 'Invalid email or password.';
                }
            }
        }
    }

    if ($isAjax) {
        ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }
    
    ob_end_clean();
}
ob_end_clean();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Courier Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 450px;
        }
        
        .login-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            padding: 40px;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        .logo-section h1 {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
        }
        
        .logo-section p {
            color: #6b7280;
            font-size: 14px;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #111827;
            font-weight: 600;
            font-size: 14px;
        }
        
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .alert {
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 16px 0;
            font-size: 13px;
        }
        
        .remember-forgot a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }
        
        .remember-forgot a:hover {
            color: #764ba2;
        }
        
        button {
            width: 100%;
            padding: 12px 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(102, 126, 234, 0.3);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .divider {
            text-align: center;
            margin: 24px 0;
            color: #d1d5db;
            font-size: 13px;
        }
        
        .signup-section {
            background: #f9fafb;
            padding: 16px;
            border-radius: 8px;
            text-align: center;
            font-size: 14px;
            color: #6b7280;
        }
        
        .signup-section a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }
        
        .signup-section a:hover {
            color: #764ba2;
        }
        
        .footer-link {
            text-align: center;
            margin-top: 16px;
            font-size: 13px;
        }
        
        .footer-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }
        
        .footer-link a:hover {
            color: #764ba2;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-card">
            <div class="logo-section">
                <div class="logo-icon">📦</div>
                <h1>Welcome Back</h1>
                <p>Courier Management System</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
                
                <div class="remember-forgot">
                    <label style="margin: 0; font-weight: 500;">
                        <input type="checkbox" name="remember" style="margin-right: 6px;">
                        Remember me
                    </label>
                    <a href="#forgot">Forgot password?</a>
                </div>
                
                <button type="submit">Sign In</button>
            </form>
            
            <div class="divider">Don't have an account?</div>
            
            <div class="signup-section">
                <p style="margin: 0;">Create a new account to get started</p>
                <a href="register.php" style="display: inline-block; margin-top: 8px;">Create Account →</a>
            </div>
            
            <div class="footer-link">
                <a href="index.php">← Back to Home</a> • <a href="track.php">Track Parcel</a>
            </div>
        </div>
    </div>
    
    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            var formData = new FormData(this);
            var email = document.getElementById('email').value;
            var password = document.getElementById('password').value;
            
            if (!email || !password) {
                alert('Please fill in all fields');
                return;
            }
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                // Check if content-type is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned non-JSON response');
                }
                return response.json();
            })
            .then(json => {
                if (json.success) {
                    window.location.href = json.redirect;
                } else {
                    alert(json.error || 'Login failed. Please try again.');
                }
            })
            .catch(err => {
                console.error('Login error:', err);
                alert('Login request failed. Please check your email and password.');
            });
        });
    </script>
</body>
</html>
