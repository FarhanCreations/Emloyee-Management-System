<?php
$page_title = 'My Payslips';
require_once 'header.php';
$conn = getDB();
$eid = (int)$_SESSION['employee_id'];

$payslips = $conn->query("SELECT * FROM payroll WHERE employee_id=$eid ORDER BY month DESC");
?>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Month</th><th>Basic Salary</th><th>Bonus</th><th>Deductions</th><th>Net Salary</th><th>Status</th><th>Payment Date</th></tr></thead>
      <tbody>
        <?php if ($payslips->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center; padding:30px; color:var(--muted);">No payroll records found.</td></tr>
        <?php else: ?>
        <?php while ($p = $payslips->fetch_assoc()): ?>
        <tr>
          <td><strong><?= date('F Y', strtotime($p['month'].'-01')) ?></strong></td>
          <td><?= formatCurrency($p['basic_salary']) ?></td>
          <td style="color:var(--success);">+<?= formatCurrency($p['bonus']) ?></td>
          <td style="color:var(--error);">-<?= formatCurrency($p['deduction']) ?></td>
          <td><strong style="font-size:15px;"><?= formatCurrency($p['net_salary']) ?></strong></td>
          <td><span class="badge badge-<?= $p['status']==='paid'?'success':'warning' ?>"><?= ucfirst($p['status']) ?></span></td>
          <td style="color:var(--muted); font-size:13px;"><?= $p['payment_date'] ? date('d M Y', strtotime($p['payment_date'])) : '—' ?></td>
        </tr>
        <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
