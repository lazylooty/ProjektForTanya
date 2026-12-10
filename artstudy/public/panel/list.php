<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/crud.php';

$ent = ent($_GET['e'] ?? '');
$key = $ent['key'];
require_can($key, 'r');

if (is_post() && ($_POST['do'] ?? '') === 'delete') {
    csrf_check();
    require_can($key, 'd');
    try {
        q("DELETE FROM {$ent['table']} WHERE {$ent['pk']} = ?", [(int)$_POST['id']]);
        if (!empty($ent['after'])) ($ent['after'])();
        flash('success', 'Запись удалена.');
    } catch (PDOException $ex) {
        flash('error', db_error_message($ex));
    }
    redirect('panel/list.php?e=' . $key);
}

if (is_post() && ($_POST['do'] ?? '') === 'return') {
    csrf_check();
    require_can($key, 'u');
    q("UPDATE {$ent['table']} SET actual_return_date = CURRENT_DATE WHERE {$ent['pk']} = ? AND actual_return_date IS NULL", [(int)$_POST['id']]);
    flash('success', 'Возврат зафиксирован.');
    redirect('panel/list.php?e=' . $key);
}


if (is_post() && ($_POST['do'] ?? '') === 'unreturn' && !empty($ent['issue_of'])) {
    csrf_check();
    require_can($key, 'u');
    [$itable, $ipk, $ifk] = $ent['issue_of'];
    $iid = (int)$_POST['id'];
    $thing = (int)scalar("SELECT $ifk FROM $itable WHERE $ipk = ?", [$iid]);
    if (scalar("SELECT 1 FROM $itable WHERE $ifk = ? AND actual_return_date IS NULL AND $ipk <> ?", [$thing, $iid])) {
        flash('error', 'Отменить возврат нельзя: этот предмет уже выдан снова и ещё не возвращён.');
    } else {
        q("UPDATE $itable SET actual_return_date = NULL WHERE $ipk = ?", [$iid]);
        flash('success', 'Возврат отменён: предмет снова числится на руках.');
    }
    redirect('panel/list.php?e=' . $key);
}


if (is_post() && ($_POST['do'] ?? '') === 'return_thing' && !empty($ent['issue_of_thing'])) {
    csrf_check();
    [$issueEntity, $itable, $ifk] = $ent['issue_of_thing'];
    require_can($issueEntity, 'u');
    q("UPDATE $itable SET actual_return_date = CURRENT_DATE WHERE $ifk = ? AND actual_return_date IS NULL", [(int)$_POST['id']]);
    flash('success', 'Возврат зафиксирован: предмет снова на складе.');
    redirect('panel/list.php?e=' . $key);
}


$search = trim((string)($_GET['q'] ?? ''));
$status = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 20;

$where = []; $params = [];
if ($search !== '' && !empty($ent['search'])) {
    $parts = [];
    foreach ($ent['search'] as $col) { $parts[] = "CAST($col AS TEXT) ILIKE ?"; $params[] = '%' . $search . '%'; }
    $where[] = '(' . implode(' OR ', $parts) . ')';
}
if (!empty($ent['returnable'])) {
    $ac = $key === 'costume_issues' ? 'ci.actual_return_date' : 'ii.actual_return_date';
    $pc = $key === 'costume_issues' ? 'ci.planned_return_date' : 'ii.planned_return_date';
    if ($status === 'out')     $where[] = "$ac IS NULL";
    if ($status === 'overdue') $where[] = "$ac IS NULL AND $pc < CURRENT_DATE";
    if ($status === 'back')    $where[] = "$ac IS NOT NULL";
}
$wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total = (int)scalar("SELECT COUNT(*) FROM ({$ent['select']}$wsql) c", $params);
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$data = rows("{$ent['select']}$wsql ORDER BY {$ent['order']} LIMIT $per OFFSET " . (($page - 1) * $per), $params);

$pk = array_key_exists('id', $data[0] ?? []) ? 'id' : $ent['pk'];

function qs(array $over = []): string
{
    return '?' . http_build_query(array_filter(array_merge($_GET, $over), fn($v) => $v !== '' && $v !== null));
}

$canC = can($key, 'c'); $canU = can($key, 'u'); $canD = can($key, 'd');
$menuKey = $key === 'cast' ? 'cast' : $key;
render_panel_head($ent['title'], $menuKey);
?>
<div class="ph">
  <div><h1><?= e($ent['title']) ?></h1><div class="sub"><?= $total ?> <?= $total === 1 ? 'запись' : 'записей' ?></div></div>
  <?php if ($canC): ?><a class="btn" href="<?= e(url('panel/edit.php?e=' . $key)) ?>">+ Добавить</a><?php endif; ?>
