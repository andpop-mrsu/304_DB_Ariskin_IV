<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/students.db';
$initSqlPath = __DIR__ . '/db_init.sql';

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON;');

$tableExists = (int)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='groups'")->fetchColumn();
if ($tableExists === 0 && file_exists($initSqlPath)) {
    $sql = file_get_contents($initSqlPath);
    if ($sql !== false) {
        $pdo->exec($sql);
    }
}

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

if (empty($activeGroups)) {
    echo "В базе данных нет действующих учебных групп." . PHP_EOL;
    exit(0);
}

echo "Доступные номера действующих групп: " . implode(', ', $activeGroups) . PHP_EOL;

$selectedGroup = null;
while (true) {
    echo "Введите номер группы (или нажмите Enter для вывода всех): ";
    $line = fgets(STDIN);
    if ($line === false) {
        exit(0);
    }
    $trimmed = trim($line);
    if ($trimmed === '') {
        break;
    }
    if (ctype_digit($trimmed) && in_array((int)$trimmed, $activeGroups, true)) {
        $selectedGroup = (int)$trimmed;
        break;
    }
    echo "Некорректный номер. Выберите из: " . implode(', ', $activeGroups) . PHP_EOL;
}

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
            CASE s.gender WHEN 'male' THEN 'М' WHEN 'female' THEN 'Ж' ELSE s.gender END AS gender_label,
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

if ($selectedGroup !== null) {
    $baseSql .= " WHERE sub.group_code = :group_code";
}

$baseSql .= " ORDER BY sub.group_code ASC, sub.last_name ASC, sub.first_name ASC";

$stmt = $pdo->prepare($baseSql);
if ($selectedGroup !== null) {
    $stmt->bindValue(':group_code', $selectedGroup, PDO::PARAM_INT);
}
$stmt->execute();
$rows = $stmt->fetchAll();

$headers = [
    'group_code' => 'Группа',
    'direction_name' => 'Направление подготовки',
    'full_name' => 'ФИО',
    'gender_label' => 'Пол',
    'birth_date' => 'Дата рождения',
    'student_card_number' => 'Студ. билет',
];

$lenFn = function (string $s): int {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
};
$padFn = function (string $s, int $w) use ($lenFn): string {
    $len = $lenFn($s);
    if ($len >= $w) {
        return function_exists('mb_substr') ? mb_substr($s, 0, $w, 'UTF-8') : substr($s, 0, $w);
    }
    return $s . str_repeat(' ', $w - $len);
};

$widths = [];
foreach ($headers as $k => $title) {
    $widths[$k] = $lenFn($title);
}
foreach ($rows as $r) {
    foreach ($headers as $k => $title) {
        $w = $lenFn((string)($r[$k] ?? ''));
        if ($w > $widths[$k]) {
            $widths[$k] = $w;
        }
    }
}

$keys = array_keys($headers);
$lastKey = end($keys);
$top = '┌';
$mid = '├';
$bot = '└';
foreach ($keys as $k) {
    $seg = str_repeat('─', $widths[$k] + 2);
    $top .= $seg . ($k === $lastKey ? '┐' : '┬');
    $mid .= $seg . ($k === $lastKey ? '┤' : '┼');
    $bot .= $seg . ($k === $lastKey ? '┘' : '┴');
}

echo PHP_EOL . $top . PHP_EOL . '│';
foreach ($headers as $k => $title) {
    echo ' ' . $padFn($title, $widths[$k]) . ' │';
}
echo PHP_EOL . $mid . PHP_EOL;

foreach ($rows as $r) {
    echo '│';
    foreach ($keys as $k) {
        echo ' ' . $padFn((string)($r[$k] ?? ''), $widths[$k]) . ' │';
    }
    echo PHP_EOL;
}
echo $bot . PHP_EOL;