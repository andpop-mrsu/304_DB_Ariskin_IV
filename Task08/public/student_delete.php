<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT s.*, g.group_code
    FROM students s
    JOIN groups g ON s.group_id = g.id
    WHERE s.id = :id
");
$stmt->execute([':id' => $id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    $del = $pdo->prepare("DELETE FROM students WHERE id = :id");
    $del->execute([':id' => $id]);
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление студента</title>
</head>
<body style="font-family: Arial, sans-serif; margin: 24px;">
    <h1>Подтверждение удаления</h1>
    <p>
        Удалить студента:
        <strong><?= h(trim($student['last_name'] . ' ' . $student['first_name'] . ' ' . ($student['middle_name'] ?? ''))) ?></strong>
        (группа <?= h((string)$student['group_code']) ?>, билет <?= h($student['student_card_number']) ?>)?
    </p>
    <form method="post">
        <button type="submit" name="confirm" value="yes">Удалить</button>
        <a href="index.php">Отмена</a>
    </form>
</body>
</html>