</div>

<form class="toolbar" method="get">
  <input type="hidden" name="e" value="<?= e($key) ?>">
  <input type="search" name="q" value="<?= e($search) ?>" placeholder="Поиск…">
  <?php if (!empty($ent['returnable'])): ?>
    <select name="status" onchange="this.form.submit()">
      <option value="">Все выдачи</option>
      <option value="out" <?= $status === 'out' ? 'selected' : '' ?>>На руках</option>
      <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>Просроченные</option>
      <option value="back" <?= $status === 'back' ? 'selected' : '' ?>>Возвращённые</option>
    </select>
  <?php endif; ?>
  <button class="btn ghost small" type="submit">Найти</button>
  <?php if ($search !== '' || $status !== ''): ?><a class="btn ghost small" href="<?= e(url('panel/list.php?e=' . $key)) ?>">Сбросить</a><?php endif; ?>
</form>

<div class="tbl-wrap">
<table class="tbl">
  <thead><tr>
    <?php foreach ($ent['columns'] as $col): $fmt = $col[1] ?? null; ?>
      <th class="<?= in_array($fmt, ['money'], true) ? 'num' : '' ?>"><?= e($col[0]) ?></th>
    <?php endforeach; ?>
    <th></th>
  </tr></thead>
  <tbody>
  <?php if (!$data): ?>
    <tr><td class="empty" colspan="<?= count($ent['columns']) + 1 ?>">Ничего не найдено</td></tr>
  <?php endif; ?>
  <?php foreach ($data as $r): $id = (int)$r[$pk]; ?>
    <tr>
      <?php foreach ($ent['columns'] as $name => $col): $fmt = $col[1] ?? null; ?>
        <td class="<?= $fmt === 'money' ? 'num' : '' ?>"><?= format_cell($r[$name] ?? null, $fmt, $r) ?></td>
      <?php endforeach; ?>
      <td class="actions">
        <?php if (!empty($ent['detail'])): ?><a href="<?= e(url($ent['detail'] . '?id=' . $id)) ?>">Состав</a><?php endif; ?>
        <?php foreach ($ent['row_links'] ?? [] as $lnk): [$lab, $href, $target] = $lnk;
            if (isset($lnk[3]) && !can($lnk[3], $lnk[4] ?? 'r')) continue; ?>
          <a href="<?= e(url(str_replace('{id}', (string)$id, $href))) ?>" target="<?= e($target) ?>"><?= e($lab) ?></a>
        <?php endforeach; ?>
        <?php if (!empty($ent['returnable']) && $canU && empty($r['actual_return_date'])): ?>
          <form method="post" style="display:inline" data-confirm="Принять возврат сегодня?">
            <?= csrf_field() ?><input type="hidden" name="do" value="return"><input type="hidden" name="id" value="<?= $id ?>">
            <button class="link-btn" type="submit">Принять возврат</button>
          </form>
        <?php endif; ?>
        <?php if (!empty($ent['returnable']) && $canU && !empty($r['actual_return_date'])): ?>
          <form method="post" style="display:inline" data-confirm="Отменить возврат? Предмет снова будет числиться на руках у студента.">
            <?= csrf_field() ?><input type="hidden" name="do" value="unreturn"><input type="hidden" name="id" value="<?= $id ?>">
            <button class="link-btn" type="submit">Отменить возврат</button>
          </form>
        <?php endif; ?>
        <?php if (!empty($ent['issue_of_thing']) && is_true($r['issued'] ?? false) && can($ent['issue_of_thing'][0], 'u')): ?>
          <form method="post" style="display:inline" data-confirm="Принять возврат сегодня?">
            <?= csrf_field() ?><input type="hidden" name="do" value="return_thing"><input type="hidden" name="id" value="<?= $id ?>">
            <button class="link-btn" type="submit">Принять возврат</button>
          </form>
        <?php endif; ?>
        <?php if ($canU): ?><a href="<?= e(url('panel/edit.php?e=' . $key . '&id=' . $id)) ?>">Изменить</a><?php endif; ?>
        <?php if ($canD): ?>
          <form method="post" style="display:inline" data-confirm="Удалить запись? Действие необратимо.">
            <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $id ?>">
            <button class="link-btn danger" type="submit">Удалить</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<?php if ($pages > 1): ?>
<div class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <?php if ($i === $page): ?><span class="on"><?= $i ?></span><?php else: ?><a href="<?= e(qs(['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
</div>
<?php endif; ?>
<?php render_panel_foot();
