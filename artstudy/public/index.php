<?php
require __DIR__ . '/../includes/bootstrap.php';

$directions = rows('SELECT d.*, (SELECT COUNT(*) FROM "Group" g WHERE g.id_direction = d.id_direction) AS groups_cnt
                    FROM Activity_directions d ORDER BY d.id_direction');
$performances = rows('SELECT p.*, d.direction_name FROM Performance p
                      LEFT JOIN Activity_directions d ON d.id_direction = p.direction_id
                      WHERE p.performance_date >= now() ORDER BY p.performance_date LIMIT 6');
$stats = [
    'students' => (int)scalar('SELECT COUNT(*) FROM Student'),
    'groups'   => (int)scalar('SELECT COUNT(*) FROM "Group"'),
    'teachers' => (int)scalar('SELECT COUNT(DISTINCT id_employee) FROM Group_teacher'),
    'shows'    => (int)scalar('SELECT COUNT(*) FROM Performance'),
];

$showDirs = [];
foreach ($performances as $p) {
    if ($p['direction_id'] && $p['direction_name']) $showDirs[(int)$p['direction_id']] = $p['direction_name'];
}

$me = current_user();
$joinUrl = $me ? home_for_role($me['role']) : 'register.php';

render_head('Театральная студия', 'index');
?>
<main>
  <section class="hero">
    <?= photo_img(3, 'hero-img', '50% 44%', false) ?>
    <div class="hero-body">
      <h1 class="hero-title">Сцена</h1>
      <p class="hero-lead">Театральная студия для детей и взрослых: актёрское мастерство, сценическая речь и движение.</p>
    </div>
    <form class="finder" action="<?= e(url('schedule.php')) ?>" method="get">
      <label class="finder-cell"><span>Что показать</span>
        <select name="type">
          <option value="all">Занятия и спектакли</option>
          <option value="lessons">Только занятия</option>
          <option value="shows">Только спектакли</option>
        </select>
      </label>
      <label class="finder-cell"><span>С даты</span><input type="date" name="from" value="<?= e(date('Y-m-d')) ?>"></label>
      <label class="finder-cell"><span>По дату</span><input type="date" name="to" value="<?= e(date('Y-m-d', strtotime('+30 days'))) ?>"></label>
      <button class="finder-go" type="submit">Найти <?= icon('arrow') ?></button>
    </form>
  </section>

  <section class="intro wrap">
    <div class="chips-row">
      <span class="chip"><i class="dot"></i>Театральная студия</span>
      <span class="chip"><?= icon('star') ?><?= $stats['students'] . ' ' . plural($stats['students'], 'студент', 'студента', 'студентов') ?></span>
    </div>

    <h2 class="mega"><span>Здесь учатся</span><span>выходить на сцену</span></h2>

    <div class="track" data-track hidden><span class="track-end"></span><span class="track-pin"></span></div>

    <div class="intro-row">
      <div class="intro-copy">
        <h3>Не скучная школа, а живой театр</h3>
        <p>Учим детей и взрослых. Группы до 20 человек, свои спектакли и настоящая сцена. Костюмы и реквизит студии выдаются студентам.</p>
        <a class="btn" href="<?= e(url($joinUrl)) ?>"><?= $me ? 'Перейти в кабинет' : 'Занять место' ?></a>
      </div>
      <div>
        <div class="reel" data-reel>
          <?php foreach ($directions as $d): ?>
            <a class="reel-card" href="<?= e(url('about.php#directions')) ?>">
              <div class="reel-photo">
                <?= photo_img((int)$d['id_direction'] - 1) ?>
                <span class="chip glass"><?= (int)$d['groups_cnt'] . ' ' . plural((int)$d['groups_cnt'], 'группа', 'группы', 'групп') ?></span>
              </div>
              <div class="reel-cap">
                <h3><?= e($d['direction_name']) ?></h3>
                <p><?= e($d['description']) ?></p>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
        <div class="reel-ctl" data-reel-ctl hidden>
          <button class="round-btn" type="button" data-prev aria-label="Назад"><?= icon('prev') ?></button>
          <button class="round-btn" type="button" data-next aria-label="Вперёд"><?= icon('next') ?></button>
        </div>
      </div>
    </div>
  </section>

  <section class="afisha wrap" id="afisha">
    <div class="afisha-head">
      <h2 class="display">Что на сцене</h2>
      <div class="side">
        <p>Ближайшие спектакли студии: дата, время и цена билета.</p>
        <a class="btn ghost" href="<?= e(url('schedule.php?type=shows')) ?>">Вся афиша</a>
      </div>
    </div>

    <?php if (count($showDirs) > 1): ?>
      <div class="filter" data-filter hidden>
        <button type="button" data-f="all" aria-pressed="true">Все</button>
        <?php foreach ($showDirs as $id => $name): ?>
          <button type="button" data-f="<?= (int)$id ?>" aria-pressed="false"><?= e($name) ?></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($performances): ?>
      <div class="tickets">
        <?php foreach ($performances as $p): ?>
          <article class="ticket" data-dir="<?= (int)$p['direction_id'] ?>">
            <div class="ticket-main">
              <div class="ticket-top"><h3><?= e($p['performance_name']) ?></h3></div>
              <div class="ticket-photo">
                <?= photo_img(max(1, (int)$p['direction_id']) - 1) ?>
                <span class="chip glass"><?= e($p['direction_name'] ?? 'Спектакль') ?></span>
              </div>
              <p><?= e($p['description']) ?></p>
            </div>
            <dl class="ticket-stub">
              <div><dt>Дата</dt><dd><?= e(fdate_long($p['performance_date'])) ?></dd></div>
              <div><dt>Начало</dt><dd><?= e(ftime($p['performance_date'])) ?></dd></div>
              <div><dt>Билет</dt><dd class="price"><?= e(money0($p['ticket_price'])) ?></dd></div>
            </dl>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <p>Новые спектакли скоро появятся в афише. Пока можно посмотреть расписание занятий.</p>
        <a class="btn" href="<?= e(url('schedule.php')) ?>">Открыть расписание</a>
      </div>
    <?php endif; ?>
  </section>

  <section class="how wrap">
    <div class="how-photo"><?= photo_img(2, '', '50% 70%') ?></div>
    <div>
      <h2 class="block-title">Как попасть к нам</h2>
      <ol class="steps-list">
        <li><h3>Выберите направление</h3><p>Познакомьтесь с направлениями и возрастными группами.</p></li>
        <li><h3>Зарегистрируйтесь</h3><p>Оставьте данные и получите личный кабинет студента.</p></li>
        <li><h3>Оплатите абонемент</h3><p>Оплата принимается в студии: наличными, картой или переводом.</p></li>
        <li><h3>Выходите на сцену</h3><p>Занимайтесь, берите костюмы и реквизит, играйте в спектаклях.</p></li>
      </ol>
    </div>
  </section>


  <section class="bento wrap">
    <div class="tile cut">
      <div class="tile-bg"></div>
      <div class="num"><?= $stats['students'] ?></div>
      <div class="cap"><?= plural($stats['students'], 'студент', 'студента', 'студентов') ?> занимаются в студии</div>
      <span class="notch"><a href="<?= e(url($joinUrl)) ?>" aria-label="Записаться"><?= icon('arrow') ?></a></span>
    </div>
    <div class="tile photo span2 plain"><div class="tile-bg"><?= photo_img(1, '', '50% 28%') ?></div></div>
    <div class="tile cut">
      <div class="tile-bg"></div>
      <div class="num"><?= $stats['groups'] ?></div>
      <div class="cap"><?= plural($stats['groups'], 'учебная группа', 'учебные группы', 'учебных групп') ?></div>
      <span class="notch"><a href="<?= e(url('schedule.php?type=lessons')) ?>" aria-label="Занятия"><?= icon('arrow') ?></a></span>
    </div>

    <div class="tile light">
      <div class="tile-bg"></div>
      <p>В группе не больше <strong>20 человек</strong>. За каждой закреплён основной преподаватель, а расписание занятий всегда видно на сайте.</p>
    </div>
    <div class="tile cut">
      <div class="tile-bg"></div>
      <div class="num"><?= $stats['teachers'] ?></div>
      <div class="cap"><?= plural($stats['teachers'], 'преподаватель', 'преподавателя', 'преподавателей') ?></div>
      <span class="notch"><a href="<?= e(url('about.php#team')) ?>" aria-label="Преподаватели"><?= icon('arrow') ?></a></span>
    </div>
    <div class="tile photo cut span2">
      <div class="tile-bg"><?= photo_img(0, '', '50% 30%') ?></div>
      <div class="num"><?= $stats['shows'] ?></div>
      <div class="cap"><?= plural($stats['shows'], 'спектакль', 'спектакля', 'спектаклей') ?> в репертуаре студии</div>
      <span class="notch"><a href="<?= e(url('schedule.php?type=shows')) ?>" aria-label="Афиша"><?= icon('arrow') ?></a></span>
    </div>
  </section>

  <section class="wrap">
    <div class="cta">
      <?= photo_img(2, '', '50% 72%') ?>
      <h2>Займите место в зале</h2>
      <p>Запишитесь в студию, получите личный кабинет и расписание своей группы.</p>
      <div class="actions">
        <a class="btn light" href="<?= e(url($joinUrl)) ?>"><?= $me ? 'Перейти в кабинет' : 'Записаться в студию' ?></a>
        <a class="btn outline-light" href="<?= e(url('schedule.php')) ?>">Смотреть расписание</a>
      </div>
    </div>
  </section>
</main>
<?php render_foot();
