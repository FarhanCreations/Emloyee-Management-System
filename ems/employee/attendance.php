<?php
// attendance.php
$page_title = 'My Attendance';
require_once 'header.php';
$conn = getDB();
$eid = (int)$_SESSION['employee_id'];

$month = sanitize($_GET['month'] ?? date('Y-m'));
$records = $conn->query("SELECT * FROM attendance WHERE employee_id=$eid AND SUBSTRING(date,1,7)='$month' ORDER BY date DESC");
$present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE employee_id=$eid AND SUBSTRING(date,1,7)='$month' AND status='present'")->fetch_assoc()['c'];
$late = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE employee_id=$eid AND SUBSTRING(date,1,7)='$month' AND status='late'")->fetch_assoc()['c'];
$absent = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE employee_id=$eid AND SUBSTRING(date,1,7)='$month' AND status='absent'")->fetch_assoc()['c'];
?>

<form method="GET" style="display:flex; gap:10px; align-items:center; margin-bottom:24px;">
  <input type="month" name="month" class="form-control" style="width:190px;" value="<?= $month ?>">
  <button type="submit" class="btn btn-primary">View</button>
</form>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-icon" style="background:rgba(67,233,123,0.15);">✅</div><div class="stat-info"><h3><?= $present ?></h3><p>Present Days</p></div></div>
  <div class="stat-card"><div class="stat-icon" style="background:rgba(247,183,49,0.15);">⏰</div><div class="stat-info"><h3><?= $late ?></h3><p>Late Arrivals</p></div></div>
  <div class="stat-card"><div class="stat-icon" style="background:rgba(252,92,125,0.15);">❌</div><div class="stat-info"><h3><?= $absent ?></h3><p>Absent Days</p></div></div>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Date</th><th>Day</th><th>Check In</th><th>Check Out</th><th>Hours</th><th>Status</th><th>Notes</th></tr></thead>
      <tbody>
        <?php if ($records->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center; padding:30px; color:var(--muted);">No attendance records for <?= $month ?>.</td></tr>
        <?php else: ?>
        <?php while ($r = $records->fetch_assoc()):
          $hours = '';
          if ($r['check_in'] && $r['check_out']) {
            $diff = (strtotime($r['check_out']) - strtotime($r['check_in'])) / 3600;
            $hours = number_format($diff, 1) . 'h';
          }
        ?>
        <tr>
          <td><?= date('d M Y', strtotime($r['date'])) ?></td>
          <td style="color:var(--muted);"><?= date('D', strtotime($r['date'])) ?></td>
          <td><?= $r['check_in'] ? date('h:i A', strtotime($r['check_in'])) : '—' ?></td>
          <td><?= $r['check_out'] ? date('h:i A', strtotime($r['check_out'])) : '—' ?></td>
          <td><?= $hours ?: '—' ?></td>
          <td><span class="badge badge-<?= $r['status']==='present'?'success':($r['status']==='late'?'warning':($r['status']==='absent'?'error':'info')) ?>"><?= ucfirst(str_replace('_', ' ', $r['status'])) ?></span></td>
          <td style="font-size:12px; color:var(--muted);"><?= htmlspecialchars($r['notes'] ?? '—') ?></td>
        </tr>
        <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
