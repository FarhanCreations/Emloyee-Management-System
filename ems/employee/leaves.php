<?php
$page_title = 'Leave Requests';
require_once 'header.php';
$conn = getDB();
$eid = (int)$_SESSION['employee_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'apply') {
        $type = sanitize($_POST['leave_type']);
        $from = sanitize($_POST['from_date']);
        $to = sanitize($_POST['to_date']);
        $reason = sanitize($_POST['reason']);
        $stmt = $conn->prepare("INSERT INTO leaves (employee_id, leave_type, from_date, to_date, reason) VALUES (?,?,?,?,?)");
        $stmt->bind_param('issss', $eid, $type, $from, $to, $reason);
        $stmt->execute() ? setFlash('success', 'Leave request submitted.') : setFlash('error', 'Failed to submit.');
    }
    if ($action === 'cancel') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM leaves WHERE id=$id AND employee_id=$eid AND status='pending'");
        setFlash('success', 'Leave request cancelled.');
    }
    redirect('employee/leaves.php');
}

$leaves = $conn->query("SELECT * FROM leaves WHERE employee_id=$eid ORDER BY applied_at DESC");
?>

<div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
  <button onclick="document.getElementById('leave-modal').style.display='flex'" class="btn btn-primary">
    <i class="fas fa-plus"></i> Apply for Leave
  </button>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Leave Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Admin Note</th><th>Action</th></tr></thead>
      <tbody>
        <?php if ($leaves->num_rows === 0): ?>
        <tr><td colspan="8" style="text-align:center; padding:30px; color:var(--muted);">No leave requests found.</td></tr>
        <?php else: ?>
        <?php while ($l = $leaves->fetch_assoc()):
          $days = (strtotime($l['to_date']) - strtotime($l['from_date']))/86400 + 1;
        ?>
        <tr>
          <td><span class="badge badge-info"><?= ucfirst($l['leave_type']) ?></span></td>
          <td><?= date('d M Y', strtotime($l['from_date'])) ?></td>
          <td><?= date('d M Y', strtotime($l['to_date'])) ?></td>
          <td><?= $days ?> day<?= $days>1?'s':'' ?></td>
          <td style="max-width:150px; font-size:13px; color:var(--muted);"><?= htmlspecialchars(substr($l['reason'] ?? '—', 0, 60)) ?></td>
          <td><span class="badge badge-<?= $l['status']==='approved'?'success':($l['status']==='rejected'?'error':'warning') ?>"><?= ucfirst($l['status']) ?></span></td>
          <td style="font-size:12px; color:var(--muted);"><?= htmlspecialchars($l['admin_note'] ?? '—') ?></td>
          <td>
            <?php if ($l['status'] === 'pending'): ?>
            <form method="POST" onsubmit="return confirm('Cancel this request?');">
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="id" value="<?= $l['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-times"></i> Cancel</button>
            </form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Apply Leave Modal -->
<div id="leave-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:28px; width:480px; max-width:95vw;">
    <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
      <h3 style="font-family:'Syne',sans-serif; font-size:18px; font-weight:700;">Apply for Leave</h3>
      <button onclick="document.getElementById('leave-modal').style.display='none'" style="background:none; border:none; color:var(--muted); font-size:20px; cursor:pointer;">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="apply">
      <div class="form-group">
        <label>Leave Type</label>
        <select name="leave_type" class="form-control" required>
          <option value="casual">Casual Leave</option>
          <option value="sick">Sick Leave</option>
          <option value="annual">Annual Leave</option>
          <option value="unpaid">Unpaid Leave</option>
        </select>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>From Date</label>
          <input type="date" name="from_date" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label>To Date</label>
          <input type="date" name="to_date" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Reason</label>
        <textarea name="reason" class="form-control" rows="3" placeholder="Briefly explain your reason..."></textarea>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('leave-modal').style.display='none'" class="btn btn-outline">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit</button>
      </div>
    </form>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
