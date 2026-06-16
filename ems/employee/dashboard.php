<?php
$page_title = 'My Dashboard';
require_once 'header.php';
$conn = getDB();
$eid = (int)$_SESSION['employee_id'];

$today = date('Y-m-d');
$this_month = date('Y-m');

// Stats
$total_leaves = $conn->query("SELECT COUNT(*) as c FROM leaves WHERE employee_id=$eid")->fetch_assoc()['c'];
$approved_leaves = $conn->query("SELECT COUNT(*) as c FROM leaves WHERE employee_id=$eid AND status='approved'")->fetch_assoc()['c'];
$pending_leaves = $conn->query("SELECT COUNT(*) as c FROM leaves WHERE employee_id=$eid AND status='pending'")->fetch_assoc()['c'];
$today_att = $conn->query("SELECT * FROM attendance WHERE employee_id=$eid AND date='$today'")->fetch_assoc();
$month_present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE employee_id=$eid AND SUBSTRING(date,1,7)='$this_month' AND status IN('present','late')")->fetch_assoc()['c'];
$payslip = $conn->query("SELECT * FROM payroll WHERE employee_id=$eid ORDER BY month DESC LIMIT 1")->fetch_assoc();

// Leave history
$leaves = $conn->query("SELECT * FROM leaves WHERE employee_id=$eid ORDER BY applied_at DESC LIMIT 5");

// Notices
$notices = $conn->query("SELECT * FROM notices ORDER BY created_at DESC LIMIT 3");
?>

<!-- Welcome Banner -->
<div style="background: linear-gradient(135deg, rgba(67,233,123,0.1), rgba(56,249,215,0.05)); border: 1px solid rgba(67,233,123,0.2); border-radius: 14px; padding: 24px; margin-bottom: 24px; display:flex; justify-content:space-between; align-items:center;">
  <div>
    <h2 style="font-family:'Syne',sans-serif; font-size:22px; font-weight:700; margin-bottom:6px;">
      Good <?= date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening') ?>, <?= htmlspecialchars(explode(' ', $emp['name'])[0]) ?>! 👋
    </h2>
    <p style="color:var(--muted); font-size:14px;"><?= date('l, d F Y') ?> · <?= htmlspecialchars($emp['position'] ?? 'Employee') ?>, <?= htmlspecialchars($emp['dept_name'] ?? '—') ?></p>
  </div>
  <div style="text-align:right;">
    <div style="font-size:12px; color:var(--muted);">Today's Status</div>
    <span class="badge badge-<?= $today_att ? ($today_att['status']==='present'?'success':'warning') : 'muted' ?>" style="font-size:13px; padding:6px 14px; margin-top:6px; display:inline-block;">
      <?= $today_att ? ucfirst($today_att['status']) : 'Not Marked' ?>
    </span>
    <?php if ($today_att): ?>
    <div style="font-size:11px; color:var(--muted); margin-top:4px;">In: <?= $today_att['check_in'] ? date('h:i A', strtotime($today_att['check_in'])) : '—' ?></div>
    <?php endif; ?>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(67,233,123,0.15);">📅</div>
    <div class="stat-info"><h3><?= $month_present ?></h3><p>Days Present (<?= date('M') ?>)</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(247,183,49,0.15);">🏖️</div>
    <div class="stat-info"><h3><?= $approved_leaves ?></h3><p>Leaves Approved</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(252,92,125,0.15);">⏳</div>
    <div class="stat-info"><h3><?= $pending_leaves ?></h3><p>Pending Requests</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(69,183,209,0.15);">💰</div>
    <div class="stat-info">
      <h3><?= $payslip ? number_format($payslip['net_salary']/1000, 0).'K' : '—' ?></h3>
      <p>Last Salary (PKR)</p>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;">
  <!-- Recent Leaves -->
  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-calendar-minus"></i> My Leave Requests</h3>
      <a href="leaves.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <?php if ($leaves->num_rows === 0): ?>
    <p style="color:var(--muted); font-size:13px;">No leave requests yet.</p>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Type</th><th>From</th><th>To</th><th>Status</th></tr></thead>
        <tbody>
          <?php while ($l = $leaves->fetch_assoc()): ?>
          <tr>
            <td><span class="badge badge-info"><?= ucfirst($l['leave_type']) ?></span></td>
            <td style="font-size:13px;"><?= date('d M', strtotime($l['from_date'])) ?></td>
            <td style="font-size:13px;"><?= date('d M Y', strtotime($l['to_date'])) ?></td>
            <td><span class="badge badge-<?= $l['status']==='approved'?'success':($l['status']==='rejected'?'error':'warning') ?>"><?= ucfirst($l['status']) ?></span></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <div style="margin-top:14px;">
      <a href="leaves.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Apply Leave</a>
    </div>
  </div>

  <!-- Notices -->
  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-bullhorn"></i> Latest Notices</h3>
      <a href="notices.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <?php if ($notices->num_rows === 0): ?>
    <p style="color:var(--muted); font-size:13px;">No notices available.</p>
    <?php else: ?>
    <?php while ($n = $notices->fetch_assoc()): ?>
    <div style="padding:12px; background:var(--bg); border-radius:10px; margin-bottom:10px; border-left:3px solid var(--accent);">
      <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
        <strong style="font-size:14px;"><?= htmlspecialchars($n['title']) ?></strong>
        <span style="font-size:11px; color:var(--muted);"><?= date('d M', strtotime($n['created_at'])) ?></span>
      </div>
      <p style="font-size:12px; color:var(--muted); line-height:1.5;"><?= htmlspecialchars(substr($n['content'], 0, 100)) ?><?= strlen($n['content'])>100?'...':'' ?></p>
    </div>
    <?php endwhile; ?>
    <?php endif; ?>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
