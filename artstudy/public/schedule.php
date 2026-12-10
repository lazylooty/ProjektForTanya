<?php
require __DIR__ . '/../includes/bootstrap.php';

$type = $_GET['type'] ?? 'all';
if (!in_array($type, ['all', 'lessons', 'shows'], true)) $type = 'all';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d');
$to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '')   ? $_GET['to']   : date('Y-m-d', strtotime('+30 days'));
if ($to < $from) [$from, $to] = [$to, $from];

$events = [];
if ($type !== 'shows') {
    $lessons = rows("SELECT l.id_lesson, l.lesson_date AS dt, l.topic, l.room_number, e.fullname AS teacher,
                            (SELECT string_agg(g.group_name, ', ' ORDER BY g.group_name) FROM \"Group\" g WHERE g.id_lesson = l.id_lesson) AS groups
                     FROM Lesson l LEFT JOIN Employee e ON e.id_employee = l.id_employee
                     WHERE l.lesson_date >= ?::date AND l.lesson_date < (?::date + 1) ORDER BY l.lesson_date", [$from, $to]);
    foreach ($lessons as $l) {
        $parts = [];
        if ($l['groups']) $parts[] = 'группа ' . $l['groups'];
        if ($l['teacher']) $parts[] = $l['teacher'];
        $parts[] = 'ауд. ' . $l['room_number'];
        $events[] = ['dt' => $l['dt'], 'kind' => 'Занятие', 'title' => $l['topic'], 'meta' => implode(', ', $parts), 'accent' => false];
    }
}
if ($type !== 'lessons') {
    $shows = rows("SELECT p.performance_name, p.performance_date AS dt, p.description, p.ticket_price, d.direction_name
                   FROM Performance p LEFT JOIN Activity_directions d ON d.id_direction = p.direction_id
                   WHERE p.performance_date >= ?::date AND p.performance_date < (?::date + 1) ORDER BY p.performance_date", [$from, $to]);
    foreach ($shows as $s) {
        $meta = ($s['direction_name'] ? $s['direction_name'] . ', ' : '') . 'билет ' . money0($s['ticket_price']) . '.'
              . ($s['description'] ? ' ' . $s['description'] : '');
        $events[] = ['dt' => $s['dt'], 'kind' => 'Спектакль', 'title' => $s['performance_name'], 'meta' => $meta, 'accent' => true];
    }
}
usort($events, fn($a, $b) => strcmp($a['dt'], $b['dt']));

function sched_url(string $type, string $from, string $to): string
{
    return url('schedule.php?' . http_build_query(['type' => $type, 'from' => $from, 'to' => $to]));
}

render_head('Расписание', 'schedule');
?>
<main class="wrap">
  <div class="page-head split">
    <h1>Расписание</h1>
    <p>Занятия и спектакли студии. Выберите период, чтобы увидеть, что происходит в зале.</p>
  </div>

  <div class="schedule-bar">
    <form class="finder light two" method="get">
      <input type="hidden" name="type" value="<?= e($type) ?>">
      <label class="finder-cell"><span>С даты</span><input type="date" name="from" value="<?= e($from) ?>"></label>
      <label class="finder-cell"><span>По дату</span><input type="date" name="to" value="<?= e($to) ?>"></label>
      <button class="finder-go" type="submit">Показать</button>
    </form>
    <div class="tabs">
      <a class="<?= $type === 'all' ? 'on' : '' ?>" href="<?= e(sched_url('all', $from, $to)) ?>">Всё</a>
      <a class="<?= $type === 'lessons' ? 'on' : '' ?>" href="<?= e(sched_url('lessons', $from, $to)) ?>">Занятия</a>
      <a class="<?= $type === 'shows' ? 'on' : '' ?>" href="<?= e(sched_url('shows', $from, $to)) ?>">Спектакли</a>
    </div>
  </div>

  <?php if ($events): ?>
    <ul class="events">
      <?php foreach ($events as $ev): $t = strtotime($ev['dt']); ?>
        <li class="event <?= $ev['accent'] ? 'show' : '' ?>">
          <div class="day"><?= (int)date('j', $t) ?><small><?= e(months_ru()[(int)date('n', $t)] . ', ' . ftime($ev['dt'])) ?></small></div>
          <div class="what"><h3><?= e($ev['title']) ?></h3><p><?= e($ev['meta']) ?></p></div>
          <div class="tag-col"><span class="tag <?= $ev['accent'] ? 'accent' : '' ?>"><?= e($ev['kind']) ?></span></div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <div class="empty-state" style="margin-top:1.6rem">
      <p>На выбранный период ничего не запланировано. Расширьте даты или выберите «Всё».</p>
      <a class="btn" href="<?= e(sched_url('all', date('Y-m-d'), date('Y-m-d', strtotime('+30 days')))) ?>">Показать ближайшие 30 дней</a>
    </div>
  <?php endif; ?>
</main>
<?php render_foot();
