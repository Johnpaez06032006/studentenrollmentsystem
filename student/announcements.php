<?php
require_once '_guard.php';
$page_title = 'Announcements';

$announcements = $conn->query("
    SELECT a.*, u.username
    FROM announcements a
    JOIN users u ON u.id=a.created_by
    WHERE a.target IN ('all','student')
    ORDER BY a.created_at DESC
");

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Announcements</h1><p>Latest news and updates from the school</p></div>
</div>

<?php if ($announcements->num_rows === 0): ?>
<div class="card">
  <div class="card-body">
    <div class="empty-state">
     
      <h3>No Announcements Yet</h3>
      <p>Check back later for updates.</p>
    </div>
  </div>
</div>
<?php else: ?>
<div class="schedule-grid">
  <?php while ($a=$announcements->fetch_assoc()): ?>
  <div class="announcement-card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px;">
      <h3><?= htmlspecialchars($a['title']) ?></h3>
      <span class="badge badge-<?= $a['target']==='all'?'info':'success' ?>"><?= ucfirst($a['target']) ?></span>
    </div>
    <p style="font-size:14px;line-height:1.7;"><?= nl2br(htmlspecialchars($a['content'])) ?></p>
    <div class="meta">
       <?= date('F d, Y \a\t g:i A', strtotime($a['created_at'])) ?>
      &bull; Posted by <?= htmlspecialchars($a['username']) ?>
    </div>
  </div>
  <?php endwhile; ?>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
