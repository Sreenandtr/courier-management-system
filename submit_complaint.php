<?php
session_start();
include_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Ensure complaints table exists
if ($conn) ensure_complaints_table($conn);

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');
$subject = trim($_POST['subject'] ?? 'General Complaint');

// If user is logged in, prefer session name/email when available
if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    if (empty($name) && !empty($_SESSION['name'])) $name = $_SESSION['name'];
    // try fetch email from users table if not present
    if (empty($email) && $conn) {
        $uid = (int)$_SESSION['user_id'];
        $res = @mysqli_query($conn, "SELECT email FROM users WHERE id = " . $uid . " LIMIT 1");
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $email = $row['email'];
        }
    }
} else {
    $user_id = null;
}

// Basic validation
if (empty($name) || empty($email) || empty($message)) {
    $err = 'Please provide your name, email and a message.';
    header('Location: index.php?complaint=error&msg=' . urlencode($err));
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = 'Please enter a valid email address.';
    header('Location: index.php?complaint=error&msg=' . urlencode($err));
    exit;
}

if (!$conn) {
    $err = 'Database unavailable. Please try again later.';
    header('Location: index.php?complaint=error&msg=' . urlencode($err));
    exit;
}

// Insert complaint
$stmt = mysqli_prepare($conn, "INSERT INTO complaints (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'issss', $user_id, $name, $email, $subject, $message);
    if (mysqli_stmt_execute($stmt)) {
        header('Location: index.php?complaint=success');
        exit;
    } else {
        error_log('Complaint insert failed: ' . mysqli_error($conn));
        header('Location: index.php?complaint=error&msg=' . urlencode('Failed to submit complaint'));
        exit;
    }
    mysqli_stmt_close($stmt);
} else {
    error_log('Complaint prepare failed: ' . mysqli_error($conn));
    header('Location: index.php?complaint=error&msg=' . urlencode('Database error'));
    exit;
}
