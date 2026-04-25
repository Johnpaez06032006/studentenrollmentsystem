<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
// Walk up to find root
$depth = substr_count(str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname($_SERVER['SCRIPT_FILENAME'])), '/');
$root  = str_repeat('../', max(0, $depth - 1));
if (empty($root)) $root = './';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' | EduEnroll' : 'EduEnroll System' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=DM+Serif+Display&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $root ?>assets/css/style.css">
</head>
<body>
<div class="sidebar-overlay"></div>
<?php
// Determine role for navbar
$role = $_SESSION['role'] ?? '';
if ($role === 'admin') {
    include __DIR__ . '/navbar_admin.php';
} elseif ($role === 'student') {
    include __DIR__ . '/navbar_student.php';
}
?>
<div class="main-content">
  <div class="topbar">
    <div class="d-flex align-center gap-2">
      <button class="hamburger" aria-label="Menu">☰</button>
      <span class="topbar-title"><?= isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard' ?></span>
    </div>
    <div class="topbar-right">
      <span class="topbar-badge"><?= strtoupper($role) ?></span>
    </div>
  </div>
  <div class="page-body">

<?php if (isset($_SESSION['msg'])): ?>
<div class="alert alert-<?= htmlspecialchars($_SESSION['msg_type'] ?? 'info') ?>">
  <?= htmlspecialchars($_SESSION['msg']) ?>
</div>
<?php unset($_SESSION['msg'], $_SESSION['msg_type']); endif; ?>
