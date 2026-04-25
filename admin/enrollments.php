<?php
require_once '_guard.php';
$page_title = 'Enrollments';

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

// Update status
if ($action === 'approve' && $id) {
    $conn->query("UPDATE enrollments SET status='approved' WHERE id=$id");
    $_SESSION['msg'] = 'Enrollment approved!'; $_SESSION['msg_type'] = 'success';
    header('Location: enrollments.php'); exit;
}
if ($action === 'reject' && $id) {
    $conn->query("UPDATE enrollments SET status='rejected' WHERE id=$id");
    $_SESSION['msg'] = 'Enrollment rejected.'; $_SESSION['msg_type'] = 'warning';
    header('Location: enrollments.php'); exit;
}
if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM enrollments WHERE id=$id");
    $_SESSION['msg'] = 'Enrollment deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: enrollments.php'); exit;
}

// Add enrollment (admin can enroll any student)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $sid   = intval($_POST['student_id'] ?? 0);
    $semid = intval($_POST['semester_id'] ?? 0);
    $secid = intval($_POST['section_id'] ?? 0) ?: null;
    $st    = $_POST['status'] ?? 'pending';
    if (!$sid || !$semid) $errors[] = 'Student and semester are required.';
    if (!$errors) {
        $s = $conn->prepare("INSERT INTO enrollments (student_id,semester_id,section_id,status) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE status=?");
        $s->bind_param('iisss', $sid, $semid, $secid, $st, $st); 

        // Fix: use proper param binding
        $stmt = $conn->prepare("INSERT INTO enrollments (student_id,semester_id,section_id,status) VALUES (?,?,?,?)");
        $stmt->bind_param('iiis', $sid, $semid, $secid, $st);
        if ($stmt->execute()) {
            $_SESSION['msg'] = 'Enrollment created!'; $_SESSION['msg_type'] = 'success';
        } else {
            $_SESSION['msg'] = 'Enrollment already exists for this student/semester.'; $_SESSION['msg_type'] = 'warning';
        }
        $stmt->close();
        header('Location: enrollments.php'); exit;
    }
}

