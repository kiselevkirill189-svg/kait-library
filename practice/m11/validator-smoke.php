<?php
require dirname(__DIR__, 2) . '/src/Validator.php';
$cases = [
    ['', false], ['user@example.org', true], ['incorrect-address', false],
];
foreach ($cases as [$value, $valid]) {
    $v = new Validator(['email' => $value]);
    $v->required('email')->email('email');
    if ($v->fails() === $valid) {
        throw new RuntimeException('Unexpected validation result');
    }
}
echo "Server email validation: 3 cases passed\n";
