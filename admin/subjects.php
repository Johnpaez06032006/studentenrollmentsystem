<?php
require_once '_guard.php';
$page_title = 'Subjects';

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code  = trim($_POST['code'] ?? '');
    $name  = trim($_POST['name'] ?? '');
    $units = intval($_POST['units'] ?? 3);
    $cid   = intval($_POST['course_id'] ?? 0) ?: null;
    $yl    = intval($_POST['year_level'] ?? 1);
    $desc  = trim($_POST['description'] ?? '');
    if (!$code || !$name) $errors[] = 'Code and name are required.';
    if (!$errors) {
        if ($action === 'add') {
            $s = $conn->prepare("INSERT INTO subjects (code,name,units,course_id,year_level,description) VALUES (?,?,?,?,?,?)");
            $s->bind_param('ssiiss', $code, $name, $units, $cid, $yl, $desc); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Subject added!'; $_SESSION['msg_type'] = 'success';
            header('Location: subjects.php'); exit;
        } elseif ($action === 'edit' && $id) {
            $s = $conn->prepare("UPDATE subjects SET code=?,name=?,units=?,course_id=?,year_level=?,description=? WHERE id=?");
            $s->bind_param('ssiissi', $code, $name, $units, $cid, $yl, $desc, $id); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Subject updated!'; $_SESSION['msg_type'] = 'success';
            header('Location: subjects.php'); exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM subjects WHERE id=$id");
    $_SESSION['msg'] = 'Subject deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: subjects.php'); exit;
}

$courses  = $conn->query("SELECT * FROM courses ORDER BY name");
$subjects = $conn->query("SELECT s.*, c.name course_name FROM subjects s LEFT JOIN courses c ON c.id=s.course_id ORDER BY s.code");
$edit_sub = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM subjects WHERE id=?");
    $r->bind_param('i', $id); $r->execute();
    $edit_sub = $r->get_result()->fetch_assoc(); $r->close();
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Subjects</h1><p>Manage all academic subjects</p></div>
  <a href="subjects.php?action=add" class="btn btn-primary">+ Add Subject</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title"><?= $action==='add'?'Add Subject':'Edit Subject' ?></span>
    <a href="subjects.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Subject Code <span>*</span></label>
          <input type="text" name="code" class="form-control" required value="<?= htmlspecialchars($edit_sub['code'] ?? '') ?>" placeholder="e.g. CC101">
        </div>
        <div class="form-group">
          <label class="form-label">Subject Name <span>*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_sub['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Units</label>
          <input type="number" name="units" class="form-control" min="1" max="6" value="<?= $edit_sub['units'] ?? 3 ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Course (optional)</label>
          <select name="course_id" class="form-control">
            <option value="0">-- General Education --</option>
            <?php while ($c=$courses->fetch_assoc()): ?>
            <option value="<?= $c['id'] ?>" <?= (($edit_sub['course_id']??0)==$c['id'])?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Year Level</label>
          <select name="year_level" class="form-control">
            <?php for($y=1;$y<=4;$y++): ?>
            <option value="<?= $y ?>" <?= (($edit_sub['year_level']??1)==$y)?'selected':'' ?>>Year <?= $y ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control"><?= htmlspecialchars($edit_sub['description'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary"><?= $action==='add'?'Add Subject':'Update Subject' ?></button>
      <a href="subjects.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><span class="card-title">All Subjects</span></div>
  <div class="card-body" style="padding-bottom:0;">
    <input type="text" id="tableSearch" class="form-control" placeholder="Search subjects…" style="max-width:280px;margin-bottom:16px;">
  </div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Code</th><th>Name</th><th>Units</th><th>Course</th><th>Year</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($s=$subjects->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><span class="badge badge-info"><?= htmlspecialchars($s['code']) ?></span></td>
        <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
        <td><?= $s['units'] ?> unit<?= $s['units']>1?'s':'' ?></td>
        <td><?= htmlspecialchars($s['course_name'] ?? 'GE') ?></td>
        <td>Year <?= $s['year_level'] ?></td>
        <td class="action-btns">
          <a href="subjects.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-warning btn-sm"> <span>Edit</span></a>
          <button onclick="confirmDelete('subjects.php?action=delete&id=<?= $s['id'] ?>','<?= htmlspecialchars(addslashes($s['name'])) ?>')" class="btn btn-danger btn-sm"> <span>Delete</span></button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
