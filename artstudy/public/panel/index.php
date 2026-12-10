<?php
require __DIR__ . '/../../includes/bootstrap.php';
$u = require_staff();
$role = $u['role'];
$fee = (float)$GLOBALS['config']['monthly_fee'];

$stats = [];
if (can('students', 'r')) $stats[] = [(int)scalar('SELECT COUNT(*) FROM Student'), 'студентов', ''];
if (can('groups', 'r'))   $stats[] = [(int)scalar('SELECT COUNT(*) FROM "Group"'), 'групп', ''];
if (can('lessons', 'r')) {
    if ($role === 'teacher') {
        $stats[] = [(int)scalar("SELECT COUNT(*) FROM Lesson WHERE id_employee = ? AND lesson_date >= now() AND lesson_date < now() + interval '7 days'", [$u['id_employee']]), 'моих занятий на неделе', ''];
    } else {
        $stats[] = [(int)scalar("SELECT COUNT(*) FROM Lesson WHERE lesson_date >= now() AND lesson_date < now() + interval '7 days'"), 'занятий на неделе', ''];
    }
}
if (can('performances', 'r')) $stats[] = [(int)scalar('SELECT COUNT(*) FROM Performance WHERE performance_date >= now()'), 'предстоящих спектаклей', ''];
if (can('payments', 'r')) {
    $stats[] = [money0(scalar("SELECT COALESCE(SUM(amount),0) FROM Payment WHERE date_trunc('month', payment_date) = date_trunc('month', CURRENT_DATE)")), 'поступлений за месяц', ''];
    $debtors = (int)scalar("SELECT COUNT(*) FROM Student s WHERE COALESCE((SELECT SUM(amount) FROM Payment p WHERE p.id_student = s.id_student AND p.purpose ILIKE 'Абонемент%'
                            AND date_trunc('month', p.payment_date) = date_trunc('month', CURRENT_DATE)), 0) < ?", [$fee]);
    $stats[] = [$debtors, 'студентов с задолженностью', $debtors ? 'alert' : ''];
}
if (can('costume_issues', 'r')) {
    $over = (int)scalar('SELECT COUNT(*) FROM Costume_issue WHERE actual_return_date IS NULL AND planned_return_date < CURRENT_DATE')
          + (int)scalar('SELECT COUNT(*) FROM Item_issue WHERE actual_return_date IS NULL AND planned_return_date < CURRENT_DATE');
    $stats[] = [$over, 'просроченных возвратов', $over ? 'alert' : ''];
}

