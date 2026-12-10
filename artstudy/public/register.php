<?php
require __DIR__ . '/../includes/bootstrap.php';

if (current_user()) redirect(home_for_role(current_user()['role']));


function reg_fullname_error(string $raw): ?string
{
    $v = trim((string)preg_replace('/\s+/u', ' ', $raw));
    $n = mb_strlen($v);
    if ($v === '')                                      return 'Укажите ФИО.';
    if ($n < 5)                                         return "ФИО слишком короткое ({$n} симв.): нужно не меньше 5.";
    if ($n > 100)                                       return "ФИО слишком длинное ({$n} симв.): не больше 100.";
    if (preg_match('/\d/', $v))                         return 'В ФИО не должно быть цифр.';
    if (!preg_match('/^\p{L}[\p{L} .\'-]*$/u', $v))     return 'В ФИО допустимы только буквы, пробел, точка и дефис.';
    if (substr_count($v, ' ') < 1)                      return 'Укажите фамилию и имя через пробел, например: Иванов Иван Иванович.';
    return null;
}

function reg_email_error(string $raw): ?string
{
    $v = trim($raw);
    if ($msg = email_problem($v)) return $msg;
    if (scalar('SELECT 1 FROM Student WHERE lower(email) = lower(?)', [$v])) return 'Студент с таким email уже зарегистрирован.';
    return null;
}

function reg_login_error(string $raw): ?string
{
    $v = trim($raw);
    $n = mb_strlen($v);
    if ($v === '')                                      return 'Придумайте логин.';
    if ($n < 3)                                         return "Логин слишком короткий ({$n} симв.): нужно не меньше 3.";
    if ($n > 50)                                        return "Логин слишком длинный ({$n} симв.): не больше 50.";
    if (!preg_match('/^[A-Za-z0-9_.-]+$/', $v))         return 'В логине допустимы латинские буквы, цифры и знаки «_», «.», «-».';
    if (scalar('SELECT 1 FROM App_user WHERE lower(login) = lower(?)', [$v])) return 'Такой логин уже занят. Придумайте другой.';
    return null;
}

