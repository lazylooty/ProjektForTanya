-- Направления деятельности
CREATE TABLE Activity_directions (
    id_direction SERIAL PRIMARY KEY,
    direction_name VARCHAR(50) UNIQUE NOT NULL,
    description VARCHAR(300)
);
-- Специализации сотрудников
CREATE TABLE Employee_specializations (
    id_specialization SERIAL PRIMARY KEY,
    specialization_name VARCHAR(50) UNIQUE NOT NULL,
    description VARCHAR(300)
);
-- Сотрудник
CREATE TABLE Employee (
    id_employee SERIAL PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100) UNIQUE,
    hire_date DATE NOT NULL,
CHECK (hire_date <= CURRENT_DATE)
);
-- Занятие
CREATE TABLE Lesson (
    id_lesson SERIAL PRIMARY KEY,
    lesson_date TIMESTAMP NOT NULL,
    topic VARCHAR(60) NOT NULL,

	room_number INTEGER NOT NULL,
	id_employee INTEGER REFERENCES Employee(id_employee),
	CHECK (room_number > 0)
);
-- Группа
CREATE TABLE "Group" (
    id_group SERIAL PRIMARY KEY,
    group_name VARCHAR(30) UNIQUE NOT NULL,
    age_category VARCHAR(15) NOT NULL,
    count_students INTEGER,
    id_direction INTEGER REFERENCES Activity_directions(id_direction),
    id_lesson INTEGER REFERENCES Lesson(id_lesson),
	CHECK (count_students >= 0 AND count_students <=20)
);
-- Студент
CREATE TABLE Student (
    id_student SERIAL PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    birthday DATE NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100) UNIQUE,
    registration_date DATE,
    id_group INTEGER REFERENCES "Group"(id_group),
	CHECK (registration_date <= CURRENT_DATE)
);
--Размер
CREATE TABLE Size(
    id_size SERIAL PRIMARY KEY,
    size_code VARCHAR(10) NOT NULL,
	size_name VARCHAR(15) NOT NULL,
	CHECK (size_code IN('XS', 'S', 'M', 'L', 'XL'))
);
-- Костюм
CREATE TABLE Costume (
    id_costume SERIAL PRIMARY KEY,
    costume_name VARCHAR(50) NOT NULL,
    rental_price DECIMAL(10,2),
	CHECK (rental_price >= 200 AND rental_price <= 10000),
	id_size INTEGER REFERENCES Size(id_size)
);
-- Реквизит
CREATE TABLE Item (
    id_item SERIAL PRIMARY KEY,
    item_name VARCHAR(50) NOT NULL,
    condition VARCHAR(30),
    rental_price DECIMAL(10,2),
	CHECK (rental_price >= 200 AND rental_price <= 10000)
);
-- Спектакль
CREATE TABLE Performance (
    id_performance SERIAL PRIMARY KEY,
    performance_name VARCHAR(100) NOT NULL,
    performance_date TIMESTAMP,
    ticket_price DECIMAL(10,2),
    description VARCHAR(150),
    direction_id INTEGER REFERENCES Activity_directions(id_direction),
	CHECK (ticket_price >= 300 AND ticket_price <= 3000)
);
-- Платеж
CREATE TABLE Payment (
    id_payment SERIAL PRIMARY KEY,
    payment_date DATE,
    amount DECIMAL(10,2),
    payment_method VARCHAR(30),
    purpose VARCHAR(60) NOT NULL,
    id_student INTEGER REFERENCES Student(id_student),
	id_employee INTEGER REFERENCES Employee(id_employee),
	CHECK (payment_date <= CURRENT_DATE),
	CHECK (amount > 0 AND amount <= 15000)
);
-- Преподаватели групп
CREATE TABLE Group_teacher (
    id_group_teachers SERIAL PRIMARY KEY,
    assignment_date DATE,
    is_main_teacher BOOLEAN,
	id_employee INTEGER REFERENCES Employee(id_employee),
    id_group INTEGER REFERENCES "Group"(id_group),
	CHECK (assignment_date <= CURRENT_DATE)
);
-- Сотрудники и специализации
CREATE TABLE Employee_and_specializations (
    id_employee_specializations SERIAL PRIMARY KEY,
    certification_date DATE,
    id_employee INTEGER REFERENCES Employee(id_employee),
    id_specialization INTEGER REFERENCES Employee_specializations(id_specialization),
	CHECK (certification_date <= CURRENT_DATE)
);
-- Посещаемость
CREATE TABLE Attendance (
    id_attendance SERIAL PRIMARY KEY,
    status BOOLEAN,
    id_student INTEGER REFERENCES Student(id_student) ON DELETE CASCADE,
    id_lesson INTEGER REFERENCES Lesson(id_lesson) ON DELETE CASCADE
);
-- Распределение ролей
CREATE TABLE Roles (
    id_roles SERIAL PRIMARY KEY,
    role_name VARCHAR(100) NOT NULL,
    id_student INTEGER REFERENCES Student(id_student),
    id_performance INTEGER REFERENCES Performance(id_performance)
);
-- Выдача костюмов
CREATE TABLE Costume_issue (
    id_costume_issue SERIAL PRIMARY KEY,
    issue_date DATE,
    planned_return_date DATE NOT NULL,
    actual_return_date DATE,
    id_costume INTEGER REFERENCES Costume(id_costume),
    id_student INTEGER REFERENCES Student(id_student),
	id_employee INTEGER REFERENCES Employee(id_employee),
	CHECK (issue_date <= CURRENT_DATE),
	CHECK (actual_return_date >= issue_date)
);
-- Выдача реквизита
CREATE TABLE Item_issue (
    id_item_issue SERIAL PRIMARY KEY,
    issue_date DATE,
    planned_return_date DATE NOT NULL,
    actual_return_date DATE,
    id_item INTEGER REFERENCES Item(id_item),
    id_student INTEGER REFERENCES Student(id_student),
	id_employee INTEGER REFERENCES Employee(id_employee),
	CHECK (issue_date <= CURRENT_DATE),
	CHECK (actual_return_date >= issue_date)
);

CREATE TABLE Saved_card (
    id_card    SERIAL PRIMARY KEY,
    id_student INTEGER NOT NULL UNIQUE REFERENCES Student(id_student) ON DELETE CASCADE,
    brand      VARCHAR(20) NOT NULL,
    last4      CHAR(4)     NOT NULL,
    exp_month  SMALLINT    NOT NULL CHECK (exp_month BETWEEN 1 AND 12),
    exp_year   SMALLINT    NOT NULL CHECK (exp_year BETWEEN 2000 AND 2100),
    holder     VARCHAR(40),
    created_at TIMESTAMP   NOT NULL DEFAULT now()
);


-- Учётные записи сайта (авторизация, роли)
CREATE TABLE App_user (
    id_user SERIAL PRIMARY KEY,
    login VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    id_student INTEGER REFERENCES Student(id_student) ON DELETE CASCADE,
    id_employee INTEGER REFERENCES Employee(id_employee) ON DELETE CASCADE,
    CHECK (role IN ('admin','director','coordinator','teacher','accountant','costumer','student'))
);

-- Один студент отмечается на занятии только один раз
CREATE UNIQUE INDEX ux_attendance_student_lesson ON Attendance(id_student, id_lesson);
