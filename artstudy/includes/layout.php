<?php
function img(string $key): string
{
    static $files = [
        'seats'       => 'IMG_4020.jpeg',   // красные кресла зрительного зала
        'masks'       => 'IMG_4022.jpeg',   // золотые театральные маски
        'spotlight'   => 'IMG_4027.jpeg',   // пара в луче прожектора
        'silhouettes' => 'IMG_4030.jpeg',   // силуэты танцовщиц
    ];
    return url('assets/img/' . $files[$key]);
}

function photo_img(int $i, string $class = '', ?string $pos = null, bool $lazy = true): string
{
    static $keys  = ['masks', 'silhouettes', 'spotlight', 'seats'];
    static $focus = ['masks' => '50% 38%', 'silhouettes' => '50% 30%', 'spotlight' => '50% 72%', 'seats' => '50% 46%'];
    $key = $keys[(($i % 4) + 4) % 4];
    return '<img' . ($class !== '' ? ' class="' . e($class) . '"' : '')
        . ' src="' . e(img($key)) . '" alt="" style="object-position:' . e($pos ?? $focus[$key]) . '"'
        . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . ' decoding="async">';
}

function icon(string $name): string
{
    static $svg = [
        'arrow' => '<path d="M7 17 17 7M8 7h9v9"/>',
        'prev'  => '<path d="M19 12H5m6-6-6 6 6 6"/>',
        'next'  => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'star'  => '<path fill="currentColor" stroke="none" d="m12 2.8 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 16.8 6.6 19.7l1-6.1L3.2 9.3l6.1-.9z"/>',
        'lessons' => '<path d="M4 6h16M4 12h10M4 18h16"/>',
        'masks' => '<path d="M5 5h14v7a7 7 0 0 1-14 0zM9 11h.01M15 11h.01M9 15c1.8 1.4 4.2 1.4 6 0"/>',
        'talk'  => '<path d="M4 5h16v11H9l-5 4zM8 10h8M8 13h5"/>',
        'stage' => '<path d="M3 20h18M6 20V9l6-5 6 5v11M10 20v-5h4v5"/>',
    ];
    $inner = $svg[$name] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

function render_fonts(): void
{
    ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500&family=Onest:wght@400;500;600&display=swap" rel="stylesheet">
<?php
}


function render_head(string $title, string $active = ''): void
{
    $u = current_user();
    $app = $GLOBALS['config']['app_name'];
    $nav = [
        'index'     => ['index.php', 'Главная'],
        'about'     => ['about.php', 'О студии'],
        'schedule'  => ['schedule.php', 'Расписание'],
    ];
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($app) ?></title>
<?php render_fonts(); ?>
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="<?= $active === 'index' ? 'home' : '' ?>" style="--photo-spot:url('<?= e(img('spotlight')) ?>')">
<header class="site-header">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('index.php')) ?>"><span class="mark" aria-hidden="true"></span><?= e($app) ?></a>
    <button class="burger" aria-label="Меню" onclick="document.body.classList.toggle('nav-open')"><span></span><span></span></button>
    <nav class="main-nav">
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'on' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($u): ?>
        <a href="<?= e(url(home_for_role($u['role']))) ?>" class="<?= $active === 'cabinet' ? 'on' : '' ?>"><?= $u['role'] === 'student' ? 'Кабинет' : 'Панель' ?></a>
        <a class="btn small ghost" href="<?= e(url('logout.php')) ?>">Выйти</a>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>" class="<?= $active === 'login' ? 'on' : '' ?>">Вход</a>
        <a class="btn small" href="<?= e(url('register.php')) ?>">Записаться</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php
    render_flashes();
}

function render_flashes(): void
{
    $f = flashes();
    if (!$f) return;
    echo '<div class="wrap flashes">';
    foreach ($f as $m) {
        echo '<div class="flash ' . e($m['type']) . '">' . e($m['msg']) . '</div>';
    }
    echo '</div>';
}

