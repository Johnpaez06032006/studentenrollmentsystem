<?php
require_once '_guard.php';
$page_title = 'Announcements';

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $target  = $_POST['target'] ?? 'all';
    if (!$title || !$content) $errors[] = 'Title and content are required.';
    if (!$errors) {
        $uid = $_SESSION['user_id'];
        if ($action === 'add') {
            $s = $conn->prepare("INSERT INTO announcements (title,content,target,created_by) VALUES (?,?,?,?)");
            $s->bind_param('sssi', $title, $content, $target, $uid); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Announcement posted!'; $_SESSION['msg_type'] = 'success';
            header('Location: announcements.php'); exit;
        } elseif ($action === 'edit' && $id) {
            $s = $conn->prepare("UPDATE announcements SET title=?,content=?,target=? WHERE id=?");
            $s->bind_param('sssi', $title, $content, $target, $id); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Announcement updated!'; $_SESSION['msg_type'] = 'success';
            header('Location: announcements.php'); exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM announcements WHERE id=$id");
    $_SESSION['msg'] = 'Announcement deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: announcements.php'); exit;
}

$announcements = $conn->query("SELECT a.*, u.username FROM announcements a JOIN users u ON u.id=a.created_by ORDER BY a.created_at DESC");
$edit_ann = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM announcements WHERE id=?");
    $r->bind_param('i', $id); $r->execute();
    $edit_ann = $r->get_result()->fetch_assoc(); $r->close();
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Announcements</h1><p>Post and manage announcements</p></div>
  <a href="announcements.php?action=add" class="btn btn-primary">+ Post Announcement</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title"><?= $action==='add'?'Post Announcement':'Edit Announcement' ?></span>
    <a href="announcements.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Title <span>*</span></label>
          <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($edit_ann['title'] ?? '') ?>" placeholder="Announcement title…">
        </div>
        <div class="form-group">
          <label class="form-label">Target Audience</label>
          <select name="target" class="form-control">
            <option value="all"     <?= (($edit_ann['target']??'')==='all')    ?'selected':'' ?>>Everyone</option>
            <option value="student" <?= (($edit_ann['target']??'')==='student')?'selected':'' ?>>Students Only</option>
            <option value="admin"   <?= (($edit_ann['target']??'')==='admin')  ?'selected':'' ?>>Admins Only</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Content <span>*</span></label>
        <textarea name="content" class="form-control" rows="5" required><?= htmlspecialchars($edit_ann['content'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary"><?= $action==='add'?'Post Now':'Update Announcement' ?></button>
      <a href="announcements.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><span class="card-title">All Announcements</span></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Title</th><th>Target</th><th>Posted By</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($a=$announcements->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td>
          <strong><?= htmlspecialchars($a['title']) ?></strong>
          <div style="font-size:12px;color:#94a3b8;margin-top:3px;"><?= htmlspecialchars(substr($a['content'],0,80)) ?>…</div>
        </td>
        <td>
          <span class="badge badge-<?= $a['target']==='all'?'info':($a['target']==='student'?'success':'warning') ?>">
            <?= ucfirst($a['target']) ?>
          </span>
        </td>
        <td><?= htmlspecialchars($a['username']) ?></td>
        <td><?= date('M d, Y g:i A', strtotime($a['created_at'])) ?></td>
        <td class="action-btns">
          <a href="announcements.php?action=edit&id=<?= $a['id'] ?>" class="btn btn-warning btn-sm"> <span>Edit</span></a>
          <button onclick="confirmDelete('announcements.php?action=delete&id=<?= $a['id'] ?>','<?= htmlspecialchars(addslashes($a['title'])) ?>')" class="btn btn-danger btn-sm"><span>Delete</span></button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