// View subjects for an enrollment
$view_subjects = null;
if ($action === 'view' && $id) {
    $view_subjects = $conn->query("
        SELECT s.code, s.name, s.units
        FROM enrollment_subjects es
        JOIN subjects s ON s.id = es.subject_id
        WHERE es.enrollment_id = $id
    ");
    $enr_info = $conn->query("
        SELECT e.*, st.first_name, st.last_name, st.student_number,
               sem.name sem_name, sem.school_year, sec.name section_name
        FROM enrollments e
        JOIN students st ON st.id=e.student_id
        JOIN semesters sem ON sem.id=e.semester_id
        LEFT JOIN sections sec ON sec.id=e.section_id
        WHERE e.id=$id
    ")->fetch_assoc();
}

// Fetch data for form
$all_students  = $conn->query("SELECT id, student_number, first_name, last_name FROM students ORDER BY last_name");
$all_semesters = $conn->query("SELECT * FROM semesters ORDER BY school_year DESC");
$all_sections  = $conn->query("SELECT sec.*, c.name course_name FROM sections sec JOIN courses c ON c.id=sec.course_id ORDER BY sec.name");

// Filter
$filter_status = $_GET['status'] ?? '';
$filter_sem    = intval($_GET['semester_id'] ?? 0);
$where_parts   = [];
if ($filter_status) $where_parts[] = "e.status='".mysqli_real_escape_string($conn,$filter_status)."'";
if ($filter_sem)    $where_parts[] = "e.semester_id=$filter_sem";
$where = $where_parts ? 'WHERE '.implode(' AND ',$where_parts) : '';

$enrollments = $conn->query("
    SELECT e.*, s.first_name, s.last_name, s.student_number,
           sem.name sem_name, sem.school_year,
           sec.name section_name,
           COUNT(es.id) subj_count
    FROM enrollments e
    JOIN students s ON s.id=e.student_id
    JOIN semesters sem ON sem.id=e.semester_id
    LEFT JOIN sections sec ON sec.id=e.section_id
    LEFT JOIN enrollment_subjects es ON es.enrollment_id=e.id
    $where
    GROUP BY e.id
    ORDER BY e.enrolled_at DESC
");

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Enrollments</h1><p>Manage student enrollment records</p></div>
  <a href="enrollments.php?action=add" class="btn btn-primary">+ Add Enrollment</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'view' && $enr_info): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title">Enrollment Details — <?= htmlspecialchars($enr_info['first_name'].' '.$enr_info['last_name']) ?></span>
    <a href="enrollments.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <div class="form-grid" style="margin-bottom:16px;">
      <div><strong>Student No:</strong> <?= htmlspecialchars($enr_info['student_number']) ?></div>
      <div><strong>Semester:</strong> <?= htmlspecialchars($enr_info['sem_name'].' '.$enr_info['school_year']) ?></div>
      <div><strong>Section:</strong> <?= htmlspecialchars($enr_info['section_name'] ?? '—') ?></div>
      <div><strong>Status:</strong> <span class="badge badge-<?= $enr_info['status']==='approved'?'success':($enr_info['status']==='rejected'?'danger':'warning') ?>"><?= ucfirst($enr_info['status']) ?></span></div>
    </div>
    <h3 style="font-size:15px;margin-bottom:12px;">Enrolled Subjects</h3>
    <table>
      <thead><tr><th>Code</th><th>Subject Name</th><th>Units</th></tr></thead>
      <tbody>
      <?php while($s=$view_subjects->fetch_assoc()): ?>
      <tr><td><span class="badge badge-info"><?= htmlspecialchars($s['code']) ?></span></td><td><?= htmlspecialchars($s['name']) ?></td><td><?= $s['units'] ?></td></tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($action === 'add'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title">Create Enrollment</span>
    <a href="enrollments.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Student <span>*</span></label>
          <select name="student_id" class="form-control" required>
            <option value="">-- Select Student --</option>
            <?php while($s=$all_students->fetch_assoc()): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['student_number'].' — '.$s['last_name'].', '.$s['first_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Semester <span>*</span></label>
          <select name="semester_id" class="form-control" required>
            <option value="">-- Select Semester --</option>
            <?php while($s=$all_semesters->fetch_assoc()): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name'].' '.$s['school_year']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Section (optional)</label>
          <select name="section_id" class="form-control">
            <option value="">-- No Section --</option>
            <?php while($s=$all_sections->fetch_assoc()): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name'].' ('.$s['course_name'].')') ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Create Enrollment</button>
      <a href="enrollments.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Filter bar -->
<div class="card" style="margin-bottom:16px;">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div>
        <label class="form-label" style="margin-bottom:4px;">Filter by Status</label>
        <select name="status" class="form-control" style="min-width:140px;">
          <option value="">All Statuses</option>
          <?php foreach(['pending','approved','rejected'] as $st): ?>
          <option value="<?= $st ?>" <?= $filter_status===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label" style="margin-bottom:4px;">Filter by Semester</label>
        <select name="semester_id" class="form-control" style="min-width:180px;">
          <option value="0">All Semesters</option>
          <?php $all_semesters->data_seek(0); while($s=$all_semesters->fetch_assoc()): ?>
          <option value="<?= $s['id'] ?>" <?= $filter_sem==$s['id']?'selected':'' ?>><?= htmlspecialchars($s['name'].' '.$s['school_year']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
      <a href="enrollments.php" class="btn btn-secondary btn-sm">Clear</a>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><span class="card-title">All Enrollments</span></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Student</th><th>Student No.</th><th>Semester</th><th>Section</th><th>Subjects</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($e=$enrollments->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><strong><?= htmlspecialchars($e['last_name'].', '.$e['first_name']) ?></strong></td>
        <td><?= htmlspecialchars($e['student_number']) ?></td>
        <td><?= htmlspecialchars($e['sem_name'].' '.$e['school_year']) ?></td>
        <td><?= htmlspecialchars($e['section_name'] ?? '—') ?></td>
        <td><?= $e['subj_count'] ?> subject<?= $e['subj_count']!=1?'s':'' ?></td>
        <td>
          <?php $sc=$e['status']==='approved'?'success':($e['status']==='rejected'?'danger':'warning'); ?>
          <span class="badge badge-<?= $sc ?>"><?= ucfirst($e['status']) ?></span>
        </td>
        <td><?= date('M d, Y', strtotime($e['enrolled_at'])) ?></td>
        <td class="action-btns">
          <a href="enrollments.php?action=view&id=<?= $e['id'] ?>" class="btn btn-secondary btn-sm"><span>View</span></a>
          <?php if($e['status']==='pending'): ?>
          <a href="enrollments.php?action=approve&id=<?= $e['id'] ?>" class="btn btn-success btn-sm"><span>approve</span></a>
          <a href="enrollments.php?action=reject&id=<?= $e['id'] ?>"  class="btn btn-danger btn-sm"><span>reject</span></a>
          <?php endif; ?>
          <button onclick="confirmDelete('enrollments.php?action=delete&id=<?= $e['id'] ?>','enrollment for <?= htmlspecialchars(addslashes($e['first_name'])) ?>')" class="btn btn-danger btn-sm"><span>Delete</span></button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
