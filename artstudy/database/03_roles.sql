-- Пользователи БД и их права 
-- Выполнять от имени суперпользователя после 01_schema.sql и 02_seed.sql

-- 1. АДМИНИСТРАТОР БАЗЫ ДАННЫХ
CREATE USER admin_db WITH PASSWORD 'StrongAdminPass123!';
GRANT ALL PRIVILEGES ON DATABASE artstudy TO admin_db;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO admin_db;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO admin_db;
ALTER USER admin_db WITH CREATEROLE CREATEDB;

-- 2. ДИРЕКТОР СТУДИИ
CREATE USER director WITH PASSWORD 'DirectorPass456!';
GRANT CONNECT ON DATABASE artstudy TO director;
GRANT SELECT ON ALL TABLES IN SCHEMA public TO director;

-- 3. КООРДИНАТОР
CREATE USER coordinator WITH PASSWORD 'CoordinatorPass789!';
GRANT CONNECT ON DATABASE artstudy TO coordinator;
GRANT SELECT, INSERT, UPDATE, DELETE ON
    "Group", Lesson, Student, Group_teacher, Performance, Roles
TO coordinator;
GRANT SELECT ON Attendance TO coordinator;

-- 4. ПРЕПОДАВАТЕЛЬ
CREATE USER teacher WITH PASSWORD 'TeacherPass321!';
GRANT CONNECT ON DATABASE artstudy TO teacher;
GRANT SELECT, INSERT, UPDATE ON Attendance, Lesson TO teacher;
GRANT SELECT ON Student, "Group", Performance, Roles TO teacher;

-- 5. БУХГАЛТЕР
CREATE USER accountant WITH PASSWORD 'AccountantPass654!';
GRANT CONNECT ON DATABASE artstudy TO accountant;
GRANT SELECT, INSERT, UPDATE, DELETE ON Payment TO accountant;
GRANT SELECT ON Item_issue, Costume_issue TO accountant;

-- 6. КОСТЮМЕР
CREATE USER costumer WITH PASSWORD 'CostumerPass987!';
GRANT CONNECT ON DATABASE artstudy TO costumer;
GRANT SELECT, INSERT, UPDATE, DELETE ON
    Costume, Costume_issue, Item, Item_issue
TO costumer;
GRANT SELECT ON Size TO costumer;

-- 7. СТУДЕНТ
CREATE USER student WITH PASSWORD 'StudentPass123!';
GRANT CONNECT ON DATABASE artstudy TO student;


CREATE USER artstudy_app WITH PASSWORD 'ArtStudyApp2026!';
GRANT CONNECT ON DATABASE artstudy TO artstudy_app;
GRANT USAGE ON SCHEMA public TO artstudy_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO artstudy_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO artstudy_app;

GRANT SELECT, INSERT, UPDATE, DELETE ON Saved_card TO artstudy_app;
GRANT USAGE, SELECT ON SEQUENCE saved_card_id_card_seq TO artstudy_app;