<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/students.db';
$initSqlPath = __DIR__ . '/db_init.sql';

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON;');

$tableExists = (int)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='groups'")->fetchColumn();
if ($tableExists === 0 && file_exists($initSqlPath)):
    $initSql = file_get_contents($initSqlPath);
    if ($initSql !== false):
        $pdo->exec($initSql);
    endif;
endif;

$activeGroupsSql = "
    WITH acad AS (
        SELECT
            CAST(strftime('%Y', 'now') AS INTEGER) AS cur_year,
            CASE
                WHEN CAST(strftime('%m', 'now') AS INTEGER) < 9
                    THEN CAST(strftime('%Y', 'now') AS INTEGER) - 1
                ELSE CAST(strftime('%Y', 'now') AS INTEGER)
            END AS acad_start
    )
    SELECT DISTINCT
        ((SELECT acad_start FROM acad) - g.admission_year + 1) * 100 + g.group_number AS group_code
    FROM groups g
    JOIN directions d ON g.direction_id = d.id
    WHERE (g.admission_year + d.study_duration) >= (SELECT cur_year FROM acad)
      AND g.admission_year <= (SELECT acad_start FROM acad)
    ORDER BY group_code ASC
";
$activeGroups = array_map('intval', $pdo->query($activeGroupsSql)->fetchAll(PDO::FETCH_COLUMN));

$rawGroup = $_GET['group'] ?? '';
$selectedGroup = null;
$errorMessage = '';

if ($rawGroup !== ''):
    if (ctype_digit((string)$rawGroup) && in_array((int)$rawGroup, $activeGroups, true)):
        $selectedGroup = (int)$rawGroup;
    else:
        $errorMessage = 'Выбран некорректный номер группы. Показаны все действующие группы.';
    endif;
endif;

$baseSql = "
    WITH acad AS (
        SELECT
            CAST(strftime('%Y', 'now') AS INTEGER) AS cur_year,
            CASE
                WHEN CAST(strftime('%m', 'now') AS INTEGER) < 9
                    THEN CAST(strftime('%Y', 'now') AS INTEGER) - 1
                ELSE CAST(strftime('%Y', 'now') AS INTEGER)
            END AS acad_start
    )
    SELECT * FROM (
        SELECT
            ((SELECT acad_start FROM acad) - g.admission_year + 1) * 100 + g.group_number AS group_code,
            d.name AS direction_name,
            TRIM(s.last_name || ' ' || s.first_name || ' ' || COALESCE(s.middle_name, '')) AS full_name,
            CASE s.gender
                WHEN 'male' THEN 'Мужской'
                WHEN 'female' THEN 'Женский'
                ELSE s.gender
            END AS gender_label,
            s.birth_date,
            s.student_card_number,
            s.last_name,
            s.first_name
        FROM students s
        JOIN groups g ON s.group_id = g.id
        JOIN directions d ON g.direction_id = d.id
        WHERE (g.admission_year + d.study_duration) >= (SELECT cur_year FROM acad)
          AND g.admission_year <= (SELECT acad_start FROM acad)
    ) sub
";

if ($selectedGroup !== null):
    $baseSql .= " WHERE sub.group_code = :group_code";
endif;

$baseSql .= " ORDER BY sub.group_code ASC, sub.last_name ASC, sub.first_name ASC";

$stmt = $pdo->prepare($baseSql);
if ($selectedGroup !== null):
    $stmt->bindValue(':group_code', $selectedGroup, PDO::PARAM_INT);
endif;
$stmt->execute();
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Список студентов действующих групп ФМиИТ</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            margin: 32px;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 32px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.08);
        }
        h1 {
            margin-top: 0;
            font-size: 22px;
            color: #0f172a;
        }
        .filter-form {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        select, button {
            padding: 8px 14px;
            font-size: 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
        }
        button {
            background-color: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
            cursor: pointer;
        }
        button:hover {
            background-color: #1d4ed8;
        }
        .alert {
            padding: 10px 14px;
            margin-bottom: 16px;
            border-radius: 6px;
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        th, td {
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            text-align: left;
        }
        th {
            background-color: #f1f5f9;
            font-weight: 600;
            color: #334155;
        }
        tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .empty {
            text-align: center;
            color: #64748b;
            padding: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Список студентов действующих групп ФМиИТ</h1>

    <form method="get" action="index.php" class="filter-form">
        <label for="group-select">Номер группы:</label>
        <select name="group" id="group-select">
            <option value="">Все действующие группы</option>
            <?php foreach ($activeGroups as $groupCode): ?>
                <option value="<?= htmlspecialchars((string)$groupCode, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedGroup === $groupCode ? ' selected' : '' ?>>
                    <?= htmlspecialchars((string)$groupCode, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Группа</th>
                <th>Направление подготовки</th>
                <th>ФИО</th>
                <th>Пол</th>
                <th>Дата рождения</th>
                <th>Номер студ. билета</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($students)): ?>
                <tr>
                    <td colspan="6" class="empty">Студенты не найдены</td>
                </tr>
            <?php else: ?>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$student['group_code'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$student['direction_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$student['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$student['gender_label'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$student['birth_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$student['student_card_number'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>