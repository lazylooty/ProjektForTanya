-- Тестовые данные театральной студии «ArtStudy»

INSERT INTO Activity_directions (direction_name, description) VALUES
('Театр кукол',      'Работа с перчаточными и тростевыми куклами, озвучивание и оживление персонажей.'),
('Мюзикл',           'Синтез драматической игры, вокала и хореографии. Постановка музыкальных спектаклей.'),
('Немое кино',       'Пластика, мимика и выразительный жест — актёрская игра без слов.'),
('Сценический голос','Постановка дыхания, дикции и голоса, работа с микрофоном и в акустическом зале.');

INSERT INTO Employee_specializations (specialization_name, description) VALUES
('Актёрское мастерство', 'Базовые и продвинутые техники актёрской игры.'),
('Сценическая речь',     'Дикция, орфоэпия, художественное чтение.'),
('Сценическое движение', 'Пластика, акробатика, сценический бой.'),
('Вокал',                'Академический и эстрадный вокал.'),
('Режиссура',            'Постановка спектаклей и режиссёрская работа с актёром.'),
('Работа с куклой',      'Кукловождение и изготовление кукол.');

INSERT INTO Employee (fullname, phone, email, hire_date) VALUES
('Громова Елена Викторовна',    '89120000001', 'gromova@artstudy.ru',  '2019-09-01'),
('Левин Артём Сергеевич',       '89120000002', 'levin@artstudy.ru',    '2020-02-10'),
('Соколова Марина Игоревна',    '89120000003', 'sokolova@artstudy.ru', '2021-01-15'),
('Беляев Никита Олегович',      '89120000004', 'belyaev@artstudy.ru',  '2021-09-01'),
('Орлова Дарья Павловна',       '89120000005', 'orlova@artstudy.ru',   '2022-03-20'),
('Назаров Илья Андреевич',      '89120000006', 'nazarov@artstudy.ru',  '2022-10-05'),
('Фролова Анна Михайловна',     '89120000007', 'frolova@artstudy.ru',  '2023-04-12'),
('Кузнецов Павел Дмитриевич',   '89120000008', 'kuznetsov@artstudy.ru','2018-08-25');
-- 1 Громова — директор, 2 Левин — преподаватель, 3 Соколова — координатор,
-- 4 Беляев — преподаватель, 5 Орлова — бухгалтер, 6 Назаров — костюмер,
-- 7 Фролова — преподаватель, 8 Кузнецов — администратор БД

INSERT INTO Employee_and_specializations (certification_date, id_employee, id_specialization) VALUES
('2020-06-01', 2, 1), ('2021-06-01', 2, 5),
('2022-05-15', 4, 3), ('2022-05-15', 4, 1),
('2023-06-10', 7, 4), ('2023-09-01', 7, 2),
('2021-11-11', 1, 5), ('2022-03-03', 3, 6);

INSERT INTO Size (size_code, size_name) VALUES
('XS','Очень малый'), ('S','Малый'), ('M','Средний'), ('L','Большой'), ('XL','Очень большой');

INSERT INTO Lesson (lesson_date, topic, room_number, id_employee) VALUES
(date_trunc('day', now()) - interval '14 days' + interval '17 hours', 'Основы кукловождения',          1, 2),
(date_trunc('day', now()) - interval '10 days' + interval '18 hours', 'Постановка голоса и дыхание',   2, 7),
(date_trunc('day', now()) - interval '7 days'  + interval '17 hours', 'Пластика и мимика',             3, 4),
(date_trunc('day', now()) - interval '5 days'  + interval '19 hours', 'Вокальный ансамбль',            2, 7),
(date_trunc('day', now()) - interval '3 days'  + interval '16 hours', 'Этюды без слов',                3, 4),
(date_trunc('day', now()) - interval '1 day'   + interval '17 hours', 'Работа с текстом роли',         1, 2),
(date_trunc('day', now()) + interval '1 day'   + interval '17 hours', 'Репетиция сцены «Бал»',         1, 2),
(date_trunc('day', now()) + interval '2 days'  + interval '18 hours', 'Скороговорки и артикуляция',    2, 7),
(date_trunc('day', now()) + interval '3 days'  + interval '17 hours', 'Пластический этюд «Маски»',     3, 4),
(date_trunc('day', now()) + interval '5 days'  + interval '19 hours', 'Хоровая партия мюзикла',        2, 7),
(date_trunc('day', now()) + interval '6 days'  + interval '16 hours', 'Куклы-марионетки: техника',     1, 2),
(date_trunc('day', now()) + interval '8 days'  + interval '18 hours', 'Сценическое движение',          3, 4);

