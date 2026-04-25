<?php
require_once '_guard.php';
$page_title = 'Class Schedule';
$sid = $_SESSION['student_id'];

// Student info (course, year, section)
$student = $conn->query("SELECT s.*, c.name course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.id=$sid")->fetch_assoc();

// Active semester
$active_sem = $conn->query("SELECT * FROM semesters WHERE status='active' LIMIT 1")->fetch_assoc();

$schedule_by_day = [];
$enr_info = null;

if ($active_sem) {
    $enr_info = $conn->query("
        SELECT e.*, sec.name section_name
        FROM enrollments e
        LEFT JOIN sections sec ON sec.id=e.section_id
        WHERE e.student_id=$sid AND e.semester_id={$active_sem['id']}
        LIMIT 1
    ")->fetch_assoc();

    if ($enr_info && $enr_info['section_id']) {
        // Get schedules for enrolled subjects in their section
        $enrolled_subjs = $conn->query("SELECT subject_id FROM enrollment_subjects WHERE enrollment_id={$enr_info['id']}");
        $subj_ids = [];
        while($r=$enrolled_subjs->fetch_assoc()) $subj_ids[] = $r['subject_id'];

        if ($subj_ids) {
            $in_list = implode(',', $subj_ids);
            $scheds = $conn->query("
                SELECT sch.*, subj.code, subj.name subj_name, subj.units
                FROM schedules sch
                JOIN subjects subj ON subj.id=sch.subject_id
                WHERE sch.subject_id IN ($in_list)
                  AND sch.section_id={$enr_info['section_id']}
                  AND sch.semester_id={$active_sem['id']}
                ORDER BY FIELD(sch.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), sch.start_time
            ");
            while ($r=$scheds->fetch_assoc()) {
                $schedule_by_day[$r['day_of_week']][] = $r;
            }
        }
    } elseif ($enr_info) {
        // No section — just show by subject's course section schedules if any
        $enrolled_subjs = $conn->query("SELECT subject_id FROM enrollment_subjects WHERE enrollment_id={$enr_info['id']}");
        $subj_ids = [];
        while($r=$enrolled_subjs->fetch_assoc()) $subj_ids[] = $r['subject_id'];
        if ($subj_ids) {
            $in_list = implode(',', $subj_ids);
            $scheds = $conn->query("
                SELECT sch.*, subj.code, subj.name subj_name, subj.units
                FROM schedules sch
                JOIN subjects subj ON subj.id=sch.subject_id
                WHERE sch.subject_id IN ($in_list)
                  AND sch.semester_id={$active_sem['id']}
                ORDER BY FIELD(sch.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), sch.start_time
            ");
            while ($r=$scheds->fetch_assoc()) {
                $schedule_by_day[$r['day_of_week']][] = $r;
            }
        }
    }
}

$days_order = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$day_abbr   = ['Monday'=>'Mon','Tuesday'=>'Tue','Wednesday'=>'Wed','Thursday'=>'Thu','Friday'=>'Fri','Saturday'=>'Sat','Sunday'=>'Sun'];
$day_colors = ['Monday'=>'blue','Tuesday'=>'green','Wednesday'=>'amber','Thursday'=>'danger','Friday'=>'cyan','Saturday'=>'purple','Sunday'=>'muted'];

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>Class Schedule</h1><p>Your class schedule for the current semester</p></div>
  <?php if($active_sem): ?>
  <span class="badge badge-success">● <?= htmlspecialchars($active_sem['name'].' '.$active_sem['school_year']) ?></span>
  <?php endif; ?>
</div>

<?php if (!$active_sem): ?>
<div class="card"><div class="card-body">
  <div class="empty-state"><h3>No Active Semester</h3><p>Schedule is not available at this time.</p></div>
</div></div>
<?php elseif (!$enr_info): ?>
<div class="card"><div class="card-body">
  <div class="empty-state"><h3>Not Enrolled</h3><p>You're not enrolled this semester. <a href="enroll.php">Enroll now →</a></p></div>
</div></div>
<?php elseif (empty($schedule_by_day)): ?>
<div class="card"><div class="card-body">
  <div class="empty-state"><h3>No Schedule Available</h3><p>Schedules have not been posted yet. Please check back later.</p></div>
</div></div>
<?php else: ?>

<!-- Section badge -->
<?php if($enr_info['section_name']): ?>
<div class="alert alert-info" style="margin-bottom:20px;">
   Section: <strong><?= htmlspecialchars($enr_info['section_name']) ?></strong>
</div>
<?php endif; ?>

<!-- Weekly view -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;">
  <?php foreach ($days_order as $day): ?>
  <?php if (!isset($schedule_by_day[$day])) continue; ?>
  <div class="card">
    <div class="card-header" style="background:<?php
      $colors=['Monday'=>'#eff6ff','Tuesday'=>'#f0fdf4','Wednesday'=>'#fffbeb','Thursday'=>'#fef2f2','Friday'=>'#ecfeff','Saturday'=>'#f5f3ff','Sunday'=>'#f8fafc'];
      echo $colors[$day]??'#f8fafc';
    ?>;">
      <span class="card-title"><?= $day ?></span>
      <span style="font-size:12px;color:#94a3b8;"><?= count($schedule_by_day[$day]) ?> class<?= count($schedule_by_day[$day])>1?'es':'' ?></span>
    </div>
    <div class="card-body" style="padding:12px 16px;display:flex;flex-direction:column;gap:10px;">
      <?php foreach ($schedule_by_day[$day] as $sched): ?>
      <div class="schedule-item day-<?= $day_abbr[$day] ?>">
        <div>
          <div class="schedule-subj"><?= htmlspecialchars($sched['subj_name']) ?></div>
          <div class="schedule-meta">
            <span class="badge badge-info" style="font-size:10px;"><?= htmlspecialchars($sched['code']) ?></span>
            <?php if($sched['instructor']): ?>
            &bull; <?= htmlspecialchars($sched['instructor']) ?>
            <?php endif; ?>
          </div>
        </div>
        <div>
          <div class="schedule-time"><?= date('h:i A', strtotime($sched['start_time'])) ?></div>
          <div class="schedule-time"><?= date('h:i A', strtotime($sched['end_time'])) ?></div>
          <?php if($sched['room']): ?>
          <div class="schedule-room"> <?= htmlspecialchars($sched['room']) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Table view -->
<div class="card mt-2" style="margin-top:24px;">
  <div class="card-header"><span class="card-title">Full Schedule Table</span></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>Day</th><th>Subject</th><th>Code</th><th>Time</th><th>Room</th><th>Instructor</th></tr></thead>
      <tbody>
      <?php foreach ($days_order as $day): ?>
      <?php if (!isset($schedule_by_day[$day])) continue; ?>
      <?php foreach ($schedule_by_day[$day] as $sched): ?>
      <tr>
        <td><strong><?= $day ?></strong></td>
        <td><?= htmlspecialchars($sched['subj_name']) ?></td>
        <td><span class="badge badge-info"><?= htmlspecialchars($sched['code']) ?></span></td>
        <td><?= date('h:i A', strtotime($sched['start_time'])) ?> – <?= date('h:i A', strtotime($sched['end_time'])) ?></td>
        <td><?= htmlspecialchars($sched['room'] ?? '—') ?></td>
        <td><?= htmlspecialchars($sched['instructor'] ?? '—') ?></td>
      </tr>
      <?php endforeach; ?>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
