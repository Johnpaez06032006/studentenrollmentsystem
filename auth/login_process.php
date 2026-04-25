<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    $_SESSION['login_error'] = 'Please enter both username and password.';
    header('Location: ../index.php');
    exit;
}

$stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();
$stmt->close();

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    if ($user['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
    } else {
        // Get student ID
        $s = $conn->prepare("SELECT id FROM students WHERE user_id = ?");
        $s->bind_param('i', $user['id']);
        $s->execute();
        $sr = $s->get_result()->fetch_assoc();
        $s->close();
        if ($sr) $_SESSION['student_id'] = $sr['id'];
        header('Location: ../student/dashboard.php');
    }
    exit;
} else {
    $_SESSION['login_error'] = 'Invalid username or password.';
    header('Location: ../index.php');
    exit;
}