function render_foot(): void
{
    $app = $GLOBALS['config']['app_name'];
    ?>
<footer class="site-footer">
  <div class="wrap">
    <div class="foot">
      <p class="foot-tag">Театральная студия: актёрское мастерство, сценическая речь, движение.</p>
      <nav>
        <a href="<?= e(url('index.php')) ?>">Главная</a>
        <a href="<?= e(url('about.php')) ?>">О студии</a>
        <a href="<?= e(url('schedule.php')) ?>">Расписание</a>
        <a href="<?= e(url(current_user() ? home_for_role(current_user()['role']) : 'login.php')) ?>"><?= current_user() ? 'Кабинет' : 'Вход' ?></a>
      </nav>
    </div>
    <div class="foot-word" aria-hidden="true"><?= e($app) ?></div>
  </div>
</footer>
<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
<?php
}


function panel_menu(): array
{
    return [
        'Обучение' => [
            ['lessons', 'Занятия', 'panel/list.php?e=lessons'],
            ['attendance', 'Посещаемость', 'panel/attendance.php'],
            ['groups', 'Группы', 'panel/list.php?e=groups'],
            ['students', 'Студенты', 'panel/list.php?e=students'],
            ['group_teachers', 'Преподаватели групп', 'panel/list.php?e=group_teachers'],
        ],
        'Спектакли' => [
            ['performances', 'Спектакли', 'panel/list.php?e=performances'],
            ['cast', 'Распределение ролей', 'panel/list.php?e=cast'],
        ],
        'Финансы' => [
            ['payments', 'Платежи', 'panel/list.php?e=payments'],
            ['debts', 'Задолженности', 'panel/debts.php'],
            ['finance', 'Финансовый отчёт', 'panel/finance.php'],
        ],
        'Гардероб' => [
            ['costume_issues', 'Выдача костюмов', 'panel/list.php?e=costume_issues'],
            ['costumes', 'Костюмы', 'panel/list.php?e=costumes'],
            ['item_issues', 'Выдача реквизита', 'panel/list.php?e=item_issues'],
            ['items', 'Реквизит', 'panel/list.php?e=items'],
            ['sizes', 'Размеры', 'panel/list.php?e=sizes'],
        ],
        'Справочники' => [
            ['employees', 'Сотрудники', 'panel/list.php?e=employees'],
            ['employee_specs', 'Квалификации', 'panel/list.php?e=employee_specs'],
            ['specializations', 'Специализации', 'panel/list.php?e=specializations'],
            ['directions', 'Направления', 'panel/list.php?e=directions'],
        ],
        'Система' => [
            ['users', 'Пользователи', 'panel/list.php?e=users'],
        ],
    ];
}

function render_panel_head(string $title, string $active = ''): void
{
    $u = require_staff();
    $app = $GLOBALS['config']['app_name'];
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($app) ?></title>
<?php render_fonts(); ?>
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="panel-body">
<aside class="sidebar">
  <a class="brand" href="<?= e(url('index.php')) ?>"><span class="mark" aria-hidden="true"></span><?= e($app) ?></a>
  <a class="side-link <?= $active === 'dashboard' ? 'on' : '' ?>" href="<?= e(url('panel/')) ?>">Обзор</a>
  <?php foreach (panel_menu() as $group => $items):
      $vis = array_filter($items, fn($i) => can($i[0], 'r'));
      if (!$vis) continue; ?>
    <div class="side-group"><?= e($group) ?></div>
    <?php foreach ($vis as [$key, $label, $href]): ?>
      <a class="side-link <?= $active === $key ? 'on' : '' ?>" href="<?= e(url($href)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <div class="side-user">
    <div class="who"><?= e($u['name']) ?></div>
    <div class="muted small"><?= e(ROLE_LABELS[$u['role']]) ?></div>
    <a class="side-link" href="<?= e(url('logout.php')) ?>">Выйти</a>
  </div>
</aside>
<div class="panel-main">
  <button class="burger panel-burger" aria-label="Меню" onclick="document.body.classList.toggle('side-open')"><span></span><span></span></button>
  <?php render_flashes(); ?>
  <div class="panel-content">
<?php
}

function render_panel_foot(): void
{
    echo "  </div>\n</div>\n<script src=\"" . e(url('assets/app.js')) . "\"></script>\n</body>\n</html>";
}
