<?php
$path = __DIR__ . '/application.php';
$lines = file($path);
$open = 0;
foreach ($lines as $num => $line) {
    for ($i = 0; $i < strlen($line); $i++) {
        $ch = $line[$i];
        if ($ch === '{') $open++;
        if ($ch === '}') $open--;
    }
    if ($open < 0) {
        echo "Unmatched '}' at line " . ($num+1) . "\n";
        exit(0);
    }
}
if ($open !== 0) {
    echo "Braces mismatch: final count = $open\n";
} else {
    echo "Braces balanced\n";
}

// Show running count per line for debug
$open = 0;
foreach ($lines as $num => $line) {
    $countOpen = substr_count($line,'{');
    $countClose = substr_count($line,'}');
    $open += $countOpen - $countClose;
    echo str_pad($num+1,4, ' ', STR_PAD_LEFT) . ': ' . str_pad($open,4,' ',STR_PAD_LEFT) . ' | ' . rtrim($line) . PHP_EOL;
}