$lessons = [];
if (can('lessons', 'r')) {
    $params = []; $w = '';
    if ($role === 'teacher') { $w = 'AND l.id_employee = ?'; $params[] = $u['id_employee']; }
    $lessons = rows("SELECT l.id_lesson, l.lesson_date, l.topic, l.room_number, e.fullname AS teacher,
                            (SELECT string_agg(g.group_name, ', ') FROM \"Group\" g WHERE g.id_lesson = l.id_lesson) AS groups
                     FROM Lesson l LEFT JOIN Employee e ON e.id_employee = l.id_employee
                     WHERE l.lesson_date >= date_trunc('day', now()) $w ORDER BY l.lesson_date LIMIT 6", $params);
}
$shows = can('performances', 'r') ? rows('SELECT performance_name, performance_date, ticket_price FROM Performance WHERE performance_date >= now() ORDER BY performance_date LIMIT 4') : [];
$overdue = [];
if (can('costume_issues', 'r')) {
    $overdue = rows("SELECT * FROM (
        SELECT c.costume_name AS thing, s.fullname AS student, ci.planned_return_date AS due FROM Costume_issue ci JOIN Costume c ON c.id_costume = ci.id_costume JOIN Student s ON s.id_student = ci.id_student WHERE ci.actual_return_date IS NULL AND ci.planned_return_date < CURRENT_DATE
        UNION ALL
        SELECT i.item_name, s.fullname, ii.planned_return_date FROM Item_issue ii JOIN Item i ON i.id_item = ii.id_item JOIN Student s ON s.id_student = ii.id_student WHERE ii.actual_return_date IS NULL AND ii.planned_return_date < CURRENT_DATE
      ) x ORDER BY due LIMIT 6");
}

$quick = [
    'admin'       => [['Добавить студента', 'panel/edit.php?e=students', 'students'], ['Новое занятие', 'panel/edit.php?e=lessons', 'lessons'], ['Пользователи', 'panel/list.php?e=users', 'users']],
    'director'    => [['Финансовый отчёт', 'panel/finance.php', 'finance'], ['Задолженности', 'panel/debts.php', 'debts'], ['Группы', 'panel/list.php?e=groups', 'groups']],
    'coordinator' => [['Новое занятие', 'panel/edit.php?e=lessons', 'lessons'], ['Добавить студента', 'panel/edit.php?e=students', 'students'], ['Новый спектакль', 'panel/edit.php?e=performances', 'performances'], ['Распределить роли', 'panel/edit.php?e=cast', 'cast']],
    'teacher'     => [['Отметить посещаемость', 'panel/attendance.php', 'attendance'], ['Расписание занятий', 'panel/list.php?e=lessons', 'lessons']],
    'accountant'  => [['Принять платёж', 'panel/edit.php?e=payments', 'payments'], ['Задолженности', 'panel/debts.php', 'debts'], ['Финансовый отчёт', 'panel/finance.php', 'finance']],
    'costumer'    => [['Выдать костюм', 'panel/edit.php?e=costume_issues', 'costume_issues'], ['Выдать реквизит', 'panel/edit.php?e=item_issues', 'item_issues'], ['Просроченные', 'panel/list.php?e=costume_issues&status=overdue', 'costume_issues']],
][$role] ?? [];

render_panel_head('Обзор', 'dashboard');
?>
<div class="ph">
  <div><h1>Здравствуйте, <?= e(explode(' ', $u['name'])[1] ?? $u['name']) ?></h1>
  <div class="sub"><?= e(ROLE_LABELS[$role]) ?> · <?= e(fdate_long(date('Y-m-d')) . ' ' . date('Y')) ?></div></div>
</div>

<?php if ($quick): ?>
<div class="toolbar">
  <?php foreach ($quick as [$lab, $href, $ek]): if (!can($ek, 'r')) continue; ?>
    <a class="btn ghost small" href="<?= e(url($href)) ?>"><?= e($lab) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="stats">
  <?php foreach ($stats as [$v, $l, $cls]): ?>
    <div class="stat <?= e($cls) ?>"><div class="v"><?= e($v) ?></div><div class="l"><?= e($l) ?></div></div>
  <?php endforeach; ?>
</div>

<div class="two-col">
  <?php if (can('lessons', 'r')): ?>
  <div class="panel-box">
    <h2><?= $role === 'teacher' ? 'Мои ближайшие занятия' : 'Ближайшие занятия' ?></h2>
    <?php if ($lessons): ?>
      <?php foreach ($lessons as $l): ?>
        <div style="padding:.6rem 0;border-top:1px solid var(--line)">
          <strong><?= e($l['topic']) ?></strong>
          <div class="muted small"><?= e(fdatetime($l['lesson_date'])) ?> · ауд. <?= (int)$l['room_number'] ?><?= $l['groups'] ? ' · ' . e($l['groups']) : '' ?></div>
        </div>
      <?php endforeach; ?>
    <?php else: ?><p class="muted" style="margin:0">Занятий в расписании нет.</p><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($shows): ?>
  <div class="panel-box">
    <h2>Афиша</h2>
    <?php foreach ($shows as $s): ?>
      <div style="padding:.6rem 0;border-top:1px solid var(--line);display:flex;justify-content:space-between;gap:1rem">
        <div><strong><?= e($s['performance_name']) ?></strong><div class="muted small"><?= e(fdatetime($s['performance_date'])) ?></div></div>
        <span class="tag"><?= e(money0($s['ticket_price'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($overdue): ?>
  <div class="panel-box">
    <h2>Просроченные возвраты</h2>
    <?php foreach ($overdue as $o): ?>
      <div style="padding:.6rem 0;border-top:1px solid var(--line);display:flex;justify-content:space-between;gap:1rem">
        <div><strong><?= e($o['thing']) ?></strong><div class="muted small"><?= e($o['student']) ?></div></div>
        <span class="badge bad">до <?= e(fdate($o['due'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php render_panel_foot();
