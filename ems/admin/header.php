<?php
require_once '../includes/config.php';
if (!isAdminLoggedIn()) { redirect('index.php'); }
$flash = getFlash();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?? 'Dashboard' ?> — EMS Pro Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root {
    --bg: #0a0a0f;
    --surface: #13131a;
    --surface2: #1a1a24;
    --border: #1e1e2e;
    --accent: #6c63ff;
    --accent2: #ff6584;
    --accent3: #43e97b;
    --text: #e8e8f0;
    --muted: #6b6b8a;
    --success: #43e97b;
    --warning: #f7b731;
    --error: #fc5c7d;
    --info: #45b7d1;
    --sidebar-w: 260px;
  }
  * { margin:0; padding:0; box-sizing:border-box; }
  body { background: var(--bg); color: var(--text); font-family: 'DM Sans', sans-serif; display: flex; min-height: 100vh; }

  /* Sidebar */
  .sidebar {
    width: var(--sidebar-w);
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0; bottom: 0;
    z-index: 100;
    transition: transform 0.3s ease;
  }
  .sidebar-brand {
    padding: 24px 20px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .sidebar-brand .logo {
    width: 40px; height: 40px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
  }
  .sidebar-brand h2 {
    font-family: 'Syne', sans-serif;
    font-size: 18px;
    font-weight: 800;
    color: var(--text);
  }
  .sidebar-brand span {
    font-size: 11px;
    color: var(--accent);
    background: rgba(108,99,255,0.1);
    padding: 2px 8px;
    border-radius: 20px;
    font-weight: 600;
  }

  .sidebar-nav {
    flex: 1;
    padding: 16px 12px;
    overflow-y: auto;
  }
  .nav-section {
    font-size: 10px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    padding: 16px 8px 8px;
  }
  .nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 12px;
    border-radius: 10px;
    color: var(--muted);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
    margin-bottom: 2px;
    position: relative;
  }
  .nav-item i { width: 18px; text-align: center; font-size: 15px; }
  .nav-item:hover { background: rgba(108,99,255,0.08); color: var(--text); }
  .nav-item.active { background: rgba(108,99,255,0.15); color: var(--accent); }
  .nav-item.active::before {
    content: '';
    position: absolute;
    left: 0; top: 20%; bottom: 20%;
    width: 3px;
    background: var(--accent);
    border-radius: 2px;
  }
  .nav-badge {
    margin-left: auto;
    background: var(--error);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 20px;
    min-width: 20px;
    text-align: center;
  }

  .sidebar-footer {
    padding: 16px 12px;
    border-top: 1px solid var(--border);
  }
  .admin-info {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 10px;
    background: var(--bg);
    margin-bottom: 8px;
  }
  .admin-avatar {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; font-weight: 700;
    color: #fff;
    flex-shrink: 0;
  }
  .admin-info-text { overflow: hidden; }
  .admin-info-text strong { font-size: 13px; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .admin-info-text span { font-size: 11px; color: var(--accent); }

  /* Main Content */
  .main-content {
    margin-left: var(--sidebar-w);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
  }
  .topbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 16px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 50;
  }
  .topbar-left h1 {
    font-family: 'Syne', sans-serif;
    font-size: 22px;
    font-weight: 700;
  }
  .topbar-left .breadcrumb {
    font-size: 12px;
    color: var(--muted);
    margin-top: 2px;
  }
  .topbar-left .breadcrumb a { color: var(--accent); text-decoration: none; }
  .topbar-right { display: flex; align-items: center; gap: 12px; }
  .topbar-btn {
    width: 38px; height: 38px;
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    color: var(--muted);
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s;
    font-size: 14px;
  }
  .topbar-btn:hover { border-color: var(--accent); color: var(--accent); }
  .btn-logout {
    padding: 8px 16px;
    background: rgba(252,92,125,0.1);
    border: 1px solid rgba(252,92,125,0.3);
    border-radius: 8px;
    color: var(--error);
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    display: flex; align-items: center; gap: 6px;
    transition: all 0.2s;
  }
  .btn-logout:hover { background: rgba(252,92,125,0.2); }

  .content-area { padding: 28px; flex: 1; }

  /* Alert banners */
  .alert {
    padding: 14px 18px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .alert-success { background: rgba(67,233,123,0.1); border: 1px solid rgba(67,233,123,0.3); color: var(--success); }
  .alert-error { background: rgba(252,92,125,0.1); border: 1px solid rgba(252,92,125,0.3); color: var(--error); }
  .alert-info { background: rgba(69,183,209,0.1); border: 1px solid rgba(69,183,209,0.3); color: var(--info); }

  /* Cards */
  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 24px;
  }
  .card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border);
  }
  .card-header h3 {
    font-family: 'Syne', sans-serif;
    font-size: 16px;
    font-weight: 700;
    display: flex; align-items: center; gap: 10px;
  }
  .card-header h3 i { color: var(--accent); }

  /* Stat Cards */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
  }
  .stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 22px;
    display: flex;
    align-items: center;
    gap: 18px;
    transition: transform 0.2s, border-color 0.2s;
  }
  .stat-card:hover { transform: translateY(-2px); border-color: var(--accent); }
  .stat-icon {
    width: 52px; height: 52px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
  }
  .stat-info h3 { font-size: 26px; font-weight: 700; font-family: 'Syne', sans-serif; }
  .stat-info p { font-size: 13px; color: var(--muted); margin-top: 2px; }
  .stat-info .stat-change { font-size: 11px; margin-top: 4px; }
  .stat-change.up { color: var(--success); }
  .stat-change.down { color: var(--error); }

  /* Table */
  .table-wrap { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; font-size: 14px; }
  th {
    text-align: left;
    padding: 12px 16px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--muted);
    background: var(--bg);
    border-bottom: 1px solid var(--border);
  }
  td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
  }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(108,99,255,0.03); }

  /* Badge */
  .badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }
  .badge-success { background: rgba(67,233,123,0.12); color: var(--success); }
  .badge-error { background: rgba(252,92,125,0.12); color: var(--error); }
  .badge-warning { background: rgba(247,183,49,0.12); color: var(--warning); }
  .badge-info { background: rgba(69,183,209,0.12); color: var(--info); }
  .badge-muted { background: rgba(107,107,138,0.15); color: var(--muted); }

  /* Buttons */
  .btn {
    padding: 9px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    border: none;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
    font-family: 'DM Sans', sans-serif;
  }
  .btn-primary { background: var(--accent); color: #fff; }
  .btn-primary:hover { background: #5b52e0; box-shadow: 0 4px 16px rgba(108,99,255,0.3); }
  .btn-danger { background: rgba(252,92,125,0.15); color: var(--error); border: 1px solid rgba(252,92,125,0.2); }
  .btn-danger:hover { background: rgba(252,92,125,0.25); }
  .btn-success { background: rgba(67,233,123,0.15); color: var(--success); border: 1px solid rgba(67,233,123,0.2); }
  .btn-success:hover { background: rgba(67,233,123,0.25); }
  .btn-sm { padding: 6px 12px; font-size: 12px; }
  .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--muted); }
  .btn-outline:hover { border-color: var(--accent); color: var(--accent); }

  /* Forms */
  .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px; }
  .form-group { margin-bottom: 18px; }
  .form-group label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
  .form-control {
    width: 100%;
    padding: 11px 14px;
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  .form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(108,99,255,0.12); }
  select.form-control option { background: var(--surface); }
  textarea.form-control { resize: vertical; min-height: 100px; }

  /* Avatar */
  .avatar {
    width: 36px; height: 36px;
    border-radius: 8px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    display: flex; align-items: center; justify-content: center;
    font-weight: 700;
    font-size: 13px;
    color: #fff;
    flex-shrink: 0;
  }
  .emp-cell { display: flex; align-items: center; gap: 12px; }
  .emp-cell-info strong { font-size: 14px; display: block; }
  .emp-cell-info span { font-size: 12px; color: var(--muted); }

  @media (max-width: 768px) {
    .sidebar { transform: translateX(-100%); }
    .sidebar.open { transform: translateX(0); }
    .main-content { margin-left: 0; }
  }
