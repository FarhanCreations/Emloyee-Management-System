<?php
$page_title = 'Notices';
require_once 'header.php';
$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = sanitize($_POST['title']);
        $content = sanitize($_POST['content']);
        $admin_id = $_SESSION['admin_id'];
        $stmt = $conn->prepare("INSERT INTO notices (title, content, posted_by) VALUES (?,?,?)");
        $stmt->bind_param('ssi', $title, $content, $admin_id);
        $stmt->execute() ? setFlash('success', 'Notice posted successfully.') : setFlash('error', 'Failed to post notice.');
    }
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM notices WHERE id=$id");
        setFlash('success', 'Notice deleted.');
    }
    redirect('admin/notices.php');
}

$notices = $conn->query("SELECT n.*, a.name as admin_name FROM notices n LEFT JOIN admins a ON n.posted_by=a.id ORDER BY n.created_at DESC");
?>

<div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
  <button onclick="document.getElementById('notice-modal').style.display='flex'" class="btn btn-primary">
    <i class="fas fa-plus"></i> New Notice
  </button>
</div>

<div style="display:flex; flex-direction:column; gap:14px;">
<?php if ($notices->num_rows === 0): ?>
<div class="card" style="text-align:center; padding:40px; color:var(--muted);">No notices posted yet.</div>
<?php else: ?>
<?php while ($n = $notices->fetch_assoc()): ?>
<div class="card" style="margin-bottom:0;">
  <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px;">
    <div style="flex:1;">
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
        <div style="width:8px; height:8px; border-radius:50%; background:var(--accent); flex-shrink:0;"></div>
        <h3 style="font-family:'Syne',sans-serif; font-size:16px; font-weight:700;"><?= htmlspecialchars($n['title']) ?></h3>
      </div>
      <p style="font-size:14px; color:var(--muted); line-height:1.6; margin-bottom:12px;"><?= nl2br(htmlspecialchars($n['content'])) ?></p>
      <div style="font-size:12px; color:var(--muted);">
        Posted by <strong style="color:var(--text);"><?= htmlspecialchars($n['admin_name'] ?? 'Admin') ?></strong>
        on <?= date('d M Y, h:i A', strtotime($n['created_at'])) ?>
      </div>
    </div>
    <form method="POST" onsubmit="return confirm('Delete this notice?');">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= $n['id'] ?>">
      <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
    </form>
  </div>
</div>
<?php endwhile; ?>
<?php endif; ?>
</div>

<!-- Notice Modal -->
<div id="notice-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:28px; width:520px; max-width:95vw;">
    <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
      <h3 style="font-family:'Syne',sans-serif; font-size:18px; font-weight:700;">Post New Notice</h3>
      <button onclick="document.getElementById('notice-modal').style.display='none'" style="background:none; border:none; color:var(--muted); font-size:20px; cursor:pointer;">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label>Notice Title *</label>
        <input type="text" name="title" class="form-control" required placeholder="Notice subject...">
      </div>
      <div class="form-group">
        <label>Content *</label>
        <textarea name="content" class="form-control" rows="5" required placeholder="Write your notice here..."></textarea>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('notice-modal').style.display='none'" class="btn btn-outline">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-bullhorn"></i> Post Notice</button>
      </div>
    </form>
  </div>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
