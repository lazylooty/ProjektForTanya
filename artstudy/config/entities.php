<?php

function lookups(): array
{
    return [
        'directions'      => 'SELECT id_direction AS id, direction_name AS label FROM Activity_directions ORDER BY 2',
        'specializations' => 'SELECT id_specialization AS id, specialization_name AS label FROM Employee_specializations ORDER BY 2',
        'employees'       => 'SELECT id_employee AS id, fullname AS label FROM Employee ORDER BY 2',
        'students'        => 'SELECT id_student AS id, fullname AS label FROM Student ORDER BY 2',
        'groups'          => 'SELECT id_group AS id, group_name AS label FROM "Group" ORDER BY 2',
        'lessons'         => "SELECT id_lesson AS id, to_char(lesson_date, 'DD.MM.YYYY HH24:MI') || ' — ' || topic AS label FROM Lesson ORDER BY lesson_date DESC",
        'performances'    => 'SELECT id_performance AS id, performance_name AS label FROM Performance ORDER BY 2',
        'sizes'           => 'SELECT id_size AS id, size_code || \' — \' || size_name AS label FROM Size ORDER BY id_size',
        'costumes'        => 'SELECT c.id_costume AS id, c.costume_name || COALESCE(\' (\' || s.size_code || \')\', \'\') AS label FROM Costume c LEFT JOIN Size s ON s.id_size = c.id_size ORDER BY 2',
        'items'           => 'SELECT id_item AS id, item_name AS label FROM Item ORDER BY 2',
        'students_g'      => "SELECT s.id_student AS id, s.fullname || COALESCE(' — ' || g.group_name, '') AS label FROM Student s LEFT JOIN \"Group\" g ON g.id_group = s.id_group ORDER BY s.fullname",
    ];
}

