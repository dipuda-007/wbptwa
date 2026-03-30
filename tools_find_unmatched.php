<?php
$path = __DIR__ . '/application.php';
$lines = file($path);
$stack = [];
foreach ($lines as $num => $line) {
    for ($i = 0; $i < strlen($line); $i++) {
        $ch = $line[$i];
        if ($ch === '{') $stack[] = [$num+1, $i+1];
        if ($ch === '}') array_pop($stack);
    }
}
if (empty($stack)) {
    echo "All braces matched\n";
} else {
    echo "Unmatched opening braces:\n";
    foreach ($stack as $s) echo "Line {$s[0]} Col {$s[1]}\n";
}
