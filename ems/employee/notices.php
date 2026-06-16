<?php
$page_title = 'Notices';
require_once 'header.php';
$conn = getDB();

$notices = $conn->query("SELECT n.*, a.name as admin_name FROM notices n LEFT JOIN admins a ON n.posted_by=a.id ORDER BY n.created_at DESC");
?>

<div style="display:flex; flex-direction:column; gap:14px;">
<?php if ($notices->num_rows === 0): ?>
  <div class="card" style="text-align:center; padding:40px; color:var(--muted);">
    <div style="font-size:40px; margin-bottom:12px;">📢</div>
    <p>No notices have been posted yet.</p>
  </div>
<?php else: ?>
<?php while ($n = $notices->fetch_assoc()): ?>
  <div class="card" style="margin-bottom:0;">
    <div style="display:flex; align-items:flex-start; gap:16px;">
      <div style="width:42px; height:42px; background:linear-gradient(135deg, var(--accent), var(--accent2)); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">📣</div>
      <div style="flex:1;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
          <h3 style="font-family:'Syne',sans-serif; font-size:16px; font-weight:700;"><?= htmlspecialchars($n['title']) ?></h3>
          <span style="font-size:12px; color:var(--muted); background:var(--bg); padding:4px 10px; border-radius:20px;"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></span>
        </div>
        <p style="font-size:14px; color:var(--muted); line-height:1.7;"><?= nl2br(htmlspecialchars($n['content'])) ?></p>
        <div style="margin-top:12px; font-size:12px; color:var(--muted);">
          Posted by <strong style="color:var(--accent);"><?= htmlspecialchars($n['admin_name'] ?? 'Admin') ?></strong>
        </div>
      </div>
    </div>
  </div>
<?php endwhile; ?>
<?php endif; ?>
</div>

<?php $conn->close(); require_once 'footer.php'; ?>
