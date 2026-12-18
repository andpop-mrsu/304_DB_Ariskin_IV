<?php

declare(strict_types=1);

function getDbConnection(): PDO
{
    $dataDir = dirname(__DIR__) . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0777, true);
    }

    $dbPath = $dataDir . '/students.db';
    $initSqlPath = $dataDir . '/db_init.sql';

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $tableExists = (int)$pdo->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='students'"
    )->fetchColumn();

    if ($tableExists === 0 && file_exists($initSqlPath)) {
        $sql = file_get_contents($initSqlPath);
        if ($sql !== false) {
            $pdo->exec($sql);
        }
    }

    return $pdo;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function calcCourseAtDate(int $admissionYear, int $studyDuration, string $examDate): int
{
    $timestamp = strtotime($examDate);
    $year = $timestamp !== false ? (int)date('Y', $timestamp) : (int)date('Y');
    $month = $timestamp !== false ? (int)date('n', $timestamp) : (int)date('n');
    $academicStart = $month < 9 ? $year - 1 : $year;
    $course = $academicStart - $admissionYear + 1;

    if ($course < 1) {
        return 1;
    }
    if ($course > $studyDuration) {
        return $studyDuration;
    }
    return $course;
}