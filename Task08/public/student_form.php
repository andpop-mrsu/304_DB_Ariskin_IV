<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$groups = $pdo->query("SELECT id, group_code, admission_year FROM groups ORDER BY group_code ASC, admission_year DESC")->fetchAll();

$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : null;
$error = '';

$student = [
    'group_id' => $groups[0]['id'] ?? 1,
    'student_card_number' => '',
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'birth_date' => '2006-01-01',
    'gender' => 'male',
];

if ($id !== null) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header('Location: index.php');
        exit;
    }
    $student = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student['group_id'] = (int)($_POST['group_id'] ?? 0);
    $student['student_card_number'] = trim((string)($_POST['student_card_number'] ?? ''));
    $student['last_name'] = trim((string)($_POST['last_name'] ?? ''));
    $student['first_name'] = trim((string)($_POST['first_name'] ?? ''));
    $student['middle_name'] = trim((string)($_POST['middle_name'] ?? ''));
    $student['birth_date'] = trim((string)($_POST['birth_date'] ?? ''));
    $student['gender'] = in_array($_POST['gender'] ?? '', ['male', 'female'], true) ? $_POST['gender'] : 'male';

    if ($student['last_name'] === '' || $student['first_name'] === '' || $student['student_card_number'] === '') {
        $error = 'Заполните номер студенческого билета, фамилию и имя.';
    } else {
        try {
            if ($id !== null) {
                $stmt = $pdo->prepare("
                    UPDATE students
                    SET group_id = :group_id,
                        student_card_number = :card,
                        last_name = :last_name,
                        first_name = :first_name,
                        middle_name = :middle_name,
                        birth_date = :birth_date,
                        gender = :gender
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':group_id' => $student['group_id'],
                    ':card' => $student['student_card_number'],
                    ':last_name' => $student['last_name'],
                    ':first_name' => $student['first_name'],
                    ':middle_name' => $student['middle_name'] !== '' ? $student['middle_name'] : null,
                    ':birth_date' => $student['birth_date'],
                    ':gender' => $student['gender'],
                    ':id' => $id,
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO students (group_id, student_card_number, last_name, first_name, middle_name, birth_date, gender)
                    VALUES (:group_id, :card, :last_name, :first_name, :middle_name, :birth_date, :gender)
                ");
                $stmt->execute([
                    ':group_id' => $student['group_id'],
                    ':card' => $student['student_card_number'],
                    ':last_name' => $student['last_name'],
                    ':first_name' => $student['first_name'],
                    ':middle_name' => $student['middle_name'] !== '' ? $student['middle_name'] : null,
                    ':birth_date' => $student['birth_date'],
                    ':gender' => $student['gender'],
                ]);
            }
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $error = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $id !== null ? 'Редактирование студента' : 'Добавление студента' ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1e293b; }
        label { display: block; margin-top: 12px; }
        .inline { display: inline-block; margin-right: 14px; }
        .error { color: #b91c1c; margin-bottom: 12px; }
    </style>
</head>
<body>
    <h1><?= $id !== null ? 'Редактирование студента' : 'Добавление студента' ?></h1>
    <?php if ($error !== ''): ?><div class="error"><?= h($error) ?></div><?php endif; ?>

    <form method="post">
        <label>
            Группа:
            <select name="group_id" required>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= (int)$g['id'] ?>"<?= (int)$student['group_id'] === (int)$g['id'] ? ' selected' : '' ?>>
                        <?= h((string)$g['group_code']) ?> (набор <?= (int)$g['admission_year'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Номер студенческого билета: <input type="text" name="student_card_number" value="<?= h((string)$student['student_card_number']) ?>" required></label>
        <label>Фамилия: <input type="text" name="last_name" value="<?= h((string)$student['last_name']) ?>" required></label>
        <label>Имя: <input type="text" name="first_name" value="<?= h((string)$student['first_name']) ?>" required></label>
        <label>Отчество: <input type="text" name="middle_name" value="<?= h((string)($student['middle_name'] ?? '')) ?>"></label>
        <label>Дата рождения: <input type="date" name="birth_date" value="<?= h((string)$student['birth_date']) ?>" required></label>

        <div style="margin-top: 12px;">
            Пол:
            <label class="inline"><input type="radio" name="gender" value="male"<?= $student['gender'] === 'male' ? ' checked' : '' ?>> Мужской</label>
            <label class="inline"><input type="radio" name="gender" value="female"<?= $student['gender'] === 'female' ? ' checked' : '' ?>> Женский</label>
        </div>

        <div style="margin-top: 18px;">
            <button type="submit">Сохранить</button>
            <a href="index.php">Отмена</a>
        </div>
    </form>
</body>
</html>