<?php
$page_title = 'Payroll';
require_once 'header.php';
$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'generate') {
        $month = sanitize($_POST['month']);
        $emps = $conn->query("SELECT * FROM employees WHERE status='active'");
        $count = 0;
        while ($e = $emps->fetch_assoc()) {
            $net = $e['salary'];
            $stmt = $conn->prepare("INSERT IGNORE INTO payroll (employee_id, month, basic_salary, net_salary) VALUES (?,?,?,?)");
            $stmt->bind_param('isdd', $e['id'], $month, $e['salary'], $net);
            if ($stmt->execute() && $stmt->affected_rows > 0) $count++;
        }
        setFlash('success', "Payroll generated for $count employees for $month.");
        redirect('admin/payroll.php');
    }
    if ($action === 'mark_paid') {
        $id = (int)$_POST['id'];
        $conn->query("UPDATE payroll SET status='paid', payment_date=CURDATE() WHERE id=$id");
        setFlash('success', 'Payroll marked as paid.');
        redirect('admin/payroll.php');
    }
}

$month_filter = sanitize($_GET['month'] ?? date('Y-m'));
$payrolls = $conn->query("SELECT p.*, e.name, e.emp_id, e.position, d.name as dept FROM payroll p JOIN employees e ON p.employee_id=e.id LEFT JOIN departments d ON e.department_id=d.id WHERE p.month='$month_filter' ORDER BY e.name");

$total_paid = $conn->query("SELECT SUM(net_salary) as s FROM payroll WHERE month='$month_filter' AND status='paid'")->fetch_assoc()['s'] ?? 0;
$total_pending = $conn->query("SELECT SUM(net_salary) as s FROM payroll WHERE month='$month_filter' AND status='pending'")->fetch_assoc()['s'] ?? 0;
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
  <form method="GET" style="display:flex; gap:10px; align-items:center;">
    <label style="color:var(--muted); font-size:13px;">Month:</label>
    <input type="month" name="month" class="form-control" style="width:180px;" value="<?= $month_filter ?>">
    <button type="submit" class="btn btn-primary">Go</button>
  </form>
  <button onclick="document.getElementById('gen-modal').style.display='flex'" class="btn btn-primary">
    <i class="fas fa-cogs"></i> Generate Payroll
  </button>
</div>

<div class="stats-grid" style="margin-bottom:24px;">
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(67,233,123,0.15);">💰</div>
    <div class="stat-info"><h3><?= formatCurrency($total_paid) ?></h3><p>Total Paid</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:rgba(247,183,49,0.15);">⏳</div>
    <div class="stat-info"><h3><?= formatCurrency($total_pending) ?></h3><p>Pending</p></div>
  </div>
</div>

<div class="card">
  <?php if ($payrolls->num_rows === 0): ?>
  <p style="text-align:center; color:var(--muted); padding:30px;">No payroll generated for <?= $month_filter ?>. <a href="#" onclick="document.getElementById('gen-modal').style.display='flex'" style="color:var(--accent);">Generate now</a>.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Employee</th><th>Department</th><th>Basic</th><th>Bonus</th><th>Deduction</th><th>Net</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php while ($p = $payrolls->fetch_assoc()): ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="avatar"><?= strtoupper(substr($p['name'], 0, 2)) ?></div>
              <div class="emp-cell-info">
                <strong><?= htmlspecialchars($p['name']) ?></strong>
                <span><?= htmlspecialchars($p['emp_id']) ?></span>
              </div>
            </div>
          </td>
          <td><?= htmlspecialchars($p['dept'] ?? '—') ?></td>
          <td><?= formatCurrency($p['basic_salary']) ?></td>
          <td style="color:var(--success);">+<?= formatCurrency($p['bonus']) ?></td>
          <td style="color:var(--error);">-<?= formatCurrency($p['deduction']) ?></td>
          <td><strong><?= formatCurrency($p['net_salary']) ?></strong></td>
          <td>
            <span class="badge badge-<?= $p['status']==='paid'?'success':'warning' ?>"><?= ucfirst($p['status']) ?></span>
            <?php if ($p['payment_date']): ?><div style="font-size:11px; color:var(--muted);"><?= $p['payment_date'] ?></div><?php endif; ?>
          </td>
          <td>
            <?php if ($p['status'] === 'pending'): ?>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="mark_paid">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check"></i> Mark Paid</button>
            </form>
            <?php else: ?>
            <span style="color:var(--muted); font-size:12px;"><i class="fas fa-check"></i> Paid</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- Generate Modal -->
<div id="gen-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:28px; width:400px;">
    <h3 style="font-family:'Syne',sans-serif; margin-bottom:16px;">Generate Payroll</h3>
    <p style="color:var(--muted); font-size:13px; margin-bottom:20px;">This will create payroll records for all active employees based on their current salary.</p>
    <form method="POST">
      <input type="hidden" name="action" value="generate">
      <div class="form-group">
        <label>Select Month</label>
        <input type="month" name="month" class="form-control" value="<?= date('Y-m') ?>" required>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('gen-modal').style.display='none'" class="btn btn-outline">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-cogs"></i> Generate</button>
      </div>
    </form>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
