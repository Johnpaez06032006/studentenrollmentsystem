<?php
require_once '_guard.php';
$page_title = 'Sections';

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $cid  = intval($_POST['course_id'] ?? 0);
    $yl   = intval($_POST['year_level'] ?? 1);
    $max  = intval($_POST['max_students'] ?? 40);
    if (!$name || !$cid) $errors[] = 'Name and course are required.';
    if (!$errors) {
        if ($action === 'add') {
            $s = $conn->prepare("INSERT INTO sections (name,course_id,year_level,max_students) VALUES (?,?,?,?)");
            $s->bind_param('siii', $name, $cid, $yl, $max); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Section added!'; $_SESSION['msg_type'] = 'success';
            header('Location: sections.php'); exit;
        } elseif ($action === 'edit' && $id) {
            $s = $conn->prepare("UPDATE sections SET name=?,course_id=?,year_level=?,max_students=? WHERE id=?");
            $s->bind_param('siiii', $name, $cid, $yl, $max, $id); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Section updated!'; $_SESSION['msg_type'] = 'success';
            header('Location: sections.php'); exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM sections WHERE id=$id");
    $_SESSION['msg'] = 'Section deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: sections.php'); exit;
}

$courses  = $conn->query("SELECT * FROM courses ORDER BY name");
$sections = $conn->query("SELECT sec.*, c.name course_name FROM sections sec JOIN courses c ON c.id=sec.course_id ORDER BY sec.name");
$edit_sec = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM sections WHERE id=?");
    $r->bind_param('i', $id); $r->execute();
    $edit_sec = $r->get_result()->fetch_assoc(); $r->close();
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Sections</h1><p>Manage class sections</p></div>
  <a href="sections.php?action=add" class="btn btn-primary">+ Add Section</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title"><?= $action==='add'?'Add Section':'Edit Section' ?></span>
    <a href="sections.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Section Name <span>*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_sec['name'] ?? '') ?>" placeholder="e.g. BSCS 1-A">
        </div>
        <div class="form-group">
          <label class="form-label">Course <span>*</span></label>
          <select name="course_id" class="form-control" required>
            <option value="">-- Select --</option>
            <?php $courses->data_seek(0); while ($c=$courses->fetch_assoc()): ?>
            <option value="<?= $c['id'] ?>" <?= (($edit_sec['course_id']??0)==$c['id'])?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Year Level</label>
          <select name="year_level" class="form-control">
            <?php for($y=1;$y<=4;$y++): ?>
            <option value="<?= $y ?>" <?= (($edit_sec['year_level']??1)==$y)?'selected':'' ?>>Year <?= $y ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Max Students</label>
          <input type="number" name="max_students" class="form-control" min="1" value="<?= $edit_sec['max_students'] ?? 40 ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><?= $action==='add'?'Add Section':'Update Section' ?></button>
      <a href="sections.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><span class="card-title">All Sections</span></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Section Name</th><th>Course</th><th>Year Level</th><th>Max Students</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($s=$sections->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
        <td><?= htmlspecialchars($s['course_name']) ?></td>
        <td>Year <?= $s['year_level'] ?></td>
        <td><?= $s['max_students'] ?> students</td>
        <td class="action-btns">
          <a href="sections.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-warning btn-sm"> <span>Edit</span></a>
          <button onclick="confirmDelete('sections.php?action=delete&id=<?= $s['id'] ?>','<?= htmlspecialchars(addslashes($s['name'])) ?>')" class="btn btn-danger btn-sm"> <span>Delete</span></button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