</style>
</head>
<body>

<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="logo">🏢</div>
    <div>
      <h2>EMS Pro</h2>
      <span>Admin</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item <?= $current_page==='dashboard'?'active':'' ?>">
      <i class="fas fa-th-large"></i> Dashboard
    </a>

    <div class="nav-section">HR Management</div>
    <a href="employees.php" class="nav-item <?= $current_page==='employees'?'active':'' ?>">
      <i class="fas fa-users"></i> Employees
    </a>
    <a href="departments.php" class="nav-item <?= $current_page==='departments'?'active':'' ?>">
      <i class="fas fa-building"></i> Departments
    </a>
    <a href="leaves.php" class="nav-item <?= $current_page==='leaves'?'active':'' ?>">
      <i class="fas fa-calendar-minus"></i> Leave Requests
      <?php
        $conn = getDB();
        $r = $conn->query("SELECT COUNT(*) as c FROM leaves WHERE status='pending'");
        $pending = $r->fetch_assoc()['c'];
        $conn->close();
        if ($pending > 0) echo '<span class="nav-badge">'.$pending.'</span>';
      ?>
    </a>
    <a href="attendance.php" class="nav-item <?= $current_page==='attendance'?'active':'' ?>">
      <i class="fas fa-user-clock"></i> Attendance
    </a>

    <div class="nav-section">Finance</div>
    <a href="payroll.php" class="nav-item <?= $current_page==='payroll'?'active':'' ?>">
      <i class="fas fa-money-bill-wave"></i> Payroll
    </a>

    <div class="nav-section">Communication</div>
    <a href="notices.php" class="nav-item <?= $current_page==='notices'?'active':'' ?>">
      <i class="fas fa-bullhorn"></i> Notices
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="admin-info">
      <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_name'], 0, 2)) ?></div>
      <div class="admin-info-text">
        <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong>
        <span>Super Admin</span>
      </div>
    </div>
    <a href="logout.php" class="btn-logout" style="width:100%; justify-content:center;">
      <i class="fas fa-sign-out-alt"></i> Sign Out
    </a>
  </div>
</div>

<div class="main-content">
  <div class="topbar">
    <div class="topbar-left">
      <h1><?= $page_title ?? 'Dashboard' ?></h1>
      <div class="breadcrumb">
        <a href="dashboard.php">Home</a> / <?= $page_title ?? 'Dashboard' ?>
      </div>
    </div>
    <div class="topbar-right">
      <a href="notices.php" class="topbar-btn"><i class="fas fa-bell"></i></a>
      <a href="../index.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>
  <div class="content-area">
  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>">
      <i class="fas fa-<?= $flash['type']==='success'?'check-circle':'exclamation-circle' ?>"></i>
      <?= htmlspecialchars($flash['message']) ?>
    </div>
  <?php endif; ?>
