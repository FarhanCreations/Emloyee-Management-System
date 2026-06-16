<?php
$page_title = 'Dashboard';
require_once 'header.php';
$conn = getDB();

// Stats
$total_emp = $conn->query("SELECT COUNT(*) as c FROM employees")->fetch_assoc()['c'];
$active_emp = $conn->query("SELECT COUNT(*) as c FROM employees WHERE status='active'")->fetch_assoc()['c'];
$total_dept = $conn->query("SELECT COUNT(*) as c FROM departments")->fetch_assoc()['c'];
$pending_leaves = $conn->query("SELECT COUNT(*) as c FROM leaves WHERE status='pending'")->fetch_assoc()['c'];
$today = date('Y-m-d');
$today_present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date='$today' AND status='present'")->fetch_assoc()['c'];
$total_payroll = $conn->query("SELECT SUM(net_salary) as s FROM payroll WHERE status='paid'")->fetch_assoc()['s'] ?? 0;

// Recent Employees
$recent_emps = $conn->query("SELECT e.*, d.name as dept_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id ORDER BY e.created_at DESC LIMIT 5");

// Recent Leaves
$recent_leaves = $conn->query("SELECT l.*, e.name as emp_name, e.emp_id FROM leaves l JOIN employees e ON l.employee_id = e.id ORDER BY l.applied_at DESC LIMIT 5");

// Recent Notices
$notices = $conn->query("SELECT * FROM notices ORDER BY created_at DESC LIMIT 3");
?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(108,99,255,0.15);">👥</div>
    <div class="stat-info">
      <h3><?= $total_emp ?></h3>
      <p>Total Employees</p>
      <div class="stat-change up">↑ <?= $active_emp ?> active</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(69,183,209,0.15);">🏢</div>
    <div class="stat-info">
      <h3><?= $total_dept ?></h3>
      <p>Departments</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(247,183,49,0.15);">📅</div>
    <div class="stat-info">
      <h3><?= $pending_leaves ?></h3>
      <p>Pending Leaves</p>
      <?php if ($pending_leaves > 0): ?><div class="stat-change down">Needs review</div><?php endif; ?>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(67,233,123,0.15);">✅</div>
    <div class="stat-info">
      <h3><?= $today_present ?></h3>
      <p>Present Today</p>
      <div class="stat-change up">of <?= $active_emp ?> active</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(255,101,132,0.15);">💰</div>
    <div class="stat-info">
      <h3><?= number_format($total_payroll/1000, 0) ?>K</h3>
      <p>Paid Payroll (PKR)</p>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px;">

  <!-- Recent Employees -->
  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-users"></i> Recent Employees</h3>
      <a href="employees.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Employee</th><th>Department</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php while ($emp = $recent_emps->fetch_assoc()): ?>
          <tr>
            <td>
              <div class="emp-cell">
                <div class="avatar"><?= strtoupper(substr($emp['name'], 0, 2)) ?></div>
                <div class="emp-cell-info">
                  <strong><?= htmlspecialchars($emp['name']) ?></strong>
                  <span><?= htmlspecialchars($emp['emp_id']) ?></span>
                </div>
              </div>
            </td>
            <td><?= htmlspecialchars($emp['dept_name'] ?? '—') ?></td>
            <td>
              <span class="badge badge-<?= $emp['status']==='active'?'success':($emp['status']==='inactive'?'error':'warning') ?>">
                <?= ucfirst($emp['status']) ?>
              </span>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Leave Requests -->
  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-calendar-minus"></i> Leave Requests</h3>
      <a href="leaves.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Employee</th><th>Type</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php while ($leave = $recent_leaves->fetch_assoc()): ?>
          <tr>
            <td>
              <div class="emp-cell">
                <div class="avatar"><?= strtoupper(substr($leave['emp_name'], 0, 2)) ?></div>
                <div class="emp-cell-info">
                  <strong><?= htmlspecialchars($leave['emp_name']) ?></strong>
                  <span><?= $leave['from_date'] ?> → <?= $leave['to_date'] ?></span>
                </div>
              </div>
            </td>
            <td><?= ucfirst($leave['leave_type']) ?></td>
            <td>
              <span class="badge badge-<?= $leave['status']==='approved'?'success':($leave['status']==='rejected'?'error':'warning') ?>">
                <?= ucfirst($leave['status']) ?>
              </span>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Notices -->
<div class="card">
  <div class="card-header">
    <h3><i class="fas fa-bullhorn"></i> Latest Notices</h3>
    <a href="notices.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Notice</a>
  </div>
  <?php if ($notices->num_rows === 0): ?>
    <p style="color:var(--muted); text-align:center; padding: 20px 0;">No notices posted yet.</p>
  <?php else: ?>
  <?php while ($n = $notices->fetch_assoc()): ?>
  <div style="padding: 14px; background: var(--bg); border-radius: 10px; margin-bottom: 10px; border-left: 3px solid var(--accent);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 6px;">
      <strong style="font-size:14px;"><?= htmlspecialchars($n['title']) ?></strong>
      <span style="font-size:11px; color:var(--muted);"><?= date('d M Y', strtotime($n['created_at'])) ?></span>
    </div>
    <p style="font-size:13px; color:var(--muted); line-height:1.5;"><?= nl2br(htmlspecialchars(substr($n['content'], 0, 150))) ?><?= strlen($n['content']) > 150 ? '...' : '' ?></p>
  </div>
  <?php endwhile; ?>
  <?php endif; ?>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
