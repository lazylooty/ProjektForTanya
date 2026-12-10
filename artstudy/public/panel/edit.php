<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/crud.php';

$ent = ent($_GET['e'] ?? '');
$key = $ent['key'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
require_can($key, $id ? 'u' : 'c');

$current = null;
if ($id) {
    $current = row("SELECT * FROM {$ent['table']} WHERE {$ent['pk']} = ?", [$id]);
    if (!$current) { flash('error', 'Запись не найдена.'); redirect('panel/list.php?e=' . $key); }
}

$locked = [];
foreach ($ent['fields'] as $name => $f) {
    if (empty($f['lock'])) continue;
    if ($id) $locked[$name] = $current[$name] ?? null;
    elseif (isset($_GET['pre_' . $name])) $locked[$name] = $_GET['pre_' . $name];
}

$errors = [];
$warnings = [];
$warn_token = '';
$values = [];
foreach ($ent['fields'] as $name => $f) {
    $values[$name] = $current ? ($current[$name] ?? '') : field_default($f);
}
if (!$id) {
    foreach ($ent['fields'] as $name => $f) if (isset($_GET['pre_' . $name])) $values[$name] = $_GET['pre_' . $name];
}
if ($key === 'users' && $current) $values['password'] = '';

if (is_post()) {
    csrf_check();
    $data = collect_form($ent, $current);
    foreach ($locked as $name => $v) $data[$name] = ($v === '' ? null : $v);
    if (!empty($ent['auto_cashier'])) $data['id_employee'] = cashier_for_save($current, $data);
    $values = $data;
    $errors = validate_form($ent, $data, $id);
    if (!empty($ent['validate'])) {
        $errors = array_merge($errors, ($ent['validate'])($data, $id, $ent));
    }


    if (!$errors) {
        $warnings = collect_warnings($ent, $data, $id);
        $warn_token = md5(json_encode($data, JSON_UNESCAPED_UNICODE));
        if ($warnings && ($_POST['confirm_warn'] ?? '') === $warn_token) $warnings = [];
    }

    if (!$errors && !$warnings) {
        $save = $data;
        if ($key === 'users') {
            if (!empty($save['password'])) $save['password_hash'] = password_hash($save['password'], PASSWORD_DEFAULT);
            unset($save['password']);
        }
        try {
            if ($id) {
                $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($save)));
                q("UPDATE {$ent['table']} SET $sets WHERE {$ent['pk']} = ?", array_merge(array_values($save), [$id]));
            } else {
                $cols = implode(', ', array_keys($save));
                $ph = implode(', ', array_fill(0, count($save), '?'));
                q("INSERT INTO {$ent['table']} ($cols) VALUES ($ph)", array_values($save));
            }
            flash('success', $id ? 'Изменения сохранены.' : 'Запись добавлена.');
            if (!empty($ent['after'])) ($ent['after'])($save);
            redirect('panel/list.php?e=' . $key);
        } catch (PDOException $ex) {
            $errors[] = db_error_message($ex);
        }
    }
}

render_panel_head(($id ? 'Изменить ' : 'Добавить ') . $ent['single'], $key);
?>
<div class="ph">
  <div><div class="sub"><a href="<?= e(url('panel/list.php?e=' . $key)) ?>">← <?= e($ent['title']) ?></a></div>
  <h1><?= $id ? 'Изменить' : 'Добавить' ?> — <?= e($ent['single']) ?></h1></div>
</div>

<div class="form-box">
  <?php if ($errors): ?><div class="error-list"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if ($warnings): ?>
    <div class="warn-box"><strong>Проверьте перед сохранением</strong>
      <ul><?php foreach ($warnings as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <?php
    foreach (array_keys($ent['fields']) as $name) {
        if (array_key_exists($name, $locked)) render_locked($ent['fields'][$name], $locked[$name]);
        else render_input($name, $ent['fields'][$name], $values[$name] ?? '');
    }
    if (!empty($ent['auto_cashier'])) render_cashier($current, $values);
    ?>
    <?php if ($warnings): ?><input type="hidden" name="confirm_warn" value="<?= e($warn_token) ?>"><?php endif; ?>
    <div class="form-actions">
      <button class="btn" type="submit"><?= $warnings ? 'Всё верно, сохранить' : 'Сохранить' ?></button>
      <a class="btn ghost" href="<?= e(url('panel/list.php?e=' . $key)) ?>">Отмена</a>
    </div>
  </form>
</div>
<?php render_panel_foot();
