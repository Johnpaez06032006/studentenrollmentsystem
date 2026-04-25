<?php
require_once '_guard.php';
$page_title = 'Courses';

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if (!$code || !$name) $errors[] = 'Code and name are required.';
    if (!$errors) {
        if ($action === 'add') {
            $s = $conn->prepare("INSERT INTO courses (code,name,description) VALUES (?,?,?)");
            $s->bind_param('sss', $code, $name, $desc); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Course added!'; $_SESSION['msg_type'] = 'success';
            header('Location: courses.php'); exit;
        } elseif ($action === 'edit' && $id) {
            $s = $conn->prepare("UPDATE courses SET code=?,name=?,description=? WHERE id=?");
            $s->bind_param('sssi', $code, $name, $desc, $id); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Course updated!'; $_SESSION['msg_type'] = 'success';
            header('Location: courses.php'); exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM courses WHERE id=$id");
    $_SESSION['msg'] = 'Course deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: courses.php'); exit;
}

$courses = $conn->query("SELECT c.*, COUNT(DISTINCT s.id) student_count FROM courses c LEFT JOIN students s ON s.course_id=c.id GROUP BY c.id ORDER BY c.name");
$edit_course = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM courses WHERE id=?");
    $r->bind_param('i', $id); $r->execute();
    $edit_course = $r->get_result()->fetch_assoc(); $r->close();
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Courses</h1><p>Manage academic courses</p></div>
  <a href="courses.php?action=add" class="btn btn-primary">+ Add Course</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title"><?= $action==='add'?'Add Course':'Edit Course' ?></span>
    <a href="courses.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Course Code <span>*</span></label>
          <input type="text" name="code" class="form-control" required value="<?= htmlspecialchars($edit_course['code'] ?? '') ?>" placeholder="e.g. BSCS">
        </div>
        <div class="form-group">
          <label class="form-label">Course Name <span>*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_course['name'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control"><?= htmlspecialchars($edit_course['description'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary"><?= $action==='add'?'Add Course':'Update Course' ?></button>
      <a href="courses.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><span class="card-title">All Courses</span></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Code</th><th>Name</th><th>Students</th><th>Description</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($c=$courses->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><span class="badge badge-info"><?= htmlspecialchars($c['code']) ?></span></td>
        <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
        <td><?= $c['student_count'] ?></td>
        <td style="max-width:300px;font-size:13px;color:#64748b;"><?= htmlspecialchars(substr($c['description'],0,80)) ?>…</td>
        <td class="action-btns">
          <a href="courses.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-warning btn-sm"> <span>Edit</span></a>
          <button onclick="confirmDelete('courses.php?action=delete&id=<?= $c['id'] ?>','<?= htmlspecialchars(addslashes($c['name'])) ?>')" class="btn btn-danger btn-sm"> <span>Delete</span></button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
