<?php
require __DIR__ . '/../../includes/bootstrap.php';
$u = require_can('attendance', 'r');
$canEdit = can('attendance', 'c') || can('attendance', 'u');
$lid = (int)($_GET['lesson'] ?? 0);

function lesson_allowed(array $u, array $lesson): bool
{
    return $u['role'] !== 'teacher' || (int)$lesson['id_employee'] === (int)$u['id_employee'];
}

function roster(int $lid): array
{
    return rows('SELECT s.id_student, s.fullname, g.group_name, a.status
                 FROM Student s
                 LEFT JOIN "Group" g ON g.id_group = s.id_group
                 LEFT JOIN Attendance a ON a.id_student = s.id_student AND a.id_lesson = :l
                 WHERE s.id_group IN (SELECT id_group FROM "Group" WHERE id_lesson = :l) OR a.id_attendance IS NOT NULL
                 ORDER BY g.group_name, s.fullname', ['l' => $lid]);
}

if ($lid) {
    $lesson = row('SELECT l.*, e.fullname AS teacher FROM Lesson l LEFT JOIN Employee e ON e.id_employee = l.id_employee WHERE l.id_lesson = ?', [$lid]);
    if (!$lesson || !lesson_allowed($u, $lesson)) {
        flash('error', 'Занятие не найдено или недоступно.');
        redirect('panel/attendance.php');
    }
    if (is_post()) {
        csrf_check();
        if (!$canEdit) { http_response_code(403); exit('Нет прав'); }
        $present = array_map('intval', $_POST['present'] ?? []);
        try {
            db()->beginTransaction();
            foreach (roster($lid) as $s) {
                q('INSERT INTO Attendance (status, id_student, id_lesson) VALUES (?, ?, ?)
                   ON CONFLICT (id_student, id_lesson) DO UPDATE SET status = EXCLUDED.status',
                  [in_array((int)$s['id_student'], $present, true) ? 'true' : 'false', $s['id_student'], $lid]);
            }
            db()->commit();
            flash('success', 'Посещаемость сохранена.');
        } catch (PDOException $ex) {
            if (db()->inTransaction()) db()->rollBack();
            flash('error', db_error_message($ex));
        }
        redirect('panel/attendance.php?lesson=' . $lid);
    }
    $students = roster($lid);
    render_panel_head('Посещаемость', 'attendance');
    ?>
    <div class="ph">
      <div><div class="sub"><a href="<?= e(url('panel/attendance.php')) ?>">← Все занятия</a></div>
      <h1><?= e($lesson['topic']) ?></h1>
      <div class="sub"><?= e(fdatetime($lesson['lesson_date'])) ?> · ауд. <?= (int)$lesson['room_number'] ?> · <?= e($lesson['teacher'] ?? '') ?></div></div>
    </div>
    <?php if (!$students): ?>
      <div class="panel-box"><p class="muted" style="margin:0">К этому занятию не привязана ни одна группа со студентами. Привяжите занятие к группе в разделе «Группы».</p></div>
    <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Студент</th><th>Группа</th><th>Присутствовал</th></tr></thead>
        <tbody>
        <?php foreach ($students as $s): ?>
          <tr>
            <td><?= e($s['fullname']) ?></td><td><?= e($s['group_name'] ?? '—') ?></td>
            <td><label class="check"><input type="checkbox" name="present[]" value="<?= (int)$s['id_student'] ?>"
              <?= is_true($s['status']) ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>> <?= $s['status'] === null ? '<span class="muted small">не отмечен</span>' : '' ?></label></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if ($canEdit): ?><div class="form-actions"><button class="btn" type="submit">Сохранить отметки</button></div><?php endif; ?>
    </form>
    <?php endif;
    render_panel_foot();
    exit;
}


$params = []; $w = '';
if ($u['role'] === 'teacher') { $w = 'AND l.id_employee = ?'; $params[] = $u['id_employee']; }
$list = rows("SELECT l.id_lesson, l.lesson_date, l.topic, l.room_number, e.fullname AS teacher,
                     (SELECT string_agg(g.group_name, ', ') FROM \"Group\" g WHERE g.id_lesson = l.id_lesson) AS groups,
                     (SELECT COUNT(*) FROM Attendance a WHERE a.id_lesson = l.id_lesson) AS marked,
                     (SELECT COUNT(*) FROM Attendance a WHERE a.id_lesson = l.id_lesson AND a.status) AS present
              FROM Lesson l LEFT JOIN Employee e ON e.id_employee = l.id_employee
              WHERE l.lesson_date < now() + interval '14 days' $w ORDER BY l.lesson_date DESC LIMIT 40", $params);

render_panel_head('Посещаемость', 'attendance');
?>
<div class="ph"><div><h1>Посещаемость</h1><div class="sub"><?= $u['role'] === 'teacher' ? 'Ваши занятия' : 'Занятия студии' ?> — выберите занятие, чтобы отметить или посмотреть присутствие</div></div></div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Дата и время</th><th>Тема</th><th>Группы</th><th>Преподаватель</th><th>Отметки</th><th></th></tr></thead>
  <tbody>
  <?php if (!$list): ?><tr><td colspan="6" class="empty">Занятий нет</td></tr><?php endif; ?>
  <?php foreach ($list as $l): ?>
    <tr>
      <td><?= e(fdatetime($l['lesson_date'])) ?></td><td><?= e($l['topic']) ?></td><td><?= e($l['groups'] ?? '—') ?></td><td><?= e($l['teacher'] ?? '—') ?></td>
      <td><?= (int)$l['marked'] ? '<span class="badge ok">' . (int)$l['present'] . ' из ' . (int)$l['marked'] . '</span>' : '<span class="badge">нет отметок</span>' ?></td>
      <td class="actions"><a href="<?= e(url('panel/attendance.php?lesson=' . (int)$l['id_lesson'])) ?>"><?= $canEdit ? 'Отметить' : 'Открыть' ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php render_panel_foot();
