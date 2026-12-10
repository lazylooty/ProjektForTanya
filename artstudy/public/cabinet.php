<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login(['student']);
$sid = (int)$u['id_student'];

if (is_post()) {
    csrf_check();
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'profile') {
            $phone = preg_replace('/\D+/', '', (string)($_POST['phone'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            if (strlen($phone) !== 11) throw new RuntimeException('Телефон должен содержать 11 цифр.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Укажите корректный email.');
            q('UPDATE Student SET phone = ?, email = ? WHERE id_student = ?', [$phone, $email, $sid]);
            flash('success', 'Данные обновлены.');
        } elseif ($act === 'enroll') {
            $gid = (int)($_POST['id_group'] ?? 0);
            $g = row('SELECT * FROM "Group" WHERE id_group = ?', [$gid]);
            if (!$g) throw new RuntimeException('Группа не найдена.');
            $cur = (int)scalar('SELECT COALESCE(id_group, 0) FROM Student WHERE id_student = ?', [$sid]);
            if ($cur === $gid) throw new RuntimeException('Вы уже состоите в этой группе.');
            if ((int)$g['count_students'] >= 20) throw new RuntimeException('В группе нет свободных мест.');
            q('UPDATE Student SET id_group = ? WHERE id_student = ?', [$gid, $sid]);
            recount_groups();
            flash('success', 'Вы записаны в группу «' . $g['group_name'] . '».');
        } elseif ($act === 'password') {
            $old = (string)($_POST['old'] ?? ''); $new = (string)($_POST['new'] ?? '');
            $hash = scalar('SELECT password_hash FROM App_user WHERE id_user = ?', [$u['id']]);
            if (!password_verify($old, $hash)) throw new RuntimeException('Текущий пароль указан неверно.');
            if (mb_strlen($new) < 6) throw new RuntimeException('Новый пароль — не короче 6 символов.');
            q('UPDATE App_user SET password_hash = ? WHERE id_user = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            flash('success', 'Пароль изменён.');
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        flash('error', db_error_message($ex));
    }
    redirect('cabinet.php');
}

$me = row('SELECT s.*, g.group_name, g.age_category, g.id_lesson AS group_lesson, d.direction_name
           FROM Student s LEFT JOIN "Group" g ON g.id_group = s.id_group
           LEFT JOIN Activity_directions d ON d.id_direction = g.id_direction WHERE s.id_student = ?', [$sid]);
if (!$me) { logout_user(); redirect('login.php'); }

$teachers = $me['id_group'] ? rows('SELECT e.fullname, gt.is_main_teacher FROM Group_teacher gt JOIN Employee e ON e.id_employee = gt.id_employee
                                    WHERE gt.id_group = ? ORDER BY gt.is_main_teacher DESC, e.fullname', [$me['id_group']]) : [];
$lessons = $me['group_lesson'] ? rows('SELECT l.*, e.fullname AS teacher FROM Lesson l LEFT JOIN Employee e ON e.id_employee = l.id_employee
                                       WHERE l.id_lesson = ? AND l.lesson_date >= now() - interval \'1 day\'', [$me['group_lesson']]) : [];
$attendance = rows('SELECT a.status, l.lesson_date, l.topic FROM Attendance a JOIN Lesson l ON l.id_lesson = a.id_lesson
                    WHERE a.id_student = ? ORDER BY l.lesson_date DESC LIMIT 8', [$sid]);
$att_stat = row('SELECT COUNT(*) AS total, COUNT(*) FILTER (WHERE status) AS present FROM Attendance WHERE id_student = ?', [$sid]);
$payments = rows('SELECT * FROM Payment WHERE id_student = ? ORDER BY payment_date DESC, id_payment DESC LIMIT 20', [$sid]);
$rent_costumes = rental_available('costume');
$rent_items = rental_available('item');
$can_pay = online_payment_enabled();
$roles = rows('SELECT r.role_name, p.performance_name, p.performance_date FROM Roles r JOIN Performance p ON p.id_performance = r.id_performance
               WHERE r.id_student = ? ORDER BY p.performance_date', [$sid]);
$costumes = rows('SELECT ci.*, c.costume_name FROM Costume_issue ci JOIN Costume c ON c.id_costume = ci.id_costume
                  WHERE ci.id_student = ? AND ci.actual_return_date IS NULL ORDER BY ci.planned_return_date', [$sid]);
$items = rows('SELECT ii.*, i.item_name FROM Item_issue ii JOIN Item i ON i.id_item = ii.id_item
               WHERE ii.id_student = ? AND ii.actual_return_date IS NULL ORDER BY ii.planned_return_date', [$sid]);
$free_groups = rows('SELECT g.id_group, g.group_name, g.age_category, g.count_students, d.direction_name
                     FROM "Group" g LEFT JOIN Activity_directions d ON d.id_direction = g.id_direction
                     WHERE COALESCE(g.count_students,0) < 20 AND g.id_group IS DISTINCT FROM ? ORDER BY d.direction_name, g.group_name', [$me['id_group']]);

$sub = subscription_status($sid);
$fee = $sub['fee'];
$paid_month = $sub['paid'];
$debt = $sub['debt'];
$rate = $att_stat['total'] ? round($att_stat['present'] / $att_stat['total'] * 100) : null;

render_head('Личный кабинет', 'cabinet');
?>
<main class="wrap">
  <div class="page-head">
    <div class="eyebrow">Личный кабинет</div>
    <h1><?= e(explode(' ', $me['fullname'])[1] ?? $me['fullname']) ?>, здравствуйте</h1>
    <p><?= $me['group_name'] ? 'Вы занимаетесь в группе «' . e($me['group_name']) . '» — ' . e($me['direction_name']) . '.' : 'Вы пока не состоите в группе — выберите её ниже.' ?></p>
  </div>

  <div class="stats">
    <div class="stat"><div class="v"><?= $rate === null ? '—' : $rate . '%' ?></div><div class="l">посещаемость</div></div>
    <div class="stat <?= $debt > 0 ? 'alert' : '' ?>">
      <div class="v"><?= e(money0($debt)) ?></div>
      <div class="l"><?= $debt > 0 ? 'к оплате за этот месяц' : 'абонемент оплачен' ?></div>
      <?php if ($debt > 0 && $paid_month > 0): ?><div class="l small">уже оплачено <?= e(money0($paid_month)) ?> из <?= e(money0($fee)) ?></div><?php endif; ?>
      <?php if ($debt > 0 && $sub['other'] > 0): ?><div class="l small">платежи с другим назначением (<?= e(money0($sub['other'])) ?>) в абонемент не входят</div><?php endif; ?>
      <?php if ($debt > 0 && $can_pay): ?><a class="btn small" style="margin-top:1rem" href="<?= e(url('pay.php?for=abonement')) ?>">Оплатить <?= e(money0($debt)) ?></a><?php endif; ?>
    </div>
    <div class="stat"><div class="v"><?= count($roles) ?></div><div class="l">ролей в спектаклях</div></div>
    <div class="stat"><div class="v"><?= count($costumes) + count($items) ?></div><div class="l">предметов на руках</div></div>
  </div>

  <div class="cab-grid">
    <div>
      <div class="panel-box">
        <h2>Ближайшее занятие</h2>
        <?php if ($lessons): foreach ($lessons as $l): ?>
          <p style="margin:0"><strong><?= e($l['topic']) ?></strong><br>
            <span class="muted"><?= e(fdatetime($l['lesson_date'])) ?> · ауд. <?= (int)$l['room_number'] ?><?= $l['teacher'] ? ' · ' . e($l['teacher']) : '' ?></span></p>
        <?php endforeach; else: ?><p class="muted" style="margin:0">Занятий в расписании пока нет. <a href="<?= e(url('schedule.php')) ?>">Общее расписание</a></p><?php endif; ?>
        <?php if ($teachers): ?>
          <hr style="border:0;border-top:1px solid var(--line);margin:1rem 0">
          <div class="muted small">Преподаватели</div>
          <?php foreach ($teachers as $t): ?><div><?= e($t['fullname']) ?> <?= is_true($t['is_main_teacher']) ? '<span class="badge accent">основной</span>' : '' ?></div><?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="panel-box">
        <h2>Мои роли</h2>
        <?php if ($roles): ?>
        <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Роль</th><th>Спектакль</th><th>Дата</th></tr></thead><tbody>
          <?php foreach ($roles as $r): ?><tr><td><?= e($r['role_name']) ?></td><td><?= e($r['performance_name']) ?></td><td><?= e(fdatetime($r['performance_date'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <?php else: ?><p class="muted" style="margin:0">Роли пока не назначены.</p><?php endif; ?>
      </div>

      <div class="panel-box">
        <h2>Костюмы и реквизит на руках</h2>
        <?php if ($costumes || $items): ?>
        <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Предмет</th><th>Вернуть до</th><th></th></tr></thead><tbody>
          <?php foreach (array_merge(array_map(fn($x) => $x + ['n' => $x['costume_name']], $costumes), array_map(fn($x) => $x + ['n' => $x['item_name']], $items)) as $x):
              $late = $x['planned_return_date'] < date('Y-m-d'); ?>
            <tr><td><?= e($x['n']) ?></td><td><?= e(fdate($x['planned_return_date'])) ?></td><td><?= $late ? '<span class="badge bad">просрочено</span>' : '<span class="badge ok">в срок</span>' ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
        <?php else: ?><p class="muted" style="margin:0">Сейчас у вас ничего не выдано.</p><?php endif; ?>
      </div>

      <div class="panel-box" id="rental">
        <h2>Можно взять напрокат</h2>
        <p class="muted small" style="margin-top:0">Прокат на <?= rental_days() ?> дн. <?= $can_pay ? 'Оплатите онлайн — предмет закрепится за вами, заберите его у костюмера.' : 'Оплата принимается в студии.' ?></p>
        <?php foreach ([['Костюмы', 'размер ', $rent_costumes, 'costume'], ['Реквизит', 'состояние: ', $rent_items, 'item']] as [$label, $prefix, $list, $kind]): ?>
          <div class="muted small" style="margin:1rem 0 .2rem"><?= e($label) ?></div>
          <?php if ($list): foreach ($list as $t): ?>
            <div class="line-row">
              <span><?= e($t['name']) ?><br><span class="meta"><?= $t['note'] ? e($prefix . $t['note']) . ' · ' : '' ?>прокат <?= e(money0($t['price'])) ?></span></span>
              <?php if ($can_pay): ?><a class="btn small" href="<?= e(url('pay.php?for=' . $kind . '&id=' . (int)$t['id'])) ?>">Оплатить</a><?php endif; ?>
            </div>
          <?php endforeach; else: ?><p class="muted" style="margin:0">Сейчас всё выдано, свободных нет.</p><?php endif; ?>
        <?php endforeach; ?>
      </div>

      <div class="panel-box">
        <h2>Платежи</h2>
        <?php if ($payments): ?>
        <p class="muted small" style="margin-top:0">К каждому платежу есть квитанция: её можно открыть и распечатать.</p>
        <?php foreach ($payments as $p): ?>
          <div class="line-row">
            <span><?= e($p['purpose']) ?> · <span style="white-space:nowrap"><?= e(money($p['amount'])) ?></span><br><span class="meta"><?= e(fdate($p['payment_date'])) ?> · <?= e($p['payment_method'] ?: '—') ?></span></span>
            <a class="btn small ghost" href="<?= e(url('receipt.php?id=' . (int)$p['id_payment'])) ?>" target="_blank">Квитанция</a>
          </div>
        <?php endforeach; ?>
        <?php else: ?><p class="muted" style="margin:0">Платежей пока нет.</p><?php endif; ?>
      </div>
    </div>

    <div>
      <div class="panel-box">
        <h2>Профиль</h2>
        <dl class="kv" style="margin-bottom:1rem">
          <dt>ФИО</dt><dd><?= e($me['fullname']) ?></dd>
          <dt>Дата рождения</dt><dd><?= e(fdate($me['birthday'])) ?></dd>
          <dt>В студии с</dt><dd><?= e(fdate($me['registration_date'])) ?></dd>
        </dl>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="profile">
          <div class="field"><label>Телефон</label><input name="phone" type="tel" value="<?= e($me['phone']) ?>" required></div>
          <div class="field"><label>Email</label><input name="email" type="email" value="<?= e($me['email']) ?>" required></div>
          <button class="btn small" type="submit">Сохранить</button>
        </form>
      </div>

      <div class="panel-box">
        <h2>Запись в группу</h2>
        <?php if ($free_groups): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="enroll">
          <div class="field"><label>Свободные группы</label>
            <select name="id_group" required>
              <?php foreach ($free_groups as $g): ?>
                <option value="<?= (int)$g['id_group'] ?>"><?= e($g['direction_name'] . ' · ' . $g['group_name'] . ' (' . $g['age_category'] . '), мест: ' . (20 - (int)$g['count_students'])) ?></option>
              <?php endforeach; ?>
            </select></div>
          <button class="btn small" type="submit"><?= $me['id_group'] ? 'Перейти в группу' : 'Записаться' ?></button>
        </form>
        <?php else: ?><p class="muted" style="margin:0">Свободных групп нет.</p><?php endif; ?>
      </div>

      <div class="panel-box">
        <h2>Посещаемость</h2>
        <?php if ($attendance): ?>
          <?php foreach ($attendance as $a): ?>
            <div style="display:flex;justify-content:space-between;gap:1rem;padding:.4rem 0;border-bottom:1px solid var(--line)">
              <span><?= e($a['topic']) ?><br><span class="muted small"><?= e(fdatetime($a['lesson_date'])) ?></span></span>
              <span><?= is_true($a['status']) ? '<span class="badge ok">был</span>' : '<span class="badge bad">пропуск</span>' ?></span>
            </div>
          <?php endforeach; ?>
        <?php else: ?><p class="muted" style="margin:0">Отметок пока нет.</p><?php endif; ?>
      </div>

      <div class="panel-box">
        <h2>Смена пароля</h2>
        <form method="post" autocomplete="off">
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <div class="field"><label>Текущий пароль</label><input name="old" type="password" required></div>
          <div class="field"><label>Новый пароль</label><input name="new" type="password" minlength="6" required></div>
          <button class="btn small ghost" type="submit">Изменить</button>
        </form>
      </div>
    </div>
  </div>
</main>
<?php render_foot();
