<?php
$path = __DIR__ . '/application.php';
$content = file_get_contents($path);
$in_php = false;
$stack = [];
$lines = explode("\n", $content);
foreach ($lines as $num => $line) {
    // detect entering or exiting PHP tags
    if (strpos($line, '<?php') !== false) $in_php = true;
    if ($in_php) {
        for ($i=0; $i<strlen($line); $i++) {
            $ch = $line[$i];
            if ($ch === '{') $stack[] = $num+1;
            if ($ch === '}') array_pop($stack);
        }
    }
    if (strpos($line, '?>') !== false) $in_php = false;
}
if (empty($stack)) echo "PHP braces balanced\n";
else { echo "Unmatched PHP opening braces at lines:\n"; foreach ($stack as $s) echo "line $s\n"; }
