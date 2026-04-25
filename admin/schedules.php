<?php
require_once '_guard.php';
$page_title = 'Schedules';

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subj_id = intval($_POST['subject_id'] ?? 0);
    $sec_id  = intval($_POST['section_id'] ?? 0);
    $sem_id  = intval($_POST['semester_id'] ?? 0);
    $day     = $_POST['day_of_week'] ?? '';
    $start   = $_POST['start_time'] ?? '';
    $end     = $_POST['end_time'] ?? '';
    $room    = trim($_POST['room'] ?? '');
    $instr   = trim($_POST['instructor'] ?? '');

    if (!$subj_id || !$sec_id || !$sem_id || !$day || !$start || !$end)
        $errors[] = 'Subject, section, semester, day, and times are required.';

    if (!$errors) {
        if ($action === 'add') {
            $s = $conn->prepare("INSERT INTO schedules (subject_id,section_id,semester_id,day_of_week,start_time,end_time,room,instructor) VALUES (?,?,?,?,?,?,?,?)");
            $s->bind_param('iiisssss', $subj_id, $sec_id, $sem_id, $day, $start, $end, $room, $instr);
            $s->execute(); $s->close();
            $_SESSION['msg'] = 'Schedule added!'; $_SESSION['msg_type'] = 'success';
            header('Location: schedules.php'); exit;
        } elseif ($action === 'edit' && $id) {
            $s = $conn->prepare("UPDATE schedules SET subject_id=?,section_id=?,semester_id=?,day_of_week=?,start_time=?,end_time=?,room=?,instructor=? WHERE id=?");
            $s->bind_param('iiisssssi', $subj_id, $sec_id, $sem_id, $day, $start, $end, $room, $instr, $id);
            $s->execute(); $s->close();
            $_SESSION['msg'] = 'Schedule updated!'; $_SESSION['msg_type'] = 'success';
            header('Location: schedules.php'); exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM schedules WHERE id=$id");
    $_SESSION['msg'] = 'Schedule deleted.'; $_SESSION['msg_type'] = 'success';
    header('Location: schedules.php'); exit;
}

$subjects  = $conn->query("SELECT * FROM subjects ORDER BY name");
$sections  = $conn->query("SELECT sec.*, c.name course_name FROM sections sec JOIN courses c ON c.id=sec.course_id ORDER BY sec.name");
$semesters = $conn->query("SELECT * FROM semesters ORDER BY school_year DESC");
$days      = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

$filter_sem = intval($_GET['semester_id'] ?? 0);
$filter_sec = intval($_GET['section_id'] ?? 0);
$where_parts = [];
if ($filter_sem) $where_parts[] = "sch.semester_id=$filter_sem";
if ($filter_sec) $where_parts[] = "sch.section_id=$filter_sec";
$where = $where_parts ? 'WHERE '.implode(' AND ', $where_parts) : '';

$schedules = $conn->query("
    SELECT sch.*, subj.code subj_code, subj.name subj_name,
           sec.name sec_name, sem.name sem_name, sem.school_year
    FROM schedules sch
    JOIN subjects subj ON subj.id=sch.subject_id
    JOIN sections sec   ON sec.id=sch.section_id
    JOIN semesters sem  ON sem.id=sch.semester_id
    $where
    ORDER BY FIELD(sch.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), sch.start_time
");

$edit_sched = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM schedules WHERE id=?");
    $r->bind_param('i', $id); $r->execute();
    $edit_sched = $r->get_result()->fetch_assoc(); $r->close();
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Schedules</h1><p>Manage class schedules</p></div>
  <a href="schedules.php?action=add" class="btn btn-primary">+ Add Schedule</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card mb-3">
  <div class="card-header">
    <span class="card-title"><?= $action==='add'?'Add Schedule':'Edit Schedule' ?></span>
    <a href="schedules.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <div class="card-body">
    <form method="POST" data-validate>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Subject <span>*</span></label>
          <select name="subject_id" class="form-control" required>
            <option value="">-- Select Subject --</option>
            <?php $subjects->data_seek(0); while($s=$subjects->fetch_assoc()): ?>
            <option value="<?= $s['id'] ?>" <?= (($edit_sched['subject_id']??0)==$s['id'])?'selected':'' ?>><?= htmlspecialchars($s['code'].' — '.$s['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Section <span>*</span></label>
          <select name="section_id" class="form-control" required>
            <option value="">-- Select Section --</option>
            <?php $sections->data_seek(0); while($s=$sections->fetch_assoc()): ?>
            <option value="<?= $s['id'] ?>" <?= (($edit_sched['section_id']??0)==$s['id'])?'selected':'' ?>><?= htmlspecialchars($s['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Semester <span>*</span></label>
          <select name="semester_id" class="form-control" required>
            <option value="">-- Select Semester --</option>
            <?php $semesters->data_seek(0); while($s=$semesters->fetch_assoc()): ?>
            <option value="<?= $s['id'] ?>" <?= (($edit_sched['semester_id']??0)==$s['id'])?'selected':'' ?>><?= htmlspecialchars($s['name'].' '.$s['school_year']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Day <span>*</span></label>
          <select name="day_of_week" class="form-control" required>
            <option value="">-- Select Day --</option>
            <?php foreach($days as $d): ?>
            <option value="<?= $d ?>" <?= (($edit_sched['day_of_week']??'')===$d)?'selected':'' ?>><?= $d ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Start Time <span>*</span></label>
          <input type="time" name="start_time" class="form-control" required value="<?= htmlspecialchars($edit_sched['start_time'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">End Time <span>*</span></label>
          <input type="time" name="end_time" class="form-control" required value="<?= htmlspecialchars($edit_sched['end_time'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Room</label>
          <input type="text" name="room" class="form-control" value="<?= htmlspecialchars($edit_sched['room'] ?? '') ?>" placeholder="e.g. Room 101">
        </div>
        <div class="form-group">
          <label class="form-label">Instructor</label>
          <input type="text" name="instructor" class="form-control" value="<?= htmlspecialchars($edit_sched['instructor'] ?? '') ?>" placeholder="e.g. Prof. Santos">
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><?= $action==='add'?'Add Schedule':'Update Schedule' ?></button>
      <a href="schedules.php" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Filter -->
<div class="card" style="margin-bottom:16px;">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div>
        <label class="form-label" style="margin-bottom:4px;">Semester</label>
        <select name="semester_id" class="form-control" style="min-width:180px;">
          <option value="0">All Semesters</option>
          <?php $semesters->data_seek(0); while($s=$semesters->fetch_assoc()): ?>
          <option value="<?= $s['id'] ?>" <?= $filter_sem==$s['id']?'selected':'' ?>><?= htmlspecialchars($s['name'].' '.$s['school_year']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div>
        <label class="form-label" style="margin-bottom:4px;">Section</label>
        <select name="section_id" class="form-control" style="min-width:160px;">
          <option value="0">All Sections</option>
          <?php $sections->data_seek(0); while($s=$sections->fetch_assoc()): ?>
          <option value="<?= $s['id'] ?>" <?= $filter_sec==$s['id']?'selected':'' ?>><?= htmlspecialchars($s['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <a href="schedules.php" class="btn btn-secondary btn-sm">Clear</a>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><span class="card-title">All Schedules</span></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Subject</th><th>Section</th><th>Day</th><th>Time</th><th>Room</th><th>Instructor</th><th>Semester</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while ($s=$schedules->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><span class="badge badge-info"><?= htmlspecialchars($s['subj_code']) ?></span><br><small><?= htmlspecialchars($s['subj_name']) ?></small></td>
        <td><?= htmlspecialchars($s['sec_name']) ?></td>
        <td><strong><?= $s['day_of_week'] ?></strong></td>
        <td><?= date('h:i A', strtotime($s['start_time'])).' – '.date('h:i A', strtotime($s['end_time'])) ?></td>
        <td><?= htmlspecialchars($s['room'] ?? '—') ?></td>
        <td><?= htmlspecialchars($s['instructor'] ?? '—') ?></td>
        <td><?= htmlspecialchars($s['sem_name'].' '.$s['school_year']) ?></td>
        <td class="action-btns">
          <a href="schedules.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-warning btn-sm">✏️ <span>Edit</span></a>
          <button onclick="confirmDelete('schedules.php?action=delete&id=<?= $s['id'] ?>','this schedule')" class="btn btn-danger btn-sm">🗑️</button>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
