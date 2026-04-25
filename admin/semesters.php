<?php
require_once '_guard.php';
$page_title = 'Semesters';

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $sy    = trim($_POST['school_year'] ?? '');
    $st    = $_POST['status'] ?? 'inactive';
    $start = $_POST['start_date'] ?? '';
    $end   = $_POST['end_date'] ?? '';
    if (!$name || !$sy) $errors[] = 'Name and school year are required.';
    if (!$errors) {
        // Only one active semester at a time
        if ($st === 'active') {
            $conn->query("UPDATE semesters SET status='inactive'");
        }
        if ($action === 'add') {
            $s = $conn->prepare("INSERT INTO semesters (name,school_year,status,start_date,end_date) VALUES (?,?,?,?,?)");
            $s->bind_param('sssss', $name, $sy, $st, $start, $end); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Semester added!'; $_SESSION['msg_type'] = 'success';
            header('Location: semesters.php'); exit;
        } elseif ($action === 'edit' && $id) {
            $s = $conn->prepare("UPDATE semesters SET name=?,school_year=?,status=?,start_date=?,end_date=? WHERE id=?");
            $s->bind_param('sssssi', $name, $sy, $st, $start, $end, $id); $s->execute(); $s->close();
            $_SESSION['msg'] = 'Semester updated!'; $_SESSION['msg_type'] = 'success';
            header('Location: semesters.php'); exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM semesters WHERE id=$id");
    $_SESSION['msg'] = 'Semester deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: semesters.php'); exit;
}

if ($action === 'activate' && $id) {
    $conn->query("UPDATE semesters SET status='inactive'");
    $conn->query("UPDATE semesters SET status='active' WHERE id=$id");
    $_SESSION['msg'] = 'Semester activated!'; $_SESSION['msg_type'] = 'success';
    header('Location: semesters.php'); exit;
}

$semesters = $conn->query("SELECT * FROM semesters ORDER BY school_year DESC, id DESC");
$edit_sem  = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM semesters WHERE id=?");
    $r->bind_param('i', $id); $r->execute();
    $edit_sem = $r->get_result()->fetch_assoc(); $r->close();
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Semesters</h1><p>Manage academic semesters and school years</p></div>
  <a href="semesters.php?action=add" class="btn btn-primary">+ Add Semester</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title"><?= $action==='add'?'Add Semester':'Edit Semester' ?></span>
    <a href="semesters.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Semester Name <span>*</span></label>
          <select name="name" class="form-control" required>
            <?php foreach(['1st Semester','2nd Semester','Summer'] as $n): ?>
            <option value="<?= $n ?>" <?= (($edit_sem['name']??'')===$n)?'selected':'' ?>><?= $n ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">School Year <span>*</span></label>
          <input type="text" name="school_year" class="form-control" required value="<?= htmlspecialchars($edit_sem['school_year'] ?? '') ?>" placeholder="e.g. 2024-2025">
        </div>
        <div class="form-group">
          <label class="form-label">Start Date</label>
          <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($edit_sem['start_date'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">End Date</label>
          <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($edit_sem['end_date'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <option value="inactive" <?= (($edit_sem['status']??'')==='inactive')?'selected':'' ?>>Inactive</option>
            <option value="active"   <?= (($edit_sem['status']??'')==='active')  ?'selected':'' ?>>Active</option>
          </select>
          <p class="form-hint">Setting to Active will deactivate all other semesters.</p>
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><?= $action==='add'?'Add Semester':'Update Semester' ?></button>
      <a href="semesters.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><span class="card-title">All Semesters</span></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Semester</th><th>School Year</th><th>Start</th><th>End</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($s=$semesters->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
        <td><?= htmlspecialchars($s['school_year']) ?></td>
        <td><?= $s['start_date'] ? date('M d, Y', strtotime($s['start_date'])) : '—' ?></td>
        <td><?= $s['end_date']   ? date('M d, Y', strtotime($s['end_date']))   : '—' ?></td>
        <td>
          <span class="badge badge-<?= $s['status']==='active'?'success':'muted' ?>">
            <?= $s['status']==='active' ? '● Active' : 'Inactive' ?>
          </span>
        </td>
        <td class="action-btns">
          <?php if($s['status']==='inactive'): ?>
          <a href="semesters.php?action=activate&id=<?= $s['id'] ?>" class="btn btn-success btn-sm"> Activate</a>
          <?php endif; ?>
          <a href="semesters.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-warning btn-sm"> <span>Edit</span></a>
          <button onclick="confirmDelete('semesters.php?action=delete&id=<?= $s['id'] ?>','<?= htmlspecialchars(addslashes($s['name'])) ?>')" class="btn btn-danger btn-sm"> <span>Delete</span></button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
