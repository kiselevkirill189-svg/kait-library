<?php
$source = $argv[1] ?? dirname(__DIR__, 2) . '/src/ReportService.php';
define('DB_DRIVER', 'sqlite');
define('DB_NAME', ':memory:');
define('FINE_PER_DAY', 10);
date_default_timezone_set('Europe/Moscow');
require dirname(__DIR__, 2) . '/src/Database.php';
require $source;

class CountingPdo extends PDO
{
    public int $reads = 0;

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if (str_starts_with(ltrim($query), 'SELECT')) {
            $this->reads++;
        }
        return parent::prepare($query, $options);
    }
}
$db = new CountingPdo('sqlite::memory:');
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$ref = new ReflectionProperty(Database::class, 'pdo');
$ref->setValue(null, $db);
$db->exec("CREATE TABLE users(id INTEGER, full_name TEXT, role TEXT, category TEXT);
CREATE TABLE loans(id INTEGER, user_id INTEGER, copy_id INTEGER, due_at TEXT, returned_at TEXT);
CREATE TABLE copies(id INTEGER, book_id INTEGER, inventory_number TEXT);
CREATE TABLE books(id INTEGER, title TEXT); INSERT INTO books VALUES (1, 'Книги & практика');");
$date = (new DateTimeImmutable('yesterday'))->format('Y-m-d');
for ($i = 1; $i <= 10; $i++) {
    $db->prepare('INSERT INTO users VALUES (?, ?, ?, ?)')->execute([$i, "Читатель $i", 'reader', 'student']);
    foreach ([2 * $i - 1, 2 * $i] as $j) {
        $db->prepare('INSERT INTO copies VALUES (?, ?, ?)')->execute([$j, 1, "INV-$j"]);
        $db->prepare('INSERT INTO loans VALUES (?, ?, ?, ?, NULL)')->execute([$j, $i, $j, $date]);
    }
}
$run = static function () use ($db): array {
    $db->reads = 0;
    $start = hrtime(true);
    $result = ReportService::debtors();
    return [$db->reads, (hrtime(true) - $start) / 1e6, count($result), $result[0]['books'][0]['title']];
};
$run();
for ($i = 0; $i < 5; $i++) {
    [$reads, $ms, $rows, $title] = $run();
    if ($rows !== 10 || $title !== 'Книги & практика') {
        throw new RuntimeException('Unexpected reporting result');
    }
    printf("%d\t%.3f\n", $reads, $ms);
}
