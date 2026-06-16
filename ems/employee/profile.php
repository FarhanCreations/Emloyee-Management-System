<?php
$page_title = 'My Profile';
require_once 'header.php';
$conn = getDB();
$eid = (int)$_SESSION['employee_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $phone   = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $stmt = $conn->prepare("UPDATE employees SET phone=?, address=? WHERE id=?");
        $stmt->bind_param('ssi', $phone, $address, $eid);
        $stmt->execute() ? setFlash('success', 'Profile updated.') : setFlash('error', 'Update failed.');
        redirect('employee/profile.php');
    }

    if ($action === 'change_password') {
        $current  = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $confirm  = $_POST['confirm_password'];

        $row = $conn->query("SELECT password FROM employees WHERE id=$eid")->fetch_assoc();
        if (!password_verify($current, $row['password'])) {
            setFlash('error', 'Current password is incorrect.');
        } elseif ($new_pass !== $confirm) {
            setFlash('error', 'New passwords do not match.');
        } elseif (strlen($new_pass) < 6) {
            setFlash('error', 'Password must be at least 6 characters.');
        } else {
            $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
            $conn->query("UPDATE employees SET password='$hashed' WHERE id=$eid");
            setFlash('success', 'Password changed successfully.');
        }
        redirect('employee/profile.php');
    }
}

// Re-fetch fresh employee data
$emp = $conn->query("SELECT e.*, d.name as dept_name FROM employees e LEFT JOIN departments d ON e.department_id=d.id WHERE e.id=$eid")->fetch_assoc();
?>

<div style="display:grid; grid-template-columns: 300px 1fr; gap:24px; align-items:start;">

  <!-- Profile Card -->
  <div class="card" style="text-align:center;">
    <div style="width:80px; height:80px; background:linear-gradient(135deg, var(--accent), var(--accent2)); border-radius:20px; display:flex; align-items:center; justify-content:center; font-family:'Syne',sans-serif; font-size:28px; font-weight:800; color:#000; margin:0 auto 16px;">
      <?= strtoupper(substr($emp['name'], 0, 2)) ?>
    </div>
    <h3 style="font-family:'Syne',sans-serif; font-size:18px; font-weight:700; margin-bottom:4px;"><?= htmlspecialchars($emp['name']) ?></h3>
    <p style="color:var(--accent); font-size:13px; margin-bottom:4px;"><?= htmlspecialchars($emp['position'] ?? '—') ?></p>
    <p style="color:var(--muted); font-size:12px; margin-bottom:20px;"><?= htmlspecialchars($emp['dept_name'] ?? '—') ?></p>

    <div style="text-align:left; border-top:1px solid var(--border); padding-top:18px;">
      <?php $details = [
        ['fas fa-id-badge',     'Employee ID',   $emp['emp_id']],
        ['fas fa-envelope',     'Email',         $emp['email']],
        ['fas fa-phone',        'Phone',         $emp['phone'] ?? '—'],
        ['fas fa-calendar',     'Joined',        $emp['join_date'] ? date('d M Y', strtotime($emp['join_date'])) : '—'],
        ['fas fa-circle',       'Status',        ucfirst($emp['status'])],
      ]; foreach ($details as $d): ?>
      <div style="display:flex; align-items:center; gap:10px; padding:8px 0; border-bottom:1px solid var(--border);">
        <i class="<?= $d[0] ?>" style="color:var(--accent); width:16px; text-align:center; font-size:13px; flex-shrink:0;"></i>
        <div>
          <div style="font-size:10px; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;"><?= $d[1] ?></div>
          <div style="font-size:13px;"><?= htmlspecialchars($d[2]) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div>
    <!-- Edit Profile -->
    <div class="card">
      <div class="card-header">
        <h3><i class="fas fa-user-edit"></i> Edit Profile</h3>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="update_profile">
        <div class="form-grid">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($emp['name']) ?>" disabled style="opacity:0.5; cursor:not-allowed;">
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" class="form-control" value="<?= htmlspecialchars($emp['email']) ?>" disabled style="opacity:0.5; cursor:not-allowed;">
          </div>
          <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($emp['phone'] ?? '') ?>" placeholder="03001234567">
          </div>
          <div class="form-group">
            <label>Department</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($emp['dept_name'] ?? '—') ?>" disabled style="opacity:0.5; cursor:not-allowed;">
          </div>
        </div>
        <div class="form-group">
          <label>Address</label>
          <textarea name="address" class="form-control" rows="3" placeholder="Your address..."><?= htmlspecialchars($emp['address'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
      </form>
    </div>

    <!-- Change Password -->
    <div class="card">
      <div class="card-header">
        <h3><i class="fas fa-lock"></i> Change Password</h3>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
          <label>Current Password</label>
          <input type="password" name="current_password" class="form-control" required placeholder="Enter current password">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" class="form-control" required placeholder="Min. 6 characters">
          </div>
          <div class="form-group">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password">
          </div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Update Password</button>
      </form>
    </div>
  </div>

</div>

<?php $conn->close(); require_once 'footer.php'; ?>