function entities(): array
{
    static $E = null;
    if ($E !== null) return $E;

    $purposes = ['Абонемент на месяц', 'Аренда костюма', 'Аренда реквизита', 'Билеты на спектакль', 'Мастер-класс', 'Другое'];

    $E = [
        'directions' => [
            'table' => 'Activity_directions', 'pk' => 'id_direction', 'title' => 'Направления', 'single' => 'направление',
            'select' => 'SELECT * FROM Activity_directions', 'order' => 'direction_name',
            'search' => ['direction_name', 'description'],
            'columns' => ['direction_name' => ['Название'], 'description' => ['Описание']],
            'fields' => [
                'direction_name' => ['Название', 'text', 'req' => true, 'max' => 50],
                'description'    => ['Описание', 'textarea', 'max' => 300],
            ],
        ],
        'specializations' => [
            'table' => 'Employee_specializations', 'pk' => 'id_specialization', 'title' => 'Специализации сотрудников', 'single' => 'специализацию',
            'select' => 'SELECT * FROM Employee_specializations', 'order' => 'specialization_name',
            'search' => ['specialization_name', 'description'],
            'columns' => ['specialization_name' => ['Название'], 'description' => ['Описание']],
            'fields' => [
                'specialization_name' => ['Название', 'text', 'req' => true, 'max' => 50],
                'description'         => ['Описание', 'textarea', 'max' => 300],
            ],
        ],
        'employees' => [
            'table' => 'Employee', 'pk' => 'id_employee', 'title' => 'Сотрудники', 'single' => 'сотрудника',
            'select' => 'SELECT * FROM Employee', 'order' => 'fullname',
            'search' => ['fullname', 'email', 'phone'],
            'columns' => ['fullname' => ['ФИО'], 'phone' => ['Телефон'], 'email' => ['Email'], 'hire_date' => ['Принят', 'date']],
            'fields' => [
                'fullname'  => ['ФИО', 'text', 'req' => true, 'max' => 100],
                'phone'     => ['Телефон', 'tel', 'max' => 20, 'hint' => '11 цифр, например 89001234567'],
                'email'     => ['Email', 'email', 'max' => 100],
                'hire_date' => ['Дата приёма на работу', 'date', 'req' => true, 'maxdate' => 'today', 'default' => 'today'],
            ],
        ],
        'employee_specs' => [
            'table' => 'Employee_and_specializations', 'pk' => 'id_employee_specializations', 'title' => 'Квалификации сотрудников', 'single' => 'квалификацию',
            'select' => 'SELECT es.id_employee_specializations AS id, es.certification_date, e.fullname AS employee, s.specialization_name AS specialization
                         FROM Employee_and_specializations es
                         LEFT JOIN Employee e ON e.id_employee = es.id_employee
                         LEFT JOIN Employee_specializations s ON s.id_specialization = es.id_specialization',
            'order' => 'e.fullname', 'search' => ['e.fullname', 's.specialization_name'],
            'columns' => ['employee' => ['Сотрудник'], 'specialization' => ['Специализация'], 'certification_date' => ['Дата сертификации', 'date']],
            'fields' => [
                'id_employee'        => ['Сотрудник', 'select', 'req' => true, 'lookup' => 'employees'],
                'id_specialization'  => ['Специализация', 'select', 'req' => true, 'lookup' => 'specializations'],
                'certification_date' => ['Дата сертификации', 'date', 'maxdate' => 'today', 'default' => 'today'],
            ],
        ],
        'sizes' => [
            'table' => 'Size', 'pk' => 'id_size', 'title' => 'Размеры костюмов', 'single' => 'размер',
            'select' => 'SELECT * FROM Size', 'order' => 'id_size',
            'search' => ['size_code', 'size_name'],
            'columns' => ['size_code' => ['Код'], 'size_name' => ['Название']],
            'fields' => [
                'size_code' => ['Код размера', 'select', 'req' => true, 'choices' => ['XS', 'S', 'M', 'L', 'XL']],
                'size_name' => ['Название', 'text', 'req' => true, 'max' => 15],
            ],
        ],
        'lessons' => [
            'table' => 'Lesson', 'pk' => 'id_lesson', 'title' => 'Занятия', 'single' => 'занятие',
            'select' => "SELECT l.id_lesson AS id, l.lesson_date, l.topic, l.room_number, e.fullname AS teacher,
                                (SELECT string_agg(g.group_name, ', ' ORDER BY g.group_name) FROM \"Group\" g WHERE g.id_lesson = l.id_lesson) AS groups
                         FROM Lesson l LEFT JOIN Employee e ON e.id_employee = l.id_employee",
            'order' => 'l.lesson_date DESC', 'search' => ['l.topic', 'e.fullname'],
            'columns' => ['lesson_date' => ['Дата и время', 'datetime'], 'topic' => ['Тема'], 'groups' => ['Группы'], 'room_number' => ['Ауд.'], 'teacher' => ['Преподаватель']],
            'fields' => [
                'lesson_date' => ['Дата и время', 'datetime', 'req' => true],
                'topic'       => ['Тема занятия', 'text', 'req' => true, 'max' => 60],
                'room_number' => ['Номер аудитории', 'number', 'req' => true, 'min' => 1, 'step' => 1],
                'id_employee' => ['Преподаватель', 'select', 'req' => true, 'lookup' => 'employees'],
            ],
            'validate' => 'validate_lesson',
        ],
        'groups' => [
            'table' => '"Group"', 'pk' => 'id_group', 'title' => 'Группы', 'single' => 'группу',
            'select' => 'SELECT g.id_group AS id, g.group_name, g.age_category, g.count_students, d.direction_name AS direction,
                                l.topic AS lesson_topic
                         FROM "Group" g LEFT JOIN Activity_directions d ON d.id_direction = g.id_direction
                         LEFT JOIN Lesson l ON l.id_lesson = g.id_lesson',
            'order' => 'g.group_name', 'search' => ['g.group_name', 'g.age_category', 'd.direction_name'],
            'columns' => ['group_name' => ['Группа'], 'direction' => ['Направление'], 'age_category' => ['Возраст'], 'count_students' => ['Студентов', 'groupcount'], 'lesson_topic' => ['Занятие']],
            'fields' => [
                'group_name'   => ['Название группы', 'text', 'req' => true, 'max' => 30],
                'age_category' => ['Возрастная категория', 'text', 'req' => true, 'max' => 15, 'hint' => 'Например: 7–10 лет, 18+'],
                'id_direction' => ['Направление', 'select', 'req' => true, 'lookup' => 'directions'],
                'id_lesson'    => ['Занятие', 'select', 'lookup' => 'lessons', 'blank' => true],
            ],
            'detail' => 'panel/group.php',
        ],
        'students' => [
            'table' => 'Student', 'pk' => 'id_student', 'title' => 'Студенты', 'single' => 'студента',
            'select' => 'SELECT s.id_student AS id, s.fullname, s.birthday, s.phone, s.email, s.registration_date, g.group_name AS grp
                         FROM Student s LEFT JOIN "Group" g ON g.id_group = s.id_group',
            'order' => 's.fullname', 'search' => ['s.fullname', 's.email', 's.phone', 'g.group_name'],
            'columns' => ['fullname' => ['ФИО'], 'birthday' => ['Рождение', 'date'], 'phone' => ['Телефон'], 'email' => ['Email'], 'grp' => ['Группа']],
            'fields' => [
                'fullname'          => ['ФИО', 'text', 'req' => true, 'max' => 100],
                'birthday'          => ['Дата рождения', 'date', 'req' => true, 'maxdate' => 'min_age'],
                'phone'             => ['Телефон', 'tel', 'max' => 20, 'hint' => '11 цифр, например 89001234567'],
                'email'             => ['Email', 'email', 'max' => 100],
                'registration_date' => ['Дата регистрации', 'date', 'maxdate' => 'today', 'default' => 'today'],
                'id_group'          => ['Группа', 'select', 'lookup' => 'groups', 'blank' => true],
            ],
            'validate' => 'validate_student', 'after' => 'recount_groups',
            'row_links' => [['Назначить роль', 'panel/edit.php?e=cast&pre_id_student={id}', '_self', 'cast', 'c']],
        ],
        'group_teachers' => [
            'table' => 'Group_teacher', 'pk' => 'id_group_teachers', 'title' => 'Преподаватели групп', 'single' => 'назначение',
            'select' => 'SELECT gt.id_group_teachers AS id, gt.assignment_date, gt.is_main_teacher, e.fullname AS teacher, g.group_name AS grp
                         FROM Group_teacher gt LEFT JOIN Employee e ON e.id_employee = gt.id_employee LEFT JOIN "Group" g ON g.id_group = gt.id_group',
            'order' => 'g.group_name, gt.is_main_teacher DESC', 'search' => ['e.fullname', 'g.group_name'],
            'columns' => ['grp' => ['Группа'], 'teacher' => ['Преподаватель'], 'is_main_teacher' => ['Основной', 'bool'], 'assignment_date' => ['Назначен', 'date']],
            'fields' => [
                'id_group'        => ['Группа', 'select', 'req' => true, 'lookup' => 'groups'],
                'id_employee'     => ['Преподаватель', 'select', 'req' => true, 'lookup' => 'employees'],
                'is_main_teacher' => ['Основной преподаватель', 'bool'],
                'assignment_date' => ['Дата назначения', 'date', 'req' => true, 'maxdate' => 'today', 'default' => 'today'],
            ],
            'validate' => 'validate_group_teacher',
        ],
        'performances' => [
            'table' => 'Performance', 'pk' => 'id_performance', 'title' => 'Спектакли', 'single' => 'спектакль',
            'select' => 'SELECT p.id_performance AS id, p.performance_name, p.performance_date, p.ticket_price, d.direction_name AS direction, p.description
                         FROM Performance p LEFT JOIN Activity_directions d ON d.id_direction = p.direction_id',
            'order' => 'p.performance_date DESC', 'search' => ['p.performance_name', 'd.direction_name', 'p.description'],
            'columns' => ['performance_name' => ['Название'], 'performance_date' => ['Дата и время', 'datetime'], 'direction' => ['Направление'], 'ticket_price' => ['Билет', 'money']],
            'fields' => [
                'performance_name' => ['Название спектакля', 'text', 'req' => true, 'max' => 100],
                'performance_date' => ['Дата и время', 'datetime', 'req' => true, 'warn_future' => 12],
                'ticket_price'     => ['Стоимость билета, ₽', 'number', 'req' => true, 'min' => 300, 'max' => 3000, 'step' => '0.01', 'hint' => 'От 300 до 3000 ₽'],
                'direction_id'     => ['Направление', 'select', 'lookup' => 'directions', 'blank' => true],
                'description'      => ['Описание', 'textarea', 'max' => 150],
            ],
        ],
        'cast' => [
            'table' => 'Roles', 'pk' => 'id_roles', 'title' => 'Распределение ролей', 'single' => 'роль',
            'select' => 'SELECT r.id_roles AS id, r.role_name, s.fullname AS student, p.performance_name AS performance
                         FROM Roles r LEFT JOIN Student s ON s.id_student = r.id_student LEFT JOIN Performance p ON p.id_performance = r.id_performance',
            'order' => 'p.performance_name, r.role_name', 'search' => ['r.role_name', 's.fullname', 'p.performance_name'],
            'columns' => ['performance' => ['Спектакль'], 'role_name' => ['Роль'], 'student' => ['Студент']],
            'fields' => [
                'id_performance' => ['Спектакль', 'select', 'req' => true, 'lookup' => 'performances'],
                'role_name'      => ['Название роли', 'text', 'req' => true, 'max' => 100],
                'id_student'     => ['Студент', 'select', 'req' => true, 'lookup' => 'students_g'],
            ],
            'validate' => 'validate_cast', 'warn' => 'warn_cast',
        ],
        'payments' => [
            'table' => 'Payment', 'pk' => 'id_payment', 'title' => 'Платежи', 'single' => 'платёж',
            'select' => 'SELECT p.id_payment AS id, p.payment_date, p.amount, p.payment_method, p.purpose, s.fullname AS student, e.fullname AS cashier
                         FROM Payment p LEFT JOIN Student s ON s.id_student = p.id_student LEFT JOIN Employee e ON e.id_employee = p.id_employee',
            'order' => 'p.payment_date DESC, p.id_payment DESC', 'search' => ['s.fullname', 'p.purpose', 'p.payment_method'],
            'columns' => ['payment_date' => ['Дата', 'date'], 'student' => ['Студент'], 'purpose' => ['Назначение'], 'payment_method' => ['Способ'], 'amount' => ['Сумма', 'money']],
            'fields' => [
                'id_student'     => ['Студент', 'select', 'req' => true, 'lookup' => 'students', 'lock' => true,
                                     'lock_hint' => 'платёж и квитанция оформлены на этого студента, плательщика менять нельзя'],
                'payment_date'   => ['Дата платежа', 'date', 'req' => true, 'maxdate' => 'today', 'default' => 'today', 'hint' => 'Платёж засчитывается в тот месяц, на который приходится эта дата.'],
                'amount'         => ['Сумма, ₽', 'number', 'req' => true, 'min' => 0.01, 'max' => 15000, 'step' => '0.01', 'hint' => 'Не более 15 000 ₽'],
                'payment_method' => ['Способ оплаты', 'select', 'req' => true, 'choices' => ['Наличные', 'Карта', 'Перевод', 'Онлайн', 'Онлайн · карта', 'Онлайн · СБП']],
                  'purpose'        => ['Назначение', 'select', 'req' => true, 'choices' => $purposes, 'lock' => true,
                                     'lock_hint' => 'у оформленной квитанции назначение (абонемент, аренда костюма и т. д.) не меняется',
                                     'hint' => 'Долг по абонементу закрывают только платежи с назначением «Абонемент на месяц».'],
            ],
            'auto_cashier' => true, 
            'after' => 'payment_feedback',
            'row_links' => [['Квитанция', 'receipt.php?id={id}', '_blank']],

        ],
        'costumes' => [
            'table' => 'Costume', 'pk' => 'id_costume', 'title' => 'Костюмы', 'single' => 'костюм',
            'select' => 'SELECT c.id_costume AS id, c.costume_name, s.size_code, c.rental_price,
                                EXISTS (SELECT 1 FROM Costume_issue ci WHERE ci.id_costume = c.id_costume AND ci.actual_return_date IS NULL) AS issued
                         FROM Costume c LEFT JOIN Size s ON s.id_size = c.id_size',
            'order' => 'c.costume_name', 'search' => ['c.costume_name', 's.size_code'],
            'columns' => ['costume_name' => ['Костюм'], 'size_code' => ['Размер'], 'rental_price' => ['Прокат', 'money'], 'issued' => ['Статус', 'issued']],
            'issue_of_thing' => ['costume_issues', 'Costume_issue', 'id_costume'],
            'fields' => [
                'costume_name' => ['Название костюма', 'text', 'req' => true, 'max' => 50],
                'id_size'      => ['Размер', 'select', 'req' => true, 'lookup' => 'sizes'],
                'rental_price' => ['Стоимость проката, ₽', 'number', 'req' => true, 'min' => 200, 'max' => 10000, 'step' => '0.01', 'hint' => 'От 200 до 10 000 ₽'],
            ],
        ],
        'items' => [
            'table' => 'Item', 'pk' => 'id_item', 'title' => 'Реквизит', 'single' => 'предмет',
            'select' => 'SELECT i.id_item AS id, i.item_name, i.condition, i.rental_price,
                                EXISTS (SELECT 1 FROM Item_issue ii WHERE ii.id_item = i.id_item AND ii.actual_return_date IS NULL) AS issued
                         FROM Item i',
            'order' => 'i.item_name', 'search' => ['i.item_name', 'i.condition'],
            'columns' => ['item_name' => ['Предмет'], 'condition' => ['Состояние'], 'rental_price' => ['Прокат', 'money'], 'issued' => ['Статус', 'issued']],
            'issue_of_thing' => ['item_issues', 'Item_issue', 'id_item'],
            'fields' => [
                'item_name'    => ['Название предмета', 'text', 'req' => true, 'max' => 50],
                'condition'    => ['Состояние', 'select', 'choices' => ['Отличное', 'Хорошее', 'Удовлетворительное', 'Требует ремонта'], 'blank' => true],
                'rental_price' => ['Стоимость проката, ₽', 'number', 'req' => true, 'min' => 200, 'max' => 10000, 'step' => '0.01', 'hint' => 'От 200 до 10 000 ₽'],
            ],
        ],
        'costume_issues' => [
            'table' => 'Costume_issue', 'pk' => 'id_costume_issue', 'title' => 'Выдача костюмов', 'single' => 'выдачу костюма',
            'select' => 'SELECT ci.id_costume_issue AS id, ci.issue_date, ci.planned_return_date, ci.actual_return_date, c.costume_name AS thing, s.fullname AS student, e.fullname AS employee
                         FROM Costume_issue ci LEFT JOIN Costume c ON c.id_costume = ci.id_costume
                         LEFT JOIN Student s ON s.id_student = ci.id_student LEFT JOIN Employee e ON e.id_employee = ci.id_employee',
            'order' => '(ci.actual_return_date IS NULL) DESC, ci.planned_return_date', 'search' => ['c.costume_name', 's.fullname'],
            'columns' => ['thing' => ['Костюм'], 'student' => ['Студент'], 'issue_date' => ['Выдан', 'date'], 'planned_return_date' => ['Вернуть до', 'date'], 'actual_return_date' => ['Статус возврата', 'returnstatus']],
            'fields' => [
                'id_costume'          => ['Костюм', 'select', 'req' => true, 'lookup' => 'costumes'],
                'id_student'          => ['Студент', 'select', 'req' => true, 'lookup' => 'students'],
                'issue_date'          => ['Дата выдачи', 'date', 'req' => true, 'maxdate' => 'today', 'default' => 'today'],
                'planned_return_date' => ['Плановая дата возврата', 'date', 'req' => true],
                'actual_return_date'  => ['Фактическая дата возврата', 'date', 'maxdate' => 'today', 'hint' => 'Пусто — предмет ещё на руках. Укажите дату, чтобы отметить возврат.'],
                'id_employee'         => ['Выдал сотрудник', 'select', 'lookup' => 'employees', 'default' => 'me_employee', 'blank' => true],
            ],
            'validate' => 'validate_issue', 'issue_of' => ['Costume_issue', 'id_costume_issue', 'id_costume'], 'returnable' => true,
        ],
        'item_issues' => [
            'table' => 'Item_issue', 'pk' => 'id_item_issue', 'title' => 'Выдача реквизита', 'single' => 'выдачу реквизита',
            'select' => 'SELECT ii.id_item_issue AS id, ii.issue_date, ii.planned_return_date, ii.actual_return_date, i.item_name AS thing, s.fullname AS student, e.fullname AS employee
                         FROM Item_issue ii LEFT JOIN Item i ON i.id_item = ii.id_item
                         LEFT JOIN Student s ON s.id_student = ii.id_student LEFT JOIN Employee e ON e.id_employee = ii.id_employee',
            'order' => '(ii.actual_return_date IS NULL) DESC, ii.planned_return_date', 'search' => ['i.item_name', 's.fullname'],
            'columns' => ['thing' => ['Предмет'], 'student' => ['Студент'], 'issue_date' => ['Выдан', 'date'], 'planned_return_date' => ['Вернуть до', 'date'], 'actual_return_date' => ['Статус возврата', 'returnstatus']],
            'fields' => [
                'id_item'             => ['Предмет', 'select', 'req' => true, 'lookup' => 'items'],
                'id_student'          => ['Студент', 'select', 'req' => true, 'lookup' => 'students'],
                'issue_date'          => ['Дата выдачи', 'date', 'req' => true, 'maxdate' => 'today', 'default' => 'today'],
                'planned_return_date' => ['Плановая дата возврата', 'date', 'req' => true],
                'actual_return_date'  => ['Фактическая дата возврата', 'date', 'maxdate' => 'today', 'hint' => 'Пусто — предмет ещё на руках. Укажите дату, чтобы отметить возврат.'],
                'id_employee'         => ['Выдал сотрудник', 'select', 'lookup' => 'employees', 'default' => 'me_employee', 'blank' => true],
            ],
            'validate' => 'validate_issue', 'issue_of' => ['Item_issue', 'id_item_issue', 'id_item'], 'returnable' => true,
        ],
        'users' => [
            'table' => 'App_user', 'pk' => 'id_user', 'title' => 'Пользователи сайта', 'single' => 'пользователя',
            'select' => 'SELECT u.id_user AS id, u.login, u.role, e.fullname AS employee, s.fullname AS student
                         FROM App_user u LEFT JOIN Employee e ON e.id_employee = u.id_employee LEFT JOIN Student s ON s.id_student = u.id_student',
            'order' => 'u.role, u.login', 'search' => ['u.login', 'e.fullname', 's.fullname'],
            'columns' => ['login' => ['Логин'], 'role' => ['Роль', 'role'], 'employee' => ['Сотрудник'], 'student' => ['Студент']],
            'fields' => [
                'login'       => ['Логин', 'text', 'req' => true, 'max' => 50],
                'password'    => ['Пароль', 'password', 'min' => 6, 'hint' => 'При редактировании оставьте пустым, чтобы не менять'],
                'role'        => ['Роль', 'select', 'req' => true, 'choices' => array_keys(ROLE_LABELS), 'choice_labels' => ROLE_LABELS],
                'id_employee' => ['Сотрудник', 'select', 'lookup' => 'employees', 'blank' => true],
                'id_student'  => ['Студент', 'select', 'lookup' => 'students', 'blank' => true],
            ],
            'validate' => 'validate_user',
        ],
    ];
    return $E;
}


const LESSON_MINUTES = 90;

function validate_lesson(array $d, ?int $id): array
{
    $err = [];
    if (!empty($d['lesson_date']) && !empty($d['id_employee'])) {
        $busy = row("SELECT topic, lesson_date FROM Lesson
                     WHERE id_employee = ? AND id_lesson <> ? AND abs(extract(epoch FROM (lesson_date - ?::timestamp))) < ? * 60 LIMIT 1",
                    [$d['id_employee'], $id ?? 0, $d['lesson_date'], LESSON_MINUTES]);
        if ($busy) $err[] = 'Преподаватель уже ведёт занятие «' . $busy['topic'] . '» в это время (' . fdatetime($busy['lesson_date']) . ').';
    }
    if (!empty($d['lesson_date']) && !empty($d['room_number'])) {
        $busy = row("SELECT topic, lesson_date FROM Lesson
                     WHERE room_number = ? AND id_lesson <> ? AND abs(extract(epoch FROM (lesson_date - ?::timestamp))) < ? * 60 LIMIT 1",
                    [$d['room_number'], $id ?? 0, $d['lesson_date'], LESSON_MINUTES]);
        if ($busy) $err[] = 'Аудитория №' . $d['room_number'] . ' занята в это время занятием «' . $busy['topic'] . '».';
    }
    return $err;
}


function payment_feedback(array $d = []): void
{
    $sid = (int)($d['id_student'] ?? 0);
    if (!$sid || empty($d['payment_date'])) return;

    $name  = (string)scalar('SELECT fullname FROM Student WHERE id_student = ?', [$sid]);
    $month = date('Y-m', strtotime((string)$d['payment_date']));
    $is_sub = str_starts_with(mb_strtolower((string)($d['purpose'] ?? '')), 'абонемент');

    if (!$is_sub) {
        flash('info', "{$name}: платёж с назначением «{$d['purpose']}» не уменьшает долг по абонементу. "
            . 'Чтобы закрыть абонемент, выберите назначение «Абонемент на месяц».');
        return;
    }
    if ($month !== date('Y-m')) {
        flash('info', "{$name}: платёж датирован другим месяцем (" . date('m.Y', strtotime((string)$d['payment_date']))
            . '), поэтому долг за текущий месяц не изменился.');
        return;
    }
    $s = subscription_status($sid, $month);
    flash('info', $s['debt'] > 0
        ? "{$name}: остаток по абонементу за этот месяц — " . money0($s['debt']) . ' (оплачено ' . money0($s['paid']) . ' из ' . money0($s['fee']) . ').'
        : "{$name}: абонемент за этот месяц оплачен полностью.");
}


function validate_student(array $d, ?int $id): array
{
    $err = [];
    if (!empty($d['phone']) && strlen(preg_replace('/\D+/', '', $d['phone'])) !== 11) $err[] = 'Телефон должен содержать 11 цифр.';
    if (!empty($d['id_group'])) {
        $cnt = (int)scalar('SELECT COUNT(*) FROM Student WHERE id_group = ? AND id_student <> ?', [$d['id_group'], $id ?? 0]);
        if ($cnt >= 20) $err[] = 'В выбранной группе уже 20 студентов — свободных мест нет.';
    }
    return $err;
}

function validate_group_teacher(array $d, ?int $id): array
{
    $err = [];
    if (is_true($d['is_main_teacher'] ?? false) && !empty($d['id_group'])) {
        $other = scalar('SELECT e.fullname FROM Group_teacher gt JOIN Employee e ON e.id_employee = gt.id_employee
                         WHERE gt.id_group = ? AND gt.is_main_teacher AND gt.id_group_teachers <> ? LIMIT 1', [$d['id_group'], $id ?? 0]);
        if ($other) $err[] = 'У группы уже есть основной преподаватель: ' . $other . '.';
    }
    if (!empty($d['id_group']) && !empty($d['id_employee'])
        && scalar('SELECT 1 FROM Group_teacher WHERE id_group = ? AND id_employee = ? AND id_group_teachers <> ?', [$d['id_group'], $d['id_employee'], $id ?? 0])) {
        $err[] = 'Этот преподаватель уже назначен на группу.';
    }
    return $err;
}

function validate_issue(array $d, ?int $id, array $ent = []): array
{
    $err = [];
    if (!empty($d['issue_date']) && !empty($d['planned_return_date']) && $d['planned_return_date'] < $d['issue_date']) {
        $err[] = 'Плановая дата возврата не может быть раньше даты выдачи.';
    }
    if (!empty($d['issue_date']) && !empty($d['actual_return_date']) && $d['actual_return_date'] < $d['issue_date']) {
        $err[] = 'Фактическая дата возврата не может быть раньше даты выдачи.';
    }
    [$table, $pk, $fk] = $ent['issue_of'] ?? [null, null, null];
    if ($table && empty($d['actual_return_date']) && !empty($d[$fk])) {
        if (scalar("SELECT 1 FROM $table WHERE $fk = ? AND actual_return_date IS NULL AND $pk <> ?", [$d[$fk], $id ?? 0])) {
            $err[] = 'Этот предмет сейчас выдан и ещё не возвращён.';
        }
    }
    return $err;
}

function validate_user(array $d, ?int $id): array
{
    $err = [];
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', (string)($d['login'] ?? ''))) $err[] = 'Логин: 3–50 символов, латиница, цифры, «_», «.», «-».';
    if ($id === null && mb_strlen((string)($d['password'] ?? '')) < 6) $err[] = 'Пароль должен быть не короче 6 символов.';
    if (!empty($d['password']) && mb_strlen($d['password']) < 6) $err[] = 'Пароль должен быть не короче 6 символов.';
    if (($d['role'] ?? '') === 'student' && empty($d['id_student'])) $err[] = 'Для роли «Студент» выберите студента.';
    if (($d['role'] ?? '') !== 'student' && ($d['role'] ?? '') !== '' && empty($d['id_employee'])) $err[] = 'Для сотрудников выберите сотрудника.';
    return $err;
}


function cast_others(array $d, ?int $id): array
{
    if (empty($d['id_performance'])) return [];
    return rows('SELECT r.role_name, r.id_student, s.fullname FROM Roles r LEFT JOIN Student s ON s.id_student = r.id_student
                 WHERE r.id_performance = ? AND r.id_roles <> ?', [$d['id_performance'], $id ?? 0]);
}

function validate_cast(array $d, ?int $id): array
{
    foreach (cast_others($d, $id) as $r) {
        if ((int)$r['id_student'] === (int)($d['id_student'] ?? 0) && mb_strtolower($r['role_name']) === mb_strtolower((string)($d['role_name'] ?? ''))) {
            return ['Эта роль уже назначена этому студенту в данном спектакле.'];
        }
    }
    return [];
}

function warn_cast(array $d, ?int $id): array
{
    $w = [];
    if (empty($d['id_student']) || empty($d['role_name'])) return $w;
    foreach (cast_others($d, $id) as $r) {
        $sameRole = mb_strtolower($r['role_name']) === mb_strtolower((string)$d['role_name']);
        $sameStudent = (int)$r['id_student'] === (int)$d['id_student'];
        if ($sameRole && !$sameStudent) $w[] = "Роль «{$r['role_name']}» в этом спектакле уже назначена: {$r['fullname']}. Назначить ещё одного исполнителя (второй состав)?";
        if ($sameStudent && !$sameRole) $w[] = "{$r['fullname']} уже играет роль «{$r['role_name']}» в этом спектакле. Дать студенту ещё одну роль?";
    }
    return $w;
}
