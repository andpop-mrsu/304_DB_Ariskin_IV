PRAGMA foreign_keys = OFF;

DROP VIEW IF EXISTS v_student_groups;
DROP TABLE IF EXISTS exam_results;
DROP TABLE IF EXISTS credit_results;
DROP TABLE IF EXISTS curriculum;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS groups;
DROP TABLE IF EXISTS disciplines;
DROP TABLE IF EXISTS directions;

PRAGMA foreign_keys = ON;

-- 1. Направления подготовки ФМиИТ
CREATE TABLE directions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT UNIQUE NOT NULL,
    name TEXT UNIQUE NOT NULL,
    degree_level TEXT CHECK(degree_level IN ('bachelor', 'master', 'specialist')) NOT NULL DEFAULT 'bachelor',
    study_duration INTEGER CHECK(study_duration BETWEEN 2 AND 6) NOT NULL DEFAULT 4
);

-- 2. Справочник дисциплин
CREATE TABLE disciplines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL
);

-- 3. Учебный план (связь направлений и дисциплин с часами и видом аттестации)
CREATE TABLE curriculum (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    direction_id INTEGER NOT NULL REFERENCES directions(id) ON DELETE CASCADE,
    discipline_id INTEGER NOT NULL REFERENCES disciplines(id) ON DELETE RESTRICT,
    semester INTEGER CHECK(semester BETWEEN 1 AND 12) NOT NULL,
    lecture_hours INTEGER CHECK(lecture_hours >= 0) NOT NULL DEFAULT 0,
    practice_hours INTEGER CHECK(practice_hours >= 0) NOT NULL DEFAULT 0,
    assessment_type TEXT CHECK(assessment_type IN ('exam', 'credit')) NOT NULL,
    UNIQUE(direction_id, discipline_id, semester)
);

-- 4. Учебные группы (год поступления + номер группы на потоке для автоматического расчета курса)
CREATE TABLE groups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    direction_id INTEGER NOT NULL REFERENCES directions(id) ON DELETE RESTRICT,
    admission_year INTEGER CHECK(admission_year >= 2000) NOT NULL,
    group_number INTEGER CHECK(group_number BETWEEN 1 AND 99) NOT NULL,
    UNIQUE(direction_id, admission_year, group_number)
);

-- 5. Студенты (анкетные данные)
CREATE TABLE students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    group_id INTEGER NOT NULL REFERENCES groups(id) ON DELETE RESTRICT,
    last_name TEXT NOT NULL,
    first_name TEXT NOT NULL,
    middle_name TEXT,
    birth_date TEXT NOT NULL,
    gender TEXT CHECK(gender IN ('male', 'female')) NOT NULL
);

-- 6. Результаты экзаменов (оценки 2..5 и набранные баллы)
CREATE TABLE exam_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    curriculum_id INTEGER NOT NULL REFERENCES curriculum(id) ON DELETE RESTRICT,
    exam_date TEXT NOT NULL DEFAULT (date('now')),
    score INTEGER CHECK(score BETWEEN 0 AND 100) NOT NULL,
    grade INTEGER CHECK(grade BETWEEN 2 AND 5) NOT NULL,
    UNIQUE(student_id, curriculum_id)
);

-- 7. Результаты зачетов (зачтено/не зачтено и набранные баллы)
CREATE TABLE credit_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    curriculum_id INTEGER NOT NULL REFERENCES curriculum(id) ON DELETE RESTRICT,
    credit_date TEXT NOT NULL DEFAULT (date('now')),
    score INTEGER CHECK(score BETWEEN 0 AND 100) NOT NULL,
    is_passed INTEGER CHECK(is_passed IN (0, 1)) NOT NULL DEFAULT 1,
    UNIQUE(student_id, curriculum_id)
);

-- Представление для автоматического вычисления номера группы в текущем учебном году (с фиксацией "навечно" на выпускном курсе)
CREATE VIEW v_student_groups AS
SELECT
    s.id AS student_id,
    s.last_name,
    s.first_name,
    s.middle_name,
    g.id AS group_id,
    g.admission_year,
    g.group_number,
    d.id AS direction_id,
    d.name AS direction_name,
    d.study_duration,
    (
        CASE
            WHEN (CAST(strftime('%Y', 'now') AS INTEGER) - (CASE WHEN CAST(strftime('%m', 'now') AS INTEGER) < 9 THEN 1 ELSE 0 END) - g.admission_year + 1) > d.study_duration
                THEN d.study_duration
            WHEN (CAST(strftime('%Y', 'now') AS INTEGER) - (CASE WHEN CAST(strftime('%m', 'now') AS INTEGER) < 9 THEN 1 ELSE 0 END) - g.admission_year + 1) < 1
                THEN 1
            ELSE (CAST(strftime('%Y', 'now') AS INTEGER) - (CASE WHEN CAST(strftime('%m', 'now') AS INTEGER) < 9 THEN 1 ELSE 0 END) - g.admission_year + 1)
        END
    ) * 100 + g.group_number AS current_group_code
FROM students s
JOIN groups g ON s.group_id = g.id
JOIN directions d ON g.direction_id = d.id;

