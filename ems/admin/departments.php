<?php
$page_title = 'Departments';
require_once 'header.php';
$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = sanitize($_POST['name']);
        $desc = sanitize($_POST['description']);
        $stmt = $conn->prepare("INSERT INTO departments (name, description) VALUES (?,?)");
        $stmt->bind_param('ss', $name, $desc);
        $stmt->execute() ? setFlash('success', "Department '$name' added.") : setFlash('error', 'Failed to add department.');
    }
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM departments WHERE id=$id");
        setFlash('success', 'Department deleted.');
    }
    redirect('admin/departments.php');
}

$departments = $conn->query("SELECT d.*, COUNT(e.id) as emp_count FROM departments d LEFT JOIN employees e ON d.id=e.department_id GROUP BY d.id ORDER BY d.name");
?>

<div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
  <button onclick="document.getElementById('dept-modal').style.display='flex'" class="btn btn-primary">
    <i class="fas fa-plus"></i> Add Department
  </button>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap:16px;">
  <?php while ($dept = $departments->fetch_assoc()): ?>
  <div class="card" style="margin-bottom:0; transition: transform 0.2s, border-color 0.2s;" onmouseover="this.style.transform='translateY(-3px)'; this.style.borderColor='var(--accent)'" onmouseout="this.style.transform=''; this.style.borderColor='var(--border)'">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px;">
      <div style="width:46px; height:46px; background:linear-gradient(135deg, var(--accent), var(--accent2)); border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px;">🏢</div>
      <form method="POST" onsubmit="return confirm('Delete this department?');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $dept['id'] ?>">
        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
      </form>
    </div>
    <h3 style="font-family:'Syne',sans-serif; font-size:16px; font-weight:700; margin-bottom:6px;"><?= htmlspecialchars($dept['name']) ?></h3>
    <p style="font-size:13px; color:var(--muted); margin-bottom:14px; line-height:1.5;"><?= htmlspecialchars($dept['description'] ?? 'No description') ?></p>
    <div style="display:flex; align-items:center; justify-content:space-between;">
      <span style="font-size:13px;"><strong><?= $dept['emp_count'] ?></strong> <span style="color:var(--muted);">employees</span></span>
      <span class="badge badge-<?= $dept['emp_count']>0?'success':'muted' ?>"><?= $dept['emp_count']>0?'Active':'Empty' ?></span>
    </div>
  </div>
  <?php endwhile; ?>
</div>

<!-- Add Department Modal -->
<div id="dept-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:28px; width:440px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
      <h3 style="font-family:'Syne',sans-serif; font-size:18px; font-weight:700;">New Department</h3>
      <button onclick="document.getElementById('dept-modal').style.display='none'" style="background:none; border:none; color:var(--muted); font-size:20px; cursor:pointer;">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label>Department Name *</label>
        <input type="text" name="name" class="form-control" required placeholder="e.g. Engineering">
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="3" placeholder="Brief description..."></textarea>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('dept-modal').style.display='none'" class="btn btn-outline">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add</button>
      </div>
    </form>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
