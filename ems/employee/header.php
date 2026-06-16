<?php
require_once '../includes/config.php';
if (!isEmployeeLoggedIn()) { redirect('index.php'); }
$flash = getFlash();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$conn = getDB();
$emp = $conn->query("SELECT e.*, d.name as dept_name FROM employees e LEFT JOIN departments d ON e.department_id=d.id WHERE e.id=".(int)$_SESSION['employee_id'])->fetch_assoc();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?? 'Dashboard' ?> — EMS Pro Employee</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root {
    --bg: #0a0f0a;
    --surface: #111811;
    --surface2: #182018;
    --border: #1e2a1e;
    --accent: #43e97b;
    --accent2: #38f9d7;
    --text: #e8f0e8;
    --muted: #6b8a6b;
    --success: #43e97b;
    --warning: #f7b731;
    --error: #fc5c7d;
    --info: #45b7d1;
    --sidebar-w: 256px;
  }
  * { margin:0; padding:0; box-sizing:border-box; }
  body { background: var(--bg); color: var(--text); font-family: 'DM Sans', sans-serif; display: flex; min-height: 100vh; }

  .sidebar {
    width: var(--sidebar-w);
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex; flex-direction: column;
    position: fixed; top: 0; left: 0; bottom: 0; z-index: 100;
  }
  .sidebar-brand {
    padding: 24px 20px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: 12px;
  }
  .sidebar-brand .logo {
    width: 40px; height: 40px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
  }
  .sidebar-brand h2 { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 800; }
  .sidebar-brand span { font-size: 11px; color: var(--accent); background: rgba(67,233,123,0.1); padding: 2px 8px; border-radius: 20px; font-weight: 600; }

  .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
  .nav-section { font-size: 10px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; padding: 16px 8px 8px; }
  .nav-item {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 12px; border-radius: 10px;
    color: var(--muted); text-decoration: none;
    font-size: 14px; font-weight: 500;
    transition: all 0.2s; margin-bottom: 2px; position: relative;
  }
  .nav-item i { width: 18px; text-align: center; font-size: 15px; }
  .nav-item:hover { background: rgba(67,233,123,0.07); color: var(--text); }
  .nav-item.active { background: rgba(67,233,123,0.12); color: var(--accent); }
  .nav-item.active::before { content: ''; position: absolute; left: 0; top: 20%; bottom: 20%; width: 3px; background: var(--accent); border-radius: 2px; }

  .sidebar-profile {
    padding: 16px 12px;
    border-top: 1px solid var(--border);
  }
  .profile-card {
    display: flex; align-items: center; gap: 10px;
    padding: 12px;
    background: var(--bg);
    border-radius: 10px;
    margin-bottom: 8px;
  }
  .profile-avatar {
    width: 38px; height: 38px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; font-weight: 700; color: #000; flex-shrink: 0;
  }
  .profile-text strong { font-size: 13px; display: block; }
  .profile-text span { font-size: 11px; color: var(--accent); }

  .main-content { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }
  .topbar {
    background: var(--surface); border-bottom: 1px solid var(--border);
    padding: 16px 28px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
  }
  .topbar h1 { font-family: 'Syne', sans-serif; font-size: 22px; font-weight: 700; }
  .topbar .breadcrumb { font-size: 12px; color: var(--muted); margin-top: 2px; }
  .topbar .breadcrumb a { color: var(--accent); text-decoration: none; }
  .btn-logout { padding: 8px 16px; background: rgba(252,92,125,0.1); border: 1px solid rgba(252,92,125,0.3); border-radius: 8px; color: var(--error); font-size: 13px; cursor: pointer; text-decoration: none; display: flex; align-items: center; gap: 6px; transition: all 0.2s; }
  .btn-logout:hover { background: rgba(252,92,125,0.2); }

  .content-area { padding: 28px; flex: 1; }

  .alert { padding: 14px 18px; border-radius: 10px; font-size: 14px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }
  .alert-success { background: rgba(67,233,123,0.1); border: 1px solid rgba(67,233,123,0.3); color: var(--success); }
  .alert-error { background: rgba(252,92,125,0.1); border: 1px solid rgba(252,92,125,0.3); color: var(--error); }

  .card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px; margin-bottom: 24px; }
  .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--border); }
  .card-header h3 { font-family: 'Syne', sans-serif; font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
  .card-header h3 i { color: var(--accent); }

  .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
  .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 22px; display: flex; align-items: center; gap: 18px; transition: transform 0.2s, border-color 0.2s; }
  .stat-card:hover { transform: translateY(-2px); border-color: var(--accent); }
  .stat-icon { width: 52px; height: 52px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
  .stat-info h3 { font-size: 26px; font-weight: 700; font-family: 'Syne', sans-serif; }
  .stat-info p { font-size: 13px; color: var(--muted); margin-top: 2px; }

  .table-wrap { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; font-size: 14px; }
  th { text-align: left; padding: 12px 16px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--muted); background: var(--bg); border-bottom: 1px solid var(--border); }
  td { padding: 14px 16px; border-bottom: 1px solid var(--border); vertical-align: middle; }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(67,233,123,0.02); }

  .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
  .badge-success { background: rgba(67,233,123,0.12); color: var(--success); }
  .badge-error { background: rgba(252,92,125,0.12); color: var(--error); }
  .badge-warning { background: rgba(247,183,49,0.12); color: var(--warning); }
  .badge-info { background: rgba(69,183,209,0.12); color: var(--info); }
  .badge-muted { background: rgba(107,107,138,0.15); color: var(--muted); }

  .btn { padding: 9px 18px; border-radius: 8px; font-size: 13px; font-weight: 500; cursor: pointer; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; font-family: 'DM Sans', sans-serif; }
  .btn-primary { background: var(--accent); color: #000; font-weight: 600; }
  .btn-primary:hover { box-shadow: 0 4px 16px rgba(67,233,123,0.3); }
  .btn-danger { background: rgba(252,92,125,0.15); color: var(--error); border: 1px solid rgba(252,92,125,0.2); }
  .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--muted); }
  .btn-outline:hover { border-color: var(--accent); color: var(--accent); }
  .btn-sm { padding: 6px 12px; font-size: 12px; }

  .form-group { margin-bottom: 18px; }
  .form-group label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
  .form-control { width: 100%; padding: 11px 14px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-family: 'DM Sans', sans-serif; font-size: 14px; outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
  .form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(67,233,123,0.1); }
  select.form-control option { background: var(--surface); }
  textarea.form-control { resize: vertical; }
  .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; }
