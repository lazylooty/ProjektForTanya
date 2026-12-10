<?php
require __DIR__ . '/../includes/bootstrap.php';

if (current_user()) redirect(home_for_role(current_user()['role']));

$error = '';
if (is_post()) {
    csrf_check();
    if (login_user((string)($_POST['login'] ?? ''), (string)($_POST['password'] ?? ''))) {
        redirect(home_for_role(current_user()['role']));
    }
    $error = 'Неверный логин или пароль.';
}

render_head('Вход', 'login');
?>
<main class="auth">
  <div class="auth-card">
    <div class="eyebrow">Личный кабинет</div>
    <h1>Вход</h1>
    <?php if ($error): ?><div class="error-list"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="field"><label for="login">Логин</label><input id="login" name="login" type="text" required autofocus value="<?= e(old('login')) ?>"></div>
      <div class="field"><label for="password">Пароль</label><input id="password" name="password" type="password" required></div>
      <button class="btn block" type="submit">Войти</button>
    </form>
    <p class="muted center small" style="margin:1.4rem 0 0">Нет аккаунта? <a href="<?= e(url('register.php')) ?>">Зарегистрироваться</a></p>
  </div>
</main>
<?php render_foot();
