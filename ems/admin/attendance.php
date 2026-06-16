<?php
$page_title = 'Attendance';
require_once 'header.php';
$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_id = (int)$_POST['employee_id'];
    $date = sanitize($_POST['date']);
    $status = sanitize($_POST['status']);
    $check_in = sanitize($_POST['check_in'] ?? '');
    $check_out = sanitize($_POST['check_out'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');

    $stmt = $conn->prepare("INSERT INTO attendance (employee_id, date, check_in, check_out, status, notes) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE check_in=VALUES(check_in), check_out=VALUES(check_out), status=VALUES(status), notes=VALUES(notes)");
    $ci = $check_in ?: null; $co = $check_out ?: null;
    $stmt->bind_param('isssss', $emp_id, $date, $ci, $co, $status, $notes);
    $stmt->execute() ? setFlash('success', 'Attendance saved.') : setFlash('error', 'Failed to save.');
    redirect('admin/attendance.php');
}

$date_filter = sanitize($_GET['date'] ?? date('Y-m-d'));
$employees = $conn->query("SELECT e.*, d.name as dept_name, a.status as att_status, a.check_in, a.check_out FROM employees e LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN attendance a ON e.id=a.employee_id AND a.date='$date_filter' WHERE e.status='active' ORDER BY e.name");
$emp_list = [];
while ($e = $employees->fetch_assoc()) $emp_list[] = $e;

$all_emps = $conn->query("SELECT id, name, emp_id FROM employees WHERE status='active' ORDER BY name");
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
  <form method="GET" style="display:flex; gap:10px; align-items:center;">
    <input type="date" name="date" class="form-control" style="width:190px;" value="<?= $date_filter ?>">
    <button type="submit" class="btn btn-primary">View</button>
  </form>
  <button onclick="document.getElementById('att-modal').style.display='flex'" class="btn btn-primary">
    <i class="fas fa-plus"></i> Mark Attendance
  </button>
</div>

<!-- Summary -->
<?php
$present = count(array_filter($emp_list, fn($e) => $e['att_status'] === 'present'));
$absent = count(array_filter($emp_list, fn($e) => $e['att_status'] === null));
$late = count(array_filter($emp_list, fn($e) => $e['att_status'] === 'late'));
?>
<div class="stats-grid" style="margin-bottom:24px;">
  <div class="stat-card"><div class="stat-icon" style="background:rgba(67,233,123,0.15);">✅</div><div class="stat-info"><h3><?= $present ?></h3><p>Present</p></div></div>
  <div class="stat-card"><div class="stat-icon" style="background:rgba(252,92,125,0.15);">❌</div><div class="stat-info"><h3><?= $absent ?></h3><p>Not Marked</p></div></div>
  <div class="stat-card"><div class="stat-icon" style="background:rgba(247,183,49,0.15);">⏰</div><div class="stat-info"><h3><?= $late ?></h3><p>Late</p></div></div>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Employee</th><th>Department</th><th>Check In</th><th>Check Out</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($emp_list as $emp): ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="avatar"><?= strtoupper(substr($emp['name'], 0, 2)) ?></div>
              <div class="emp-cell-info">
                <strong><?= htmlspecialchars($emp['name']) ?></strong>
                <span><?= $emp['emp_id'] ?></span>
              </div>
            </div>
          </td>
          <td><?= htmlspecialchars($emp['dept_name'] ?? '—') ?></td>
          <td><?= $emp['check_in'] ? date('h:i A', strtotime($emp['check_in'])) : '—' ?></td>
          <td><?= $emp['check_out'] ? date('h:i A', strtotime($emp['check_out'])) : '—' ?></td>
          <td>
            <?php if ($emp['att_status']): ?>
            <span class="badge badge-<?= $emp['att_status']==='present'?'success':($emp['att_status']==='late'?'warning':'error') ?>">
              <?= ucfirst($emp['att_status']) ?>
            </span>
            <?php else: ?>
            <span class="badge badge-muted">Not Marked</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Mark Attendance Modal -->
<div id="att-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:28px; width:480px; max-width:95vw;">
    <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
      <h3 style="font-family:'Syne',sans-serif; font-size:18px;">Mark Attendance</h3>
      <button onclick="document.getElementById('att-modal').style.display='none'" style="background:none; border:none; color:var(--muted); font-size:20px; cursor:pointer;">✕</button>
    </div>
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label>Employee *</label>
          <select name="employee_id" class="form-control" required>
            <option value="">— Select —</option>
            <?php while ($e = $all_emps->fetch_assoc()): ?>
            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?> (<?= $e['emp_id'] ?>)</option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Date *</label>
          <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label>Check In</label>
          <input type="time" name="check_in" class="form-control" value="09:00">
        </div>
        <div class="form-group">
          <label>Check Out</label>
          <input type="time" name="check_out" class="form-control" value="17:00">
        </div>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
          <option value="present">Present</option>
          <option value="absent">Absent</option>
          <option value="late">Late</option>
          <option value="half_day">Half Day</option>
        </select>
      </div>
      <div class="form-group">
        <label>Notes</label>
        <input type="text" name="notes" class="form-control" placeholder="Optional notes...">
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('att-modal').style.display='none'" class="btn btn-outline">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
