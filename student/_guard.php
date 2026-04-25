<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
$root = '../';

// Ensure student_id is in session
if (!isset($_SESSION['student_id'])) {
    $s = $conn->prepare("SELECT id FROM students WHERE user_id = ?");
    $s->bind_param('i', $_SESSION['user_id']);
    $s->execute();
    $sr = $s->get_result()->fetch_assoc();
    $s->close();
    if ($sr) $_SESSION['student_id'] = $sr['id'];
    else {
        session_destroy();
        header('Location: ../index.php');
        exit;
    }
}
