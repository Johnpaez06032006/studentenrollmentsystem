<?php
require_once '_guard.php';
$page_title = 'Students';

// ── Handle Actions ───────────────────────────────────────
$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fn   = trim($_POST['first_name'] ?? '');
    $ln   = trim($_POST['last_name']  ?? '');
    $mn   = trim($_POST['middle_name'] ?? '');
    $snum = trim($_POST['student_number'] ?? '');
    $em   = trim($_POST['email'] ?? '');
    $ph   = trim($_POST['phone'] ?? '');
    $gen  = $_POST['gender'] ?? '';
    $cid  = intval($_POST['course_id'] ?? 0);
    $yl   = intval($_POST['year_level'] ?? 1);
    $st   = $_POST['status'] ?? 'active';
    $uname= trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$fn || !$ln || !$snum) $errors[] = 'First name, last name, and student number are required.';

    if (!$errors) {
        if ($action === 'add') {
            if (!$uname || !$pass) { $errors[] = 'Username and password required for new student.'; }
            if (!$errors) {
                $hashed = password_hash($pass, PASSWORD_DEFAULT);
                $conn->begin_transaction();
                $u = $conn->prepare("INSERT INTO users (username,password,role) VALUES (?,?,'student')");
                $u->bind_param('ss', $uname, $hashed);
                $u->execute();
                $uid = $conn->insert_id;
                $u->close();
                $s = $conn->prepare("INSERT INTO students (user_id,student_number,first_name,last_name,middle_name,email,phone,gender,course_id,year_level,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                $s->bind_param('isssssssiis', $uid, $snum, $fn, $ln, $mn, $em, $ph, $gen, $cid, $yl, $st);
                $s->execute();
                $s->close();
                $conn->commit();
                $_SESSION['msg'] = 'Student added successfully!'; $_SESSION['msg_type'] = 'success';
                header('Location: students.php'); exit;
            }
        } elseif ($action === 'edit' && $id) {
            $s = $conn->prepare("UPDATE students SET student_number=?,first_name=?,last_name=?,middle_name=?,email=?,phone=?,gender=?,course_id=?,year_level=?,status=? WHERE id=?");
            $s->bind_param('sssssssiiis', $snum, $fn, $ln, $mn, $em, $ph, $gen, $cid, $yl, $st, $id);
            $s->execute(); $s->close();
            if (!empty($_POST['password'])) {
                $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $u = $conn->prepare("UPDATE users u JOIN students s ON s.user_id=u.id SET u.password=? WHERE s.id=?");
                $u->bind_param('si', $hashed, $id); $u->execute(); $u->close();
            }
            $_SESSION['msg'] = 'Student updated!'; $_SESSION['msg_type'] = 'success';
            header('Location: students.php'); exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $conn->query("DELETE u FROM users u JOIN students s ON s.user_id=u.id WHERE s.id=$id");
    $_SESSION['msg'] = 'Student deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: students.php'); exit;
}

// ── Fetch data ───────────────────────────────────────────
$courses = $conn->query("SELECT * FROM courses ORDER BY name");
$search  = trim($_GET['q'] ?? '');
$where   = $search ? "WHERE s.first_name LIKE '%$search%' OR s.last_name LIKE '%$search%' OR s.student_number LIKE '%$search%'" : '';
$students = $conn->query("SELECT s.*, c.name course_name, u.username FROM students s LEFT JOIN courses c ON c.id=s.course_id JOIN users u ON u.id=s.user_id $where ORDER BY s.last_name");

$edit_student = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT s.*, u.username FROM students s JOIN users u ON u.id=s.user_id WHERE s.id=?");
    $r->bind_param('i', $id); $r->execute();
    $edit_student = $r->get_result()->fetch_assoc();
    $r->close();
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title">
    <h1>Students</h1>
    <p>Manage all student records</p>
  </div>
  <a href="students.php?action=add" class="btn btn-primary">+ Add Student</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title"><?= $action==='add'?'Add New Student':'Edit Student' ?></span>
    <a href="students.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">First Name <span>*</span></label>
          <input type="text" name="first_name" class="form-control" required value="<?= htmlspecialchars($edit_student['first_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Last Name <span>*</span></label>
          <input type="text" name="last_name" class="form-control" required value="<?= htmlspecialchars($edit_student['last_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Middle Name</label>
          <input type="text" name="middle_name" class="form-control" value="<?= htmlspecialchars($edit_student['middle_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Student Number <span>*</span></label>
          <input type="text" name="student_number" class="form-control" required value="<?= htmlspecialchars($edit_student['student_number'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_student['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($edit_student['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-control">
            <?php foreach (['Male','Female','Other'] as $g): ?>
            <option value="<?= $g ?>" <?= (($edit_student['gender']??'')===$g)?'selected':'' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Course</label>
          <select name="course_id" class="form-control">
            <option value="0">-- Select Course --</option>
            <?php $courses->data_seek(0); while ($c=$courses->fetch_assoc()): ?>
            <option value="<?= $c['id'] ?>" <?= (($edit_student['course_id']??0)==$c['id'])?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Year Level</label>
          <select name="year_level" class="form-control">
            <?php for($y=1;$y<=4;$y++): ?>
            <option value="<?= $y ?>" <?= (($edit_student['year_level']??1)==$y)?'selected':'' ?>>Year <?= $y ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <?php foreach (['active','inactive','graduated'] as $s): ?>
            <option value="<?= $s ?>" <?= (($edit_student['status']??'active')===$s)?'selected':'' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($action==='add'): ?>
        <div class="form-group">
          <label class="form-label">Username <span>*</span></label>
          <input type="text" name="username" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Password <span>*</span></label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <?php else: ?>
        <div class="form-group">
          <label class="form-label">New Password <small>(leave blank to keep)</small></label>
          <input type="password" name="password" class="form-control">
        </div>
        <?php endif; ?>
      </div>
      <button type="submit" class="btn btn-primary"><?= $action==='add'?'Add Student':'Update Student' ?></button>
      <a href="students.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">All Students</span>
  </div>
  <div class="card-body" style="padding-bottom:0;">
    <form method="GET" class="search-bar">
      <input type="text" name="q" id="tableSearch" class="form-control" placeholder="Search students…" value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if($search): ?><a href="students.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Student No.</th><th>Course</th><th>Year</th><th>Status</th><th>Username</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($s=$students->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><strong><?= htmlspecialchars($s['last_name'].', '.$s['first_name']) ?></strong></td>
        <td><?= htmlspecialchars($s['student_number']) ?></td>
        <td><?= htmlspecialchars($s['course_name'] ?? '—') ?></td>
        <td>Year <?= $s['year_level'] ?></td>
        <td><span class="badge badge-<?= $s['status']==='active'?'success':($s['status']==='graduated'?'info':'muted') ?>"><?= ucfirst($s['status']) ?></span></td>
        <td><?= htmlspecialchars($s['username']) ?></td>
        <td class="action-btns">
          <a href="students.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-warning btn-sm"> <span>Edit</span></a>
          <button onclick="confirmDelete('students.php?action=delete&id=<?= $s['id'] ?>','<?= htmlspecialchars(addslashes($s['first_name'].' '.$s['last_name'])) ?>')" class="btn btn-danger btn-sm"> <span>Delete</span></button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