-- Индексы для ускорения отчетов и выборок
CREATE INDEX idx_students_group_id ON students(group_id);
CREATE INDEX idx_students_last_name ON students(last_name);
CREATE INDEX idx_curriculum_direction ON curriculum(direction_id);
CREATE INDEX idx_exam_results_student ON exam_results(student_id);
CREATE INDEX idx_exam_results_curriculum ON exam_results(curriculum_id);
CREATE INDEX idx_credit_results_student ON credit_results(student_id);
CREATE INDEX idx_credit_results_curriculum ON credit_results(curriculum_id);

-- ==========================================
-- Заполнение обезличенными тестовыми данными
-- ==========================================
BEGIN TRANSACTION;

INSERT INTO directions (id, code, name, degree_level, study_duration) VALUES
(1, '09.03.04', 'Программная инженерия', 'bachelor', 4),
(2, '01.03.02', 'Прикладная математика и информатика', 'bachelor', 4),
(3, '02.03.02', 'Фундаментальная информатика и информационные технологии', 'bachelor', 4);

INSERT INTO disciplines (id, name) VALUES
(1, 'Базы данных'),
(2, 'Математический анализ'),
(3, 'Алгоритмы и структуры данных'),
(4, 'Операционные системы'),
(5, 'Физическая культура'),
(6, 'Иностранный язык'),
(7, 'Дискретная математика');

-- Учебный план для всех трех направлений
INSERT INTO curriculum (id, direction_id, discipline_id, semester, lecture_hours, practice_hours, assessment_type) VALUES
(1, 1, 1, 5, 36, 54, 'exam'),
(2, 1, 3, 3, 36, 36, 'exam'),
(3, 1, 4, 5, 36, 36, 'exam'),
(4, 1, 6, 4, 0, 72, 'credit'),
(5, 2, 1, 5, 36, 36, 'exam'),
(6, 2, 2, 1, 54, 54, 'exam'),
(7, 2, 5, 5, 0, 36, 'credit'),
(8, 3, 1, 5, 36, 36, 'exam'),
(9, 3, 7, 2, 36, 36, 'exam'),
(10, 3, 6, 4, 0, 72, 'credit');

-- Группы (включая кейс из спецификации: 2018 год поступления -> 303 в 2020/2021 и 403 навечно)
INSERT INTO groups (id, direction_id, admission_year, group_number) VALUES
(1, 2, 2018, 3), -- ПМИ: 303 -> 403 навечно
(2, 1, 2024, 4), -- ПИ: 304 в 2026/2027 учебном году
(3, 1, 2024, 2), -- ПИ: 302 в 2026/2027 учебном году
(4, 3, 2025, 1); -- ФИИТ: 201 в 2026/2027 учебном году

-- Обезличенные тестовые студенты
INSERT INTO students (id, group_id, last_name, first_name, middle_name, birth_date, gender) VALUES
(1, 1, 'Иванов', 'Иван', 'Иванович', '2000-05-14', 'male'),
(2, 1, 'Петрова', 'Анна', 'Сергеевна', '2000-11-22', 'female'),
(3, 2, 'Сидоров', 'Алексей', 'Петрович', '2006-03-10', 'male'),
(4, 2, 'Смирнова', 'Елена', 'Александровна', '2006-07-19', 'female'),
(5, 2, 'Кузнецов', 'Дмитрий', 'Олегович', '2006-01-25', 'male'),
(6, 3, 'Васильева', 'Мария', 'Дмитриевна', '2006-09-03', 'female'),
(7, 4, 'Попов', 'Артем', 'Андреевич', '2007-04-12', 'male'),
(8, 4, 'Новикова', 'Ольга', 'Игоревна', '2007-08-30', 'female');

-- Результаты экзаменов (охватывают оценки 2, 3, 4, 5 для всех 7 отчетов)
INSERT INTO exam_results (student_id, curriculum_id, exam_date, score, grade) VALUES
(1, 5, '2021-01-20', 92, 5),
(1, 6, '2019-01-25', 85, 4),
(2, 5, '2021-01-20', 74, 3),
(2, 6, '2019-01-25', 61, 3),
(3, 1, '2026-11-20', 96, 5),
(3, 2, '2026-01-22', 88, 5),
(3, 3, '2026-11-25', 91, 5),
(4, 1, '2026-11-20', 98, 5),
(4, 2, '2026-01-22', 82, 4),
(4, 3, '2026-11-25', 86, 5),
(5, 1, '2026-11-20', 65, 3),
(5, 2, '2026-01-22', 52, 2),
(6, 1, '2026-11-21', 79, 4),
(6, 2, '2026-01-23', 84, 4),
(7, 8, '2026-11-22', 90, 5),
(7, 9, '2026-06-18', 87, 5),
(8, 8, '2026-11-22', 73, 3),
(8, 9, '2026-06-18', 78, 4);

-- Результаты зачетов
INSERT INTO credit_results (student_id, curriculum_id, credit_date, score, is_passed) VALUES
(1, 7, '2021-01-12', 88, 1),
(2, 7, '2021-01-12', 70, 1),
(3, 4, '2026-06-15', 94, 1),
(4, 4, '2026-06-15', 95, 1),
(5, 4, '2026-06-15', 45, 0),
(7, 10, '2026-06-14', 89, 1),
(8, 10, '2026-06-14', 81, 1);

COMMIT;
