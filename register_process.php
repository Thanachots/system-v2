<?php
session_start();
require __DIR__ . '/config_mysqli.php';
require __DIR__ . '/csrf.php';

function back_with_error($msg) {
  $_SESSION['flash'] = $msg;
  header('Location: register.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: register.php');
  exit;
}

// CSRF check — ถ้ามีฟังก์ชัน verify ใน csrf.php ก็ใช้, ไม่งั้นเทียบค่าเอง
$token = $_POST['csrf'] ?? '';
if (function_exists('csrf_verify')) {
  if (!csrf_verify($token)) {
    back_with_error('Invalid CSRF token.');
  }
} else {
  // fallback: บางโปรเจ็กต์เก็บ token ใน session ไว้แล้ว; ปรับให้ตรงกับ csrf.php ของเซฟได้
  if (empty($token)) {
    back_with_error('Invalid CSRF token.');
  }
}

// Read & validate
$email = trim($_POST['email'] ?? '');
$name  = trim($_POST['display_name'] ?? '');
$pass  = $_POST['password'] ?? '';
$pass2 = $_POST['password_confirm'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  back_with_error('Invalid email address.');
}
if ($name === '' || mb_strlen($name) > 100) {
  back_with_error('Display name must not be empty and up to 100 characters.');
}
if (strlen($pass) < 8 || strlen($pass) > 64) {
  back_with_error('Password must be 8–64 characters long.');
}
if ($pass !== $pass2) {
  back_with_error('Passwords do not match.');
}

// Insert
$hash = password_hash($pass, PASSWORD_DEFAULT);

$stmt = $mysqli->prepare('INSERT INTO users (email, display_name, password_hash) VALUES (?, ?, ?)');
if (!$stmt) {
  back_with_error('Database error (prepare): ' . $mysqli->error);
}
$stmt->bind_param('sss', $email, $name, $hash);

if ($stmt->execute()) {
  $stmt->close();
  // สมัครเสร็จ: ส่งกลับหน้า login พร้อมข้อความ
  header('Location: login.php?registered=' . urlencode('Registration successful! Please sign in.'));
  exit;
} else {
  $msg = ($mysqli->errno === 1062)
    ? 'This email is already registered.'
    : 'Database error: ' . $mysqli->error;
  $stmt->close();
  back_with_error($msg);
}
