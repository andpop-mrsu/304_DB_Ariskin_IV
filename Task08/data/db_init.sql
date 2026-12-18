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

CREATE TABLE directions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT UNIQUE NOT NULL,
    name TEXT UNIQUE NOT NULL,
    degree_level TEXT CHECK(degree_level IN ('bachelor', 'master', 'specialist')) NOT NULL DEFAULT 'bachelor',
    study_duration INTEGER CHECK(study_duration BETWEEN 2 AND 6) NOT NULL DEFAULT 4
);

CREATE TABLE disciplines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL
);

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

CREATE TABLE groups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    direction_id INTEGER NOT NULL REFERENCES directions(id) ON DELETE RESTRICT,
    admission_year INTEGER CHECK(admission_year >= 2000) NOT NULL,
    group_number INTEGER CHECK(group_number BETWEEN 1 AND 99) NOT NULL,
    group_code INTEGER NOT NULL,
    graduation_year INTEGER NOT NULL,
    UNIQUE(direction_id, admission_year, group_number)
);

CREATE TABLE students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    group_id INTEGER NOT NULL REFERENCES groups(id) ON DELETE RESTRICT,
    student_card_number TEXT UNIQUE NOT NULL,
    last_name TEXT NOT NULL,
    first_name TEXT NOT NULL,
    middle_name TEXT,
    birth_date TEXT NOT NULL,
    gender TEXT CHECK(gender IN ('male', 'female')) NOT NULL
);

CREATE TABLE exam_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    curriculum_id INTEGER NOT NULL REFERENCES curriculum(id) ON DELETE RESTRICT,
    exam_date TEXT NOT NULL DEFAULT (date('now')),
    score INTEGER CHECK(score BETWEEN 0 AND 100) NOT NULL,
    grade INTEGER CHECK(grade BETWEEN 2 AND 5) NOT NULL,
    UNIQUE(student_id, curriculum_id)
);

CREATE TABLE credit_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    curriculum_id INTEGER NOT NULL REFERENCES curriculum(id) ON DELETE RESTRICT,
    credit_date TEXT NOT NULL DEFAULT (date('now')),
    score INTEGER CHECK(score BETWEEN 0 AND 100) NOT NULL,
    is_passed INTEGER CHECK(is_passed IN (0, 1)) NOT NULL DEFAULT 1,
    UNIQUE(student_id, curriculum_id)
);

CREATE INDEX idx_students_group_id ON students(group_id);
CREATE INDEX idx_students_last_name ON students(last_name);
CREATE INDEX idx_curriculum_direction ON curriculum(direction_id);
CREATE INDEX idx_exam_results_student ON exam_results(student_id);
CREATE INDEX idx_exam_results_date ON exam_results(exam_date);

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
(5, 'Дискретная математика'),
(6, 'Программирование'),
(7, 'Архитектура ЭВМ');

INSERT INTO curriculum (id, direction_id, discipline_id, semester, lecture_hours, practice_hours, assessment_type) VALUES
(1, 1, 6, 1, 36, 36, 'exam'),
(2, 1, 5, 2, 36, 36, 'exam'),
(3, 1, 3, 3, 36, 36, 'exam'),
(4, 1, 7, 4, 36, 36, 'exam'),
(5, 1, 1, 5, 36, 54, 'exam'),
(6, 1, 4, 6, 36, 36, 'exam'),
(7, 2, 2, 1, 54, 54, 'exam'),
(8, 2, 2, 2, 54, 54, 'exam'),
(9, 2, 5, 3, 36, 36, 'exam'),
(10, 2, 1, 5, 36, 36, 'exam'),
(11, 3, 6, 1, 36, 36, 'exam'),
(12, 3, 5, 2, 36, 36, 'exam'),
(13, 3, 3, 4, 36, 54, 'exam'),
(14, 3, 1, 5, 36, 36, 'exam');

INSERT INTO groups (id, direction_id, admission_year, group_number, group_code, graduation_year) VALUES
(1, 1, 2023, 4, 404, 2027),
(2, 1, 2024, 2, 302, 2028),
(3, 2, 2023, 3, 403, 2027),
(4, 3, 2025, 1, 201, 2029),
(5, 2, 2018, 3, 403, 2022);

INSERT INTO students (id, group_id, student_card_number, last_name, first_name, middle_name, birth_date, gender) VALUES
(1, 1, '2304001', 'Сидоров', 'Алексей', 'Петрович', '2005-03-10', 'male'),
(2, 1, '2304002', 'Смирнова', 'Елена', 'Александровна', '2005-07-19', 'female'),
(3, 2, '2402001', 'Васильева', 'Мария', 'Дмитриевна', '2006-09-03', 'female'),
(4, 3, '2303001', 'Морозов', 'Сергей', 'Викторович', '2005-02-17', 'male'),
(5, 4, '2501001', 'Попов', 'Артем', 'Андреевич', '2007-04-12', 'male');

INSERT INTO exam_results (id, student_id, curriculum_id, exam_date, score, grade) VALUES
(1, 1, 1, '2024-01-18', 90, 5),
(2, 1, 3, '2025-01-20', 84, 4),
(3, 1, 5, '2025-12-22', 95, 5),
(4, 2, 1, '2024-01-19', 98, 5),
(5, 3, 1, '2025-01-15', 88, 4),
(6, 4, 7, '2024-01-17', 79, 4),
(7, 5, 11, '2026-01-16', 92, 5);

COMMIT;