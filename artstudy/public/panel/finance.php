<?php
require __DIR__ . '/../../includes/bootstrap.php';
$u = require_can('finance', 'r');

$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01', strtotime('-5 months'));
$to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '')   ? $_GET['to']   : date('Y-m-d');

$total = row('SELECT COALESCE(SUM(amount),0) AS s, COUNT(*) AS n, COALESCE(AVG(amount),0) AS avg FROM Payment WHERE payment_date BETWEEN ? AND ?', [$from, $to]);
$byMonth = rows("SELECT to_char(date_trunc('month', payment_date), 'YYYY-MM') AS m, SUM(amount) AS s FROM Payment WHERE payment_date BETWEEN ? AND ? GROUP BY 1 ORDER BY 1", [$from, $to]);
$byMethod = rows('SELECT COALESCE(payment_method, \'—\') AS k, SUM(amount) AS s, COUNT(*) AS n FROM Payment WHERE payment_date BETWEEN ? AND ? GROUP BY 1 ORDER BY 2 DESC', [$from, $to]);
$byPurpose = rows('SELECT purpose AS k, SUM(amount) AS s, COUNT(*) AS n FROM Payment WHERE payment_date BETWEEN ? AND ? GROUP BY 1 ORDER BY 2 DESC', [$from, $to]);
$rentCostume = (float)scalar('SELECT COALESCE(SUM(c.rental_price),0) FROM Costume_issue ci JOIN Costume c ON c.id_costume = ci.id_costume WHERE ci.issue_date BETWEEN ? AND ?', [$from, $to]);
$rentItem = (float)scalar('SELECT COALESCE(SUM(i.rental_price),0) FROM Item_issue ii JOIN Item i ON i.id_item = ii.id_item WHERE ii.issue_date BETWEEN ? AND ?', [$from, $to]);
$rental = $rentCostume + $rentItem;

function bars(array $rowsData, string $labelKey = 'k'): void
{
    $max = max(array_map(fn($r) => (float)$r['s'], $rowsData) ?: [1]);
    echo '<div class="bars">';
    foreach ($rowsData as $r) {
        $label = $labelKey === 'm' ? months_ru()[(int)substr($r['m'], 5, 2)] . ' ' . substr($r['m'], 0, 4) : $r['k'];
        $w = $max > 0 ? round((float)$r['s'] / $max * 100) : 0;
        echo '<div class="bar-row"><span>' . e($label) . '</span><div class="bar-track"><div class="bar-fill" style="width:' . $w . '%"></div></div><span class="num" style="text-align:right">' . e(money0($r['s'])) . '</span></div>';
    }
    echo '</div>';
}

render_panel_head('Финансовый отчёт', 'finance');
?>
<div class="ph"><div><h1>Финансовый отчёт</h1><div class="sub">Поступления за выбранный период</div></div>
  <button class="btn ghost small" onclick="window.print()">Печать</button></div>

<form class="toolbar" method="get">
  <input type="date" name="from" value="<?= e($from) ?>" style="width:auto"> —
  <input type="date" name="to" value="<?= e($to) ?>" style="width:auto">
  <button class="btn small" type="submit">Применить</button>
</form>

<div class="stats">
  <div class="stat"><div class="v"><?= e(money0($total['s'])) ?></div><div class="l">всего поступлений</div></div>
  <div class="stat"><div class="v"><?= (int)$total['n'] ?></div><div class="l">платежей</div></div>
  <div class="stat"><div class="v"><?= e(money0($total['avg'])) ?></div><div class="l">средний платёж</div></div>
  <div class="stat"><div class="v"><?= e(money0($rental)) ?></div><div class="l">стоимость проката (выдачи)</div></div>
</div>

<div class="two-col">
  <div class="panel-box"><h2>По месяцам</h2><?php $byMonth ? bars($byMonth, 'm') : print('<p class="muted">Нет данных</p>'); ?></div>
  <div class="panel-box"><h2>По способам оплаты</h2><?php $byMethod ? bars($byMethod) : print('<p class="muted">Нет данных</p>'); ?></div>
  <div class="panel-box"><h2>По назначению</h2><?php $byPurpose ? bars($byPurpose) : print('<p class="muted">Нет данных</p>'); ?></div>
  <div class="panel-box"><h2>Прокат за период</h2>
    <dl class="kv">
      <dt>Костюмы</dt><dd><?= e(money0($rentCostume)) ?></dd>
      <dt>Реквизит</dt><dd><?= e(money0($rentItem)) ?></dd>
      <dt>Итого</dt><dd><strong><?= e(money0($rental)) ?></strong></dd>
    </dl>
    <p class="muted small" style="margin:1rem 0 0">Сумма проката по выданным костюмам и реквизиту; фактические оплаты учитываются в платежах.</p>
  </div>
</div>
<?php render_panel_foot();
