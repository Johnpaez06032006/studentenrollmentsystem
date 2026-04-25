<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
    exit;
}
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Student Enrollment System</title>
  <link rel="stylesheet" href="assets/css/style.css">

  <style>
    body { display:block; margin:0; }
    .login-grid { display:grid; grid-template-columns:1fr 1fr; min-height:100vh; }
    .login-hero {
      background: linear-gradient(160deg, #0f1b2d 0%, #162236 60%, #0c2a4a 100%);
      display:flex; flex-direction:column; align-items:center; justify-content:center;
      padding:48px; color:#fff; position:relative; overflow:hidden;
    }
    .login-hero::before {
      content:''; position:absolute; top:-20%; left:-20%;
      width:140%; height:140%;
      background: radial-gradient(circle at 40% 60%, rgba(59,130,246,0.18) 0%, transparent 55%),
                  radial-gradient(circle at 80% 20%, rgba(6,182,212,0.12) 0%, transparent 45%);
    }
    .hero-content { position:relative; z-index:1; max-width:400px; text-align:center; }
    .hero-icon { font-size:72px; margin-bottom:24px; }
    .hero-content h1 { font-family:'DM Serif Display',serif; font-size:36px; margin-bottom:16px; }
    .hero-content p  { font-size:16px; color:rgba(255,255,255,0.65); line-height:1.7; }
    .hero-features { margin-top:36px; display:flex; flex-direction:column; gap:12px; text-align:left; }
    .hero-feature { display:flex; align-items:center; gap:12px; font-size:14px; color:rgba(255,255,255,0.75); }
    .hero-feature .dot { width:8px; height:8px; border-radius:50%; background:var(--accent); flex-shrink:0; }
    .login-panel {
      display:flex; align-items:center; justify-content:center;
      background:#f0f4f8; padding:48px 32px;
    }
    .login-card { background:#fff; border-radius:20px; padding:48px 44px; width:100%; max-width:420px; box-shadow:0 16px 60px rgba(0,0,0,0.1); }
    .login-card .brand { display:flex; align-items:center; gap:12px; margin-bottom:36px; }
    .brand-icon { width:44px; height:44px; border-radius:10px; background:linear-gradient(135deg,var(--accent),var(--accent-2)); display:flex;align-items:center;justify-content:center;font-size:20px; }
    .brand h2 { font-family:'DM Serif Display',serif; font-size:20px; color:#1e293b; }
    .login-card h3 { font-size:26px; font-weight:700; color:#0f172a; margin-bottom:6px; }
    .login-card .sub { font-size:14px; color:#64748b; margin-bottom:28px; }
    .demo-box { background:#f0f9ff; border:1px solid #bae6fd; border-radius:10px; padding:14px 16px; margin-top:20px; font-size:12px; color:#0369a1; }
    .demo-box strong { display:block; margin-bottom:6px; }
    .demo-creds { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:8px; }
    .demo-cred { background:#fff; border-radius:6px; padding:8px 10px; border:1px solid #e0f2fe; }
    .demo-cred b { display:block; color:#0f172a; margin-bottom:2px; }
    @media(max-width:768px){ .login-grid{grid-template-columns:1fr;} .login-hero{display:none;} }
  </style>

</head>
<body>

  <div class="login-grid">
    <div class="login-hero">
      <div class="hero-content">
        <h1>Student Enrollment System</h1>
      </div>
    </div>

    <div class="login-panel">
      <div class="login-card">
        <div class="brand">
          <h2>Login</h2>
        </div>
        <h3>Welcome back</h3>
        <p class="sub">Sign in to access your account</p>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="auth/login_process.php" data-validate>
          <div class="form-group">
            <label class="form-label" for="username">Username </label>
            <input type="text" id="username" name="username" class="form-control" placeholder="Enter username" required autocomplete="username">
          </div>
          <div class="form-group">
            <label class="form-label" for="password">Password </label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter password" required autocomplete="current-password">
          </div>
          <button type="submit" class="btn btn-primary w-100" style="justify-content:center; padding:12px;">Sign In →</button>
        </form>

      </div>
    </div>
  </div>
  <script src="assets/js/main.js"></script>
</body>
</html>