INSERT INTO "Group" (group_name, age_category, count_students, id_direction, id_lesson) VALUES
('Кукольники-1',  '7–10 лет',  0, 1, 1),
('Мюзикл Юниор',  '11–14 лет', 0, 2, 10),
('Немое кино',    '15–18 лет', 0, 3, 5),
('Голос Взрослые','18+',       0, 4, 8),
('Кукольники-2',  '11–14 лет', 0, 1, 11),
('Мюзикл Взрослые','18+',      0, 2, 4);

INSERT INTO Group_teacher (assignment_date, is_main_teacher, id_employee, id_group) VALUES
('2025-09-01', TRUE,  2, 1), ('2025-09-01', TRUE,  7, 2), ('2025-09-01', FALSE, 4, 2),
('2025-09-01', TRUE,  4, 3), ('2025-09-01', TRUE,  7, 4), ('2025-09-15', TRUE,  2, 5),
('2025-09-15', TRUE,  7, 6), ('2025-10-01', FALSE, 2, 6);

INSERT INTO Student (fullname, birthday, phone, email, registration_date, id_group) VALUES
('Иванов Максим Алексеевич',    '2016-03-12', '89221110001', 'ivanov.m@mail.ru',     '2025-09-02', 1),
('Петрова София Дмитриевна',    '2015-07-21', '89221110002', 'petrova.s@mail.ru',    '2025-09-02', 1),
('Смирнов Егор Павлович',       '2016-11-05', '89221110003', 'smirnov.e@mail.ru',    '2025-09-05', 1),
('Кузьмина Алиса Романовна',    '2013-01-30', '89221110004', 'kuzmina.a@mail.ru',    '2025-09-03', 2),
('Васильев Тимофей Игоревич',   '2012-05-17', '89221110005', 'vasiliev.t@mail.ru',   '2025-09-03', 2),
('Морозова Ева Сергеевна',      '2013-09-09', '89221110006', 'morozova.e@mail.ru',   '2025-09-10', 2),
('Лебедев Кирилл Андреевич',    '2009-02-14', '89221110007', 'lebedev.k@mail.ru',    '2025-09-04', 3),
('Новикова Полина Артёмовна',   '2008-12-01', '89221110008', 'novikova.p@mail.ru',   '2025-09-04', 3),
('Зайцев Даниил Олегович',      '2010-06-23', '89221110009', 'zaitsev.d@mail.ru',    '2025-09-12', 3),
('Павлова Мария Ивановна',      '1998-04-08', '89221110010', 'pavlova.m@mail.ru',    '2025-09-08', 4),
('Фёдоров Андрей Николаевич',   '1995-10-19', '89221110011', 'fedorov.a@mail.ru',    '2025-09-08', 4),
('Тарасова Ольга Викторовна',   '1990-08-27', '89221110012', 'tarasova.o@mail.ru',   '2025-09-20', 4),
('Белова Варвара Максимовна',   '2012-03-03', '89221110013', 'belova.v@mail.ru',     '2025-09-16', 5),
('Комаров Лев Денисович',       '2013-12-12', '89221110014', 'komarov.l@mail.ru',    '2025-09-16', 5),
('Орехова Анастасия Юрьевна',   '2000-05-05', '89221110015', 'orekhova.a@mail.ru',   '2025-10-01', 6),
('Дмитриев Роман Сергеевич',    '1999-09-29', '89221110016', 'dmitriev.r@mail.ru',   '2025-10-01', 6),
('Яковлева Кристина Павловна',  '2001-01-18', '89221110017', 'yakovleva.k@mail.ru',  '2025-10-03', 6),
('Волков Григорий Евгеньевич',  '2011-07-07', '89221110018', 'volkov.g@mail.ru',     '2025-10-10', 5);

