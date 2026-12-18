<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();

$groups = $pdo->query("SELECT id, group_code, admission_year, direction_id FROM groups ORDER BY group_code ASC")->fetchAll();
$students = $pdo->query("
    SELECT s.id, s.group_id, s.last_name, s.first_name, s.middle_name, g.group_code, g.admission_year, g.direction_id, d.study_duration
    FROM students s
    JOIN groups g ON s.group_id = g.id
    JOIN directions d ON g.direction_id = d.id
    ORDER BY g.group_code ASC, s.last_name ASC
")->fetchAll();

$studentId = isset($_GET['student_id']) && ctype_digit($_GET['student_id']) ? (int)$_GET['student_id'] : null;
$editId = isset($_GET['edit_id']) && ctype_digit($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$error = '';

$form = [
    'group_id' => $studentId ? (int)array_values(array_filter($students, fn($r) => (int)$r['id'] === $studentId))[0]['group_id'] : ($groups[0]['id'] ?? 1),
    'student_id' => $studentId ?? ($students[0]['id'] ?? 1),
    'exam_date' => date('Y-m-d'),
    'curriculum_id' => 0,
    'score' => 80,
    'grade' => 4,
];

if ($editId !== null) {
    $stmt = $pdo->prepare("
        SELECT er.*, s.group_id
        FROM exam_results er
        JOIN students s ON er.student_id = s.id
        WHERE er.id = :id
    ");
    $stmt->execute([':id' => $editId]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
        $studentId = (int)$row['student_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['group_id'] = (int)($_POST['group_id'] ?? 0);
    $form['student_id'] = (int)($_POST['student_id'] ?? 0);
    $form['exam_date'] = trim((string)($_POST['exam_date'] ?? date('Y-m-d')));
    $form['curriculum_id'] = (int)($_POST['curriculum_id'] ?? 0);
    $form['score'] = (int)($_POST['score'] ?? 0);
    $form['grade'] = (int)($_POST['grade'] ?? 0);
    $postEditId = isset($_POST['edit_id']) && ctype_digit($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;

    try {
        if ($postEditId !== null) {
            $stmt = $pdo->prepare("
                UPDATE exam_results
                SET student_id = :student_id, curriculum_id = :curriculum_id, exam_date = :exam_date, score = :score, grade = :grade
                WHERE id = :id
            ");
            $stmt->execute([
                ':student_id' => $form['student_id'],
                ':curriculum_id' => $form['curriculum_id'],
                ':exam_date' => $form['exam_date'],
                ':score' => $form['score'],
                ':grade' => $form['grade'],
                ':id' => $postEditId,
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO exam_results (student_id, curriculum_id, exam_date, score, grade)
                VALUES (:student_id, :curriculum_id, :exam_date, :score, :grade)
            ");
            $stmt->execute([
                ':student_id' => $form['student_id'],
                ':curriculum_id' => $form['curriculum_id'],
                ':exam_date' => $form['exam_date'],
                ':score' => $form['score'],
                ':grade' => $form['grade'],
            ]);
        }
        $redirect = $form['student_id'] > 0 ? '?student_id=' . $form['student_id'] : '';
        header('Location: exams.php' . $redirect);
        exit;
    } catch (Throwable $e) {
        $error = 'Ошибка сохранения экзамена: ' . $e->getMessage();
    }
}

$selectedStudent = null;
foreach ($students as $st) {
    if ((int)$st['id'] === (int)$form['student_id']) {
        $selectedStudent = $st;
        break;
    }
}

$disciplines = [];
if ($selectedStudent !== null) {
    $course = calcCourseAtDate((int)$selectedStudent['admission_year'], (int)$selectedStudent['study_duration'], (string)$form['exam_date']);
    $semMin = ($course - 1) * 2 + 1;
    $semMax = $course * 2;

    $cStmt = $pdo->prepare("
        SELECT c.id, disc.name, c.semester
        FROM curriculum c
        JOIN disciplines disc ON c.discipline_id = disc.id
        WHERE c.direction_id = :direction_id
          AND c.assessment_type = 'exam'
          AND c.semester BETWEEN :sem_min AND :sem_max
        ORDER BY c.semester ASC, disc.name ASC
    ");
    $cStmt->execute([
        ':direction_id' => (int)$selectedStudent['direction_id'],
        ':sem_min' => $semMin,
        ':sem_max' => $semMax,
    ]);
    $disciplines = $cStmt->fetchAll();
}

$examsSql = "
    SELECT
        er.id,
        er.student_id,
        er.exam_date,
        er.score,
        er.grade,
        c.semester,
        disc.name AS discipline_name,
        g.group_code,
        s.last_name,
        s.first_name,
        s.middle_name
    FROM exam_results er
    JOIN curriculum c ON er.curriculum_id = c.id
    JOIN disciplines disc ON c.discipline_id = disc.id
    JOIN students s ON er.student_id = s.id
    JOIN groups g ON s.group_id = g.id
";
$examParams = [];
if ($studentId !== null) {
    $examsSql .= " WHERE er.student_id = :student_id";
    $examParams[':student_id'] = $studentId;
}
$examsSql .= " ORDER BY er.exam_date ASC, er.id ASC";
$eStmt = $pdo->prepare($examsSql);
$eStmt->execute($examParams);
$exams = $eStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты экзаменов</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; }
        .error { color: #b91c1c; margin-bottom: 12px; }
        .form-grid { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; margin: 16px 0; }
    </style>
</head>
<body>
    <h1>Результаты экзаменов</h1>
    <p><a href="index.php">← Вернуться к списку студентов</a></p>

    <?php if ($error !== ''): ?><div class="error"><?= h($error) ?></div><?php endif; ?>

    <form method="post" class="form-grid">
        <?php if ($editId !== null): ?>
            <input type="hidden" name="edit_id" value="<?= (int)$editId ?>">
        <?php endif; ?>

        <label>
            Группа<br>
            <select name="group_id" onchange="this.form.submit()">
                <?php foreach ($groups as $g): ?>
                    <option value="<?= (int)$g['id'] ?>"<?= (int)$form['group_id'] === (int)$g['id'] ? ' selected' : '' ?>>
                        <?= h((string)$g['group_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Студент<br>
            <select name="student_id" onchange="this.form.submit()">
                <?php foreach ($students as $st): ?>
                    <option value="<?= (int)$st['id'] ?>"<?= (int)$form['student_id'] === (int)$st['id'] ? ' selected' : '' ?>>
                        <?= h((string)$st['group_code']) ?> — <?= h($st['last_name'] . ' ' . $st['first_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Дата экзамена<br>
            <input type="date" name="exam_date" value="<?= h((string)$form['exam_date']) ?>" onchange="this.form.submit()" required>
        </label>

        <label>
            Дисциплина<br>
            <select name="curriculum_id" required>
                <?php foreach ($disciplines as $disc): ?>
                    <option value="<?= (int)$disc['id'] ?>"<?= (int)$form['curriculum_id'] === (int)$disc['id'] ? ' selected' : '' ?>>
                        <?= h($disc['name']) ?> (сем. <?= (int)$disc['semester'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Баллы<br>
            <input type="number" name="score" min="0" max="100" value="<?= (int)$form['score'] ?>" required>
        </label>

        <label>
            Оценка<br>
            <input type="number" name="grade" min="2" max="5" value="<?= (int)$form['grade'] ?>" required>
        </label>

        <button type="submit"><?= $editId !== null ? 'Обновить' : 'Добавить экзамен' ?></button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Дата</th>
                <th>Группа</th>
                <th>Студент</th>
                <th>Дисциплина</th>
                <th>Семестр</th>
                <th>Баллы</th>
                <th>Оценка</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($exams)): ?>
                <tr><td colspan="8">Экзаменов нет</td></tr>
            <?php else: ?>
                <?php foreach ($exams as $ex): ?>
                    <tr>
                        <td><?= h($ex['exam_date']) ?></td>
                        <td><?= h((string)$ex['group_code']) ?></td>
                        <td><?= h(trim($ex['last_name'] . ' ' . $ex['first_name'] . ' ' . ($ex['middle_name'] ?? ''))) ?></td>
                        <td><?= h($ex['discipline_name']) ?></td>
                        <td><?= (int)$ex['semester'] ?></td>
                        <td><?= (int)$ex['score'] ?></td>
                        <td><?= (int)$ex['grade'] ?></td>
                        <td>
                            <a href="exams.php?student_id=<?= (int)$ex['student_id'] ?>&edit_id=<?= (int)$ex['id'] ?>">Редактировать</a>
                            <a href="exam_delete.php?id=<?= (int)$ex['id'] ?>">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>