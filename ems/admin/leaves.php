<?php
$page_title = 'Leave Requests';
require_once 'header.php';
$conn = getDB();

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $action = sanitize($_POST['action']);
    $note = sanitize($_POST['admin_note'] ?? '');
    if (in_array($action, ['approved', 'rejected'])) {
        $stmt = $conn->prepare("UPDATE leaves SET status=?, admin_note=? WHERE id=?");
        $stmt->bind_param('ssi', $action, $note, $id);
        $stmt->execute();
        setFlash('success', "Leave request $action.");
    }
    redirect('admin/leaves.php');
}

$filter = sanitize($_GET['status'] ?? 'pending');
$where = $filter ? "WHERE l.status='$filter'" : "WHERE 1=1";
$leaves = $conn->query("SELECT l.*, e.name as emp_name, e.emp_id, e.position, d.name as dept_name FROM leaves l JOIN employees e ON l.employee_id=e.id LEFT JOIN departments d ON e.department_id=d.id $where ORDER BY l.applied_at DESC");

// Counts
$counts = [];
foreach (['pending','approved','rejected'] as $s) {
    $counts[$s] = $conn->query("SELECT COUNT(*) as c FROM leaves WHERE status='$s'")->fetch_assoc()['c'];
}
?>

<div style="display:flex; gap:12px; margin-bottom:24px;">
  <?php foreach (['all'=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k=>$v): ?>
  <a href="?status=<?= $k ?>" class="btn <?= $filter===$k?'btn-primary':'btn-outline' ?>">
    <?= $v ?> <?php if(isset($counts[$k])): ?><span style="background:rgba(255,255,255,0.15); padding:1px 7px; border-radius:20px; font-size:11px;"><?= $counts[$k] ?></span><?php endif; ?>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Employee</th><th>Leave Type</th><th>Duration</th><th>Reason</th><th>Applied</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($leaves->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center; padding:30px; color:var(--muted);">No <?= $filter ?> leave requests.</td></tr>
        <?php else: ?>
        <?php while ($l = $leaves->fetch_assoc()): ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="avatar"><?= strtoupper(substr($l['emp_name'], 0, 2)) ?></div>
              <div class="emp-cell-info">
                <strong><?= htmlspecialchars($l['emp_name']) ?></strong>
                <span><?= htmlspecialchars($l['emp_id']) ?> · <?= htmlspecialchars($l['dept_name'] ?? '—') ?></span>
              </div>
            </div>
          </td>
          <td><span class="badge badge-info"><?= ucfirst($l['leave_type']) ?></span></td>
          <td>
            <div style="font-size:13px;"><?= date('d M', strtotime($l['from_date'])) ?> – <?= date('d M Y', strtotime($l['to_date'])) ?></div>
            <?php
              $days = (strtotime($l['to_date']) - strtotime($l['from_date'])) / 86400 + 1;
            ?>
            <div style="font-size:11px; color:var(--muted);"><?= $days ?> day<?= $days>1?'s':'' ?></div>
          </td>
          <td style="max-width:200px; font-size:13px; color:var(--muted);"><?= htmlspecialchars(substr($l['reason'] ?? '—', 0, 80)) ?></td>
          <td style="font-size:12px; color:var(--muted);"><?= date('d M Y', strtotime($l['applied_at'])) ?></td>
          <td>
            <span class="badge badge-<?= $l['status']==='approved'?'success':($l['status']==='rejected'?'error':'warning') ?>">
              <?= ucfirst($l['status']) ?>
            </span>
            <?php if ($l['admin_note']): ?>
            <div style="font-size:11px; color:var(--muted); margin-top:3px;"><?= htmlspecialchars(substr($l['admin_note'], 0, 40)) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($l['status'] === 'pending'): ?>
            <div style="display:flex; gap:6px;">
              <form method="POST" style="display:inline;">
                <input type="hidden" name="id" value="<?= $l['id'] ?>">
                <input type="hidden" name="action" value="approved">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check"></i></button>
              </form>
              <button onclick="showRejectModal(<?= $l['id'] ?>)" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button>
            </div>
            <?php else: ?>
            <span style="color:var(--muted); font-size:12px;">Processed</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Reject Modal -->
<div id="reject-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:28px; width:440px;">
    <h3 style="font-family:'Syne',sans-serif; margin-bottom:16px;">Reject Leave Request</h3>
    <form method="POST">
      <input type="hidden" name="id" id="reject-id">
      <input type="hidden" name="action" value="rejected">
      <div class="form-group">
        <label>Reason for Rejection</label>
        <textarea name="admin_note" class="form-control" rows="3" placeholder="Provide reason..."></textarea>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('reject-modal').style.display='none'" class="btn btn-outline">Cancel</button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-times"></i> Reject</button>
      </div>
    </form>
  </div>
</div>

<script>
function showRejectModal(id) {
  document.getElementById('reject-id').value = id;
  document.getElementById('reject-modal').style.display = 'flex';
}
</script>
<?php $conn->close(); require_once 'footer.php'; ?>
