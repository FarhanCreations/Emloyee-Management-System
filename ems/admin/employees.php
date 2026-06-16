<?php
$page_title = 'Employees';
require_once 'header.php';
$conn = getDB();

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $emp_id = generateEmpId($conn);
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $dept = (int)$_POST['department_id'];
        $position = sanitize($_POST['position']);
        $salary = (float)$_POST['salary'];
        $join_date = sanitize($_POST['join_date']);
        $address = sanitize($_POST['address']);
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

        $stmt = $conn->prepare("INSERT INTO employees (emp_id, name, email, password, phone, department_id, position, salary, join_date, address) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssisdss', $emp_id, $name, $email, $password, $phone, $dept, $position, $salary, $join_date, $address);
        if ($stmt->execute()) {
            setFlash('success', "Employee $name added successfully with ID $emp_id.");
        } else {
            setFlash('error', 'Failed to add employee. Email may already exist.');
        }
        redirect('admin/employees.php');
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM employees WHERE id=$id");
        setFlash('success', 'Employee deleted.');
        redirect('admin/employees.php');
    }

    if ($action === 'toggle_status') {
        $id = (int)$_POST['id'];
        $current = sanitize($_POST['current_status']);
        $new = $current === 'active' ? 'inactive' : 'active';
        $conn->query("UPDATE employees SET status='$new' WHERE id=$id");
        setFlash('success', 'Employee status updated.');
        redirect('admin/employees.php');
    }
}

// Filters
$search = sanitize($_GET['search'] ?? '');
$dept_filter = (int)($_GET['dept'] ?? 0);
$status_filter = sanitize($_GET['status'] ?? '');

$where = "WHERE 1=1";
if ($search) $where .= " AND (e.name LIKE '%$search%' OR e.emp_id LIKE '%$search%' OR e.email LIKE '%$search%')";
if ($dept_filter) $where .= " AND e.department_id=$dept_filter";
if ($status_filter) $where .= " AND e.status='$status_filter'";

$employees = $conn->query("SELECT e.*, d.name as dept_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id $where ORDER BY e.id DESC");
$departments = $conn->query("SELECT * FROM departments ORDER BY name");
$dept_list = [];
while ($d = $departments->fetch_assoc()) $dept_list[] = $d;
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
  <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
    <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap;">
      <input type="text" name="search" class="form-control" style="width:220px;" placeholder="🔍 Search employees..." value="<?= htmlspecialchars($search) ?>">
      <select name="dept" class="form-control" style="width:160px;">
        <option value="">All Departments</option>
        <?php foreach ($dept_list as $d): ?>
        <option value="<?= $d['id'] ?>" <?= $dept_filter==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="form-control" style="width:140px;">
        <option value="">All Status</option>
        <option value="active" <?= $status_filter==='active'?'selected':'' ?>>Active</option>
        <option value="inactive" <?= $status_filter==='inactive'?'selected':'' ?>>Inactive</option>
        <option value="on_leave" <?= $status_filter==='on_leave'?'selected':'' ?>>On Leave</option>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="employees.php" class="btn btn-outline">Reset</a>
    </form>
  </div>
  <button onclick="document.getElementById('add-modal').style.display='flex'" class="btn btn-primary">
    <i class="fas fa-plus"></i> Add Employee
  </button>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Employee</th>
          <th>Contact</th>
          <th>Department</th>
          <th>Position</th>
          <th>Salary</th>
          <th>Join Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($employees->num_rows === 0): ?>
        <tr><td colspan="8" style="text-align:center; padding:30px; color:var(--muted);">No employees found.</td></tr>
        <?php else: ?>
        <?php while ($emp = $employees->fetch_assoc()): ?>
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
          <td>
            <div style="font-size:13px;"><?= htmlspecialchars($emp['email']) ?></div>
            <div style="font-size:12px; color:var(--muted);"><?= htmlspecialchars($emp['phone'] ?? '—') ?></div>
          </td>
          <td><?= htmlspecialchars($emp['dept_name'] ?? '—') ?></td>
          <td><?= htmlspecialchars($emp['position'] ?? '—') ?></td>
          <td><?= formatCurrency($emp['salary']) ?></td>
          <td><?= $emp['join_date'] ? date('d M Y', strtotime($emp['join_date'])) : '—' ?></td>
          <td>
            <span class="badge badge-<?= $emp['status']==='active'?'success':($emp['status']==='inactive'?'error':'warning') ?>">
              <?= ucfirst(str_replace('_', ' ', $emp['status'])) ?>
            </span>
          </td>
          <td>
            <div style="display:flex; gap:6px;">
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                <input type="hidden" name="current_status" value="<?= $emp['status'] ?>">
                <button type="submit" class="btn btn-sm btn-outline" title="Toggle Status">
                  <i class="fas fa-<?= $emp['status']==='active'?'pause':'play' ?>"></i>
                </button>
              </form>
              <form method="POST" onsubmit="return confirm('Delete this employee?');" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Employee Modal -->
<div id="add-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:32px; width:640px; max-width:95vw; max-height:90vh; overflow-y:auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
      <h3 style="font-family:'Syne',sans-serif; font-size:18px; font-weight:700;">Add New Employee</h3>
      <button onclick="document.getElementById('add-modal').style.display='none'" style="background:none; border:none; color:var(--muted); font-size:20px; cursor:pointer;">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="name" class="form-control" required placeholder="John Doe">
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" class="form-control" required placeholder="john@example.com">
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="text" name="phone" class="form-control" placeholder="03001234567">
        </div>
        <div class="form-group">
          <label>Department</label>
          <select name="department_id" class="form-control">
            <option value="">— Select —</option>
            <?php foreach ($dept_list as $d): ?>
            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Position / Designation</label>
          <input type="text" name="position" class="form-control" placeholder="Software Engineer">
        </div>
        <div class="form-group">
          <label>Salary (PKR)</label>
          <input type="number" name="salary" class="form-control" placeholder="60000">
        </div>
        <div class="form-group">
          <label>Joining Date</label>
          <input type="date" name="join_date" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label>Password *</label>
          <input type="password" name="password" class="form-control" required placeholder="Set password">
        </div>
      </div>
      <div class="form-group">
        <label>Address</label>
        <textarea name="address" class="form-control" rows="2" placeholder="Street, City"></textarea>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:16px;">
        <button type="button" onclick="document.getElementById('add-modal').style.display='none'" class="btn btn-outline">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Employee</button>
      </div>
    </form>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
