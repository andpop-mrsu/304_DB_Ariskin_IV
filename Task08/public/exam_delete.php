<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT er.*, disc.name AS discipline_name, s.last_name, s.first_name
    FROM exam_results er
    JOIN curriculum c ON er.curriculum_id = c.id
    JOIN disciplines disc ON c.discipline_id = disc.id
    JOIN students s ON er.student_id = s.id
    WHERE er.id = :id
");
$stmt->execute([':id' => $id]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: exams.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    $del = $pdo->prepare("DELETE FROM exam_results WHERE id = :id");
    $del->execute([':id' => $id]);
    header('Location: exams.php?student_id=' . (int)$exam['student_id']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление экзамена</title>
</head>
<body style="font-family: Arial, sans-serif; margin: 24px;">
    <h1>Подтверждение удаления</h1>
    <p>
        Удалить экзамен по дисциплине <strong><?= h($exam['discipline_name']) ?></strong>
        (<?= h($exam['exam_date']) ?>, оценка <?= (int)$exam['grade'] ?>)
        у студента <?= h($exam['last_name'] . ' ' . $exam['first_name']) ?>?
    </p>
    <form method="post">
        <button type="submit" name="confirm" value="yes">Удалить</button>
        <a href="exams.php?student_id=<?= (int)$exam['student_id'] ?>">Отмена</a>
    </form>
</body>
</html>