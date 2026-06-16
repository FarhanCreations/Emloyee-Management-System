<?php
// ─── ALL PHP logic FIRST — before any HTML output ────────────────────────
require_once 'includes/config.php';

$error   = '';
$success = '';
$flash   = getFlash();
if ($flash) {
    if ($flash['type'] === 'success') $success = $flash['message'];
    else $error = $flash['message'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role     = sanitize($_POST['role'] ?? 'admin');
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $conn = getDB();
        if ($role === 'admin') {
            $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id']    = $admin['id'];
                $_SESSION['admin_name']  = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                redirect('admin/dashboard.php');
            } else {
                $error = 'Invalid admin credentials.';
            }
        } else {
            $stmt = $conn->prepare("SELECT * FROM employees WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $emp = $stmt->get_result()->fetch_assoc();
            if ($emp && password_verify($password, $emp['password'])) {
                if ($emp['status'] === 'inactive') {
                    $error = 'Your account is deactivated. Contact admin.';
                } else {
                    $_SESSION['employee_id']     = $emp['id'];
                    $_SESSION['employee_name']   = $emp['name'];
                    $_SESSION['employee_email']  = $emp['email'];
                    $_SESSION['employee_emp_id'] = $emp['emp_id'];
                    redirect('employee/dashboard.php');
                }
            } else {
                $error = 'Invalid employee credentials.';
            }
        }
        $conn->close();
    }
}
$active_tab = $_POST['role'] ?? 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EMS Pro — Login</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root {
    --bg: #0a0a0f;
    --surface: #13131a;
    --border: #1e1e2e;
    --accent: #6c63ff;
    --accent2: #ff6584;
    --text: #e8e8f0;
    --muted: #6b6b8a;
    --success: #43e97b;
    --warning: #f7b731;
    --error: #fc5c7d;
  }
  * { margin:0; padding:0; box-sizing:border-box; }
  html, body { height: 100%; min-height: 100vh; }
  body {
    background: var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    display: flex;
    overflow-y: auto;
    overflow-x: hidden;
  }
  .left-panel {
    flex: 1;
    background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 60px;
    position: relative;
    overflow: hidden;
    min-height: 100vh;
  }
  .left-panel::before {
    content: '';
    position: absolute;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(108,99,255,0.3) 0%, transparent 70%);
    top: -100px; left: -100px;
    border-radius: 50%;
    animation: pulse 4s ease-in-out infinite;
  }
  .left-panel::after {
    content: '';
    position: absolute;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,101,132,0.2) 0%, transparent 70%);
    bottom: -80px; right: -80px;
    border-radius: 50%;
    animation: pulse 4s ease-in-out infinite 2s;
  }
  @keyframes pulse {
    0%,100% { transform: scale(1); opacity: 0.6; }
    50% { transform: scale(1.2); opacity: 1; }
  }
  .brand { position: relative; z-index: 2; text-align: center; }
  .brand-icon {
    width: 80px; height: 80px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 24px;
    display: flex; align-items: center; justify-content: center;
    font-size: 36px;
    margin: 0 auto 24px;
    box-shadow: 0 20px 60px rgba(108,99,255,0.4);
  }
  .brand h1 {
    font-family: 'Syne', sans-serif;
    font-size: 42px; font-weight: 800;
    background: linear-gradient(135deg, #fff, rgba(255,255,255,0.6));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 12px;
  }
  .brand p { color: rgba(255,255,255,0.5); font-size: 16px; line-height: 1.6; max-width: 320px; }
  .features { margin-top: 48px; display: flex; flex-direction: column; gap: 16px; width: 100%; max-width: 320px; }
  .feature-item {
    display: flex; align-items: center; gap: 14px;
    padding: 14px 18px;
    background: rgba(255,255,255,0.05);
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.08);
    backdrop-filter: blur(10px);
  }
  .feature-item i { color: var(--accent); font-size: 18px; width: 24px; text-align: center; }
  .feature-item span { color: rgba(255,255,255,0.7); font-size: 14px; }

  .right-panel {
    width: 480px;
    min-height: 100vh;
    background: var(--surface);
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 60px 50px;
    overflow-y: auto;
  }
  .login-header { margin-bottom: 36px; }
  .login-header h2 { font-family: 'Syne', sans-serif; font-size: 30px; font-weight: 700; margin-bottom: 8px; }
  .login-header p { color: var(--muted); font-size: 14px; }

  .tab-switcher {
    display: flex;
    background: var(--bg);
    border-radius: 12px;
    padding: 4px;
    margin-bottom: 32px;
    border: 1px solid var(--border);
  }
  .tab-btn {
    flex: 1; padding: 10px 16px;
    border: none; background: transparent;
    color: var(--muted);
    font-family: 'DM Sans', sans-serif;
    font-size: 14px; font-weight: 500;
    border-radius: 8px; cursor: pointer;
    transition: all 0.25s ease;
    display: flex; align-items: center; justify-content: center; gap: 8px;
  }
  .tab-btn.active { background: var(--accent); color: #fff; box-shadow: 0 4px 16px rgba(108,99,255,0.4); }
  .tab-btn:hover:not(.active) { background: rgba(108,99,255,0.15); color: var(--text); }

  .form-group { margin-bottom: 20px; }
  .form-group label {
    display: block; font-size: 13px; font-weight: 500;
    color: var(--muted); margin-bottom: 8px;
    text-transform: uppercase; letter-spacing: 0.5px;
  }
  .input-wrapper { position: relative; }
  .input-wrapper .field-icon {
    position: absolute; left: 16px; top: 50%;
    transform: translateY(-50%);
    color: var(--muted); font-size: 15px;
    pointer-events: none;
  }
  .input-wrapper input {
    width: 100%;
    padding: 14px 46px 14px 46px;
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 14px; outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  .input-wrapper input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(108,99,255,0.15); }
  .toggle-pass {
    position: absolute; right: 16px; top: 50%;
    transform: translateY(-50%);
    cursor: pointer; color: var(--muted); transition: color 0.2s;
  }
  .toggle-pass:hover { color: var(--accent); }

  .btn-login {
    width: 100%; padding: 15px;
    background: linear-gradient(135deg, var(--accent), #a855f7);
    border: none; border-radius: 10px;
    color: #fff; font-family: 'Syne', sans-serif;
    font-size: 16px; font-weight: 600;
    cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;
    margin-top: 8px;
  }
  .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(108,99,255,0.5); }
  .btn-login:active { transform: translateY(0); }

  .alert {
    padding: 12px 16px; border-radius: 10px;
    font-size: 13px; margin-bottom: 20px;
    display: flex; align-items: center; gap: 10px;
  }
  .alert-error   { background: rgba(252,92,125,0.1); border: 1px solid rgba(252,92,125,0.3); color: var(--error); }
  .alert-success { background: rgba(67,233,123,0.1);  border: 1px solid rgba(67,233,123,0.3);  color: var(--success); }

  .demo-creds {
    margin-top: 28px; padding: 16px;
    background: rgba(108,99,255,0.08);
    border: 1px solid rgba(108,99,255,0.2);
    border-radius: 10px;
  }
  .demo-creds p { font-size: 12px; color: var(--muted); margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
  .demo-row { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: var(--text); margin-bottom: 4px; }
  .demo-row:last-child { margin-bottom: 0; }
  .demo-row span:first-child { color: var(--muted); }
  .demo-row code { background: rgba(108,99,255,0.15); padding: 2px 8px; border-radius: 4px; font-family: monospace; color: var(--accent); font-size: 12px; }

  @media (max-width: 768px) {
    .left-panel { display: none; }
    .right-panel { width: 100%; padding: 40px 24px; }
  }
  .form-panel        { display: none !important; }
  .form-panel.active { display: block !important; }
</style>
</head>
<body>

<div class="left-panel">
  <div class="brand">
    <div class="brand-icon">🏢</div>
    <h1>EMS Pro</h1>
    <p>Complete Employee Management System — streamline HR, payroll, attendance &amp; more.</p>
    <div class="features">
      <div class="feature-item"><i class="fas fa-users"></i><span>Manage Employees &amp; Departments</span></div>
      <div class="feature-item"><i class="fas fa-clock"></i><span>Attendance Tracking</span></div>
      <div class="feature-item"><i class="fas fa-calendar-alt"></i><span>Leave Requests</span></div>
      <div class="feature-item"><i class="fas fa-money-bill-wave"></i><span>Payroll Management</span></div>
      <div class="feature-item"><i class="fas fa-bell"></i><span>Notices &amp; Announcements</span></div>
    </div>
  </div>
</div>

<div class="right-panel">
  <div class="login-header">
    <h2>Welcome Back 👋</h2>
    <p>Sign in to your account to continue</p>
  </div>

  <div class="tab-switcher">
    <button type="button" class="tab-btn" id="btn-admin" onclick="switchTab('admin')">
      <i class="fas fa-shield-alt"></i> Admin
    </button>
    <button type="button" class="tab-btn" id="btn-employee" onclick="switchTab('employee')">
      <i class="fas fa-user"></i> Employee
    </button>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
  <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <!-- Admin Form -->
  <div class="form-panel" id="admin-form">
    <form method="POST" action="">
      <input type="hidden" name="role" value="admin">
      <div class="form-group">
        <label>Admin Email</label>
        <div class="input-wrapper">
          <i class="fas fa-envelope field-icon"></i>
          <input type="email" name="email" placeholder="admin@ems.com" required>
        </div>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="input-wrapper">
          <i class="fas fa-lock field-icon"></i>
          <input type="password" name="password" id="admin-pass" placeholder="Enter password" required>
          <i class="fas fa-eye toggle-pass" onclick="togglePass('admin-pass', this)"></i>
        </div>
      </div>
      <button type="submit" class="btn-login">Sign In as Admin →</button>
    </form>
  </div>

  <!-- Employee Form -->
  <div class="form-panel" id="employee-form">
    <form method="POST" action="">
      <input type="hidden" name="role" value="employee">
      <div class="form-group">
        <label>Employee Email</label>
        <div class="input-wrapper">
          <i class="fas fa-envelope field-icon"></i>
          <input type="email" name="email" placeholder="employee@ems.com" required>
        </div>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="input-wrapper">
          <i class="fas fa-lock field-icon"></i>
          <input type="password" name="password" id="emp-pass" placeholder="Enter password" required>
          <i class="fas fa-eye toggle-pass" onclick="togglePass('emp-pass', this)"></i>
        </div>
      </div>
      <button type="submit" class="btn-login">Sign In as Employee →</button>
    </form>
  </div>

  <div class="demo-creds">
    <p>🔑 Demo Credentials</p>
    <div class="demo-row"><span>Admin Email</span><code>admin@ems.com</code></div>
    <div class="demo-row"><span>Employee Email</span><code>alice@ems.com</code></div>
    <div class="demo-row"><span>Password</span><code>password</code></div>
  </div>
</div>

<script>
  var initialTab = "<?= htmlspecialchars($active_tab) ?>";

  function switchTab(role) {
    document.getElementById('btn-admin').classList.toggle('active', role === 'admin');
    document.getElementById('btn-employee').classList.toggle('active', role === 'employee');
    document.getElementById('admin-form').classList.toggle('active', role === 'admin');
    document.getElementById('employee-form').classList.toggle('active', role === 'employee');
  }

  function togglePass(id, icon) {
    var inp = document.getElementById(id);
    inp.type = (inp.type === 'password') ? 'text' : 'password';
    icon.classList.toggle('fa-eye');
    icon.classList.toggle('fa-eye-slash');
  }

  document.addEventListener('DOMContentLoaded', function () {
    switchTab(initialTab);
  });
</script>
</body>
</html>