if (isset($_GET['check'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $v = (string)($_GET['v'] ?? '');
    $err = match ((string)$_GET['check']) {
        'fullname' => reg_fullname_error($v),
        'email'    => reg_email_error($v),
        'login'    => reg_login_error($v),
        default    => null,
    };
    echo json_encode(['error' => $err], JSON_UNESCAPED_UNICODE);
    exit;
}

$errors = [];   
$groups = rows('SELECT g.id_group, g.group_name, g.age_category, g.count_students, d.direction_name
                FROM "Group" g LEFT JOIN Activity_directions d ON d.id_direction = g.id_direction
                WHERE COALESCE(g.count_students, 0) < 20 ORDER BY d.direction_name, g.group_name');

$max_birth = max_birth_date();                       // сегодня минус минимальный возраст студии
$min_birth = date('Y-m-d', strtotime('-100 years'));

if (is_post()) {
    csrf_check();
    $fullname = trim((string)preg_replace('/\s+/u', ' ', (string)($_POST['fullname'] ?? '')));
    $birthday = (string)($_POST['birthday'] ?? '');
    $phone    = preg_replace('/\D+/', '', (string)($_POST['phone'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $login    = trim((string)($_POST['login'] ?? ''));
    $pass     = (string)($_POST['password'] ?? '');
    $pass2    = (string)($_POST['password2'] ?? '');
    $group    = (int)($_POST['id_group'] ?? 0);

    // ФИО
    if ($m = reg_fullname_error($fullname))                        $errors['fullname'] = $m;

    // Дата рождения
    $bd = DateTime::createFromFormat('!Y-m-d', $birthday);
    if ($birthday === '')                                          $errors['birthday'] = 'Укажите дату рождения.';
    elseif (!$bd || $bd->format('Y-m-d') !== $birthday)            $errors['birthday'] = 'Дата рождения указана неверно. Выберите её в календаре.';
    elseif ($birthday > $max_birth)                                $errors['birthday'] = birth_limit_message();
    elseif ($birthday < $min_birth)                                $errors['birthday'] = 'Проверьте год рождения: студенту не может быть больше 100 лет.';

    // Телефон
    $pn = strlen($phone);
    if ($pn === 0)                                                 $errors['phone'] = 'Укажите телефон.';
    elseif ($pn !== 11)                                            $errors['phone'] = "В телефоне должно быть 11 цифр, например 89001234567 (сейчас {$pn}).";

    // Email
    if ($m = reg_email_error($email))                              $errors['email'] = $m;

    // Логин
    if ($m = reg_login_error($login))                              $errors['login'] = $m;

    // Пароль
    $pl = mb_strlen($pass);
    if ($pass === '')                                              $errors['password'] = 'Придумайте пароль.';
    elseif ($pl < 6)                                               $errors['password'] = "Пароль слишком короткий ({$pl} симв.): нужно не меньше 6.";
    if ($pass2 === '')                                             $errors['password2'] = 'Повторите пароль.';
    elseif ($pass !== $pass2)                                      $errors['password2'] = 'Пароли не совпадают.';

    if ($group && !in_array($group, array_column($groups, 'id_group'), true)) $errors['id_group'] = 'В выбранной группе нет мест. Выберите другую или оставьте «выбрать позже».';

    if (!$errors) {
        try {
            db()->beginTransaction();
            $id = scalar('INSERT INTO Student (fullname, birthday, phone, email, registration_date, id_group)
                          VALUES (?, ?, ?, ?, CURRENT_DATE, ?) RETURNING id_student',
                         [$fullname, $birthday, $phone, $email, $group ?: null]);
            q("INSERT INTO App_user (login, password_hash, role, id_student) VALUES (?, ?, 'student', ?)",
              [$login, password_hash($pass, PASSWORD_DEFAULT), $id]);
            recount_groups();
            db()->commit();
            login_user($login, $pass);
            flash('success', 'Регистрация прошла успешно. Добро пожаловать в студию!');
            redirect('cabinet.php');
        } catch (PDOException $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $errors['_form'] = db_error_message($ex);
        }
    }
}

function fcls(array $errors, string $k): string { return isset($errors[$k]) ? ' has-error' : ''; }
function ferr(array $errors, string $k): string  { return isset($errors[$k]) ? '<div class="field-error">' . e($errors[$k]) . '</div>' : ''; }

render_head('Регистрация', 'login');
?>
<main class="auth">
  <div class="auth-card" style="width:min(640px,100%)">
    <div class="eyebrow">Новый студент</div>
    <h1>Запись в студию</h1>
    <?php if ($errors): ?><div class="error-list"><?= e($errors['_form'] ?? 'Не удалось зарегистрироваться: исправьте поля, отмеченные красным.') ?></div><?php endif; ?>
    <form method="post" novalidate data-validate data-check-url="<?= e(url('register.php')) ?>">
      <?= csrf_field() ?>
      <div class="field<?= fcls($errors, 'fullname') ?>"><label>ФИО <span class="req">*</span></label>
        <input name="fullname" type="text" maxlength="100" required value="<?= e(old('fullname')) ?>" placeholder="Иванов Иван Иванович"
               data-remote="fullname" data-msg-required="Укажите ФИО.">
        <?= ferr($errors, 'fullname') ?></div>
      <div class="grid-2">
        <div class="field<?= fcls($errors, 'birthday') ?>"><label>Дата рождения <span class="req">*</span></label>
          <input name="birthday" type="date" required min="<?= e($min_birth) ?>" max="<?= e($max_birth) ?>" value="<?= e(old('birthday')) ?>"
                 data-msg-required="Укажите дату рождения." data-msg-bad="Дата рождения указана неверно. Выберите её в календаре."
                 data-msg-max="<?= e(birth_limit_message()) ?>"
                 data-msg-min="Проверьте год рождения: студенту не может быть больше 100 лет.">
          <?= ferr($errors, 'birthday') ?></div>
        <div class="field<?= fcls($errors, 'phone') ?>"><label>Телефон <span class="req">*</span></label>
          <input name="phone" type="tel" required placeholder="89001234567" value="<?= e(old('phone')) ?>"
                 data-digits="11" data-msg-required="Укажите телефон." data-msg-digits="В телефоне должно быть 11 цифр, например 89001234567.">
          <?= ferr($errors, 'phone') ?></div>
      </div>
      <div class="field<?= fcls($errors, 'email') ?>"><label>Email <span class="req">*</span></label>
        <input name="email" type="text" inputmode="email" autocomplete="email" maxlength="100" required value="<?= e(old('email')) ?>"
               data-remote="email" data-msg-required="Укажите email.">
        <?= ferr($errors, 'email') ?></div>
      <div class="field<?= fcls($errors, 'id_group') ?>">
        <label>Группа</label>
        <select name="id_group">
          <option value="">— выбрать позже —</option>
          <?php foreach ($groups as $g): ?>
            <option value="<?= (int)$g['id_group'] ?>" <?= (int)old('id_group') === (int)$g['id_group'] ? 'selected' : '' ?>>
              <?= e($g['direction_name'] . ' · ' . $g['group_name'] . ' (' . $g['age_category'] . ') — мест: ' . (20 - (int)$g['count_students'])) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?= ferr($errors, 'id_group') ?></div>
      <div class="field<?= fcls($errors, 'login') ?>"><label>Логин <span class="req">*</span></label>
        <input name="login" type="text" required maxlength="50" autocomplete="username" value="<?= e(old('login')) ?>"
               data-remote="login" data-msg-required="Придумайте логин.">
        <?= ferr($errors, 'login') ?></div>
      <div class="grid-2">
        <div class="field<?= fcls($errors, 'password') ?>"><label>Пароль <span class="req">*</span></label>
          <input name="password" type="password" required minlength="6" autocomplete="new-password"
                 data-msg-required="Придумайте пароль." data-msg-short="Пароль слишком короткий: нужно не меньше 6 символов.">
          <?= ferr($errors, 'password') ?></div>
        <div class="field<?= fcls($errors, 'password2') ?>"><label>Повторите пароль <span class="req">*</span></label>
          <input name="password2" type="password" required autocomplete="new-password" data-match="password"
                 data-msg-required="Повторите пароль." data-msg-match="Пароли не совпадают.">
          <?= ferr($errors, 'password2') ?></div>
      </div>
      <button class="btn block" type="submit">Зарегистрироваться</button>
    </form>
    <p class="muted center small" style="margin:1.4rem 0 0">Уже есть аккаунт? <a href="<?= e(url('login.php')) ?>">Войти</a></p>
  </div>
</main>
<?php render_foot();
