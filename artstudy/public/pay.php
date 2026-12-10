<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login(['student']);
$sid = (int)$u['id_student'];

if (!online_payment_enabled()) {
    flash('info', 'Оплата на сайте сейчас отключена. Оплатить можно в студии.');
    redirect('cabinet.php');
}

function luhn_ok(string $digits): bool
{
    $sum = 0;
    $alt = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $n = (int)$digits[$i];
        if ($alt) { $n *= 2; if ($n > 9) $n -= 9; }
        $sum += $n;
        $alt = !$alt;
    }
    return $sum % 10 === 0;
}

function card_brand(string $d): string
{
    $p2 = (int)substr($d, 0, 2);
    $p4 = (int)substr($d, 0, 4);
    if ($p4 >= 2200 && $p4 <= 2204) return 'Мир';
    if (($p2 >= 51 && $p2 <= 55) || ($p4 >= 2221 && $p4 <= 2720)) return 'Mastercard';
    if ($d !== '' && $d[0] === '4') return 'Visa';
    return 'Карта';
}

function card_expired(int $month, int $year): bool
{
    return $year * 12 + $month < (int)date('Y') * 12 + (int)date('n');
}


$for = (string)($_GET['for'] ?? '');
$id  = (int)($_GET['id'] ?? 0);
if (!in_array($for, ['abonement', 'costume', 'item'], true)) redirect('cabinet.php');
$rental = $for !== 'abonement';   // костюм или реквизит: перед оплатой спрашиваем «Вы уверены?»

$what = null;
if ($for === 'abonement') {
    $s = subscription_status($sid);
    if ($s['debt'] > 0) {
        $what = ['title' => 'Оплата абонемента', 'purpose' => 'Абонемент на месяц', 'amount' => $s['debt'],
                 'lead'  => 'Остаток за текущий месяц. Оплата засчитывается сразу, долг в кабинете исчезнет.', 'thing' => null];
    }
    $gone = 'Абонемент за этот месяц уже оплачен.';
} else {
    $t = rental_available($for, $id)[0] ?? null;
    if ($t) {
        $what = ['title' => 'Прокат: ' . $t['name'], 'amount' => (float)$t['price'], 'thing' => $t,
                 'purpose' => $for === 'costume' ? 'Аренда костюма' : 'Аренда реквизита',
                 'lead'  => 'После оплаты предмет закрепляется за вами. Заберите его у костюмера в студии.'];
    }
    $gone = 'Этот предмет уже выдан другому студенту или его нет в каталоге.';
}
$return_date = date('Y-m-d', strtotime('+' . rental_days() . ' days'));


$saved = row('SELECT * FROM Saved_card WHERE id_student = ?', [$sid]);
if ($saved && card_expired((int)$saved['exp_month'], (int)$saved['exp_year'])) $saved = null;


