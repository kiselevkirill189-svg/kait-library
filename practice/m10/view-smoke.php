<?php
require dirname(__DIR__, 2) . '/src/helpers.php';
$debtors = [[
    'user' => ['full_name' => "Д’Артаньян & сын", 'group_name' => 'ИСПО332', 'email' => 'example@example.org'],
    'books' => [['title' => 'Книги & практика', 'inventory_number' => 'INV-0001', 'due_at' => '2026-11-25', 'days_late' => 3, 'fine' => 30]],
    'total_fine' => 30,
]];
ob_start();
require dirname(__DIR__, 2) . '/templates/debtors.php';
$html = ob_get_clean();
if (!str_contains($html, 'Книги &amp; практика') || !str_contains($html, 'Д’Артаньян &amp; сын')) {
    throw new RuntimeException('Unexpected HTML output');
}
echo "HTML smoke passed\n";
