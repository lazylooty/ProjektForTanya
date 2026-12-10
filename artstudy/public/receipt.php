<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$p = row('SELECT p.*, s.fullname AS student, e.fullname AS cashier FROM Payment p
          LEFT JOIN Student s ON s.id_student = p.id_student LEFT JOIN Employee e ON e.id_employee = p.id_employee
          WHERE p.id_payment = ?', [(int)($_GET['id'] ?? 0)]);
if (!$p) { http_response_code(404); exit('Платёж не найден'); }
if ($u['role'] === 'student' ? (int)$p['id_student'] !== (int)$u['id_student'] : !can('payments', 'r')) {
    http_response_code(403); exit('Нет доступа');
}
$app = $GLOBALS['config']['app_name'];
$is_student = $u['role'] === 'student';
$just_paid = $is_student && isset($_GET['paid']);
$received = $p['cashier'] ?? (str_starts_with((string)($p['payment_method'] ?? ''), 'Онлайн') ? 'Оплата на сайте' : '—');
?>
<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Квитанция № <?= (int)$p['id_payment'] ?></title>
<?php render_fonts(); ?>
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>"></head>
<body>
<?php if ($just_paid): ?>
<div class="no-print" style="max-width:520px;margin:2rem auto 0;padding:0 1rem"><div class="flash success" style="margin:0">Оплата прошла успешно. Квитанция сохранена в разделе «Платежи» личного кабинета.</div></div>
<?php endif; ?>
<div class="receipt">
  <div class="eyebrow">Театральная студия <?= e($app) ?></div>
  <h1>Квитанция № <?= str_pad((string)$p['id_payment'], 6, '0', STR_PAD_LEFT) ?></h1>
  <div class="line"><span>Дата платежа</span><strong><?= e(fdate($p['payment_date'])) ?></strong></div>
  <div class="line"><span>Плательщик</span><strong><?= e($p['student'] ?? '—') ?></strong></div>
  <div class="line"><span>Назначение</span><strong><?= e($p['purpose']) ?></strong></div>
  <div class="line"><span>Способ оплаты</span><strong><?= e($p['payment_method'] ?? '—') ?></strong></div>
  <div class="line"><span>Принял</span><strong><?= e($received) ?></strong></div>
  <div class="total"><?= e(money($p['amount'])) ?></div>
  <div class="sign"><span>Подпись: ____________</span><span>М.П.</span></div>
</div>
<div class="no-print"><button class="btn" onclick="window.print()">Печать</button>
  <?php if ($is_student): ?><a class="btn ghost" href="<?= e(url('cabinet.php')) ?>">В личный кабинет</a>
  <?php else: ?><a class="btn ghost" href="javascript:history.back()">Назад</a><?php endif; ?></div>
</body></html>
