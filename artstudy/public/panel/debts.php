<?php
require __DIR__ . '/../../includes/bootstrap.php';
$u = require_can('debts', 'r');
$fee = (float)$GLOBALS['config']['monthly_fee'];

$month = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
$only = ($_GET['only'] ?? '1') === '1';

$data = rows("SELECT s.id_student, s.fullname, g.group_name,
                     COALESCE((SELECT SUM(p.amount) FROM Payment p WHERE p.id_student = s.id_student AND p.purpose ILIKE 'Абонемент%'
                               AND to_char(p.payment_date, 'YYYY-MM') = :m), 0) AS paid,
                     (SELECT MAX(p.payment_date) FROM Payment p WHERE p.id_student = s.id_student) AS last_payment
              FROM Student s LEFT JOIN \"Group\" g ON g.id_group = s.id_group
              ORDER BY s.fullname", ['m' => $month]);
$rows = []; $sum = 0.0;
foreach ($data as $r) {
    $r['debt'] = max($fee - (float)$r['paid'], 0);
    if (!$only || $r['debt'] > 0) $rows[] = $r;
    $sum += $r['debt'];
}
usort($rows, fn($a, $b) => $b['debt'] <=> $a['debt']);
$canPay = can('payments', 'c');

render_panel_head('Задолженности', 'debts');
?>
<div class="ph">
  <div><h1>Задолженности</h1><div class="sub">Абонемент: <?= e(money0($fee)) ?> в месяц · общий долг за период: <strong><?= e(money0($sum)) ?></strong></div></div>
</div>
<form class="toolbar" method="get">
  <input type="month" name="m" value="<?= e($month) ?>" onchange="this.form.submit()" style="width:auto">
  <select name="only" onchange="this.form.submit()" style="width:auto">
    <option value="1" <?= $only ? 'selected' : '' ?>>Только должники</option>
    <option value="0" <?= !$only ? 'selected' : '' ?>>Все студенты</option>
  </select>
</form>
<div class="tbl-wrap"><table class="tbl">
  <thead>
    <tr>
      <th>Студент</th>
      <th>Группа</th>
      <th>Последний платёж</th>
      <th class="num">Оплачено</th>
      <th class="num">Долг</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">Задолженностей нет</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['fullname']) ?></td><td><?= e($r['group_name'] ?? '—') ?></td><td><?= e(fdate($r['last_payment'])) ?></td>
      <td class="num"><?= e(money0($r['paid'])) ?></td>
      <td class="num"><?= $r['debt'] > 0 ? '<span class="badge bad">' . e(money0($r['debt'])) . '</span>' : '<span class="badge ok">0 ₽</span>' ?></td>
      <td class="actions"><?php if ($canPay && $r['debt'] > 0): ?><a href="<?= e(url('panel/edit.php?e=payments&pre_id_student=' . (int)$r['id_student'] . '&pre_amount=' . (int)$r['debt'] . '&pre_purpose=' . urlencode('Абонемент на месяц'))) ?>">Принять платёж</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php render_panel_foot();