UPDATE "Group" g SET count_students = (SELECT COUNT(*) FROM Student s WHERE s.id_group = g.id_group);

INSERT INTO Costume (costume_name, rental_price, id_size) VALUES
('Платье бальное «Золушка»',  1500, 2), ('Камзол королевский',        1800, 4),
('Костюм Арлекина',           1200, 3), ('Плащ волшебника',            900, 4),
('Костюм зайца',               700, 1), ('Фрак чёрный',               1400, 5),
('Платье «Белль»',            1600, 3), ('Костюм пирата',             1100, 4),
('Мантия чародея',             800, 5), ('Костюм кота в сапогах',     1000, 2);

INSERT INTO Item (item_name, condition, rental_price) VALUES
('Трость театральная',         'Хорошее',     300), ('Корона',                  'Отличное',    500),
('Меч бутафорский',            'Хорошее',     400), ('Веер',                    'Удовлетворительное', 250),
('Кукла-перчатка «Волк»',      'Отличное',    700), ('Кукла-марионетка «Принцесса»','Хорошее', 900),
('Подсвечник',                 'Хорошее',     350), ('Маска венецианская',      'Отличное',    450),
('Шляпа-цилиндр',              'Хорошее',     400), ('Микрофон-петличка',       'Отличное',   1200);

INSERT INTO Performance (performance_name, performance_date, ticket_price, description, direction_id) VALUES
('Золушка. Мюзикл',          date_trunc('day', now()) + interval '21 days' + interval '18 hours', 800, 'Музыкальная версия классической сказки в исполнении юных артистов.', 2),
('Тихий вечер',              date_trunc('day', now()) + interval '35 days' + interval '19 hours', 500, 'Пластический спектакль в духе немого кино с живым пианино.',          3),
('Волшебная лавка',          date_trunc('day', now()) + interval '12 days' + interval '16 hours', 400, 'Кукольный спектакль для всей семьи.',                              1),
('Голоса осени',             date_trunc('day', now()) - interval '20 days' + interval '19 hours', 600, 'Вечер художественного слова и вокальных миниатюр.',                  4);

INSERT INTO Roles (role_name, id_student, id_performance) VALUES
('Золушка', 4, 1), ('Принц', 5, 1), ('Мачеха', 6, 1), ('Фея-крёстная', 15, 1),
('Пьеро', 7, 2), ('Коломбина', 8, 2), ('Арлекин', 9, 2),
('Волк (кукла)', 1, 3), ('Принцесса (кукла)', 2, 3), ('Рассказчик', 3, 3),
('Чтец', 10, 4), ('Солист', 11, 4);

INSERT INTO Payment (payment_date, amount, payment_method, purpose, id_student, id_employee) VALUES
(CURRENT_DATE - 2,  3000, 'Карта',     'Абонемент на месяц', 1, 5),
(CURRENT_DATE - 3,  3000, 'Наличные',  'Абонемент на месяц', 2, 5),
(CURRENT_DATE - 4,  3000, 'Карта',     'Абонемент на месяц', 4, 5),
(CURRENT_DATE - 5,  3000, 'Перевод',   'Абонемент на месяц', 7, 5),
(CURRENT_DATE - 5,  3000, 'Карта',     'Абонемент на месяц', 8, 5),
(CURRENT_DATE - 6,  3500, 'Карта',     'Абонемент на месяц', 10, 5),
(CURRENT_DATE - 7,  1500, 'Наличные',  'Абонемент на месяц', 11, 5),
(CURRENT_DATE - 8,  3500, 'Перевод',   'Абонемент на месяц', 15, 5),
(CURRENT_DATE - 9,  1500, 'Наличные',  'Аренда костюма',     4, 5),
(CURRENT_DATE - 10, 800,  'Карта',     'Билеты на спектакль',5, 5),
(CURRENT_DATE - 35, 3000, 'Карта',     'Абонемент на месяц', 1, 5),
(CURRENT_DATE - 36, 3000, 'Карта',     'Абонемент на месяц', 3, 5),
(CURRENT_DATE - 37, 3000, 'Наличные',  'Абонемент на месяц', 5, 5),
(CURRENT_DATE - 40, 3000, 'Перевод',   'Абонемент на месяц', 6, 5),
(CURRENT_DATE - 41, 3500, 'Карта',     'Абонемент на месяц', 12, 5);