$errors = [];
if (is_post()) {
    csrf_check();

    if (($_POST['action'] ?? '') === 'unbind_card') {
        q('DELETE FROM Saved_card WHERE id_student = ?', [$sid]);
        flash('success', 'Карта отвязана.');
        redirect('pay.php?for=' . $for . '&id=' . $id);
    }

    if (!$what) {
        flash('error', $gone);
        redirect('cabinet.php');
    }

    $method  = (string)($_POST['method'] ?? '');                        
    $useSaved = $method === 'card' && $saved && ($_POST['card_src'] ?? '') === 'saved';
    $num     = preg_replace('/\D+/', '', (string)($_POST['card_number'] ?? ''));
    $holder  = trim((string)($_POST['card_holder'] ?? ''));
    $exp     = trim((string)($_POST['card_exp'] ?? ''));
    $expM = $expY = 0;

    if ($rental && ($_POST['confirmed'] ?? '') !== '1') {
        $errors[] = 'Подтвердите, что хотите взять этот предмет напрокат.';
    }

    if ($method === 'card') {
        if ($useSaved) {
            if (!preg_match('/^\d{3}$/', (string)($_POST['cvc_saved'] ?? ''))) $errors[] = 'Введите CVC/CVV — 3 цифры на обороте карты.';
        } else {
            if (strlen($num) < 16 || strlen($num) > 19 || !luhn_ok($num)) $errors[] = 'Проверьте номер карты.';
            if (!preg_match('/^[\p{L} .\'-]{2,40}$/u', $holder)) $errors[] = 'Укажите имя владельца так, как оно написано на карте.';
            if (preg_match('~^(\d{2})\s*/\s*(\d{2})$~', $exp, $m)) { $expM = (int)$m[1]; $expY = 2000 + (int)$m[2]; }
            if ($expM < 1 || $expM > 12 || card_expired($expM, $expY)) $errors[] = 'Проверьте срок действия карты.';
            if (!preg_match('/^\d{3}$/', (string)($_POST['card_cvc'] ?? ''))) $errors[] = 'Введите CVC/CVV — 3 цифры на обороте карты.';
        }
    } elseif ($method !== 'sbp') {
        $errors[] = 'Выберите способ оплаты.';
    }

    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($for === 'abonement') {
                    q('SELECT 1 FROM Student WHERE id_student = ? FOR UPDATE', [$sid]);
                    $s = subscription_status($sid);
                    if ($s['debt'] <= 0) throw new RuntimeException($gone);
                    $amount = $s['debt'];
                } else {
                    q($for === 'costume' ? 'SELECT 1 FROM Costume WHERE id_costume = ? FOR UPDATE'
                                         : 'SELECT 1 FROM Item WHERE id_item = ? FOR UPDATE', [$id]);
                    if (!rental_available($for, $id)) throw new RuntimeException($gone);
                    $amount = $what['amount'];
                }

                $pid = (int)scalar("INSERT INTO Payment (payment_date, amount, payment_method, purpose, id_student, id_employee)
                                    VALUES (CURRENT_DATE, ?, ?, ?, ?, NULL) RETURNING id_payment",
                                   [$amount, $method === 'sbp' ? 'Онлайн · СБП' : 'Онлайн · карта', $what['purpose'], $sid]);

                if ($for === 'costume') {
                    q('INSERT INTO Costume_issue (issue_date, planned_return_date, id_costume, id_student, id_employee)
                       VALUES (CURRENT_DATE, ?::date, ?, ?, NULL)', [$return_date, $id, $sid]);
                } elseif ($for === 'item') {
                    q('INSERT INTO Item_issue (issue_date, planned_return_date, id_item, id_student, id_employee)
                       VALUES (CURRENT_DATE, ?::date, ?, ?, NULL)', [$return_date, $id, $sid]);
                }

                // Галочка «Привязать карту»: запоминаем только тип, последние 4 цифры и срок
                if ($method === 'card' && !$useSaved && !empty($_POST['save_card'])) {
                    q('INSERT INTO Saved_card (id_student, brand, last4, exp_month, exp_year, holder)
                       VALUES (?, ?, ?, ?, ?, ?)
                       ON CONFLICT (id_student) DO UPDATE
                       SET brand = EXCLUDED.brand, last4 = EXCLUDED.last4, exp_month = EXCLUDED.exp_month,
                           exp_year = EXCLUDED.exp_year, holder = EXCLUDED.holder, created_at = now()',
                      [$sid, card_brand($num), substr($num, -4), $expM, $expY, mb_strtoupper($holder)]);
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            redirect('receipt.php?id=' . $pid . '&paid=1');
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
            redirect('cabinet.php');
        } catch (PDOException $ex) {
            flash('error', db_error_message($ex));
            redirect('cabinet.php');
        }
    }
}

if (!$what) {
    flash('info', $gone);
    redirect('cabinet.php');
}

$student = (string)scalar('SELECT fullname FROM Student WHERE id_student = ?', [$sid]);

$cur_method = (is_post() && ($_POST['method'] ?? '') === 'sbp') ? 'sbp' : 'card';
$cur_src    = ($saved && (!is_post() || ($_POST['card_src'] ?? 'saved') === 'saved')) ? 'saved' : 'new';

render_head('Оплата', 'cabinet');
?>
<main class="wrap">
  <div class="page-head">
    <div class="eyebrow">Оплата</div>
    <h1><?= e($what['title']) ?></h1>
    <p><?= e($what['lead']) ?></p>
  </div>

  <div class="form-box pay-form" style="margin-bottom:3rem">
    <dl class="kv" style="margin-bottom:1.5rem">
      <dt>Студент</dt><dd><?= e($student) ?></dd>
      <dt>Назначение</dt><dd><?= e($what['purpose']) ?></dd>
      <?php if ($what['thing']): ?>
        <dt><?= $for === 'costume' ? 'Размер' : 'Состояние' ?></dt><dd><?= e($what['thing']['note'] ?: '—') ?></dd>
        <dt>Срок проката</dt><dd><?= rental_days() ?> дн., вернуть до <?= e(fdate($return_date)) ?></dd>
      <?php endif; ?>
      <dt>К оплате</dt><dd><strong style="font-family:var(--display);font-size:1.7rem;letter-spacing:-.03em"><?= e(money0($what['amount'])) ?></strong></dd>
    </dl>

    <?php if ($errors): ?>
      <div class="error-list"><ul><?php foreach ($errors as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" data-pay>
      <?= csrf_field() ?>
      <input type="hidden" name="confirmed" value="0" data-confirmed>

      <div class="pay-methods" role="radiogroup" aria-label="Способ оплаты">
        <label class="pay-method"><input type="radio" name="method" value="card" <?= $cur_method === 'card' ? 'checked' : '' ?>><span>Банковская карта</span></label>
        <label class="pay-method"><input type="radio" name="method" value="sbp" <?= $cur_method === 'sbp' ? 'checked' : '' ?>><span>СБП</span></label>
      </div>

      <div data-pane="card">
        <?php if ($saved): ?>
          <div class="pay-saved">
            <div class="pay-saved-row">
              <label class="check"><input type="radio" name="card_src" value="saved" <?= $cur_src === 'saved' ? 'checked' : '' ?>>
                <span><?= e($saved['brand']) ?> •••• <?= e($saved['last4']) ?> <span class="muted small">· до <?= str_pad((string)(int)$saved['exp_month'], 2, '0', STR_PAD_LEFT) ?>/<?= str_pad((string)((int)$saved['exp_year'] % 100), 2, '0', STR_PAD_LEFT) ?></span></span></label>
              <button class="btn small danger" type="submit" form="unbind-card">Отвязать</button>
            </div>
            <div data-sub="saved" class="field">
              <label>CVC/CVV</label>
              <input type="password" name="cvc_saved" inputmode="numeric" maxlength="3" pattern="\d{3}" autocomplete="cc-csc" placeholder="•••" required>
            </div>
            <label class="check other"><input type="radio" name="card_src" value="new" <?= $cur_src === 'new' ? 'checked' : '' ?>> Оплатить другой картой</label>
          </div>
        <?php endif; ?>

        <div data-sub="new">
          <div class="field"><label>Номер карты</label>
            <input type="text" name="card_number" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="0000 0000 0000 0000"
                   value="<?= e($_POST['card_number'] ?? '') ?>" required></div>
          <div class="field"><label>Имя владельца</label>
            <input type="text" name="card_holder" autocomplete="cc-name" maxlength="40" placeholder="IVAN IVANOV"
                   value="<?= e($_POST['card_holder'] ?? '') ?>" required></div>
          <div class="grid-2">
            <div class="field"><label>Срок действия</label>
              <input type="text" name="card_exp" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="ММ/ГГ"
                     pattern="(0[1-9]|1[0-2])/\d{2}" title="Месяц и год, например 08/29" value="<?= e($_POST['card_exp'] ?? '') ?>" required></div>
            <div class="field"><label>CVC/CVV</label>
              <input type="password" name="card_cvc" inputmode="numeric" maxlength="3" pattern="\d{3}" autocomplete="cc-csc" placeholder="•••" required></div>
          </div>
          <label class="check"><input type="checkbox" name="save_card" value="1" <?= !empty($_POST['save_card']) ? 'checked' : '' ?>> Привязать карту для следующих оплат</label>
          <p class="hint">Мы запоминаем только тип карты, последние 4 цифры и срок действия. Номер целиком и CVC не сохраняются.</p>
        </div>
      </div>

      <div data-pane="sbp" hidden>
        <div class="pay-sbp">
          <strong>Система быстрых платежей</strong>
          <p>Данные карты вводить не нужно: оплата подтверждается в приложении вашего банка.</p>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn" type="submit" data-pay-submit>Оплатить <?= e(money0($what['amount'])) ?></button>
        <a class="btn ghost" href="<?= e(url('cabinet.php')) ?>">Отмена</a>
      </div>
    </form>

    <?php if ($saved): ?>
      <form method="post" id="unbind-card" data-confirm="Отвязать сохранённую карту?">
        <?= csrf_field() ?><input type="hidden" name="action" value="unbind_card">
      </form>
    <?php endif; ?>

    <p class="hint" style="margin-top:1rem">После оплаты сразу откроется квитанция. Она останется в разделе «Платежи» личного кабинета.</p>
  </div>

  <?php if ($rental): ?>
  <dialog class="confirm-dialog" id="confirm-dialog" aria-labelledby="confirm-title">
    <h3 id="confirm-title">Вы уверены?</h3>
    <p>Взять «<?= e($what['thing']['name']) ?>» напрокат на <?= rental_days() ?> дн. за <?= e(money0($what['amount'])) ?>?
       Оплата пройдёт сразу, и предмет закрепится за вами.</p>
    <div class="form-actions">
      <button class="btn" type="button" data-confirm-yes>Да, уверен(а)</button>
      <button class="btn ghost" type="button" data-confirm-no>Нет, вернуться</button>
    </div>
  </dialog>
  <?php endif; ?>
</main>
<?php render_foot();
