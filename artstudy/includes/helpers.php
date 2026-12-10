<?php
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $pub = realpath(__DIR__ . '/../public') ?: '';
        $rel = ($doc !== '' && str_starts_with($pub, $doc)) ? substr($pub, strlen($doc)) : '';
        $base = rtrim(str_replace('\\', '/', $rel), '/');
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function months_ru(): array
{
    return [1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
}

function fdate($v): string
{
    if (!$v) return '—';
    $t = strtotime((string)$v);
    return date('d.m.Y', $t);
}

function fdatetime($v): string
{
    if (!$v) return '—';
    return date('d.m.Y, H:i', strtotime((string)$v));
}

function fdate_long($v): string
{
    $t = strtotime((string)$v);
    return (int)date('j', $t) . ' ' . months_ru()[(int)date('n', $t)];
}

function ftime($v): string
{
    return date('H:i', strtotime((string)$v));
}

function money($v): string
{
    if ($v === null || $v === '') return '—';
    return number_format((float)$v, 2, ',', ' ') . ' ₽';
}

function money0($v): string
{
    return number_format((float)$v, 0, ',', ' ') . ' ₽';
}

function yesno($v): string
{
    if ($v === null) return '—';
    return ($v === true || $v === 't' || $v === '1' || $v === 1) ? 'Да' : 'Нет';
}

function is_true($v): bool
{
    return $v === true || $v === 't' || $v === 'true' || $v === '1' || $v === 1;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $ok = isset($_POST['_csrf']) && hash_equals($_SESSION['csrf'] ?? '', (string)$_POST['_csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Сессия устарела. Вернитесь назад и обновите страницу.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function old(string $k, $default = '')
{
    return $_POST[$k] ?? $default;
}

function db_error_message(PDOException $ex): string
{
    $state = $ex->errorInfo[0] ?? $ex->getCode();
    return match ((string)$state) {
        '23505' => 'Запись с таким значением уже существует (нарушена уникальность).',
        '23503' => 'Операция невозможна: запись связана с другими данными.',
        '23514' => 'Значение не соответствует допустимым ограничениям (проверьте даты, суммы и диапазоны).',
        '23502' => 'Заполните все обязательные поля.',
        '22001' => 'Введённый текст слишком длинный для этого поля.',
        '22007', '22008', '22P02' => 'Некорректный формат значения.',
        default => 'Ошибка базы данных: ' . $ex->getMessage(),
    };
}

function plural(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) return $many;
    if ($n1 > 1 && $n1 < 5) return $few;
    if ($n1 === 1) return $one;
    return $many;
}

/**
 * Состояние абонемента студента за месяц ($month = 'YYYY-MM', по умолчанию — текущий).
 * В оплату абонемента идут только платежи с назначением «Абонемент…», дата которых попадает в этот месяц.
 * Платежи с другим назначением (прокат, билеты и т.д.) возвращаются отдельно в 'other'.
 */
function subscription_status(int $studentId, ?string $month = null): array
{
    $month = $month ?: date('Y-m');
    $fee = (float)$GLOBALS['config']['monthly_fee'];
    $sum = fn(string $cond) => (float)scalar(
        "SELECT COALESCE(SUM(amount), 0) FROM Payment
         WHERE id_student = ? AND to_char(payment_date, 'YYYY-MM') = ? AND purpose $cond 'Абонемент%'",
        [$studentId, $month]
    );
    $paid = $sum('ILIKE');
    return [
        'month' => $month,
        'fee'   => $fee,
        'paid'  => $paid,
        'debt'  => max($fee - $paid, 0),
        'other' => $sum('NOT ILIKE'),
    ];
}

function online_payment_enabled(): bool
{
    return (bool)($GLOBALS['config']['online_payment'] ?? true);
}

function rental_days(): int
{
    return max(1, (int)($GLOBALS['config']['rental_days'] ?? 14));
}

/**
 * Костюмы ($kind = 'costume') или реквизит ($kind = 'item'), которые сейчас свободны:
 * по ним нет невозвращённой выдачи. С $id возвращает только этот предмет (или пустой массив).
 * Поля: id, name, price, note (размер для костюма, состояние для реквизита).
 */
function rental_available(string $kind, ?int $id = null): array
{
    if ($kind === 'costume') {
        $sql = "SELECT c.id_costume AS id, c.costume_name AS name, c.rental_price AS price, s.size_code AS note
                FROM Costume c LEFT JOIN Size s ON s.id_size = c.id_size
                WHERE NOT EXISTS (SELECT 1 FROM Costume_issue x WHERE x.id_costume = c.id_costume AND x.actual_return_date IS NULL)";
        $key = 'c.id_costume';
    } else {
        $sql = "SELECT i.id_item AS id, i.item_name AS name, i.rental_price AS price, i.condition AS note
                FROM Item i
                WHERE NOT EXISTS (SELECT 1 FROM Item_issue x WHERE x.id_item = i.id_item AND x.actual_return_date IS NULL)";
        $key = 'i.id_item';
    }
    $params = [];
    if ($id !== null) { $sql .= " AND $key = ?"; $params[] = $id; }
    return rows($sql . ' ORDER BY name', $params);
}

/**
 * Проверка email с понятным текстом ошибки.
 * Возвращает null, если адрес в порядке, иначе — что именно не так.
 */
function email_problem(string $email): ?string
{
    $email = trim($email);
    $len = mb_strlen($email);
    if ($email === '') return 'Укажите email.';
    if (preg_match('/\s/u', $email)) return 'В email не должно быть пробелов.';
    $at = substr_count($email, '@');
    if ($at === 0) return 'В email не хватает символа «@». Пример: name@mail.ru.';
    if ($at > 1) return 'В email должен быть только один символ «@».';
    [$local, $domain] = explode('@', $email);
    if ($local === '') return 'Перед «@» нужно указать имя почтового ящика, например name@mail.ru.';
    if ($domain === '') return 'После «@» нужно указать почтовый сервер, например name@mail.ru.';
    if ($len < 6) return "Email слишком короткий ({$len} симв.): нужно не меньше 6, например a@b.ru.";
    if ($len > 100) return "Email слишком длинный ({$len} симв.): не больше 100.";
    if (!str_contains($domain, '.')) return 'После «@» должен быть домен с точкой, например mail.ru.';
    if (str_starts_with($domain, '.') || str_ends_with($domain, '.') || str_contains($email, '..')) return 'Точки в email стоят неправильно: не в начале, не в конце домена и не подряд.';
    if (mb_strlen(substr($domain, (int)strrpos($domain, '.') + 1)) < 2) return 'Окончание адреса после последней точки слишком короткое (минимум 2 буквы), например .ru или .com.';
    $tld = substr($domain, (int)strrpos($domain, '.') + 1);
    if (!preg_match('/^(xn--[a-z0-9-]+|[a-z]{2,})$/i', $tld)) return 'Окончание адреса после последней точки должно состоять из букв (например .ru или .com), а не из цифр или знаков.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'В email есть недопустимые символы. Используйте латинские буквы, цифры и знаки . _ - +';
    return null;
}

/**
 * Минимальный возраст студента в студии (полных лет).
 * Берётся из возрастных категорий групп: наименьшее число среди них 
 * Если групп с цифрами в категории нет — 7.
 */
function studio_min_age(): int
{
    static $age = null;
    if ($age !== null) return $age;
    if (isset($GLOBALS['config']['min_age'])) return $age = max(1, (int)$GLOBALS['config']['min_age']);
    $ages = [];
    foreach (rows('SELECT DISTINCT age_category FROM "Group" WHERE age_category IS NOT NULL') as $r) {
        if (preg_match('/\d+/', (string)$r['age_category'], $m)) $ages[] = (int)$m[0];
    }
    return $age = $ages ? max(1, min($ages)) : 7;
}

/** Самая поздняя допустимая дата рождения на сегодня: сегодняшняя дата минус минимальный возраст. */
function max_birth_date(): string
{
    $y = (int)date('Y') - studio_min_age();
    $m = (int)date('n');
    $d = min((int)date('j'), (int)date('t', mktime(0, 0, 0, $m, 1, $y)));   // 29 февраля → 28-е в невисокосный год
    return sprintf('%04d-%02d-%02d', $y, $m, $d);
}

/** Текст ошибки, если студент младше минимального возраста студии (или дата в будущем). */
function birth_limit_message(): string
{
    $n = studio_min_age();
    return 'Студия принимает студентов от ' . $n . ' ' . plural($n, 'года', 'лет', 'лет')
         . ': дата рождения не может быть позже ' . date('d.m.Y', strtotime(max_birth_date())) . '.';
}

/**
 * Бухгалтер студии — сотрудник, у чьей учётной записи на сайте роль «бухгалтер».
 * Если таких несколько, берётся текущий пользователь (если он бухгалтер), иначе первый по порядку.
 * Если учётной записи нет — ищем сотрудника со специализацией «Бухгалтер…».
 * Возвращает ['id' => …, 'fullname' => …] или null.
 */
function studio_accountant(): ?array
{
    static $a = false;
    if ($a !== false) return $a;
    $me = (int)(current_user()['id'] ?? 0);
    $a = row("SELECT e.id_employee AS id, e.fullname FROM App_user u JOIN Employee e ON e.id_employee = u.id_employee
              WHERE u.role = 'accountant' ORDER BY (u.id_user = ?) DESC, u.id_user LIMIT 1", [$me]);
    if (!$a) {
        $a = row("SELECT e.id_employee AS id, e.fullname FROM Employee e
                  JOIN Employee_and_specializations es ON es.id_employee = e.id_employee
                  JOIN Employee_specializations s ON s.id_specialization = es.id_specialization
                  WHERE s.specialization_name ILIKE '%бухгалтер%' ORDER BY e.id_employee LIMIT 1");
    }
    return $a ?: null;
}
