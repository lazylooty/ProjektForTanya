<?php
require __DIR__ . '/../../includes/bootstrap.php';
$u = require_can('groups', 'r');

$g = row('SELECT g.*, d.direction_name, l.topic, l.lesson_date FROM "Group" g
          LEFT JOIN Activity_directions d ON d.id_direction = g.id_direction LEFT JOIN Lesson l ON l.id_lesson = g.id_lesson
          WHERE g.id_group = ?', [(int)($_GET['id'] ?? 0)]);
if (!$g) { flash('error', 'Группа не найдена.'); redirect('panel/list.php?e=groups'); }

$students = rows('SELECT * FROM Student WHERE id_group = ? ORDER BY fullname', [$g['id_group']]);
$teachers = rows('SELECT e.fullname, gt.is_main_teacher, gt.assignment_date FROM Group_teacher gt JOIN Employee e ON e.id_employee = gt.id_employee
                  WHERE gt.id_group = ? ORDER BY gt.is_main_teacher DESC, e.fullname', [$g['id_group']]);

render_panel_head('Группа ' . $g['group_name'], 'groups');
?>
<div class="ph">
  <div><div class="sub"><a href="<?= e(url('panel/list.php?e=groups')) ?>">← Группы</a></div>
  <h1><?= e($g['group_name']) ?></h1>
  <div class="sub"><?= e($g['direction_name'] ?? '—') ?> · <?= e($g['age_category']) ?> · <?= count($students) ?> из 20 мест</div></div>
  <?php if (can('groups', 'u')): ?><a class="btn ghost small" href="<?= e(url('panel/edit.php?e=groups&id=' . (int)$g['id_group'])) ?>">Изменить</a><?php endif; ?>
</div>
<div class="two-col">
  <div class="panel-box"><h2>Студенты</h2>
    <?php if ($students): foreach ($students as $s): ?>
      <div style="padding:.5rem 0;border-top:1px solid var(--line)"><?= e($s['fullname']) ?> <span class="muted small">· <?= e(fdate($s['birthday'])) ?></span></div>
    <?php endforeach; else: ?><p class="muted" style="margin:0">В группе пока нет студентов.</p><?php endif; ?>
  </div>
  <div>
    <div class="panel-box"><h2>Преподаватели</h2>
      <?php if ($teachers): foreach ($teachers as $t): ?>
        <div style="padding:.5rem 0;border-top:1px solid var(--line)"><?= e($t['fullname']) ?> <?= is_true($t['is_main_teacher']) ? '<span class="badge accent">основной</span>' : '' ?>
          <div class="muted small">назначен <?= e(fdate($t['assignment_date'])) ?></div></div>
      <?php endforeach; else: ?><p class="muted" style="margin:0">Преподаватели не назначены.</p><?php endif; ?>
    </div>
    <div class="panel-box"><h2>Занятие</h2>
      <?= $g['topic'] ? '<strong>' . e($g['topic']) . '</strong><div class="muted small">' . e(fdatetime($g['lesson_date'])) . '</div>' : '<p class="muted" style="margin:0">Занятие не назначено.</p>' ?>
    </div>
  </div>
</div>
<?php render_panel_foot();
