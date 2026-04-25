<?php
require_once '_guard.php';
$page_title = 'Enroll Now';
$sid = $_SESSION['student_id'];
$errors  = [];
$success = '';

// Get student info
$student = $conn->query("SELECT s.*, c.name course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.id=$sid")->fetch_assoc();

// Active semester
$active_sem = $conn->query("SELECT * FROM semesters WHERE status='active' LIMIT 1")->fetch_assoc();

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $active_sem) {
    $sec_id   = intval($_POST['section_id'] ?? 0) ?: null;
    $subjects  = $_POST['subjects'] ?? [];

    if (empty($subjects)) $errors[] = 'Please select at least one subject.';

    if (!$errors) {
        // Check if already enrolled
        $chk = $conn->prepare("SELECT id FROM enrollments WHERE student_id=? AND semester_id=?");
        $chk->bind_param('ii', $sid, $active_sem['id']);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();
        $chk->close();

        if ($existing) {
            $enr_id = $existing['id'];
            // Clear old subjects and re-enroll
            $conn->query("DELETE FROM enrollment_subjects WHERE enrollment_id=$enr_id");
            // Update section if changed
            if ($sec_id) {
                $conn->query("UPDATE enrollments SET section_id=$sec_id WHERE id=$enr_id");
            }
        } else {
            $ins = $conn->prepare("INSERT INTO enrollments (student_id,semester_id,section_id,status) VALUES (?,?,?,'pending')");
            $ins->bind_param('iii', $sid, $active_sem['id'], $sec_id);
            $ins->execute();
            $enr_id = $conn->insert_id;
            $ins->close();
        }

        // Insert subjects
        $stmt = $conn->prepare("INSERT IGNORE INTO enrollment_subjects (enrollment_id,subject_id) VALUES (?,?)");
        foreach ($subjects as $subj_id) {
            $subj_id = intval($subj_id);
            $stmt->bind_param('ii', $enr_id, $subj_id);
            $stmt->execute();
        }
        $stmt->close();

        $_SESSION['msg'] = 'Enrollment submitted successfully! Please wait for admin approval.';
        $_SESSION['msg_type'] = 'success';
        header('Location: my_subjects.php');
        exit;
    }
}

// Existing enrollment
$current_enr = null;
$enrolled_subj_ids = [];
if ($active_sem) {
    $current_enr = $conn->query("SELECT * FROM enrollments WHERE student_id=$sid AND semester_id={$active_sem['id']} LIMIT 1")->fetch_assoc();
    if ($current_enr) {
        $res = $conn->query("SELECT subject_id FROM enrollment_subjects WHERE enrollment_id={$current_enr['id']}");
        while ($r = $res->fetch_assoc()) $enrolled_subj_ids[] = $r['subject_id'];
    }
}

// Available sections (for student's course)
$sections = $conn->query("SELECT * FROM sections WHERE course_id={$student['course_id']} AND year_level={$student['year_level']} ORDER BY name");

// Available subjects (for student's course + year + GE)
$subjects_q = $conn->query("
    SELECT * FROM subjects
    WHERE (course_id={$student['course_id']} AND year_level={$student['year_level']})
       OR course_id IS NULL
    ORDER BY code
");

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title">
    <h1>Enroll in Subjects</h1>
    <p>Select your subjects for the current semester</p>
  </div>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if (!$active_sem): ?>
<div class="card">
  <div class="card-body">
    <div class="empty-state">
      
      <h3>No Active Semester</h3>
      <p>Enrollment is not currently open. Please check back later or contact your administrator.</p>
    </div>
  </div>
</div>
<?php else: ?>

<?php if ($current_enr): ?>
<div class="alert alert-info">
  You already have an enrollment for <strong><?= htmlspecialchars($active_sem['name'].' '.$active_sem['school_year']) ?></strong>
  with status: <strong><?= ucfirst($current_enr['status']) ?></strong>.
  You may update your subject selection below.
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
  <div class="card">
    <div class="card-header">
      <span class="card-title">Available Subjects</span>
      <span id="subjectCounter" style="font-size:13px;color:#64748b;font-weight:600;">0 subject(s) selected</span>
    </div>
    <div class="card-body">
      <form method="POST" data-validate id="enrollForm">

        <?php if ($sections && $sections->num_rows > 0): ?>
        <div class="form-group">
          <label class="form-label">Section</label>
          <select name="section_id" class="form-control">
            <option value="">-- Select Section --</option>
            <?php $sections->data_seek(0); while($sec=$sections->fetch_assoc()): ?>
            <option value="<?= $sec['id'] ?>" <?= (($current_enr['section_id']??0)==$sec['id'])?'selected':'' ?>><?= htmlspecialchars($sec['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="subject-list">
          <?php while ($subj=$subjects_q->fetch_assoc()): ?>
          <?php $checked = in_array($subj['id'], $enrolled_subj_ids) ? 'checked' : ''; ?>
          <label class="subject-checkbox">
            <input type="checkbox" name="subjects[]" value="<?= $subj['id'] ?>" <?= $checked ?>>
            <div class="subject-info">
              <h4><?= htmlspecialchars($subj['name']) ?> <span class="badge badge-info" style="font-size:10px;"><?= htmlspecialchars($subj['code']) ?></span></h4>
              <p><?= $subj['units'] ?> unit<?= $subj['units']>1?'s':'' ?> &bull; <?= htmlspecialchars($subj['description'] ?? '') ?></p>
            </div>
          </label>
          <?php endwhile; ?>
        </div>

        <div style="margin-top:20px;">
          <button type="submit" class="btn btn-primary"> Submit Enrollment</button>
          <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Semester info panel -->
  <div style="display:flex;flex-direction:column;gap:20px;">
    <div class="card">
      <div class="card-header"><span class="card-title">Current Semester</span></div>
      <div class="card-body">
        <div style="font-size:18px;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($active_sem['name']) ?></div>
        <div style="font-size:15px;color:#64748b;margin-bottom:16px;"><?= htmlspecialchars($active_sem['school_year']) ?></div>
        <?php if($active_sem['start_date']): ?>
        <div style="font-size:13px;color:#94a3b8;">
           <?= date('M d, Y', strtotime($active_sem['start_date'])) ?>
          &mdash; <?= date('M d, Y', strtotime($active_sem['end_date'])) ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">My Info</span></div>
      <div class="card-body">
        <div style="font-size:13px;display:flex;flex-direction:column;gap:10px;">
          <div><span style="color:#94a3b8;">Course:</span><br><strong><?= htmlspecialchars($student['course_name'] ?? '—') ?></strong></div>
          <div><span style="color:#94a3b8;">Year Level:</span><br><strong>Year <?= $student['year_level'] ?></strong></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">Instructions</span></div>
      <div class="card-body">
        <ol style="font-size:13px;color:#64748b;padding-left:20px;line-height:2;">
          <li>Select your section (if applicable)</li>
          <li>Check the subjects you want to enroll in</li>
          <li>Click <strong>Submit Enrollment</strong></li>
          <li>Wait for admin approval</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
