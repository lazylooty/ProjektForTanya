<?php
// Аутентификация и права доступа

const ROLE_LABELS = [
    'admin'       => 'Администратор',
    'director'    => 'Директор студии',
    'coordinator' => 'Координатор',
    'teacher'     => 'Преподаватель',
    'accountant'  => 'Бухгалтер',
    'costumer'    => 'Костюмер',
    'student'     => 'Студент',
];

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_staff(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] !== 'student';
}

function login_user(string $login, string $password): bool
{
    $u = row('SELECT * FROM App_user WHERE lower(login) = lower(?)', [trim($login)]);
    if (!$u || !password_verify($password, $u['password_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    $name = $login;
    if ($u['id_employee']) {
        $name = scalar('SELECT fullname FROM Employee WHERE id_employee = ?', [$u['id_employee']]) ?: $login;
    } elseif ($u['id_student']) {
        $name = scalar('SELECT fullname FROM Student WHERE id_student = ?', [$u['id_student']]) ?: $login;
    }
    $_SESSION['user'] = [
        'id'          => (int)$u['id_user'],
        'login'       => $u['login'],
        'role'        => $u['role'],
        'id_student'  => $u['id_student'] ? (int)$u['id_student'] : null,
        'id_employee' => $u['id_employee'] ? (int)$u['id_employee'] : null,
        'name'        => $name,
    ];
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function home_for_role(?string $role): string
{
    return $role === 'student' ? 'cabinet.php' : 'panel/';
}

function require_login(?array $roles = null): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Для доступа войдите в систему.');
        redirect('login.php');
    }
    if ($roles !== null && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        render_head('Доступ запрещён');
        echo '<main class="wrap narrow center"><h1>Доступ запрещён</h1><p class="muted">У вашей роли нет прав на эту страницу.</p>'
            . '<p><a class="btn" href="' . e(url(home_for_role($u['role']))) . '">Вернуться</a></p></main>';
        render_foot();
        exit;
    }
    return $u;
}

function require_staff(): array
{
    return require_login(['admin', 'director', 'coordinator', 'teacher', 'accountant', 'costumer']);
}


function permissions(): array
{
    static $p = null;
    if ($p !== null) return $p;

    $all = ['admin' => 'rcud', 'director' => 'r'];
    $p = [
        'directions'      => $all,
        'specializations' => $all,
        'employees'       => $all,
        'employee_specs'  => $all,
        'sizes'           => $all + ['costumer' => 'r'],
        'users'           => ['admin' => 'rcud'],
        'lessons'         => $all + ['coordinator' => 'rcud', 'teacher' => 'rcu'],
        'groups'          => $all + ['coordinator' => 'rcud', 'teacher' => 'r'],
        'students'        => $all + ['coordinator' => 'rcud', 'teacher' => 'r'],
        'group_teachers'  => $all + ['coordinator' => 'rcud'],
        'performances'    => $all + ['coordinator' => 'rcud', 'teacher' => 'r'],
        'cast'            => $all + ['coordinator' => 'rcud', 'teacher' => 'r'],
        'attendance'      => $all + ['coordinator' => 'r', 'teacher' => 'rcu'],
        'payments'        => $all + ['accountant' => 'rcud'],
        'costumes'        => $all + ['costumer' => 'rcud'],
        'costume_issues'  => $all + ['costumer' => 'rcud', 'accountant' => 'r'],
        'items'           => $all + ['costumer' => 'rcud'],
        'item_issues'     => $all + ['costumer' => 'rcud', 'accountant' => 'r'],

        'debts'           => $all + ['accountant' => 'r'],
        'finance'         => $all + ['accountant' => 'r'],
    ];
    return $p;
}

function can(string $entity, string $action): bool
{
    $u = current_user();
    if (!$u) return false;
    $perm = permissions()[$entity][$u['role']] ?? '';
    return str_contains($perm, $action);
}

function require_can(string $entity, string $action = 'r'): array
{
    $u = require_staff();
    if (!can($entity, $action)) {
        http_response_code(403);
        render_head('Доступ запрещён');
        echo '<main class="wrap narrow center"><h1>Недостаточно прав</h1><p class="muted">Это действие недоступно для роли «'
            . e(ROLE_LABELS[$u['role']]) . '».</p><p><a class="btn" href="' . e(url('panel/')) . '">В панель</a></p></main>';
        render_foot();
        exit;
    }
    return $u;
}