</style>
</head>
<body>

<div class="sidebar">
  <div class="sidebar-brand">
    <div class="logo">👤</div>
    <div><h2>EMS Pro</h2><span>Employee</span></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">My Workspace</div>
    <a href="dashboard.php" class="nav-item <?= $current_page==='dashboard'?'active':'' ?>"><i class="fas fa-th-large"></i> Dashboard</a>
    <a href="profile.php" class="nav-item <?= $current_page==='profile'?'active':'' ?>"><i class="fas fa-user-circle"></i> My Profile</a>
    <a href="attendance.php" class="nav-item <?= $current_page==='attendance'?'active':'' ?>"><i class="fas fa-clock"></i> My Attendance</a>
    <div class="nav-section">Requests</div>
    <a href="leaves.php" class="nav-item <?= $current_page==='leaves'?'active':'' ?>"><i class="fas fa-calendar-minus"></i> Leave Requests</a>
    <div class="nav-section">Finance</div>
    <a href="payslips.php" class="nav-item <?= $current_page==='payslips'?'active':'' ?>"><i class="fas fa-file-invoice-dollar"></i> My Payslips</a>
    <div class="nav-section">Info</div>
    <a href="notices.php" class="nav-item <?= $current_page==='notices'?'active':'' ?>"><i class="fas fa-bullhorn"></i> Notices</a>
  </nav>
  <div class="sidebar-profile">
    <div class="profile-card">
      <div class="profile-avatar"><?= strtoupper(substr($emp['name'] ?? 'U', 0, 2)) ?></div>
      <div class="profile-text">
        <strong><?= htmlspecialchars($emp['name']) ?></strong>
        <span><?= htmlspecialchars($emp['emp_id']) ?></span>
      </div>
    </div>
    <a href="logout.php" class="btn-logout" style="width:100%; justify-content:center;"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
  </div>
</div>

<div class="main-content">
  <div class="topbar">
    <div>
      <h1><?= $page_title ?? 'Dashboard' ?></h1>
      <div class="breadcrumb"><a href="dashboard.php">Home</a> / <?= $page_title ?? 'Dashboard' ?></div>
    </div>
    <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
  <div class="content-area">
  <?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>">
    <i class="fas fa-<?= $flash['type']==='success'?'check-circle':'exclamation-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
  <?php endif; ?>
