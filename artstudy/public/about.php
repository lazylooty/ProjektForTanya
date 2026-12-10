<?php
require __DIR__ . '/../includes/bootstrap.php';

$directions = rows('SELECT d.*, (SELECT COUNT(*) FROM "Group" g WHERE g.id_direction = d.id_direction) AS groups_cnt
                    FROM Activity_directions d ORDER BY d.id_direction');
$team = rows("SELECT e.id_employee, e.fullname,
                     COALESCE(string_agg(DISTINCT s.specialization_name, ', '), '') AS specs
              FROM Employee e
              JOIN Group_teacher gt ON gt.id_employee = e.id_employee
              LEFT JOIN Employee_and_specializations es ON es.id_employee = e.id_employee
              LEFT JOIN Employee_specializations s ON s.id_specialization = es.id_specialization
              GROUP BY e.id_employee, e.fullname ORDER BY e.fullname");

function initials(string $name): string
{
    return preg_match('/^(\p{L})\S*\s+(\p{L})/u', trim($name), $m) ? $m[1] . $m[2] : mb_substr(trim($name), 0, 2);
}

render_head('О студии', 'about');
?>
<main class="wrap">
  <div class="page-head split">
    <h1>О студии</h1>
    <p>«ArtStudy» — образовательная студия дополнительного образования. Мы обучаем актёрскому мастерству, сценической речи и движению для разных возрастных групп и ставим собственные спектакли.</p>
  </div>

  <section class="sec">
    <h2 class="block-title">Чем мы занимаемся</h2>
    <div class="about-grid">
      <div class="photo-tile"><?= photo_img(0, '', '50% 40%') ?></div>
      <div class="about-tile">
        <span class="tile-icon"><?= icon('lessons') ?></span>
        <div><h3>Занятия</h3><p>Групповые и индивидуальные занятия для детей и взрослых.</p></div>
      </div>
      <div class="about-tile dark">
        <span class="tile-icon"><?= icon('masks') ?></span>
        <div><h3>Спектакли</h3><p>Постановки в жанрах театра кукол, мюзикла, немого кино и сценического голоса.</p></div>
      </div>
      <div class="about-tile soft">
        <span class="tile-icon"><?= icon('talk') ?></span>
        <div><h3>Мастер-классы</h3><p>Творческие вечера и мастер-классы приглашённых педагогов.</p></div>
      </div>
      <div class="about-tile">
        <span class="tile-icon"><?= icon('stage') ?></span>
        <div><h3>Концерты</h3><p>Отчётные концерты и мероприятия для родителей и друзей студии.</p></div>
      </div>
    </div>
  </section>

  <section class="sec">
    <h2 class="block-title">Как проходит запись</h2>
    <ol class="steps-list wide">
      <li><h3>Знакомство</h3><p>Вы приходите или звоните в студию и получаете список доступных направлений.</p></li>
      <li><h3>Регистрация</h3><p>Администратор фиксирует ваши данные и записывает в подходящую группу.</p></li>
      <li><h3>Оплата</h3><p>После оплаты открывается доступ к занятиям, а также к аренде костюмов и реквизита.</p></li>
      <li><h3>Репетиции и сцена</h3><p>Распределяются роли, проходят репетиции, студенты участвуют в нескольких спектаклях.</p></li>
    </ol>
  </section>

  <section class="sec" id="directions">
    <h2 class="block-title">Направления</h2>
    <ul class="dir-list">
      <?php foreach ($directions as $d): ?>
        <li>
          <div class="dir-thumb"><?= photo_img((int)$d['id_direction'] - 1) ?></div>
          <h3><?= e($d['direction_name']) ?></h3>
          <p><?= e($d['description']) ?></p>
          <div class="tag-col"><span class="tag"><?= (int)$d['groups_cnt'] . ' ' . plural((int)$d['groups_cnt'], 'группа', 'группы', 'групп') ?></span></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <?php if ($team): ?>
  <section class="sec" id="team">
    <h2 class="block-title">Преподаватели</h2>
    <div class="team">
      <?php foreach ($team as $t): ?>
        <div class="person">
          <span class="ava"><?= e(initials($t['fullname'])) ?></span>
          <div>
            <h3><?= e($t['fullname']) ?></h3>
            <p><?= e($t['specs'] ?: 'Преподаватель студии') ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>
<?php render_foot();
