<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();

$groups = $pdo->query(
    "SELECT id, group_code, admission_year, graduation_year FROM groups ORDER BY group_code ASC, admission_year DESC"
)->fetchAll();

$groupFilter = $_GET['group_id'] ?? '';
$selectedGroupId = ctype_digit((string)$groupFilter) ? (int)$groupFilter : null;

$sql = "
    SELECT
        s.id,
        s.student_card_number,
        s.last_name,
        s.first_name,
        s.middle_name,
        s.birth_date,
        s.gender,
        g.id AS group_id,
        g.group_code,
        g.admission_year,
        d.name AS direction_name
    FROM students s
    JOIN groups g ON s.group_id = g.id
    JOIN directions d ON g.direction_id = d.id
";

$params = [];
if ($selectedGroupId !== null) {
    $sql .= " WHERE g.id = :group_id";
    $params[':group_id'] = $selectedGroupId;
}

$sql .= " ORDER BY g.group_code ASC, s.last_name ASC, s.first_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Студенты и экзамены</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1e293b; }
        .bar { display: flex; gap: 10px; align-items: center; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; }
        .actions a { margin-right: 8px; }
        .btn { display: inline-block; padding: 8px 14px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Состав групп</h1>

    <form method="get" action="index.php" class="bar">
        <label for="group_id">Группа:</label>
        <select name="group_id" id="group_id">
            <option value="">Все группы</option>
            <?php foreach ($groups as $g): ?>
                <option value="<?= (int)$g['id'] ?>"<?= $selectedGroupId === (int)$g['id'] ? ' selected' : '' ?>>
                    <?= h((string)$g['group_code']) ?> (набор <?= (int)$g['admission_year'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Фильтровать</button>
        <a href="index.php">Сбросить</a>
        <a href="exams.php">Все экзамены / Добавить экзамен</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>Группа</th>
                <th>Направление</th>
                <th>ФИО</th>
                <th>Пол</th>
                <th>Дата рождения</th>
                <th>Студ. билет</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($students)): ?>
                <tr><td colspan="7">Записей нет</td></tr>
            <?php else: ?>
                <?php foreach ($students as $s): ?>
                    <?php $fio = trim($s['last_name'] . ' ' . $s['first_name'] . ' ' . ($s['middle_name'] ?? '')); ?>
                    <tr>
                        <td><?= h((string)$s['group_code']) ?></td>
                        <td><?= h($s['direction_name']) ?></td>
                        <td><?= h($fio) ?></td>
                        <td><?= $s['gender'] === 'male' ? 'М' : 'Ж' ?></td>
                        <td><?= h($s['birth_date']) ?></td>
                        <td><?= h($s['student_card_number']) ?></td>
                        <td class="actions">
                            <a href="student_form.php?id=<?= (int)$s['id'] ?>">Редактировать</a>
                            <a href="student_delete.php?id=<?= (int)$s['id'] ?>">Удалить</a>
                            <a href="exams.php?student_id=<?= (int)$s['id'] ?>">Результаты экзаменов</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <a href="student_form.php" class="btn">Добавить</a>
</body>
</html>