INSERT INTO Attendance (status, id_student, id_lesson) VALUES
(TRUE,1,1),(TRUE,2,1),(FALSE,3,1),
(TRUE,4,2),(TRUE,5,2),(TRUE,6,2),
(TRUE,7,3),(FALSE,8,3),(TRUE,9,3),
(TRUE,15,4),(TRUE,16,4),(FALSE,17,4),
(TRUE,7,5),(TRUE,8,5),(TRUE,9,5),
(TRUE,4,6),(FALSE,5,6),(TRUE,6,6);

INSERT INTO Costume_issue (issue_date, planned_return_date, actual_return_date, id_costume, id_student, id_employee) VALUES
(CURRENT_DATE - 20, CURRENT_DATE - 13, CURRENT_DATE - 13, 1, 4, 6),
(CURRENT_DATE - 9,  CURRENT_DATE + 12, NULL,              1, 4, 6),
(CURRENT_DATE - 8,  CURRENT_DATE + 12, NULL,              2, 5, 6),
(CURRENT_DATE - 15, CURRENT_DATE - 3,  NULL,              3, 7, 6),
(CURRENT_DATE - 6,  CURRENT_DATE + 14, NULL,              7, 15, 6),
(CURRENT_DATE - 30, CURRENT_DATE - 22, CURRENT_DATE - 21, 5, 1, 6);

INSERT INTO Item_issue (issue_date, planned_return_date, actual_return_date, id_item, id_student, id_employee) VALUES
(CURRENT_DATE - 14, CURRENT_DATE - 2,  NULL,              5, 1, 6),
(CURRENT_DATE - 14, CURRENT_DATE - 2,  NULL,              6, 2, 6),
(CURRENT_DATE - 8,  CURRENT_DATE + 12, NULL,              2, 4, 6),
(CURRENT_DATE - 7,  CURRENT_DATE + 7,  NULL,              8, 8, 6),
(CURRENT_DATE - 25, CURRENT_DATE - 15, CURRENT_DATE - 16, 9, 7, 6);


INSERT INTO App_user (login, password_hash, role, id_student, id_employee) VALUES
('admin',       '$2y$10$X59t7UPm92S0OPBgeWvwB.DbMYLa/XljuuMgsbJqFVRQQa/sZm6Iu',       'admin',       NULL, 8),
('director',    '$2y$10$WRENP7NmNUICjrhpw0dyDOe2UjI92cAPy3RJUjzCf3jELPps9OPs.',    'director',    NULL, 1),
('coordinator', '$2y$10$HMx9NuJpegsoYimpEfktVOuyh3oleeGlYs5.c6M56eB0qGrcRXqFa', 'coordinator', NULL, 3),
('teacher',     '$2y$10$.BJGPEfMqeHVlTryFERm7O5H6D81TYuUFrdAIwePS0dMgI0MAEDU2',     'teacher',     NULL, 2),
('accountant',  '$2y$10$rI3pbQ4Oz7DSLC1RWlHA/Owzt31C.dWWnuUqKrGdVKo8uLs1KIpI6',  'accountant',  NULL, 5),
('costumer',    '$2y$10$90LdDK.96kmcwK33ShsyJ.jBwHvIgq/iapVyCRfYWc49DZehzTnW2',    'costumer',    NULL, 6),
('student',     '$2y$10$ihWDlp1Oz6N3Bw.6cOlWH..jtmRLahcCQrxqVjFw8cpZkNf84VBI2',     'student',     4,    NULL);
