<?php
$root = $argv[1] ?? dirname(__DIR__, 2);
error_reporting(E_ALL & ~E_DEPRECATED);
define('DB_DRIVER', 'sqlite');
define('FINE_PER_DAY', 10);
define('DB_NAME', ':memory:');
date_default_timezone_set('Europe/Moscow');
require $root . '/src/Database.php';
require $root . '/src/helpers.php';
require $root . '/src/ReportService.php';
$db = Database::get();
$db->exec("CREATE TABLE users (id INTEGER, full_name TEXT, role TEXT, category TEXT, email TEXT, group_name TEXT);
CREATE TABLE loans (id INTEGER, user_id INTEGER, copy_id INTEGER, due_at TEXT, returned_at TEXT);
CREATE TABLE copies (id INTEGER, book_id INTEGER, inventory_number TEXT);
CREATE TABLE books (id INTEGER, title TEXT);
INSERT INTO users VALUES (1,'Тестовый читатель','reader','student','reader@example.invalid','ИСПО332');
INSERT INTO books VALUES (1,'Тестовая книга'), (2,'Тестовая книга 2');
INSERT INTO copies VALUES (1,1,'000123'), (2,2,'000124');");
function addLoan($id, $days, $returned = false) {
    $day = (new DateTimeImmutable('today'))->modify(sprintf('%+d days', $days))->format('Y-m-d');
    Database::execute('INSERT INTO loans VALUES (?,?,?,?,?)', [$id, 1, $id, $day, $returned ? $day : null]);
}
$cases = [
    'S1' => [[[-3,false]], 'student', 'reader', [[3,30]]],
    'S2' => [[[0,false]], 'student', 'reader', []],
    'S3' => [[[-3,false]], 'teacher', 'reader', [[3,0]]],
    'S4' => [[[-3,true]], 'student', 'reader', []],
    'S5' => [[[-1,false],[-4,false]], 'student', 'reader', [[1,10],[4,40]]],
    'S6' => [[[-3,false]], 'student', 'librarian', []],
    'S7' => [[[2,false]], 'student', 'reader', []],
];
$results = [];
foreach ($cases as $key => [$loans,$category,$role,$expected]) {
    $db->beginTransaction();
    Database::execute('UPDATE users SET category = ?, role = ?', [$category,$role]);
    foreach ($loans as $i => [$days,$returned]) addLoan($i+1,$days,$returned);
    $before = Database::fetchAll('SELECT * FROM loans ORDER BY id');
    $rows = ReportService::debtors();
    $csv = ReportService::debtorsCsv();
    $actual = array_map(fn($book) => [(int)$book['days_late'], (int)$book['fine']], $rows[0]['books'] ?? []);
    $total = $rows[0]['total_fine'] ?? 0;
    $after = Database::fetchAll('SELECT * FROM loans ORDER BY id');
    if ($actual !== $expected || (int)$total !== array_sum(array_column($expected,1))
        || count($rows) !== (int)(bool)$expected || $before !== $after
        || !str_starts_with($csv, "\xEF\xBB\xBF") || substr_count($csv, "\n") !== count($expected)+1) {
        throw new RuntimeException("Unexpected case $key");
    }
    $results[$key] = ['rows'=>$rows,'csv'=>$csv,'loans_unchanged'=>true,'items'=>$actual,'total'=>$total];
    $db->rollBack();
}
echo json_encode($results, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE), "\n";
